# franciscodlxdev/nativephp-meta-glasses

Lentes Ray-Ban Meta en NativePHP Mobile (iOS y Android) sobre el [Meta Wearables Device Access Toolkit](https://wearables.developer.meta.com/docs/develop/dat): autorizar la app en Meta AI, permiso de cámara, fotos de lo que ve la persona, ruta de audio y lentes simulados.

```sh
composer require franciscodlxdev/nativephp-meta-glasses
php artisan native:plugin:register franciscodlxdev/nativephp-meta-glasses
```

`.env`: `NATIVEPHP_DEEPLINK_SCHEME=miapp`, `META_GLASSES_APP_ID=0` y `META_GLASSES_CLIENT_TOKEN=0` (modo desarrollador).

```php
use Franciscodlxdev\MetaGlasses\Concerns\ForwardsMetaAiCallback;
use Franciscodlxdev\MetaGlasses\Events\GlassesCallCompleted;
use Franciscodlxdev\MetaGlasses\Facades\MetaGlasses;

class Home extends NativeComponent
{
    use ForwardsMetaAiCallback; // la vuelta de Meta AI llega como deep link

    public function mount(): void
    {
        if ($this->forwardMetaAiCallback()) {
            return;
        }
        MetaGlasses::configure();
    }

    public function look(): void
    {
        MetaGlasses::capturePhoto(maxSide: 1024); // regresa un id; el resultado llega como evento
    }

    #[On(GlassesCallCompleted::class)]
    public function done(string $id, string $method, array $result = []): void
    {
        $photo = (new GlassesCallCompleted($id, $method, $result))->photo();
    }
}
```

Documentación completa en construcción.

Proyecto independiente: no está afiliado a Meta ni respaldado por Meta.
