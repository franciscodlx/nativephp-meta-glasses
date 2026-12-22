package dev.franciscodlx.nativephp.metaglasses

import android.app.Activity
import android.app.Application
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import androidx.activity.ComponentActivity
import androidx.activity.result.ActivityResultLauncher
import androidx.activity.result.contract.ActivityResultContract
import androidx.activity.result.contract.ActivityResultContracts
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse
import com.nativephp.mobile.utils.NativeActionCoordinator
import java.lang.ref.WeakReference
import java.util.UUID
import kotlin.coroutines.resume
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.TimeoutCancellationException
import kotlinx.coroutines.launch
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlinx.coroutines.withTimeout
import org.json.JSONObject

/**
 * NativePHP bridge over the shared GlassesController (Meta Wearables DAT).
 *
 * PHP calls in on its own thread and must not wait for the glasses: MetaGlasses.Call answers at
 * once and the outcome reaches PHP as an event (GlassesCallCompleted or GlassesCallFailed, with
 * the id PHP gave the call). Status changes arrive as GlassesStatusChanged.
 */
object MetaGlassesFunctions {
  class Call(private val activity: FragmentActivity) : BridgeFunction {
    override fun execute(parameters: Map<String, Any>): Map<String, Any> {
      val id = parameters["id"] as? String
      val method = parameters["method"] as? String
      if (id.isNullOrEmpty() || method.isNullOrEmpty()) {
        return BridgeResponse.error("UNKNOWN", "MetaGlasses.Call needs an id and a method")
      }
      // NativePHP parses the parameters with org.json: a nested object arrives as a JSONObject, not
      // a Map. Reading it as a Map dropped every argument (fps, maxSide, timeouts, the mock image)
      // and the defaults ran instead (found on the emulator: 4 fps asked, 5 sent).
      val args = when (val raw = parameters["args"]) {
        is JSONObject -> raw
        is Map<*, *> -> JSONObject(raw)
        else -> JSONObject()
      }
      MetaGlassesHub.run(activity, id, method, args)
      return BridgeResponse.success(mapOf("started" to true))
    }
  }

  /** The last status the controller reported (no waiting; null before the first one). */
  class GetStatus(private val activity: FragmentActivity) : BridgeFunction {
    override fun execute(parameters: Map<String, Any>): Map<String, Any> {
      val status = MetaGlassesHub.lastStatus
      return BridgeResponse.success(if (status == null) emptyMap() else mapOf("snapshot" to status))
    }
  }
}

/** Owns the controller for the life of the app and turns its answers into Laravel events. */
object MetaGlassesHub : ActivityHost {
  private const val STATUS_EVENT = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesStatusChanged"
  private const val COMPLETED_EVENT = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesCallCompleted"
  private const val FAILED_EVENT = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesCallFailed"
  private const val FRAME_EVENT = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesFrameReceived"

  // Last-resort deadlines, the same as the TypeScript and Dart layers of the family.
  private const val CONFIGURE_MS = 120_000L
  private const val META_MS = 180_000L
  private const val QUICK_MS = 15_000L
  private const val OVERHEAD_MS = 15_000L

  private val scope = CoroutineScope(SupervisorJob() + Dispatchers.Main.immediate)
  private val main = Handler(Looper.getMainLooper())
  private var current = WeakReference<Activity>(null)
  private var controller: GlassesController? = null

  @Volatile
  var lastStatus: Map<String, Any>? = null
    private set

  private val lifecycle = object : Application.ActivityLifecycleCallbacks {
    override fun onActivityResumed(activity: Activity) { current = WeakReference(activity) }
    override fun onActivityCreated(activity: Activity, state: Bundle?) { current = WeakReference(activity) }
    override fun onActivityDestroyed(activity: Activity) { if (current.get() === activity) current.clear() }
    override fun onActivityStarted(activity: Activity) = Unit
    override fun onActivityPaused(activity: Activity) = Unit
    override fun onActivityStopped(activity: Activity) = Unit
    override fun onActivitySaveInstanceState(activity: Activity, state: Bundle) = Unit
  }

  /** Created on the main thread with the first call; it follows the activity on screen after that. */
  private fun controller(activity: FragmentActivity): GlassesController {
    controller?.let { return it }
    activity.application.registerActivityLifecycleCallbacks(lifecycle)
    return GlassesController(
      context = activity.applicationContext,
      host = this,
      mock = MockSupport(),
      emit = { status ->
        lastStatus = status
        send(activity, STATUS_EVENT, JSONObject().put("status", JSONObject(status)))
      },
      onFrame = { frame -> send(activity, FRAME_EVENT, JSONObject().put("frame", JSONObject(frame))) },
    ).also { controller = it }
  }

  fun run(activity: FragmentActivity, id: String, method: String, args: JSONObject) {
    if (current.get() == null) current = WeakReference(activity)
    scope.launch {
      val glasses = controller(activity)
      try {
        val result = perform(glasses, method, args)
        send(activity, COMPLETED_EVENT, JSONObject().put("id", id).put("method", method).put("result", JSONObject(result ?: emptyMap<String, Any>())))
      } catch (e: GlassesException) {
        send(activity, FAILED_EVENT, JSONObject().put("id", id).put("method", method).put("code", e.code).put("message", e.message))
      } catch (e: Exception) {
        send(activity, FAILED_EVENT, JSONObject().put("id", id).put("method", method).put("code", "UNKNOWN").put("message", e.message ?: e.toString()))
      }
      // A finished call may not have changed any state the controller publishes: send the
      // status anyway so PHP never waits on it.
      val snapshot = glasses.snapshot()
      lastStatus = snapshot
      send(activity, STATUS_EVENT, JSONObject().put("status", JSONObject(snapshot)))
    }
  }

