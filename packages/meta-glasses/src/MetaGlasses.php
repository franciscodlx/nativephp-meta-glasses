<?php

namespace Franciscodlxdev\MetaGlasses;

use Closure;
use Franciscodlxdev\MetaGlasses\Native\GlassesBridge;
use Illuminate\Support\Str;

/**
 * The Ray-Ban Meta glasses, through the Meta Wearables Device Access Toolkit.
 *
 * NativePHP runs PHP on its own thread and the glasses answer in seconds, so
 * every call starts the work and returns an id at once. The outcome arrives
 * as an event with that id: GlassesCallCompleted or GlassesCallFailed. The
 * status of the glasses arrives as GlassesStatusChanged after every change
 * and after every call.
 *
 * Arguments are checked here, before anything reaches the glasses: a bad one
 * throws MetaGlassesException with the code the rest of the family uses.
 */
class MetaGlasses
{
    public const QUALITIES = ['low', 'medium', 'high'];

    public const FRAME_RATES = [2, 7, 15, 24, 30];

    private Closure $ids;

    public function __construct(
        private readonly GlassesBridge $bridge,
        private readonly ?string $scheme = null,
        ?Closure $ids = null,
    ) {
        $this->ids = $ids ?? fn (): string => (string) Str::uuid();
    }

    /** Whether the app runs inside NativePHP with this plugin compiled in. */
    public function supported(): bool
    {
        return $this->bridge->isAvailable();
    }

    /** The last status the glasses reported, without waiting. */
    public function status(): GlassesStatus
    {
        if (! $this->supported()) {
            return GlassesStatus::unsupported();
        }
        $raw = $this->bridge->status();

        return $raw === null
            ? GlassesStatus::unsupported('Aún no hay estado: llama a MetaGlasses::configure().')
            : GlassesStatus::fromArray($raw);
    }

    /** Sets up the SDK once (Android asks for Bluetooth first). Safe to call again. */
    public function configure(): string
    {
        return $this->start('configure');
    }

    /** Opens Meta AI to authorize this app. */
    public function register(): string
    {
        return $this->start('register');
    }

    public function unregister(): string
    {
        return $this->start('unregister');
    }

    /** Result: `['status' => 'granted'|'denied', 'granted' => bool]`. */
    public function requestCameraPermission(): string
    {
        return $this->start('requestCameraPermission');
    }

    /** Opens the session ahead of time. capturePhoto() does it for you. */
    public function connect(int $timeoutMs = 20_000): string
    {
        return $this->start('connect', ['timeoutMs' => $this->timeout($timeoutMs, 'CAMERA_FAILED')]);
    }

    /** Opens the camera ahead of time (the first photo is faster). capturePhoto() does it for you. */
    public function startCamera(string $quality = 'medium', int $frameRate = 15, int $timeoutMs = 20_000): string
    {
        return $this->start('startCamera', $this->cameraArgs($quality, $frameRate, $timeoutMs));
    }

    /**
     * A JPEG of what the person sees; GlassesCallCompleted::photo() reads it.
     * Opens session and camera when needed and keeps them open for the next one.
     */
    public function capturePhoto(
        int $maxSide = 1024,
        float $jpegQuality = 0.7,
        bool $includeBase64 = false,
        int $retries = 1,
        string $quality = 'medium',
        int $frameRate = 15,
        int $timeoutMs = 20_000,
    ): string {
        if ($maxSide < 64) {
            throw new MetaGlassesException('CAPTURE_FAILED', 'maxSide must be at least 64 px.');
        }
        if (! ($jpegQuality > 0 && $jpegQuality <= 1)) {
            throw new MetaGlassesException('CAPTURE_FAILED', 'jpegQuality must be in (0, 1].');
        }
        if ($retries < 0 || $retries > 5) {
            throw new MetaGlassesException('CAPTURE_FAILED', 'retries must be an integer from 0 to 5.');
        }

        return $this->start('capturePhoto', [
            ...$this->cameraArgs($quality, $frameRate, $timeoutMs),
            'maxSide' => $maxSide,
            'jpegQuality' => $jpegQuality,
            'includeBase64' => $includeBase64,
            'retries' => $retries,
        ]);
    }

