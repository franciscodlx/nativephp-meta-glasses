<?php

namespace Franciscodlxdev\MetaGlasses;

/** A JPEG of what the person sees, saved in the app's cache. */
final class GlassesPhoto
{
    public function __construct(
        /** file:// URI of the JPEG. */
        public readonly string $uri,
        /** The same file as a path, for Storage, an <native:image> or an upload. */
        public readonly string $path,
        public readonly int $width,
        public readonly int $height,
        public readonly int $bytes,
        public readonly int $originalWidth,
        public readonly int $originalHeight,
        /** Measured natively; includes opening the camera. */
        public readonly int $latencyMs,
        public readonly int $timestamp,
        public readonly int $attempts,
        /** Only when capturePhoto(includeBase64: true). */
        public readonly ?string $base64 = null,
    ) {}

    public static function fromArray(array $raw): self
    {
        $uri = (string) ($raw['uri'] ?? '');

        return new self(
            uri: $uri,
            path: str_starts_with($uri, 'file://') ? rawurldecode(substr($uri, 7)) : $uri,
            width: (int) ($raw['width'] ?? 0),
            height: (int) ($raw['height'] ?? 0),
            bytes: (int) ($raw['bytes'] ?? 0),
            originalWidth: (int) ($raw['originalWidth'] ?? 0),
            originalHeight: (int) ($raw['originalHeight'] ?? 0),
            latencyMs: (int) ($raw['latencyMs'] ?? 0),
            timestamp: (int) ($raw['timestamp'] ?? 0),
            attempts: (int) ($raw['attempts'] ?? 1),
            base64: isset($raw['base64']) && $raw['base64'] !== '' ? (string) $raw['base64'] : null,
        );
    }
}
