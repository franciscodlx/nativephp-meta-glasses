<?php

namespace Franciscodlxdev\MetaGlasses\Tests;

use Franciscodlxdev\MetaGlasses\Facades\MetaGlasses;
use Franciscodlxdev\MetaGlasses\MetaGlassesException;
use PHPUnit\Framework\Attributes\DataProvider;

class MetaGlassesTest extends TestCase
{
    public function test_each_call_returns_the_id_it_sent(): void
    {
        $id = MetaGlasses::configure();

        $this->assertNotSame('', $id);
        $this->assertSame(['id' => $id, 'method' => 'configure', 'args' => []], $this->lastCall());
        $this->assertNotSame($id, MetaGlasses::configure());
    }

    public static function simpleCalls(): array
    {
        return [
            'register' => ['register', 'register'],
            'unregister' => ['unregister', 'unregister'],
            'permission' => ['requestCameraPermission', 'requestCameraPermission'],
            'stopCamera' => ['stopCamera', 'stopCamera'],
            'disconnect' => ['disconnect', 'disconnect'],
            'audio' => ['audioRoute', 'getAudioRoute'],
            'disableMock' => ['disableMock', 'disableMock'],
        ];
    }

    #[DataProvider('simpleCalls')]
    public function test_simple_calls_map_to_the_native_method(string $facade, string $native): void
    {
        MetaGlasses::{$facade}();

        $this->assertSame($native, $this->lastCall()['method']);
        $this->assertSame([], $this->lastCall()['args']);
    }

    public function test_capture_photo_sends_defaults(): void
    {
        MetaGlasses::capturePhoto();

        $this->assertSame([
            'quality' => 'medium',
            'frameRate' => 15,
            'timeoutMs' => 20_000,
            'maxSide' => 1024,
            'jpegQuality' => 0.7,
            'includeBase64' => false,
            'retries' => 1,
        ], $this->lastCall()['args']);
    }

    public function test_capture_photo_sends_its_options(): void
    {
        MetaGlasses::capturePhoto(maxSide: 512, jpegQuality: 0.5, includeBase64: true, retries: 0, quality: 'high', frameRate: 30, timeoutMs: 9000);

        $this->assertSame('capturePhoto', $this->lastCall()['method']);
        $this->assertSame([
            'quality' => 'high',
            'frameRate' => 30,
            'timeoutMs' => 9000,
            'maxSide' => 512,
            'jpegQuality' => 0.5,
            'includeBase64' => true,
            'retries' => 0,
        ], $this->lastCall()['args']);
    }

    public function test_connect_start_camera_and_mock_send_their_arguments(): void
    {
        MetaGlasses::connect(5000);
        $this->assertSame(['timeoutMs' => 5000], $this->lastCall()['args']);

        MetaGlasses::startCamera('low', 7, 8000);
        $this->assertSame(['quality' => 'low', 'frameRate' => 7, 'timeoutMs' => 8000], $this->lastCall()['args']);

        MetaGlasses::enableMock();
        $this->assertSame(['imageUri' => ''], $this->lastCall()['args']);

        MetaGlasses::enableMock('file:///tmp/x.jpg');
        $this->assertSame(['imageUri' => 'file:///tmp/x.jpg'], $this->lastCall()['args']);
    }

    public static function invalidArguments(): array
    {
        return [
            'small maxSide' => [fn () => MetaGlasses::capturePhoto(maxSide: 32), 'CAPTURE_FAILED'],
            'quality 0' => [fn () => MetaGlasses::capturePhoto(jpegQuality: 0), 'CAPTURE_FAILED'],
            'quality > 1' => [fn () => MetaGlasses::capturePhoto(jpegQuality: 1.5), 'CAPTURE_FAILED'],
            'retries' => [fn () => MetaGlasses::capturePhoto(retries: 6), 'CAPTURE_FAILED'],
            'video quality' => [fn () => MetaGlasses::startCamera('ultra'), 'CAMERA_FAILED'],
            'frame rate' => [fn () => MetaGlasses::startCamera('medium', 60), 'CAMERA_FAILED'],
            'timeout' => [fn () => MetaGlasses::connect(0), 'CAMERA_FAILED'],
        ];
    }

