import AVFoundation
import Foundation
import UIKit

/// NativePHP bridge over the shared GlassesController (Meta Wearables DAT).
///
/// PHP calls in on its own thread and must not wait for the glasses: `MetaGlasses.Call` answers
/// at once and the outcome reaches PHP as an event (GlassesCallCompleted or GlassesCallFailed,
/// with the id PHP gave the call). Status changes arrive as GlassesStatusChanged.
enum MetaGlassesFunctions {
    class Call: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            guard let id = parameters["id"] as? String, !id.isEmpty,
                  let method = parameters["method"] as? String, !method.isEmpty
            else {
                return BridgeResponse.error(code: "UNKNOWN", message: "MetaGlasses.Call needs an id and a method")
            }
            let args = parameters["args"] as? [String: Any] ?? [:]
            MetaGlassesHub.shared.run(id: id, method: method, args: args)
            return BridgeResponse.success(data: ["started": true])
        }
    }

    /// The last status the controller reported (no waiting; null before the first one).
    class GetStatus: BridgeFunction {
        func execute(parameters: [String: Any]) throws -> [String: Any] {
            BridgeResponse.success(data: ["snapshot": MetaGlassesHub.shared.lastStatus ?? NSNull()])
        }
    }
}

/// Owns the controller for the life of the app and turns its answers into Laravel events.
final class MetaGlassesHub {
    static let shared = MetaGlassesHub()

    static let statusEvent = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesStatusChanged"
    static let completedEvent = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesCallCompleted"
    static let failedEvent = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesCallFailed"
    static let frameEvent = "Franciscodlxdev\\MetaGlasses\\Events\\GlassesFrameReceived"

    private let lock = NSLock()
    private var status: [String: Any]?

    var lastStatus: [String: Any]? {
        lock.lock()
        defer { lock.unlock() }
        return status
    }

    private lazy var controller = GlassesController(
        emit: { [weak self] status in
            self?.remember(status)
            Self.send(Self.statusEvent, ["status": status])
        },
        onFrame: { frame in Self.send(Self.frameEvent, ["frame": frame]) })

    private func remember(_ value: [String: Any]) {
        lock.lock()
        status = value
        lock.unlock()
    }

    func run(id: String, method: String, args: [String: Any]) {
        Task { @MainActor in
            let controller = self.controller
            do {
                let result = try await Self.perform(method, args, controller)
                Self.send(Self.completedEvent, ["id": id, "method": method, "result": result ?? [:]])
            } catch let error as GlassesError {
                Self.send(Self.failedEvent, ["id": id, "method": method, "code": error.code, "message": error.message])
            } catch {
                Self.send(Self.failedEvent, ["id": id, "method": method, "code": "UNKNOWN", "message": "\(error)"])
            }
            // A finished call may not have changed any state the controller publishes (a photo,
            // a permission already granted): send the status anyway so PHP never waits on it.
            let snapshot = await controller.snapshot()
            self.remember(snapshot)
            Self.send(Self.statusEvent, ["status": snapshot])
        }
    }

    // MARK: calls

    /// Last-resort deadlines (seconds), the same as the TypeScript and Dart layers of the family:
    /// a call that never settles would leave PHP waiting forever.
    private enum Deadline {
        static let configure: TimeInterval = 120
        static let meta: TimeInterval = 180
        static let quick: TimeInterval = 15
        static let overhead: TimeInterval = 15
    }

