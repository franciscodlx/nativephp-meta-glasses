<?php

namespace Franciscodlxdev\MetaGlasses\Events;

use Franciscodlxdev\MetaGlasses\GlassesFrame;
use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/**
 * One live preview frame, while MetaGlasses::startPreview() runs. In a screen:
 * `#[On(GlassesFrameReceived::class)] public function frame(array $frame)`.
 */
class GlassesFrameReceived implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public array $frame,
    ) {}

    public function frame(): GlassesFrame
    {
        return GlassesFrame::fromArray($this->frame);
    }
}
