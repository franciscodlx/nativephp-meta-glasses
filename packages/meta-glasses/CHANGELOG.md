# franciscodlxdev/nativephp-meta-glasses

## Sin publicar

- Vista en vivo: `MetaGlasses::startPreview()` / `stopPreview()` y el evento `GlassesFrameReceived` (con `GlassesFrame`). Probada con lentes reales en iPhone y en el emulador de Android (4 fps pedidos, 4 recibidos).
- Android: los argumentos de cada llamada se perdían desde la 0.1.0 (NativePHP entrega el objeto anidado como `JSONObject`, no como `Map`) y corrían los valores por defecto: `fps`, `maxSide`, la calidad, los tiempos límite y la imagen del mock. Corregido.

## 0.1.0

- Primera versión: lentes Ray-Ban Meta en NativePHP Mobile sobre Meta Wearables Device Access Toolkit (iOS 1.1.0 por Swift Package Manager, Android 1.1.1), con los mismos códigos de error que rn-meta-glasses, flutter_meta_glasses, capacitor-meta-glasses y nativescript-meta-glasses.
- Facade `MetaGlasses`: cada llamada regresa un id y su resultado llega como evento (`GlassesCallCompleted` / `GlassesCallFailed`); el estado, como `GlassesStatusChanged`.
- Topes de tiempo y reintentos de foto en el lado nativo; validación de argumentos en PHP.
- `ForwardsMetaAiCallback`: reenvía al SDK la vuelta de Meta AI que NativePHP entrega como deep link; con la app abierta la toma antes de que NativePHP navegue, así la pantalla que pidió el registro o el permiso recibe su resultado.
- Hook `meta-glasses:post-compile`: en Android sube Kotlin a 2.2.20 (el SDK de Meta lo necesita); en iOS fija el SDK exactamente en 1.1.0, porque NativePHP declara los paquetes Swift como «hasta la siguiente mayor» y DAT 1.2.0 hacía que los lentes rechazaran la sesión (`UPDATE_REQUIRED`).
- iOS: cuando los lentes cierran la sesión, el error trae el motivo que anuncia el SDK.
- Lentes simulados en builds debug y logs de diagnóstico.
- Documentación: instalación, la vuelta de Meta AI, API con eventos, errores, lentes simulados y lo aprendido con lentes reales (una app a la vez, Wi-Fi de los lentes, versión del bundle en release, SDK fijo).
