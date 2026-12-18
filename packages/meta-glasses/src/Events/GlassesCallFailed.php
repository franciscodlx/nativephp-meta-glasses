<?php

namespace Franciscodlxdev\MetaGlasses\Events;

use Franciscodlxdev\MetaGlasses\MetaGlassesException;
use Illuminate\Foundation\Events\Dispatchable;
use Native\Mobile\Events\Contracts\DispatchableFromNative;

/**
 * A call started with the MetaGlasses facade failed. `$code` is one of
 * MetaGlassesException::CODES; show the status `detail` to say what is missing.
 */
class GlassesCallFailed implements DispatchableFromNative
{
    use Dispatchable;

    public function __construct(
        public string $id,
        public string $method,
        public string $code,
        public string $message = '',
    ) {}

    public function exception(): MetaGlassesException
    {
        return new MetaGlassesException($this->code, $this->message !== '' ? $this->message : $this->code);
    }
}
