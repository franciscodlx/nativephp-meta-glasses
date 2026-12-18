# Seguridad

## Reportar una vulnerabilidad

No abras un issue público. Usa "Report a vulnerability" en la pestaña Security del repositorio (GitHub Security Advisories). Incluye versión del paquete, plataforma y pasos para reproducir.

Respuesta inicial: 7 días. Se publica la corrección y después el aviso.

## Versiones con soporte

Solo la última versión menor recibe correcciones de seguridad.

## Qué garantiza la librería

- La app solo ve la cámara de los lentes después de que la persona la autoriza en Meta AI; la librería no lo puede saltar.
- Las fotos se guardan en el directorio temporal de la app y nunca salen del teléfono por cuenta de la librería.
- Los lentes simulados (MockDeviceKit) solo existen en builds Debug: en Release `enableMock()` falla con `MOCK_UNAVAILABLE`.
- La vuelta de Meta AI llega como un deep link que cualquiera puede abrir. `ForwardsMetaAiCallback` solo pasa al SDK los que traen `metaWearablesAction`, y es el SDK quien decide si son válidos.

## Qué queda de tu lado

- El `MetaAppID` y el `ClientToken` del Wearables Developer Center identifican tu app ante Meta: no los subas a un repositorio público.
- Si mandas las fotos a un servidor, hazlo por HTTPS y pide consentimiento: capturan a personas que no usan tu app.
- Borra las fotos temporales cuando ya no las necesites.