  private suspend fun <T> deadline(ms: Long, label: String, body: suspend () -> T): T =
    try {
      withTimeout(ms) { body() }
    } catch (e: TimeoutCancellationException) {
      throw GlassesException("TIMEOUT", "$label no respondió en ${ms / 1000} s.")
    }

  private suspend fun perform(glasses: GlassesController, method: String, args: JSONObject): Map<String, Any>? {
    val timeout = args.optLong("timeoutMs", 20_000)
    return when (method) {
      "configure" -> deadline(CONFIGURE_MS, method) { glasses.configure() }
      "getStatus" -> glasses.snapshot()
      "register" -> { deadline(META_MS, method) { glasses.register() }; null }
      "unregister" -> { deadline(META_MS, method) { glasses.unregister() }; null }
      // On Android the SDK reads Meta AI's callback itself.
      "handleUrl" -> mapOf("handled" to false)
      "requestCameraPermission" -> {
        val status = deadline(META_MS, method) { glasses.requestCameraPermission() }
        mapOf("status" to status, "granted" to (status == "granted"))
      }
      "connect" -> { deadline(timeout + OVERHEAD_MS, method) { glasses.connect(timeout) }; null }
      "startCamera" -> {
        val config = CameraConfig(args.optString("quality", "medium"), args.optInt("frameRate", 15))
        deadline(2 * timeout + OVERHEAD_MS, method) { glasses.startCamera(config, timeout) }
        null
      }
      "capturePhoto" -> capture(glasses, args, timeout)
      "startPreview" -> {
        val quality = (args.optDouble("jpegQuality", 0.5) * 100).toInt().coerceIn(1, 100)
        val config = PreviewConfig(args.optDouble("fps", 5.0), args.optInt("maxSide", 480), quality, args.optBoolean("includeBase64", false))
        deadline(2 * timeout + OVERHEAD_MS, method) { glasses.startPreview(config, timeout) }
        null
      }
      "stopPreview" -> { glasses.stopPreview(); null }
      "stopCamera" -> { glasses.stopCamera(); null }
      "disconnect" -> { deadline(QUICK_MS, method) { glasses.disconnect() }; null }
      "getAudioRoute" -> glasses.audioRoute()
      "enableMock" -> { deadline(QUICK_MS, method) { glasses.enableMock(args.optString("imageUri", "")) }; null }
      "disableMock" -> { deadline(QUICK_MS, method) { glasses.disableMock() }; null }
      else -> throw GlassesException("UNKNOWN", "Método desconocido: $method")
    }
  }

  /** Retries a dropped capture (CAPTURE_FAILED, TIMEOUT) up to `retries` times, as Meta recommends. */
  private suspend fun capture(glasses: GlassesController, args: JSONObject, timeout: Long): Map<String, Any> {
    val retries = args.optInt("retries", 1).coerceIn(0, 5)
    val maxSide = args.optInt("maxSide", 1024)
    val quality = (args.optDouble("jpegQuality", 0.7) * 100).toInt().coerceIn(1, 100)
    val base64 = args.optBoolean("includeBase64", false)
    var attempt = 1
    while (true) {
      try {
        val photo = deadline(2 * timeout + OVERHEAD_MS, "capturePhoto") {
          glasses.capturePhoto(maxSide, quality, base64, timeout)
        }
        return photo.toMutableMap().apply {
          put("attempts", attempt)
          if (!base64) remove("base64")
        }
      } catch (e: GlassesException) {
        if (attempt > retries || e.code !in setOf("CAPTURE_FAILED", "TIMEOUT")) throw e
        attempt++
      }
    }
  }

  // region ActivityHost

  override val activity: Activity?
    get() = current.get()

  override suspend fun requestPermission(permission: String): Boolean =
    launchForResult(ActivityResultContracts.RequestPermission(), permission) == true

  override suspend fun <I, O> launchForResult(contract: ActivityResultContract<I, O>, input: I): O? {
    val host = current.get() as? ComponentActivity
      ?: throw GlassesException("NO_ACTIVITY", "No hay una pantalla activa desde la cual pedirlo.")
    return suspendCancellableCoroutine { cont ->
      val key = "nativephp-meta-glasses-${UUID.randomUUID()}"
      var launcher: ActivityResultLauncher<I>? = null
      launcher = host.activityResultRegistry.register(key, contract) { result ->
        launcher?.unregister()
        if (cont.isActive) cont.resume(result)
      }
      cont.invokeOnCancellation { launcher.unregister() }
      launcher.launch(input)
    }
  }

  // endregion

  private fun send(fallback: FragmentActivity, event: String, payload: JSONObject) {
    // Events must be dispatched on the main thread or they are dropped.
    main.post {
      val target = (current.get() as? FragmentActivity) ?: fallback
      NativeActionCoordinator.dispatchEvent(target, event, payload.toString())
    }
  }
}
