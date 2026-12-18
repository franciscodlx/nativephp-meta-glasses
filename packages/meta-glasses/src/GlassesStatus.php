<?php

namespace Franciscodlxdev\MetaGlasses;

/**
 * Everything the app needs to know before using the glasses. `ready` means
 * registered + camera permission + glasses ready + nothing to update.
 */
final class GlassesStatus
{
    private const REGISTRATION = ['unavailable', 'available', 'registering', 'registered', 'unregistering'];

    private const SESSION = ['idle', 'starting', 'started', 'paused', 'stopping', 'stopped'];

    private const CAMERA = ['stopped', 'waitingForDevice', 'starting', 'streaming', 'paused', 'stopping'];

    private const PERMISSION = ['granted', 'denied', 'unknown'];

    private const UPDATE = ['none', 'firmware', 'glassesApp', 'sdk'];

    public function __construct(
        public readonly bool $configured,
        public readonly string $registration,
        public readonly int $devices,
        public readonly bool $activeDevice,
        public readonly string $session,
        public readonly string $camera,
        public readonly string $cameraPermission,
        public readonly string $updateRequired,
        public readonly string $detail,
        public readonly bool $mock,
        public readonly bool $ready,
    ) {}

    /** From the native snapshot; unknown values fall back to the safe one. */
    public static function fromArray(array $raw): self
    {
        $configured = (bool) ($raw['configured'] ?? false);
        $registration = self::pick($raw['registration'] ?? null, self::REGISTRATION, 'unavailable');
        $permission = self::pick($raw['cameraPermission'] ?? null, self::PERMISSION, 'unknown');
        $update = self::pick($raw['updateRequired'] ?? null, self::UPDATE, 'none');
        $activeDevice = (bool) ($raw['activeDevice'] ?? false);

        return new self(
            configured: $configured,
            registration: $registration,
            devices: (int) ($raw['devices'] ?? 0),
            activeDevice: $activeDevice,
            session: self::pick($raw['session'] ?? null, self::SESSION, 'idle'),
            camera: self::pick($raw['camera'] ?? null, self::CAMERA, 'stopped'),
            cameraPermission: $permission,
            updateRequired: $update,
            detail: (string) ($raw['detail'] ?? ''),
            mock: (bool) ($raw['mock'] ?? false),
            ready: $configured && $registration === 'registered' && $permission === 'granted'
                && $activeDevice && $update === 'none',
        );
    }

    /** Outside a NativePHP app (tests, the web) or before the first native report. */
    public static function unsupported(string $detail = 'Esta app no tiene la integración nativa con los lentes Meta.'): self
    {
        return self::fromArray(['detail' => $detail]);
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    private static function pick(mixed $value, array $allowed, string $fallback): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $fallback;
    }
}
