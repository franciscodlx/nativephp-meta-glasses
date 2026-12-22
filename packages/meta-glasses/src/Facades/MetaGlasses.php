<?php

namespace Franciscodlxdev\MetaGlasses\Facades;

use Franciscodlxdev\MetaGlasses\GlassesStatus;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool supported()
 * @method static GlassesStatus status()
 * @method static string configure()
 * @method static string register()
 * @method static string unregister()
 * @method static string requestCameraPermission()
 * @method static string connect(int $timeoutMs = 20000)
 * @method static string startCamera(string $quality = 'medium', int $frameRate = 15, int $timeoutMs = 20000)
 * @method static string capturePhoto(int $maxSide = 1024, float $jpegQuality = 0.7, bool $includeBase64 = false, int $retries = 1, string $quality = 'medium', int $frameRate = 15, int $timeoutMs = 20000)
 * @method static string startPreview(float $fps = 5, int $maxSide = 480, float $jpegQuality = 0.5, bool $includeBase64 = false, string $quality = 'medium', int $frameRate = 15, int $timeoutMs = 20000)
 * @method static string stopPreview()
 * @method static string stopCamera()
 * @method static string disconnect()
 * @method static string audioRoute()
 * @method static string enableMock(?string $imageUri = null)
 * @method static string disableMock()
 * @method static string|null handleCallback(string $uri)
 *
 * @see \Franciscodlxdev\MetaGlasses\MetaGlasses
 */
class MetaGlasses extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Franciscodlxdev\MetaGlasses\MetaGlasses::class;
    }
}
