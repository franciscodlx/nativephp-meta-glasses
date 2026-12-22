<?php

namespace App\Native;

use Franciscodlxdev\MetaGlasses\Concerns\ForwardsMetaAiCallback;
use Franciscodlxdev\MetaGlasses\Events\GlassesCallCompleted;
use Franciscodlxdev\MetaGlasses\Events\GlassesCallFailed;
use Franciscodlxdev\MetaGlasses\Events\GlassesFrameReceived;
use Franciscodlxdev\MetaGlasses\Events\GlassesStatusChanged;
use Franciscodlxdev\MetaGlasses\Facades\MetaGlasses;
use Franciscodlxdev\MetaGlasses\MetaGlassesException;
use Illuminate\View\View;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\NativeComponent;

/**
 * The same screen as the demos of the other libraries: authorize, use, close,
 * and simulated glasses. Every call answers through an event with its id.
 */
class GlassesDemo extends NativeComponent
{
    use ForwardsMetaAiCallback;

    public array $status = [];

    /** The label of the call in progress, or '' when idle. */
    public string $busy = '';

    public string $pendingId = '';

    /** Photos left in the "5 fotos" run, and their latencies. */
    public int $benchmarkLeft = 0;

    public array $latencies = [];

    public ?array $photo = null;

    /** Live preview: whether it runs, the last frame and when the last frames arrived. */
    public bool $previewing = false;

    public ?array $frame = null;

    /** @var list<int> */
    public array $frameTimes = [];

    /** @var list<array{text: string, ok: bool}> */
    public array $log = [];

    private const LABELS = [
        'configure' => 'Configurar',
        'register' => 'Registro',
        'unregister' => 'Quitar autorización',
        'requestCameraPermission' => 'Permiso',
        'capturePhoto' => 'Tomar foto',
        'getAudioRoute' => 'Ruta de audio',
        'startPreview' => 'Vista en vivo',
        'stopPreview' => 'Vista en vivo',
        'stopCamera' => 'Cerrar cámara',
        'disconnect' => 'Desconectar',
        'enableMock' => 'Lentes simulados',
        'disableMock' => 'Lentes simulados',
    ];

    public function mount(): void
    {
        if ($this->forwardMetaAiCallback()) {
            return;
        }
        $this->status = MetaGlasses::status()->toArray();
        if (MetaGlasses::supported()) {
            $this->start('configure', fn () => MetaGlasses::configure());
        }
    }

    public function register(): void
    {
        $this->start('register', fn () => MetaGlasses::register());
    }

    public function permission(): void
    {
        $this->start('requestCameraPermission', fn () => MetaGlasses::requestCameraPermission());
    }

    public function takePhoto(): void
    {
        $this->start('capturePhoto', fn () => MetaGlasses::capturePhoto(maxSide: 1024));
    }

    public function benchmark(): void
    {
        $this->benchmarkLeft = 5;
        $this->latencies = [];
        $this->start('capturePhoto', fn () => MetaGlasses::capturePhoto(maxSide: 512), '5 fotos');
    }

    public function audio(): void
    {
        $this->start('getAudioRoute', fn () => MetaGlasses::audioRoute());
    }

    public function togglePreview(): void
    {
        $this->previewing
            ? $this->start('stopPreview', fn () => MetaGlasses::stopPreview())
            : $this->start('startPreview', fn () => MetaGlasses::startPreview(fps: 4));
    }

    #[On(GlassesFrameReceived::class)]
    public function frameReceived(array $frame): void
    {
        $now = (int) (microtime(true) * 1000);
        $this->frameTimes = array_values(array_filter([...$this->frameTimes, $now], fn (int $t) => $now - $t < 2000));
        $this->frame = (array) (new GlassesFrameReceived($frame))->frame();
    }

    public function stopCamera(): void
    {
        $this->start('stopCamera', fn () => MetaGlasses::stopCamera());
    }

    public function disconnect(): void
    {
        $this->start('disconnect', fn () => MetaGlasses::disconnect());
    }

    public function unregister(): void
    {
        $this->start('unregister', fn () => MetaGlasses::unregister());
    }

    public function toggleMock(): void
    {
        ($this->status['mock'] ?? false)
            ? $this->start('disableMock', fn () => MetaGlasses::disableMock())
            : $this->start('enableMock', fn () => MetaGlasses::enableMock());
    }

