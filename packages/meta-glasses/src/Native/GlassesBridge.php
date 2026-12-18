<?php

namespace Franciscodlxdev\MetaGlasses\Native;

/**
 * The native side (Swift on iOS, Kotlin on Android). `call()` starts the work
 * and returns at once; the outcome arrives as GlassesCallCompleted or
 * GlassesCallFailed with the same id.
 */
interface GlassesBridge
{
    public function isAvailable(): bool;

    /**
     * Null when the call started, or `['code' => …, 'message' => …]` when it could not.
     *
     * @return array{code: string, message: string}|null
     */
    public function call(string $id, string $method, array $args): ?array;

    /** The last native status, or null before the first one. */
    public function status(): ?array;
}
