<?php

namespace Franciscodlxdev\MetaGlasses;

/** One frame of the live preview: a small JPEG of what the person sees. */
final class GlassesFrame
{
    public function __construct(
        /** file:// URI of the JPEG; the last 30 frames are kept. */
        public readonly string $uri,
        /** The same file as a path, for an <native:image>. */
        public readonly string $path,
        public readonly int $width,
        public readonly int $height,
        public readonly int $bytes,
        /** Increases with every frame sent (frames are dropped, never queued). */
        public readonly int $seq,
        public readonly int $timestamp,
        /** Only when startPreview(includeBase64: true). */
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
            seq: (int) ($raw['seq'] ?? 0),
            timestamp: (int) ($raw['timestamp'] ?? 0),
            base64: isset($raw['base64']) && $raw['base64'] !== '' ? (string) $raw['base64'] : null,
        );
    }
}
