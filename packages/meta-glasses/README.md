# franciscodlxdev/nativephp-meta-glasses

<p align="center"><img src="https://raw.githubusercontent.com/franciscodlx/nativephp-meta-glasses/main/.github/assets/demo.gif" width="260" alt="Demo en el simulador de iOS: lentes simulados, estado LISTO y una foto"></p>

Lentes Ray-Ban Meta en tu app de [NativePHP Mobile](https://nativephp.com/), en iOS y Android, desde PHP, sobre el [Meta Wearables Device Access Toolkit](https://wearables.developer.meta.com/docs/develop/dat): autorizar la app en Meta AI, permiso de cámara, fotos de lo que ve la persona, ruta de audio y lentes simulados para probar sin hardware.

```php
use Franciscodlxdev\MetaGlasses\Facades\MetaGlasses;

MetaGlasses::configure();
MetaGlasses::register();                 // abre Meta AI y vuelve a tu app
MetaGlasses::requestCameraPermission();  // se concede dentro de Meta AI
$id = MetaGlasses::capturePhoto(maxSide: 1024);
// …el resultado llega como evento GlassesCallCompleted con ese $id
```

PHP no puede quedarse esperando a los lentes: cada llamada regresa al instante un **id** y su resultado llega después como evento de NativePHP. `capturePhoto()` abre la sesión y la cámara si no lo están, las deja abiertas para la siguiente foto y se recupera sola si los lentes se desconectan, se pliegan o se pausan.

## Compatibilidad

| Paquete | NativePHP Mobile | PHP | Laravel | iOS | Android |
| ------- | ---------------- | --- | ------- | --- | ------- |
| 0.1.x | 4 (probado con 4.8) | ≥ 8.3 | 11, 12 o 13 (demo con 13) | ≥ 17.2 | ≥ 12 (API 31) |

SDK de Meta: iOS **1.1.0** (fijo, ver [abajo](#por-qué-el-sdk-de-ios-va-fijo-en-110)) y Android 1.1.1. Necesitas la app **Meta AI** con los lentes vinculados.

Probado:

- **iOS**: iPhone 17 Pro con Ray-Ban Meta reales (build release): registro, permiso, fotos (347 ms de promedio con la cámara abierta, p95 544 ms; la primera, unos 14 s), cerrar cámara, desconectar, quitar y volver a autorizar. Simulador de iOS con lentes simulados.
- **Android**: emulador con Android 16 y lentes simulados: foto, 5 fotos, cerrar y reabrir la cámara, desconectar y reconectar, ruta de audio y `NOT_REGISTERED` sin lentes. Aún no se ha probado con lentes reales en Android.

El código nativo es el mismo de [rn-meta-glasses](https://github.com/franciscodlx/rn-meta-glasses), [flutter_meta_glasses](https://github.com/franciscodlx/flutter_meta_glasses), [capacitor-meta-glasses](https://github.com/franciscodlx/capacitor-meta-glasses) y [nativescript-meta-glasses](https://github.com/franciscodlx/nativescript-meta-glasses).

## Instalación

```sh
composer require franciscodlxdev/nativephp-meta-glasses
php artisan native:plugin:register franciscodlxdev/nativephp-meta-glasses
```

En `.env`:

```dotenv
NATIVEPHP_DEEPLINK_SCHEME=miapp     # por aquí regresa Meta AI a tu app
META_GLASSES_APP_ID=0               # 0 = modo desarrollador
META_GLASSES_CLIENT_TOKEN=0
```

El plugin agrega por su cuenta, a partir de su `nativephp.json`:

- **iOS**: el SDK de Meta por Swift Package Manager; el bloque `MWDAT` de `Info.plist` (esquema de vuelta, `MetaAppID`, `ClientToken` y tu `TeamID`); los permisos de Bluetooth y de red local con `NSBonjourServices`; los modos en segundo plano de Bluetooth y los entitlements de Wi-Fi (`HotspotConfiguration`, `wifi-info`). Versión mínima 17.2.
- **Android**: `mwdat-core` y `mwdat-camera` 1.1.1; `BLUETOOTH`, `BLUETOOTH_CONNECT` e `INTERNET`; los `meta-data` `APPLICATION_ID` y `CLIENT_TOKEN`; `minSdk 31`.
- **Hook `meta-glasses:post-compile`**: en Android sube Kotlin a 2.2.20 (NativePHP usa 2.0 y el SDK de Meta viene compilado con 2.2); en iOS fija el SDK en 1.1.0.

### La vuelta de Meta AI

`register()` y `requestCameraPermission()` abren Meta AI, y Meta AI regresa a tu app por el esquema `NATIVEPHP_DEEPLINK_SCHEME`. En iOS el SDK necesita esa URL para terminar, pero NativePHP la entrega al router de Laravel como *deep link*, no al código nativo. Usa el trait **`ForwardsMetaAiCallback`** en la pantalla de `/`:

```php
use Franciscodlxdev\MetaGlasses\Concerns\ForwardsMetaAiCallback;
use Franciscodlxdev\MetaGlasses\Facades\MetaGlasses;
use Native\Mobile\Edge\NativeComponent;

class Home extends NativeComponent
{
    use ForwardsMetaAiCallback;

    public function mount(): void
    {
        if ($this->forwardMetaAiCallback()) {
            return; // arranque en frío desde Meta AI: ya se le pasó al SDK
        }
        MetaGlasses::configure();
    }
}
```

Con la app abierta, el trait toma el *deep link* antes de que NativePHP navegue, así que la pantalla que pidió el registro o el permiso se queda arriba y recibe su resultado. Cualquier otro *deep link* sigue su camino normal. Si tu pantalla ya sobreescribe `dispatchNativeEvent()`, llama ahí a `MetaGlasses::handleCallback($uri)` tú mismo.

En Android el SDK lee la vuelta por su cuenta; el trait no estorba.

### Modo desarrollador y producción

Para desarrollar basta el **modo desarrollador**: Meta AI → Ajustes → tus lentes → Developer Mode. Se activa por cada par de lentes y se apaga solo cuando los lentes actualizan su firmware. Para publicar, registra la app en el [Wearables Developer Center](https://wearables.developer.meta.com/) y pon su App ID y Client Token en `META_GLASSES_APP_ID` y `META_GLASSES_CLIENT_TOKEN`.

## API

Todo por el facade `MetaGlasses`. Los métodos de la tabla regresan el **id** de la llamada (un `string`):

| Método | Qué hace |
| --- | --- |
| `configure()` | Inicia el SDK una vez. En Android pide Bluetooth primero. |
| `register()` / `unregister()` | Abre Meta AI para autorizar (o quitar la autorización de) tu app. |
| `requestCameraPermission()` | Resultado: `['status' => 'granted' \| 'denied']`. |
| `capturePhoto(maxSide: 1024, jpegQuality: 0.7, includeBase64: false, retries: 1, quality: 'medium', frameRate: 15, timeoutMs: 20000)` | JPEG de lo que ve la persona. Abre sesión y cámara si hace falta. |
| `connect(timeoutMs: 20000)` / `startCamera(quality, frameRate, timeoutMs)` | Abrir antes de tiempo (la primera foto tarda menos). Opcional. |
| `startPreview(...)` / `stopPreview()` | Vista en vivo: JPEG pequeños del stream como eventos `GlassesFrameReceived` (ver abajo). |
| `stopCamera()` / `disconnect()` | Cerrar la cámara (ahorra batería y calor en los lentes) / la sesión. También detienen la vista en vivo. |
| `audioRoute()` | Resultado: `output`, `outputName`, `input`, `inputName`, `bluetooth`. |
| `enableMock(?string $imageUri = null)` / `disableMock()` | Lentes simulados, solo en builds debug. |

Y sin id:

| Método | Qué hace |
| --- | --- |
| `status()` | `GlassesStatus` actual (el último que reportó el lado nativo). |
| `supported()` | `false` fuera de una app de NativePHP (pruebas, web). |
| `handleCallback(string $uri)` | Pasa al SDK una vuelta de Meta AI; `null` si la URL no es de Meta AI. |

`quality`: `low`, `medium` o `high`. `frameRate`: 2, 7, 15, 24 o 30. Un argumento inválido lanza `MetaGlassesException` al momento, sin llegar al lado nativo.

### Eventos

| Evento | Cuándo | Parámetros del `#[On]` |
| --- | --- | --- |
| `GlassesCallCompleted` | Una llamada terminó bien | `string $id, string $method, array $result` |
| `GlassesCallFailed` | Una llamada falló | `string $id, string $method, string $code, string $message` |
| `GlassesStatusChanged` | Cambió el registro, los lentes, el permiso, la sesión o la cámara | `array $status` |

```php
use Franciscodlxdev\MetaGlasses\Events\GlassesCallCompleted;
use Franciscodlxdev\MetaGlasses\Events\GlassesCallFailed;
use Franciscodlxdev\MetaGlasses\Events\GlassesStatusChanged;
use Native\Mobile\Attributes\On;

public string $pending = '';
public ?string $photoUri = null;
public array $status = [];

public function look(): void
{
    $this->pending = MetaGlasses::capturePhoto(maxSide: 1024);
}

#[On(GlassesCallCompleted::class)]
public function completed(string $id, string $method, array $result = []): void
{
    if ($id !== $this->pending) {
        return; // los eventos llegan a todas las pantallas que escuchan
    }
    $this->photoUri = (new GlassesCallCompleted($id, $method, $result))->photo()?->uri;
}

#[On(GlassesCallFailed::class)]
public function failed(string $id, string $method, string $code, string $message = ''): void
{
    if ($id === $this->pending) {
        $error = (new GlassesCallFailed($id, $method, $code, $message))->exception();
        // $error->glassesCode, $error->getMessage()
    }
}

#[On(GlassesStatusChanged::class)]
public function glasses(array $status): void
{
    // El evento trae el estado crudo: GlassesStatus calcula `ready`.
    $this->status = (new GlassesStatusChanged($status))->status()->toArray();
}
```

`GlassesPhoto` (de `->photo()`): `uri` (`file://…`), `path`, `width`, `height`, `bytes`, `originalWidth`, `originalHeight`, `latencyMs`, `timestamp`, `attempts` y `base64` si lo pediste.

`GlassesStatus`: `configured`, `registration`, `devices`, `activeDevice`, `session`, `camera`, `cameraPermission`, `updateRequired`, `detail` (qué falta, en una frase para la persona), `mock` y `ready` (registrada, con permiso, lentes listos y nada que actualizar).

### Vista en vivo

```php
MetaGlasses::startPreview(fps: 4);

#[On(GlassesFrameReceived::class)]
public function frame(array $frame): void
{
    $this->frame = (array) (new GlassesFrameReceived($frame))->frame(); // uri, path, width, height, seq…
}
// <native:image src="{{ $frame['uri'] }}" fit="contain" />
```

En NativePHP cada frame es un evento que pasa por PHP y vuelve a pintar la pantalla: 3–5 fps es un buen punto (la demo pide 4 y llegan 4, en iPhone con lentes reales y en el emulador).

Los frames se descartan, nunca se encolan: si tu app no alcanza a pintarlos, recibes menos, no con retraso. Puedes tomar fotos sin detenerla, y si la cámara se reabre (por ejemplo, tras reconectar) sigue sola. Cada frame trae `uri` (archivo temporal; se conservan los últimos 30), `width`, `height`, `bytes`, `seq` y `timestamp` (y `base64` si lo pediste). Con lentes reales en un iPhone 17 Pro, 8 fps pedidos llegan como 6.5–7 fps de 270×480 y ~15–17 KB. Es una vista previa en JPEG, no video: para grabar o mostrar video a 30 fps hace falta decodificar el stream nativo.

Opciones: `fps` (1–15, por defecto 5), `maxSide` (480), `jpegQuality` (0.5), `includeBase64` (false), y las del stream de `capturePhoto` (`quality`, `frameRate`, `timeout`).

### Errores

`GlassesCallFailed` trae el `code`, y `->exception()` lo convierte en `MetaGlassesException` (`glassesCode`):

| Código | Cuándo | Qué hacer |
| --- | --- | --- |
| `NOT_SUPPORTED` | Fuera de una app de NativePHP | Revisa `MetaGlasses::supported()` |
| `NOT_CONFIGURED` | No se llamó `configure()` o falta el bloque `MWDAT` | `configure()` / revisa el `.env` |
| `BLUETOOTH_DENIED` | Android: negaron Dispositivos cercanos | Vuelve a llamar `configure()` |
| `NOT_REGISTERED` / `REGISTRATION_FAILED` | La app no está autorizada en Meta AI | `register()` |
| `PERMISSION_DENIED` | Sin permiso de cámara | `requestCameraPermission()` |
| `NO_DEVICE` | Lentes apagados, plegados, sin enlace o usados por otra app | Muestra `status()->detail` |
| `UPDATE_REQUIRED` | Firmware, app de los lentes o SDK desactualizado | Meta AI → Conexiones de apps |
| `DEVICE_HEALTH` | Lentes calientes o sin batería | Espera y reintenta |
| `SESSION_FAILED` / `CAMERA_FAILED` / `CAPTURE_FAILED` | El SDK no pudo abrir o entregar | Reintenta; `message` trae el detalle del SDK |
| `TIMEOUT` | No hubo respuesta a tiempo | Reintenta |
| `BUSY` | Ya hay una foto o una solicitud de permiso en curso | Espera |
| `NO_ACTIVITY` | Android sin pantalla en primer plano | Llama desde la UI |
| `MOCK_UNAVAILABLE` | `enableMock()` fuera de debug | Solo en debug |

Ninguna llamada se queda esperando para siempre: cada una tiene un límite en el lado nativo y, al vencer, llega `GlassesCallFailed` con `TIMEOUT`.

## Lentes simulados

En builds debug, `enableMock()` empareja unos Ray-Ban Meta virtuales del MockDeviceKit de Meta, ya registrados y con permiso de cámara. La foto es una imagen de muestra (o la tuya: `enableMock('file:///…')`). Funciona en el simulador de iOS y en el emulador de Android. En release falla con `MOCK_UNAVAILABLE`.

NativePHP no tiene variantes debug y release para el código de un plugin, así que en **Android** MockDeviceKit va como `compileOnly` + `debugImplementation` y el plugin comprueba en tiempo de ejecución que la app sea debug y que el kit exista. En **iOS** el código que lo usa se compila solo en debug, pero el framework `MWDATMockDevice` sigue embebido en el build release, como en las otras librerías.

## Cosas que conviene saber

Lo aprendido al probar con lentes reales:

- **Una sola app a la vez.** Solo una app que use el toolkit puede usar los lentes ([documentado por Meta](https://github.com/meta/meta-wearables-dat-ios/tree/main/samples/BirdSpotter)). Si otra está autorizada o abierta, la tuya verá 0 lentes: `requestCameraPermission()` espera hasta 5 s a que aparezcan y, si no, falla con `NO_DEVICE`. Cierra la otra app o quítale la autorización.
- **La cámara usa la red Wi-Fi de los lentes.** Al transmitir, el teléfono se cambia a esa red y pierde la conexión con tu Mac (`native:run`, la consola). Prueba con lentes reales en **release**.
- **En release, NativePHP solo vuelve a extraer tu PHP si cambia la versión.** Sube `NATIVEPHP_APP_VERSION_CODE` en cada build que instales para probar, o el teléfono seguirá corriendo el PHP anterior.
- **La primera foto tarda**: abre sesión, cámara y la red de los lentes. Llama `startCamera()` antes si sabes que vas a necesitar fotos.
- **Cierra la cámara** cuando no la uses (`stopCamera()`): mantenerla abierta gasta batería y calienta los lentes.
- **Quitar la autorización también quita el permiso de cámara**: tras `register()` hay que volver a `requestCameraPermission()`.
- **Si algo no cuadra, mira la consola.** El plugin registra cada error (con el detalle del SDK) y cada cambio de registro, sesión y cámara: en iOS con el subsistema `dev.franciscodlx.meta-glasses` (Console.app, o `xcrun devicectl device process launch --console` con `DEVICECTL_CHILD_OS_ACTIVITY_DT_MODE=YES`), en Android con la etiqueta `MetaGlasses` de Logcat.

### Por qué el SDK de iOS va fijo en 1.1.0

NativePHP declara los paquetes Swift como «hasta la siguiente versión mayor», así que Xcode tomaba DAT **1.2.0**. Con esa versión, unos lentes que funcionaban con 1.1.0 rechazaban la sesión (`datAppOnTheGlassesUpdateRequired`, aquí `UPDATE_REQUIRED`) sin que Meta AI ofreciera ninguna actualización. El hook `meta-glasses:post-compile` fija el paquete exactamente en 1.1.0 y quita de `Package.resolved` otra versión ya resuelta. Se subirá cuando 1.2 se pruebe con lentes reales.

## Licencia

MIT. Los frameworks y artefactos de Meta Wearables DAT tienen su propia licencia ([iOS](https://github.com/meta/meta-wearables-dat-ios/blob/main/LICENSE), [Android](https://github.com/meta/meta-wearables-dat-android/blob/main/LICENSE)); este paquete no los redistribuye.

Proyecto independiente: no está afiliado a Meta ni respaldado por Meta. "Ray-Ban Meta" y "Meta AI" son marcas de sus dueños.
