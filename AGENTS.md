# Camino al Reino

Antes de crear o modificar interfaces, iconos, escenarios, personajes o animaciones, leer `docs/GAME_UI_KIT.md` y consultar `admin/design-studio.php`.

Conservar el estilo cartoon animado bíblico y la funcionalidad existente. Usar el catálogo `data/characters.json`, no listas duplicadas. Añadir nuevos componentes y assets relevantes al Game UI Kit; conservar prompts/fuentes, transparencia y optimización móvil. Verificar visualmente móviles de 320–430 px y escritorio, respetar movimiento reducido y no cargar todas las animaciones simultáneamente.

No retirar personajes adquiridos ni progreso real. Los permisos de administrador y desbloqueos se validan en backend. Migraciones deben ser idempotentes y preservar datos.
