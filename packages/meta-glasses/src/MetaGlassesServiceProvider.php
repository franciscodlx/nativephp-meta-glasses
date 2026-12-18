<?php

namespace Franciscodlxdev\MetaGlasses;

use Franciscodlxdev\MetaGlasses\Commands\AndroidKotlinVersion;
use Franciscodlxdev\MetaGlasses\Commands\PostCompile;
use Franciscodlxdev\MetaGlasses\Native\GlassesBridge;
use Franciscodlxdev\MetaGlasses\Native\NativePhpBridge;
use Illuminate\Support\ServiceProvider;

class MetaGlassesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singletonIf(GlassesBridge::class, NativePhpBridge::class);
        $this->app->singleton(MetaGlasses::class, fn ($app) => new MetaGlasses(
            $app->make(GlassesBridge::class),
            // Meta AI comes back to the app's deep link scheme (MWDAT > AppLinkURLScheme).
            (string) config('nativephp.deeplink_scheme', ''),
        ));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([AndroidKotlinVersion::class, PostCompile::class]);
        }
    }
}
