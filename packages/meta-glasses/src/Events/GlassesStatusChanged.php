<?php

namespace Franciscodlxdev\MetaGlasses\Events;

use Franciscodlxdev\MetaGlasses\GlassesStatus;
use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/**
 * The glasses changed state, or a call finished. In a screen:
 * `#[On(GlassesStatusChanged::class)] public function glasses(array $status)`.
 */
class GlassesStatusChanged implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public array $status,
    ) {}

    public function status(): GlassesStatus
    {
        return GlassesStatus::fromArray($this->status);
    }
}
