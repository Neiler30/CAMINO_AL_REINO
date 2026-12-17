# Camino al Reino

Antes de crear o modificar interfaces, iconos, escenarios, personajes o animaciones, leer `docs/GAME_UI_KIT.md` y consultar `admin/design-studio.php`.

Conservar el estilo cartoon animado bíblico y la funcionalidad existente. Usar el catálogo `data/characters.json`, no listas duplicadas. Añadir nuevos componentes y assets relevantes al Game UI Kit; conservar prompts/fuentes, transparencia y optimización móvil. Verificar visualmente móviles de 320–430 px y escritorio, respetar movimiento reducido y no cargar todas las animaciones simultáneamente.

No retirar personajes adquiridos ni progreso real. Los permisos de administrador y desbloqueos se validan en backend. Migraciones deben ser idempotentes y preservar datos.

## Publicaciones

Trabajar en local hasta que el usuario pida desplegar. Para cada publicación autorizada, seguir `docs/RELEASES.md`, actualizar la documentación y preparar una entrada con ilustración, aviso del servidor y secciones afectadas. Las tandas de preguntas tienen revisión editorial independiente. Conservar la 1.0.0 como primer lanzamiento y el historial de envíos. Activar el registro de publicaciones al final del despliegue.
