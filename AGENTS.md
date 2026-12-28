# Camino al Reino

Antes de crear o modificar interfaces, iconos, escenarios, personajes o animaciones, leer `docs/GAME_UI_KIT.md` y consultar `admin/design-studio.php`.

Conservar el estilo cartoon animado bíblico y la funcionalidad existente. Usar el catálogo `data/characters.json`, no listas duplicadas. Añadir nuevos componentes y assets relevantes al Game UI Kit; conservar prompts/fuentes, transparencia y optimización móvil. Verificar visualmente móviles de 320–430 px y escritorio, respetar movimiento reducido y no cargar todas las animaciones simultáneamente.

No retirar personajes adquiridos ni progreso real. Los permisos de administrador y desbloqueos se validan en backend. Migraciones deben ser idempotentes y preservar datos.

## Publicaciones

Trabajar en local hasta que el usuario pida desplegar. Seguir `docs/RELEASES.md` y documentar todos los cambios.

Para las subidas autorizadas a InfinityFree, preferir FTPS directo con `tools/production.ps1`. Comparar primero la lista explícita de archivos sin `-Publish`. Consultar el procedimiento de respaldo y verificación en `docs/RELEASES.md`. Mantener las credenciales fuera del repositorio.

- Para ajustes menores, correcciones visuales y mantenimiento interno, registrar el cambio únicamente en la documentación. No crear una entrada en `data/releases.json`, ilustración, modal ni notificación.
- Reservar los avisos para novedades importantes para los jugadores, como un libro completado, una ampliación significativa de la campaña o una mecánica nueva. Agruparlas en una entrada con ilustración y secciones afectadas. Activar el registro al final del despliegue autorizado.

Las tandas de preguntas tienen revisión editorial independiente. Conservar la 1.0.0 como primer lanzamiento y el historial de envíos.
