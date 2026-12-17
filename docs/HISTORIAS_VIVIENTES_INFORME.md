# Historias Vivientes V1 · Informe de entrega

La [guía de producción y arquitectura](HISTORIAS_VIVIENTES.md) detalla la ubicación de cada encuentro, la preparación de audio, el contrato de campaña y las reglas editoriales. El módulo se instaló en la base local existente. Ningún jugador recibió ayudas, puntos ni desbloqueos por la instalación.

## Archivos de implementación

| Área | Archivos |
| --- | --- |
| Modelo de juego y migración | `php/includes/stories.php`, `php/includes/story_schema.sql`, `php/includes/story_install.php`, `php/includes/story_seed.php`, `php/includes/story_hints.php`, `data/story-settings.json` |
| Servidor de campaña | `php/api/stories.php`, `php/api/get_level_questions.php`, `php/api/save_level_progress.php`, `php/api/abandon_level.php`, `php/includes/wisdom.php`, `php/includes/progress_reset.php` |
| Protección de fuentes en Apache | `php/includes/.htaccess`, `php/api/questions/.htaccess` |
| Camino, campaña, diario y bolsa | `camino.php`, `game.php`, `rewards.php`, `js/stories.js`, `css/stories.css`, `js/saga/controller.js`, `js/achievements.js`, `js/characters/idle.js`, `service-worker.js` |
| Edición administrativa | `admin/stories.php`, `admin/includes/sections.php`, `admin/css/stories.css`, `admin/js/stories.js`, `php/api/admin_stories.php`, `php/includes/story_studio.php` |
| Arte | `imgs/mobile/stories/` con 12 WebP, fuente `output/mobile/stories/icons.png`, `prompt.txt`, `pack.cjs`, `review.png` y capturas |
| Diseño y pruebas | `admin/design-studio.php`, `docs/GAME_UI_KIT.md`, `docs/HISTORIAS_VIVIENTES.md`, `docs/HISTORIAS_VIVIENTES_INFORME.md`, `tests/stories.php` |

## Comprobaciones realizadas

- Migración repetida en la base local. Siete tablas nuevas con prefijo story_, una configuración y seis guiones publicados sin duplicados. La edición del Estudio se conserva al reinstalar.
- Validación de sintaxis PHP y JavaScript. Pruebas CLI de historias, desafíos, personajes, premios y contenido. Los 150 niveles disponibles se conservan con 1.500 preguntas válidas, 15 desafíos y cero errores en la auditoría. La capacidad de campaña sigue siendo 1.980 niveles.
- El ensayo con tablas temporales cubrió ignorar y regresar, recarga antes y después de responder, elección inmutable, repetición de la solicitud final tras perder su respuesta, Sabiduría, ayuda, corrección sin premio, conversación, diario, separación entre libros, interruptores, inventario, auditoría de ajustes y separación de personajes.
- Se probaron cuatro ayudas, saldo insuficiente, pista ausente, respuestas descartadas, tres vidas completas, escudo activado antes del desafío, límites por pregunta y por intento, derrota y final con protección activa. Las 20 pistas se contrastaron con el cargador del juego.
- Seis procesos PHP simultáneos solicitaron el mismo 50/50 en una base temporal independiente. Hubo un solo descuento y un solo resultado. La API rechazó el uso en sala y mantuvo los descartes y el escudo al recargar en el navegador.
- En una partida de prueba con escudo y un error, el cliente declaró diez aciertos. El servidor confirmó nueve, tres vidas, 2,5 estrellas y 90 puntos de primera superación. Repetir el envío devolvió el mismo recibo. Repetir el abandono confirmado tampoco repitió la penalización.
- Chrome con vistas de 320, 390, 430 y 1.280 px. Se revisaron la guía femenina, el actor, el diálogo, la reacción, el premio, la bolsa, el diario, el editor y el ensayo. El mapa devolvió el mismo desplazamiento de 2.213 px. Con movimiento reducido se mantuvo el póster. El perfil conservó su idle. El ensayo de Abraham mantuvo el nombre oculto hasta responder. Se guardó un guion y la configuración en la copia de prueba. La distribución mostró los 1.980 niveles.
- El servidor rechazó la API de administración para un jugador, una operación sin token y la lectura HTTP directa del JSON de Génesis en Apache. Chrome instaló los 130 recursos de la caché PWA v65. El progreso y los consumos requieren conexión.
- [Mapa](../output/mobile/stories/guest.png) · [Pregunta](../output/mobile/stories/question.png) · [Recompensa](../output/mobile/stories/prize.png) · [Diario](../output/mobile/stories/diary430.png) · [Pergamino](../output/mobile/stories/hint390.png) · [Estudio](../output/mobile/stories/studio.png)

## Decisiones y límites

Se corrigió la entrega prematura de soluciones al navegador y el cálculo antiguo que ignoraba respuestas posteriores al tercer error incluso con vidas disponibles. La versión anterior usaba intentos de sesión. Una pestaña que ya tenía una partida abierta al actualizar puede necesitar volver a abrir el nivel. El progreso confirmado se conserva.

El reparto inicial es dos premios de Sabiduría, dos ayudas y dos enseñanzas. El pergamino y la vida se pueden configurar como premios o probar mediante ajuste auditado. La primera serie entrega escudo y 50/50. Todos los guiones posteriores requieren decisión editorial. Las voces esperan 42 archivos. No se verificó reproducción de las voces definitivas, sincronización labial ni rendimiento en dispositivos físicos. Los gestos usan los atlas existentes. La prueba de conexión perdida reprodujo la petición después del cierre de la transacción. No se simuló una caída física de MariaDB.