    @MainActor
    private static func perform(_ method: String, _ args: [String: Any], _ controller: GlassesController) async throws -> [String: Any]? {
        let timeout = TimeInterval((args["timeoutMs"] as? NSNumber)?.intValue ?? 20_000) / 1000
        switch method {
        case "configure":
            return try await deadline(Deadline.configure, method) { try await controller.configure() }
        case "getStatus":
            return await controller.snapshot()
        case "register":
            try await deadline(Deadline.meta, method) { try await controller.register() }
            return nil
        case "unregister":
            try await deadline(Deadline.meta, method) { try await controller.unregister() }
            return nil
        case "handleUrl":
            let url = args["url"] as? String ?? ""
            return ["handled": await controller.handleUrl(url)]
        case "requestCameraPermission":
            let status = try await deadline(Deadline.meta, method) { try await controller.requestCameraPermission() }
            return ["status": status, "granted": status == "granted"]
        case "connect":
            try await deadline(timeout + Deadline.overhead, method) { try await controller.connect(timeout: timeout) }
            return nil
        case "startCamera":
            let config = cameraConfig(args)
            try await deadline(2 * timeout + Deadline.overhead, method) { try await controller.startCamera(config, timeout: timeout) }
            return nil
        case "capturePhoto":
            return try await capture(args, timeout, controller)
        case "startPreview":
            let config = PreviewConfig(
                fps: (args["fps"] as? NSNumber)?.doubleValue ?? 5,
                maxSide: CGFloat((args["maxSide"] as? NSNumber)?.doubleValue ?? 480),
                jpegQuality: CGFloat((args["jpegQuality"] as? NSNumber)?.doubleValue ?? 0.5),
                includeBase64: args["includeBase64"] as? Bool ?? false)
            try await deadline(2 * timeout + Deadline.overhead, method) { try await controller.startPreview(config, timeout: timeout) }
            return nil
        case "stopPreview":
            controller.stopPreview()
            return nil
        case "stopCamera":
            controller.stopCamera()
            return nil
        case "disconnect":
            try await deadline(Deadline.quick, method) { await controller.disconnect() }
            return nil
        case "getAudioRoute":
            return audioRoute()
        case "enableMock":
            let image = args["imageUri"] as? String ?? ""
            try await deadline(Deadline.quick, method) { try await controller.enableMock(imageUri: image) }
            return nil
        case "disableMock":
            try await deadline(Deadline.quick, method) { await controller.disableMock() }
            return nil
        default:
            throw GlassesError("UNKNOWN", "Método desconocido: \(method)")
        }
    }

    private static func cameraConfig(_ args: [String: Any]) -> CameraConfig {
        CameraConfig(
            quality: args["quality"] as? String ?? "medium",
            frameRate: UInt((args["frameRate"] as? NSNumber)?.intValue ?? 15))
    }

    /// Retries a dropped capture (CAPTURE_FAILED, TIMEOUT) up to `retries` times, as Meta recommends.
    @MainActor
    private static func capture(_ args: [String: Any], _ timeout: TimeInterval, _ controller: GlassesController) async throws -> [String: Any] {
        let retries = max(0, min(5, (args["retries"] as? NSNumber)?.intValue ?? 1))
        let maxSide = CGFloat((args["maxSide"] as? NSNumber)?.doubleValue ?? 1024)
        let quality = CGFloat((args["jpegQuality"] as? NSNumber)?.doubleValue ?? 0.7)
        let base64 = args["includeBase64"] as? Bool ?? false
        var attempt = 1
        while true {
            do {
                var photo = try await deadline(2 * timeout + Deadline.overhead, "capturePhoto") {
                    try await controller.capturePhoto(maxSide: maxSide, jpegQuality: quality, includeBase64: base64, timeout: timeout)
                }
                photo["attempts"] = attempt
                if !base64 { photo.removeValue(forKey: "base64") }
                return photo
            } catch let error as GlassesError where attempt <= retries && ["CAPTURE_FAILED", "TIMEOUT"].contains(error.code) {
                attempt += 1
            }
        }
    }

    @MainActor
    private static func deadline<T>(_ seconds: TimeInterval, _ label: String, _ body: @escaping @MainActor () async throws -> T) async throws -> T {
        try await withThrowingTaskGroup(of: T?.self) { group in
            group.addTask { @MainActor in try await body() }
            group.addTask {
                try await Task.sleep(nanoseconds: UInt64(seconds * 1_000_000_000))
                return nil
            }
            defer { group.cancelAll() }
            guard let first = try await group.next(), let value = first else {
                throw GlassesError("TIMEOUT", "\(label) no respondió en \(Int(seconds)) s.")
            }
            return value
        }
    }

    private static func audioRoute() -> [String: Any] {
        let route = AVAudioSession.sharedInstance().currentRoute
        let output = route.outputs.first
        let input = route.inputs.first
        let bluetooth: [AVAudioSession.Port] = [.bluetoothHFP, .bluetoothA2DP, .bluetoothLE]
        return [
            "output": output?.portType.rawValue ?? "",
            "outputName": output?.portName ?? "",
            "input": input?.portType.rawValue ?? "",
            "inputName": input?.portName ?? "",
            "bluetooth": output.map { bluetooth.contains($0.portType) } ?? false,
        ]
    }

    private static func send(_ event: String, _ payload: [String: Any?]) {
        DispatchQueue.main.async {
            LaravelBridge.shared.send?(event, payload)
        }
    }
}