    /**
     * Live preview: opens session and camera when needed and sends $fps small JPEG frames per
     * second as GlassesFrameReceived events until stopPreview(), stopCamera() or disconnect().
     * Frames are dropped, never queued. Photos can be taken while it runs.
     */
    public function startPreview(
        float $fps = 5,
        int $maxSide = 480,
        float $jpegQuality = 0.5,
        bool $includeBase64 = false,
        string $quality = 'medium',
        int $frameRate = 15,
        int $timeoutMs = 20_000,
    ): string {
        if (! ($fps >= 1 && $fps <= 15)) {
            throw new MetaGlassesException('CAMERA_FAILED', 'fps must be between 1 and 15.');
        }
        if ($maxSide < 64) {
            throw new MetaGlassesException('CAMERA_FAILED', 'maxSide must be at least 64 px.');
        }
        if (! ($jpegQuality > 0 && $jpegQuality <= 1)) {
            throw new MetaGlassesException('CAMERA_FAILED', 'jpegQuality must be in (0, 1].');
        }

        return $this->start('startPreview', [
            ...$this->cameraArgs($quality, $frameRate, $timeoutMs),
            'fps' => $fps,
            'maxSide' => $maxSide,
            'jpegQuality' => $jpegQuality,
            'includeBase64' => $includeBase64,
        ]);
    }

    /** Stops the frames; the camera stays open (stopCamera() closes it). */
    public function stopPreview(): string
    {
        return $this->start('stopPreview');
    }

    /** Closes the camera (saves battery and heat on the glasses). The session stays. */
    public function stopCamera(): string
    {
        return $this->start('stopCamera');
    }

    public function disconnect(): string
    {
        return $this->start('disconnect');
    }

    /** Result: output, outputName, input, inputName, bluetooth. */
    public function audioRoute(): string
    {
        return $this->start('getAudioRoute');
    }

    /** Debug builds only: simulated Ray-Ban Meta, registered and with camera permission. */
    public function enableMock(?string $imageUri = null): string
    {
        return $this->start('enableMock', ['imageUri' => $imageUri ?? '']);
    }

    public function disableMock(): string
    {
        return $this->start('disableMock');
    }

    /** Whether a URL (or a deep-link URI) is Meta AI coming back after register() or a permission. */
    public static function isMetaAiCallback(string $url): bool
    {
        return (bool) preg_match('/[?&]metaWearablesAction=/', $url);
    }

    /**
     * Hands Meta AI's callback to the SDK (iOS needs it; Android reads it by
     * itself). `$uri` is the deep link as the app received it: a full URL, or
     * the route NativePHP made of it ("/?metaWearablesAction=…"). Returns the
     * call id, or null when it was not Meta AI's callback.
     */
    public function handleCallback(string $uri): ?string
    {
        if (! self::isMetaAiCallback($uri)) {
            return null;
        }
        if (! str_contains($uri, '://')) {
            $scheme = $this->scheme ?: 'app';
            $uri = $scheme.'://'.ltrim($uri, '/');
        }

        return $this->start('handleUrl', ['url' => $uri]);
    }

    private function cameraArgs(string $quality, int $frameRate, int $timeoutMs): array
    {
        if (! in_array($quality, self::QUALITIES, true)) {
            throw new MetaGlassesException('CAMERA_FAILED', "quality must be low, medium or high (got \"{$quality}\").");
        }
        if (! in_array($frameRate, self::FRAME_RATES, true)) {
            throw new MetaGlassesException('CAMERA_FAILED', 'frameRate must be one of '.implode(', ', self::FRAME_RATES)." (got {$frameRate}).");
        }

        return ['quality' => $quality, 'frameRate' => $frameRate, 'timeoutMs' => $this->timeout($timeoutMs, 'CAMERA_FAILED')];
    }

    private function timeout(int $timeoutMs, string $code): int
    {
        if ($timeoutMs <= 0) {
            throw new MetaGlassesException($code, 'timeoutMs must be greater than 0.');
        }

        return $timeoutMs;
    }

    private function start(string $method, array $args = []): string
    {
        if (! $this->supported()) {
            throw new MetaGlassesException(
                'NOT_SUPPORTED',
                'nativephp-meta-glasses only runs inside a NativePHP app on iOS or Android.'
            );
        }
        $id = ($this->ids)();
        $error = $this->bridge->call($id, $method, $args);
        if ($error !== null) {
            throw new MetaGlassesException($error['code'], $error['message']);
        }

        return $id;
    }
}