    #[On(GlassesStatusChanged::class)]
    public function statusChanged(array $status): void
    {
        // The event carries the raw native status: GlassesStatus adds `ready`.
        $this->status = (new GlassesStatusChanged($status))->status()->toArray();
    }

    #[On(GlassesCallCompleted::class)]
    public function completed(string $id, string $method, array $result = []): void
    {
        if ($id !== $this->pendingId) {
            return;
        }
        $event = new GlassesCallCompleted($id, $method, $result);

        if ($method === 'capturePhoto' && $this->benchmarkLeft > 0) {
            $this->photo = (array) $event->photo();
            $this->latencies[] = $event->photo()->latencyMs;
            if (--$this->benchmarkLeft > 0) {
                $this->pendingId = MetaGlasses::capturePhoto(maxSide: 512);

                return;
            }
            $this->finish('5 fotos: '.$this->benchmarkSummary());

            return;
        }

        // stopCamera and disconnect end the preview natively too.
        $this->previewing = match ($method) {
            'startPreview' => true,
            'stopPreview', 'stopCamera', 'disconnect' => false,
            default => $this->previewing,
        };

        $label = self::LABELS[$method] ?? $method;
        $this->finish(match ($method) {
            'startPreview' => "{$label}: 4 fps pedidos",
            'stopPreview' => "{$label}: detenida",
            'capturePhoto' => $this->describePhoto($event),
            'requestCameraPermission' => "{$label}: ".($result['status'] ?? '?'),
            'getAudioRoute' => "{$label}: ".($result['output'] ?? '').' ('.(($result['outputName'] ?? '') ?: '—').') · bluetooth: '.(($result['bluetooth'] ?? false) ? 'true' : 'false'),
            default => "{$label}: OK",
        });
    }

    #[On(GlassesCallFailed::class)]
    public function failed(string $id, string $method, string $code, string $message = ''): void
    {
        if ($id !== $this->pendingId) {
            return;
        }
        $this->benchmarkLeft = 0;
        $label = $this->busy !== '' ? $this->busy : (self::LABELS[$method] ?? $method);
        $this->finish("{$label} → ERROR {$code}: {$message}", false);
    }

    public function render(): View
    {
        return view('native.glasses-demo', [
            'supported' => MetaGlasses::supported(),
            'rows' => [
                ['Registro', $this->status['registration'] ?? '—'],
                ['Lentes', ($this->status['devices'] ?? 0).' vinculados · '.(($this->status['activeDevice'] ?? false) ? 'listos' : 'no listos')],
                ['Permiso cámara', $this->status['cameraPermission'] ?? '—'],
                ['Sesión', $this->status['session'] ?? '—'],
                ['Cámara', $this->status['camera'] ?? '—'],
                ['Actualización', $this->status['updateRequired'] ?? '—'],
            ],
        ]);
    }

    private function start(string $method, callable $call, ?string $label = null): void
    {
        if ($this->busy !== '') {
            return;
        }
        $this->busy = $label ?? self::LABELS[$method] ?? $method;
        try {
            $this->pendingId = $call();
        } catch (MetaGlassesException $e) {
            $this->finish("{$this->busy} → ERROR {$e->glassesCode}: {$e->getMessage()}", false);
        }
    }

    private function finish(string $text, bool $ok = true): void
    {
        $this->busy = '';
        $this->pendingId = '';
        array_unshift($this->log, ['text' => now()->format('H:i:s').' '.$text, 'ok' => $ok]);
        $this->log = array_slice($this->log, 0, 30);
    }

    private function describePhoto(GlassesCallCompleted $event): string
    {
        $photo = $event->photo();
        $this->photo = (array) $photo;

        return sprintf('Tomar foto: %d×%d, %d KB, %d ms (intento %d)', $photo->width, $photo->height, intdiv($photo->bytes, 1024), $photo->latencyMs, $photo->attempts);
    }

    private function benchmarkSummary(): string
    {
        $sorted = $this->latencies;
        sort($sorted);
        $avg = (int) round(array_sum($sorted) / max(1, count($sorted)));
        $p95 = $sorted[(int) max(0, ceil(0.95 * count($sorted)) - 1)] ?? 0;

        return "prom {$avg} ms · p95 {$p95} ms · [".implode(', ', $this->latencies).']';
    }
}
