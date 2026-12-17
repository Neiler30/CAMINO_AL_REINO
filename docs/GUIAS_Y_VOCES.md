# Guías y voces del Camino

## Producir un tutorial

1. En Administración → Estudio de tutoriales, filtra por pantalla y voz. En Biblioteca puedes descargar el resultado en TXT o CSV, por ejemplo las voces pendientes de Peregrina.
2. Elige tutorial, paso y retrato. Copia el texto para ElevenLabs. Genera con la voz oficial elegida. La aplicación nunca envía los guiones ni las credenciales a servicios externos.
3. Selecciona el MP3. El nombre original es indiferente. El estudio valida el archivo y guarda el borrador. Comprueba texto, voz, duración y reproducción. Si cambias el guion, la pista se conserva y queda marcada para revisión.
4. Ensaya en Laboratorio. Cambia el tamaño antes de comenzar. Se usan capturas de una cuenta ficticia y rectángulos medidos en nueve pantallas. En los demás pasos se indica el selector sobre una maqueta. El laboratorio no inicia partidas. Las escenas originales de Camino siguen teniendo ensayos específicos en los controles generales.
5. Publica el tutorial completo. Si quieres usar texto mientras produces las grabaciones, marca la autorización de texto. Los pasos con audio vigente siguen usando su grabación. El historial permite recuperar la versión previa en borrador y volver a publicarla. Las publicaciones no borran el estado de ningún jugador.

## Producir un encuentro

En Administración → Estudio Narrativo, pulsa **Voces** en la tarjeta del encuentro, abre la pestaña **Voces** para ver todo o despliega **Escuchar y cargar voces de este paso** en el editor. Primero guarda el guion, porque los identificadores se calculan a partir del texto y del orden guardados.

Cada voz tiene sus propios diálogos, reacciones de acierto y corrección, despedidas y premios. El texto de producción usa «viajero» cuando hay una variable de nombre. Las rutas comunes se agrupan una vez por narrador. Comprueba los encuentros enumerados antes de publicar una voz compartida. Si distintos textos usan la misma ruta, cambia el nombre en el editor del guion.

**Cargar MP3** o **Reemplazar MP3** crea un borrador. Escúchalo y pulsa **Publicar**. Puedes descartar un borrador, retirar la voz con confirmación o recuperar la publicación anterior como borrador. La escena usa la edición vigente al recibir la siguiente línea del servidor. Publicar una voz no publica un encuentro en borrador. Las tres explicaciones de uso de encuentros y bolsa se editan en el Estudio de tutoriales.

## Diseño y extensiones

- `data/peregrino-guides.json` contiene las guías originales de mapa y el registro de recorridos contextuales. Las escenas de introducción se adaptan desde `campaign-cinematics.json`, las pistas anteriores desde `character-voices.json` y los consejos desde `st_tips()`. El personaje se resuelve con `campaign_guide_id` y el catálogo oficial, independientemente del avatar equipado.
- Añade una clave estable de hasta 48 caracteres en `tours`, con `name`, `screen` y `steps`. Cada paso lleva un `id` permanente y único en minúsculas, números o guion bajo, un `name`, un selector `target` acotado al control real y el `text` inicial. Añade la pantalla al mapeo de `includes/guide-hud.php` si hace falta. Para paneles dinámicos, usa un atributo de estado observado en `js/guide.js` y la condición de descubrimiento en `eligible`. Los disparadores de acción se conectan antes de ejecutar el efecto, como en `CaminoGuide.aids()`.
- El servidor limita los objetivos a los registrados para cada tutorial. El editor permite ordenar pasos, activar, elegir gesto, movimiento, posición, toques y avance. Las escenas originales conservan sus propios disparadores y coreografía. Una edición guardada tiene prioridad sobre el catálogo. Si añades pasos a un tutorial ya editado, integra también el cambio en su edición tras respaldarla.
- `js/guide.js` y `css/guide.css` gestionan el foco, desplazamiento, posición, guía, audio y navegación. Inicio usa 11 pasos. Génesis usa seis en los controles reales con respuestas de práctica desactivadas. La primera solicitud de intento se pospone hasta cerrar el tutorial. La práctica no entra durante una reanudación. Las ayudas del juego se explican antes de abrir su confirmación.
- Solo los administradores ven el acceso a repetir tutoriales desde Ajustes. Las guías avanzan automáticamente con audio o tiempo de lectura, incluso en ediciones antiguas marcadas como manuales. Al abrir una explicación fuera de su pantalla se muestra la lectura. En Administración → Estudio de tutoriales, «Activar tutoriales para todos» habilita el sistema e incluye a las cuentas anteriores a su instalación. «Limitar a cuentas nuevas» recupera el corte inicial. Ambas operaciones conservan el progreso, las omisiones, el idioma de voz y las guías desactivadas individualmente. El cambio se aplica al cargar cada pantalla y queda registrado en campaign_guide_log. El aviso de novedades se cierra antes de que empiece la guía de Inicio.
- `campaign_onboarding` mantiene estado, paso con base cero, fecha y generación por jugador. Los estados terminales impiden que una pestaña atrasada vuelva a abrir una guía. Administración → Jugadores permite reiniciar una guía o solo los tutoriales de la cuenta elegida mediante el flujo de revisión y confirmación. La transición de Mateo mantiene su propio control cinematográfico.

