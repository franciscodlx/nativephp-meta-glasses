<?php

namespace Franciscodlxdev\MetaGlasses\Tests;

use Franciscodlxdev\MetaGlasses\MetaGlassesServiceProvider;
use Franciscodlxdev\MetaGlasses\Native\GlassesBridge;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected FakeBridge $bridge;

    protected function getPackageProviders($app): array
    {
        return [MetaGlassesServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('nativephp.deeplink_scheme', 'miapp');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->bridge = new FakeBridge;
        $this->app->instance(GlassesBridge::class, $this->bridge);
    }

    /** The last call the facade sent to the native side. */
    protected function lastCall(): array
    {
        return $this->bridge->calls[array_key_last($this->bridge->calls)];
    }
}