    #[DataProvider('invalidArguments')]
    public function test_invalid_arguments_never_reach_the_glasses(callable $call, string $code): void
    {
        try {
            $call();
            $this->fail('Expected MetaGlassesException');
        } catch (MetaGlassesException $e) {
            $this->assertSame($code, $e->glassesCode);
        }
        $this->assertSame([], $this->bridge->calls);
    }

    public function test_a_call_the_native_side_refuses_throws_its_code(): void
    {
        $this->bridge->reject = ['code' => 'BUSY', 'message' => 'Ya hay una foto en curso.'];

        $this->expectException(MetaGlassesException::class);
        $this->expectExceptionMessage('Ya hay una foto en curso.');

        MetaGlasses::capturePhoto();
    }

    public function test_an_unknown_native_code_becomes_unknown(): void
    {
        $this->bridge->reject = ['code' => 'WHATEVER', 'message' => 'raro'];

        try {
            MetaGlasses::configure();
        } catch (MetaGlassesException $e) {
            $this->assertSame('UNKNOWN', $e->glassesCode);
        }
    }

    public function test_outside_nativephp_calls_throw_not_supported_and_status_says_why(): void
    {
        $this->bridge->available = false;

        $this->assertFalse(MetaGlasses::supported());
        $this->assertFalse(MetaGlasses::status()->ready);
        $this->assertSame('unavailable', MetaGlasses::status()->registration);

        try {
            MetaGlasses::configure();
            $this->fail('Expected MetaGlassesException');
        } catch (MetaGlassesException $e) {
            $this->assertSame('NOT_SUPPORTED', $e->glassesCode);
        }
        $this->assertSame([], $this->bridge->calls);
    }

    public function test_status_reads_the_last_native_snapshot(): void
    {
        $this->assertStringContainsString('configure', MetaGlasses::status()->detail);

        $this->bridge->status = [
            'configured' => true, 'registration' => 'registered', 'devices' => 1, 'activeDevice' => true,
            'session' => 'started', 'camera' => 'streaming', 'cameraPermission' => 'granted',
            'updateRequired' => 'none', 'detail' => 'Lentes: listos.', 'mock' => false,
        ];

        $status = MetaGlasses::status();
        $this->assertTrue($status->ready);
        $this->assertSame('streaming', $status->camera);
    }

    public static function callbacks(): array
    {
        return [
            'route at /' => ['/?metaWearablesAction=register&x=1', 'miapp://?metaWearablesAction=register&x=1'],
            'route with host' => ['/wearables?metaWearablesAction=permission', 'miapp://wearables?metaWearablesAction=permission'],
            'full url' => ['other://cb?a=1&metaWearablesAction=x', 'other://cb?a=1&metaWearablesAction=x'],
        ];
    }

    #[DataProvider('callbacks')]
    public function test_meta_ai_callbacks_reach_the_sdk_as_urls(string $uri, string $url): void
    {
        $this->assertNotNull(MetaGlasses::handleCallback($uri));
        $this->assertSame(['id' => $this->lastCall()['id'], 'method' => 'handleUrl', 'args' => ['url' => $url]], $this->lastCall());
    }

    public function test_other_deep_links_are_left_alone(): void
    {
        $this->assertNull(MetaGlasses::handleCallback('/profile?tab=1'));
        $this->assertSame([], $this->bridge->calls);
    }

    public function test_start_preview_sends_defaults_and_options(): void
    {
        MetaGlasses::startPreview();

        $this->assertSame('startPreview', $this->lastCall()['method']);
        $this->assertSame([
            'quality' => 'medium',
            'frameRate' => 15,
            'timeoutMs' => 20_000,
            'fps' => 5.0,
            'maxSide' => 480,
            'jpegQuality' => 0.5,
            'includeBase64' => false,
        ], $this->lastCall()['args']);

        MetaGlasses::startPreview(fps: 8, maxSide: 320, includeBase64: true);
        $this->assertSame(8.0, $this->lastCall()['args']['fps']);
        $this->assertSame(320, $this->lastCall()['args']['maxSide']);
        $this->assertTrue($this->lastCall()['args']['includeBase64']);

        MetaGlasses::stopPreview();
        $this->assertSame('stopPreview', $this->lastCall()['method']);
    }

    public function test_start_preview_rejects_out_of_range_options(): void
    {
        $this->expectException(\Franciscodlxdev\MetaGlasses\MetaGlassesException::class);
        MetaGlasses::startPreview(fps: 30);
    }
}
