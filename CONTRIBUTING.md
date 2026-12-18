# Contribuir

## Preparar el entorno

PHP 8.3+, Composer, Xcode, y Android SDK con JDK 21.

```sh
cd packages/meta-glasses
composer install
composer test
```

El plugin trae su código nativo en `packages/meta-glasses/resources`:

- **iOS** (`resources/ios/Sources`): el controlador Swift compartido con las otras librerías y `MetaGlassesFunctions.swift`, las funciones del puente (`MetaGlasses.Call`, `MetaGlasses.GetStatus`). El SDK de Meta llega por Swift Package Manager (`ios.dependencies.swift_packages` en `nativephp.json`).
- **Android** (`resources/android/src`): el controlador Kotlin compartido y `MetaGlassesFunctions.kt`. NativePHP copia el Kotlin al módulo de la app, sin variantes debug y release: MockDeviceKit va como `compileOnly` + `debugImplementation` y se comprueba en tiempo de ejecución.

El controlador nativo (`GlassesController.swift` / `.kt`) es el mismo de [rn-meta-glasses](https://github.com/franciscodlx/rn-meta-glasses) y las demás librerías de la familia, probado con lentes reales. Si lo cambias aquí, cámbialo también allá.

Cosas de NativePHP que conviene saber:

- **Hook `meta-glasses:post-compile`**:
  - Android: el proyecto de NativePHP usa Kotlin 2.0 y el SDK de Meta viene compilado con 2.2; el hook sube la versión en `gradle/libs.versions.toml`.
  - iOS: NativePHP declara los paquetes Swift como «hasta la siguiente mayor», así que Xcode tomaba DAT 1.2.0 y los lentes rechazaban la sesión (`datAppOnTheGlassesUpdateRequired`). El hook fija el paquete exactamente en 1.1.0 y quita de `Package.resolved` otra versión ya resuelta. Para subir de versión, cambia `IosSdkVersion::VERSION` y prueba con lentes reales.
- **La vuelta de Meta AI** no llega al código nativo del plugin: NativePHP la manda al router de Laravel como deep link. Por eso existe `ForwardsMetaAiCallback`.
- **Llamadas asíncronas**: PHP corre en su propio hilo y no puede esperar a los lentes. Cada llamada regresa al instante y el resultado llega como evento con el id de la llamada.

## Correr la demo

Desde `examples/demo`:

```sh
composer install
cp .env.example .env && php artisan key:generate
php artisan native:install        # una vez
php artisan native:run android    # o ios
```

**Si cambias algo y la app no lo refleja**: NativePHP solo vuelve a extraer el código de la app cuando cambia la versión. Desinstala la app, o sube `NATIVEPHP_APP_VERSION`.

Sin lentes, toca «Usar lentes simulados» (solo debug). Con lentes reales: activa el modo desarrollador en Meta AI (Ajustes → tus lentes → Developer Mode; se apaga tras actualizar el firmware) y deja **una sola** app del toolkit autorizada a la vez.

En iOS, `native:run` no pide perfiles de firma automáticos. Para un iPhone, prepara el proyecto con `native:run ios` y compila con Xcode:

```sh
cd nativephp/ios
xcodebuild -workspace NativePHP.xcworkspace -scheme NativePHP -configuration Release \
  -destination id=<UDID> -derivedDataPath build/dd -allowProvisioningUpdates \
  DEVELOPMENT_TEAM=<TEAM> CODE_SIGN_STYLE=Automatic build
xcrun devicectl device install app --device <UDID> build/dd/Build/Products/Release-iphoneos/NativePHP.app
# Consola con los logs de la librería y de NativePHP:
DEVICECTL_CHILD_OS_ACTIVITY_DT_MODE=YES xcrun devicectl device process launch --console --device <UDID> dev.franciscodlx.metaglasses.phpdemo
```

El iPhone tiene que estar desbloqueado para abrir la app desde la Mac.

Un build Release solo vuelve a extraer el código PHP si cambia la versión: sube `NATIVEPHP_APP_VERSION_CODE` en el `.env` de la demo antes de cada build que pruebes, o el teléfono seguirá corriendo el PHP anterior aunque el Swift sí cambie.

## Antes de enviar

- `composer test` en `packages/meta-glasses`.
- Commits con [Conventional Commits](https://www.conventionalcommits.org/): `feat(meta-glasses): …`, `fix(android): …`.
- Código y comentarios en inglés; documentación en español.
- Un cambio de comportamiento lleva su prueba.
