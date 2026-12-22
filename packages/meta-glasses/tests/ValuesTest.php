<?php

namespace Franciscodlxdev\MetaGlasses\Tests;

use Franciscodlxdev\MetaGlasses\Events\GlassesCallCompleted;
use Franciscodlxdev\MetaGlasses\Events\GlassesCallFailed;
use Franciscodlxdev\MetaGlasses\Events\GlassesStatusChanged;
use Franciscodlxdev\MetaGlasses\GlassesPhoto;
use Franciscodlxdev\MetaGlasses\GlassesStatus;
use Franciscodlxdev\MetaGlasses\Native\NativePhpBridge;
use PHPUnit\Framework\TestCase;

class ValuesTest extends TestCase
{
    private static function rawStatus(array $overrides = []): array
    {
        return [
            'configured' => true, 'registration' => 'registered', 'devices' => 1, 'activeDevice' => true,
            'session' => 'idle', 'camera' => 'stopped', 'cameraPermission' => 'granted',
            'updateRequired' => 'none', 'detail' => 'Lentes: listos.', 'mock' => false, ...$overrides,
        ];
    }

    public function test_ready_needs_every_condition(): void
    {
        $this->assertTrue(GlassesStatus::fromArray(self::rawStatus())->ready);

        foreach ([
            ['configured' => false],
            ['registration' => 'available'],
            ['cameraPermission' => 'denied'],
            ['activeDevice' => false],
            ['updateRequired' => 'firmware'],
        ] as $missing) {
            $this->assertFalse(GlassesStatus::fromArray(self::rawStatus($missing))->ready, json_encode($missing));
        }
    }

    public function test_unknown_states_fall_back_to_the_safe_one(): void
    {
        $status = GlassesStatus::fromArray(self::rawStatus([
            'registration' => 'weird', 'session' => 'weird', 'camera' => 'weird',
            'cameraPermission' => 'weird', 'updateRequired' => 'weird',
        ]));

        $this->assertSame(
            ['unavailable', 'idle', 'stopped', 'unknown', 'none', false],
            [$status->registration, $status->session, $status->camera, $status->cameraPermission, $status->updateRequired, $status->ready],
        );
    }

    public function test_status_event_parses_its_payload(): void
    {
        $event = new GlassesStatusChanged(self::rawStatus(['mock' => true]));

        $this->assertTrue($event->status()->mock);
        $this->assertSame('Lentes: listos.', $event->status()->toArray()['detail']);
    }

    public function test_photo_event_reads_the_photo_and_its_path(): void
    {
        $event = new GlassesCallCompleted('id-1', 'capturePhoto', [
            'uri' => 'file:///var/mobile/Caches/meta%20glasses-1.jpg', 'width' => 768, 'height' => 1024,
            'bytes' => 90_000, 'originalWidth' => 1080, 'originalHeight' => 1440, 'latencyMs' => 480,
            'timestamp' => 1_765_800_000_000, 'attempts' => 2,
        ]);

        $photo = $event->photo();
        $this->assertInstanceOf(GlassesPhoto::class, $photo);
        $this->assertSame('/var/mobile/Caches/meta glasses-1.jpg', $photo->path);
        $this->assertSame([768, 1024, 480, 2, null], [$photo->width, $photo->height, $photo->latencyMs, $photo->attempts, $photo->base64]);

        $this->assertNull((new GlassesCallCompleted('id-2', 'configure', []))->photo());
    }

    public function test_failed_event_turns_into_an_exception(): void
    {
        $exception = (new GlassesCallFailed('id', 'requestCameraPermission', 'NO_DEVICE', 'Despliégalos.'))->exception();

        $this->assertSame('NO_DEVICE', $exception->glassesCode);
        $this->assertSame('Despliégalos.', $exception->getMessage());
        $this->assertSame('TIMEOUT', (new GlassesCallFailed('id', 'x', 'TIMEOUT'))->exception()->getMessage());
    }

    public function test_native_bridge_outside_nativephp(): void
    {
        $bridge = new NativePhpBridge;

        $this->assertFalse($bridge->isAvailable());
        $this->assertNull($bridge->status());
        $this->assertSame('NOT_SUPPORTED', $bridge->call('id', 'configure', [])['code']);
    }

    public function test_a_frame_event_reads_as_a_glasses_frame(): void
    {
        $frame = (new \Franciscodlxdev\MetaGlasses\Events\GlassesFrameReceived([
            'uri' => 'file:///data/cache/meta-glasses-preview-7.jpg',
            'base64' => '',
            'width' => 480,
            'height' => 360,
            'bytes' => 6000,
            'seq' => 7,
            'timestamp' => 1765800000000,
        ]))->frame();

        $this->assertSame('/data/cache/meta-glasses-preview-7.jpg', $frame->path);
        $this->assertSame(7, $frame->seq);
        $this->assertNull($frame->base64);
    }
}
