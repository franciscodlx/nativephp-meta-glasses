<?php

namespace Franciscodlxdev\MetaGlasses\Events;

use Franciscodlxdev\MetaGlasses\GlassesPhoto;
use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/**
 * A call started with the MetaGlasses facade finished. `$id` is the one the
 * facade returned; `$method` is configure, capturePhoto, requestCameraPermission…
 */
class GlassesCallCompleted implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public string $id,
        public string $method,
        public array $result = [],
    ) {}

    /** For capturePhoto; null for the other methods. */
    public function photo(): ?GlassesPhoto
    {
        return $this->method === 'capturePhoto' ? GlassesPhoto::fromArray($this->result) : null;
    }
}
