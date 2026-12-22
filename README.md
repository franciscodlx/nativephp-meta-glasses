# nativephp-meta-glasses

<p align="center">
  <img src=".github/assets/demo.gif" width="280" alt="Demo en el simulador de iOS: lentes simulados, estado LISTO y una foto">
</p>

<p align="center">

[![Packagist](https://img.shields.io/packagist/v/franciscodlxdev/nativephp-meta-glasses?label=packagist&color=f28d1a)](https://packagist.org/packages/franciscodlxdev/nativephp-meta-glasses) [![CI](https://github.com/franciscodlx/nativephp-meta-glasses/actions/workflows/ci.yml/badge.svg)](https://github.com/franciscodlx/nativephp-meta-glasses/actions/workflows/ci.yml) [![Licencia MIT](https://img.shields.io/badge/licencia-MIT-blue.svg)](LICENSE)

</p>

**Lentes Ray-Ban Meta en tu app de NativePHP Mobile, desde PHP: autoriza con Meta AI, pide la cámara y toma fotos de lo que ve la persona, en iOS y Android.**

Envuelve el [Meta Wearables Device Access Toolkit](https://wearables.developer.meta.com/docs/develop/dat) de iOS y Android. Se encarga de lo que el SDK deja de tu lado: abrir y cerrar sesión y cámara en el orden correcto, recuperarse cuando los lentes se desconectan, se pliegan o se pausan, explicar qué falta en una frase que la persona entiende y no dejar ninguna llamada esperando para siempre. Como PHP no puede esperar a los lentes, cada llamada regresa un id y su resultado llega como evento.

## Instalación

```sh
composer require franciscodlxdev/nativephp-meta-glasses
php artisan native:plugin:register franciscodlxdev/nativephp-meta-glasses
```

En `.env`: `NATIVEPHP_DEEPLINK_SCHEME` (por ahí regresa Meta AI), `META_GLASSES_APP_ID=0` y `META_GLASSES_CLIENT_TOKEN=0` (modo desarrollador). El plugin agrega el SDK de Meta, los permisos, el bloque `MWDAT` y los entitlements. Todo está en [`packages/meta-glasses`](packages/meta-glasses).

## Ejemplo mínimo

```php
use Franciscodlxdev\MetaGlasses\Concerns\ForwardsMetaAiCallback;
use Franciscodlxdev\MetaGlasses\Events\GlassesCallCompleted;
use Franciscodlxdev\MetaGlasses\Facades\MetaGlasses;
use Native\Mobile\Attributes\On;
use Native\Mobile\Edge\NativeComponent;

class Home extends NativeComponent
{
    use ForwardsMetaAiCallback; // la vuelta de Meta AI llega como deep link

    public string $pending = '';
    public ?string $photo = null;

    public function mount(): void
    {
        if ($this->forwardMetaAiCallback()) {
            return;
        }
        MetaGlasses::configure();
    }

    public function look(): void
    {
        $this->pending = MetaGlasses::capturePhoto(maxSide: 1024);
    }

    #[On(GlassesCallCompleted::class)]
    public function completed(string $id, string $method, array $result = []): void
    {
        if ($id === $this->pending) {
            $this->photo = (new GlassesCallCompleted($id, $method, $result))->photo()?->uri;
        }
    }
}
```

Sin lentes: `MetaGlasses::enableMock()` empareja unos Ray-Ban Meta simulados en builds debug, en el simulador de iOS o el emulador de Android.

<sub>El GIF: `examples/demo` en el simulador de iOS con lentes simulados. También probado con Ray-Ban Meta reales en un iPhone 17 Pro y en el emulador de Android con lentes simulados.</sub>

## Qué hay aquí

| Carpeta | Qué es |
| --- | --- |
| [`packages/meta-glasses`](packages/meta-glasses) | El plugin: Swift sobre Meta Wearables DAT 1.1.0 y Kotlin sobre DAT 1.1.1 (en `resources/`), API en PHP, eventos y el hook de compilación |
| [`examples/demo`](examples/demo) | App de Laravel + NativePHP Mobile para probar con lentes reales o simulados |

El código nativo es el mismo de [rn-meta-glasses](https://github.com/franciscodlx/rn-meta-glasses), probado ahí con lentes reales. Encima va una capa pequeña de NativePHP: dos funciones del puente (`MetaGlasses.Call` y `MetaGlasses.GetStatus`) y eventos para los resultados.

## Desarrollo

Requiere PHP 8.3+, Composer, Xcode y Android SDK con JDK 21.

```sh
cd packages/meta-glasses
composer install
composer test        # PHPUnit
```

Correr la demo, firmar para un iPhone, probar con lentes reales (build release: al transmitir, los lentes pasan el teléfono a su Wi-Fi) y lo que hace el hook de compilación: [CONTRIBUTING.md](CONTRIBUTING.md). Vulnerabilidades: [SECURITY.md](SECURITY.md).

## La familia

La misma API y los mismos códigos de error en cada plataforma:

| Plataforma | Repositorio |
| ---------- | ----------- |
| React Native (y Expo) | [rn-meta-glasses](https://github.com/franciscodlx/rn-meta-glasses) |
| Flutter | [flutter_meta_glasses](https://github.com/franciscodlx/flutter_meta_glasses) |
| Capacitor / Ionic | [capacitor-meta-glasses](https://github.com/franciscodlx/capacitor-meta-glasses) |
| NativeScript (Angular y Vue) | [nativescript-meta-glasses](https://github.com/franciscodlx/nativescript-meta-glasses) |
| NativePHP Mobile | **este repo** |
| Vue Native (vue-native.dev) | [vue-native-meta-glasses](https://github.com/franciscodlx/vue-native-meta-glasses) |

## Licencia

MIT. El SDK de Meta tiene su propia licencia y no se redistribuye aquí.

Proyecto independiente: no está afiliado a Meta ni respaldado por Meta. "Ray-Ban Meta" y "Meta AI" son marcas de sus dueños.
