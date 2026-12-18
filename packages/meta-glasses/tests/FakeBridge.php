<?php

namespace Franciscodlxdev\MetaGlasses\Tests;

use Franciscodlxdev\MetaGlasses\Native\GlassesBridge;

final class FakeBridge implements GlassesBridge
{
    public bool $available = true;

    /** @var list<array{id: string, method: string, args: array}> */
    public array $calls = [];

    /** @var array{code: string, message: string}|null */
    public ?array $reject = null;

    public ?array $status = null;

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function call(string $id, string $method, array $args): ?array
    {
        $this->calls[] = ['id' => $id, 'method' => $method, 'args' => $args];

        return $this->reject;
    }

    public function status(): ?array
    {
        return $this->status;
    }
}
