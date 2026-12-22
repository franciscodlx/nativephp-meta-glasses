# Changelog

El paquete lleva su historial en `packages/meta-glasses/CHANGELOG.md`; este archivo resume las versiones. El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y las versiones, [SemVer](https://semver.org/lang/es/).

## Sin publicar

### Agregado

- Vista en vivo: JPEG pequeños del stream de la cámara de los lentes (iOS y Android), probada con lentes reales en iPhone.

### Corregido

- Android: los argumentos de cada llamada se perdían y corrían los valores por defecto.

## [0.1.0] - Sin publicar

Primera versión de `franciscodlxdev/nativephp-meta-glasses`.

### Agregado

- Plugin de NativePHP Mobile sobre Meta Wearables DAT (iOS 1.1.0 por Swift Package Manager, Android 1.1.1): registro con Meta AI, permiso de cámara, sesión, cámara y fotos JPEG con tamaño, calidad y base64 opcional.
- Los mismos códigos de error que rn-meta-glasses, flutter_meta_glasses, capacitor-meta-glasses y nativescript-meta-glasses.
- Facade `MetaGlasses` asíncrono: cada llamada regresa un id; el resultado llega como `GlassesCallCompleted` o `GlassesCallFailed`, y el estado como `GlassesStatusChanged`.
- `ForwardsMetaAiCallback`: pasa al SDK la vuelta de Meta AI, que NativePHP entrega como deep link, sin abrir una segunda copia de la pantalla.
- Hook `meta-glasses:post-compile`: Kotlin 2.2.20 en Android y SDK de iOS fijo en 1.1.0.
- Lentes simulados en builds debug, logs de diagnóstico y app de ejemplo (`examples/demo`).
- CI: pruebas de PHP, arranque de la demo con validación del plugin; espejo de solo lectura para Packagist.

### Probado

- iPhone 17 Pro con Ray-Ban Meta reales (release): 5 fotos en 347 ms de promedio (p95 544 ms), desconectar, quitar y volver a autorizar.
- Simulador de iOS con lentes simulados.
- Emulador de Android 16 con lentes simulados: foto, 5 fotos, cerrar y reabrir, desconectar y reconectar.