## Archivos y seguridad

`admin/guide-api.php` y `admin/story-voice-api.php` requieren administrador, petición POST, mismo origen y token CSRF. El destino se deriva exclusivamente del catálogo guardado. `php/includes/guide_audio.php` verifica la subida HTTP, extensión, tamaño, MIME cuando existe Fileinfo y continuidad de las tramas MPEG Layer III. Un archivo con formato o metadatos incompatibles puede necesitar una nueva exportación. La validación no identifica quién habla. Confirma siempre la voz al escuchar.

- Guías nuevas en `sonidos/dialogos/{voz}/ediciones/{sha256}/{voz}_{paso}.mp3`.
- Encuentros en `sonidos/dialogos/encuentros/{voz}/{historia o _comunes}/ediciones/{sha256}/{nombre oficial}.mp3`.
- El nombre original de los MP3 anteriores se conserva en su ubicación. Las nuevas rutas son inmutables. Retirar una voz deja disponible el archivo para reversión. No vacíes esas carpetas al desplegar. Las URL de audio son recursos estáticos y no deben contener información privada.
- `CAR_GUIDE_MAX_BYTES` limita la carga. El valor inicial es 8 000 000 bytes, sujeto a un máximo de 10 000 000 y a los límites de PHP. Se reserva espacio para multipart. El estudio comprueba la escritura con un archivo temporal por guía. La escritura de encuentros se verifica al subir el primer borrador a su carpeta.
- `campaign_guide_editions` conserva borrador, edición vigente y revisión. Las claves de encuentros comienzan por `clip-` y se derivan de la ruta lógica. `campaign_guide_log` registra cambios, administrador, revisión y versión previa al publicar o retirar. Las escrituras usan bloqueo y revisión. Un error de almacenamiento deja intacta la referencia vigente.

## Instalación, respaldo y reversión

La utilidad local `php tools/backup-guides.php RUTA_PRIVADA` genera y verifica un ZIP fuera de la raíz web con los MP3, catálogos y las tablas de edición en JSON (esquema y filas). El argumento opcional `--estados` incluye preferencias y estados de jugadores. Trátalo como información privada. El archivo sirve para recuperar recursos concretos y revisar versiones. Para una recuperación completa guarda también un volcado SQL consistente.

Antes de desplegar, guarda una copia externa del código actual, el directorio de diálogos y un volcado consistente de la base de datos. Incluye `campaign_onboarding`, `campaign_guide_preferences`, `campaign_cinematics`, `story_settings`, `story_editions`, `campaign_guide_editions` y `campaign_guide_log` cuando existan. Protege el respaldo fuera de la raíz pública.

Ejecuta `php php/migrations/guide_editions.php` una vez por instalación antes de aceptar registros. En un hosting sin consola, entrar al estudio con una cuenta administrativa inicializa las mismas dos tablas. El marcador `_existing` se inserta una sola vez. La migración conserva las tablas originales. Si faltan permisos de creación, solicita al responsable de la base de datos ejecutar esas sentencias.

Comprueba HTTPS, la protección de `sonidos/dialogos/.htaccess`, los límites indicados por el estudio y una carga de ensayo sin publicar en cada carpeta. Comprueba reproducción, descarta el borrador y verifica que el público conserve las voces anteriores. Estas pruebas deben repetirse en cada hosting.

Para revertir una grabación utiliza el historial o **Recuperar anterior** y publica el borrador restaurado. Para retirar la actualización desactiva los tutoriales, restaura el código anterior y conserva las tablas y los archivos nuevos. Evita importar un volcado antiguo sobre el progreso posterior de los jugadores.

## Verificación local

Ejecuta `php tests/guide_studio.php`, `php tests/player_center.php`, `php tests/stories.php` y `php tests/routes.php` en desarrollo. Comprueba Inicio, Génesis, omisión, reanudación, ajustes y paneles de voces a 320, 390 y 430 px y en escritorio. Verifica que ninguna petición de apertura de partida salga antes de terminar el tutorial. Para ensayar cargas usa un directorio y una base aislados. No uses cuentas reales para verificar premios o sanciones.

### Reinicio global desde el estudio

En Reiniciar tutoriales para todos, confirma el alcance y, si corresponde, marca la publicación de los borradores completos. La operación incluye las cuentas de administración, restaura el primer paso de cada guía y cambia la generación para descartar avances enviados por sesiones anteriores. Comprueba el resultado y el historial antes de repetir. Las voces se conservan en el servidor. Cada tutorial se inicia al llegar a su sección.
