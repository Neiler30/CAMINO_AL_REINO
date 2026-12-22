# Publicaciones y avisos del Reino

La [Guía del Reino](../app/pages/documentation.php) se abre en `documentacion`. Contiene el manual, la campaña jugable, el historial de versiones y la vista previa del mismo aviso que se muestra en Inicio. Se puede consultar sin iniciar sesión. Las cuentas, las cifras de destinatarios y las herramientas de administración quedan fuera de esta página.

## Punto de partida

- **1.0.0 · R001 · #1** reúne todo el desarrollo anterior al lanzamiento y los ajustes iniciales de instalación y espacio móvil. Es la primera versión jugable. No reconstruimos fechas ni versiones intermedias que no se publicaron.
- Al arrancar el historial hay 165 niveles, 1.650 preguntas, 17 desafíos, cinco libros completos y los primeros quince niveles de Josué. El catálogo contiene 60 personajes publicados y listos. La ficha pública cuenta el contenido jugable continuo hasta la primera interrupción. Consulta [Progreso editorial](CONTENT_PROGRESS.md).
- **1.1.0 · R001 · #2** se incorporan la guía pública, la revisión editorial, la ficha por sección, el aviso de Inicio, el mensaje en la campana y el seguimiento administrativo. Con la opción `--guide`, la tarjeta del aviso y la notificación abren la guía directamente. La X cierra el aviso. La entrada #1 es histórica. Puede activarse como modal desde la versión 1.1.3 y nunca envía una notificación retroactiva.

## Tres identificadores

| Campo | Se incrementa cuando | Ejemplo |
| --- | --- | --- |
| Versión del juego | Hay una corrección, una función nueva o un cambio mayor | 1.0.1, 1.1.0 o 2.0.0 |
| Revisión editorial | Se amplían niveles o se revisan preguntas, justificaciones, pistas o desafíos | R001 → R002 |
| Número de publicación | Se publica un lote de novedades, aunque mantenga la misma versión de juego | #1 → #2 |

El número de publicación es correlativo y permanente. Cada fila de `data/releases.json` guarda una fotografía de la campaña, título, resumen, lista de cambios, arte y secciones afectadas. La página muestra la última versión publicada que tocó cada sección usando `CAR_COMPONENTS` en `app/release.php`. La revisión de caché del service worker, los sufijos de recursos y las ediciones internas de diseño son independientes de la versión pública.

## Cuándo avisar a los jugadores

Documentar todos los cambios. Antes de preparar un aviso, evaluar qué cambia para quien juega.

- **Solo documentación.** Para retoques visuales, erratas, mantenimiento y ajustes internos del panel, anotar la fecha, el área, el cambio y su verificación en el documento correspondiente. Probar y desplegar únicamente los archivos necesarios cuando se autorice. Conservar el historial público y omitir el flujo de anuncios. Cada entrada nueva en `data/releases.json` activa la distribución de avisos, incluso si se trata de un parche.
- **Aviso de novedades.** Reservarlo para cambios de impacto importante, como completar un libro, ampliar significativamente la campaña, incorporar un modo de juego o corregir un problema que impedía jugar. Agrupar las novedades relacionadas en un único anuncio con su ilustración, modal y mensaje en la campana.

## Tablón del Reino

17/12/2026 · Mejora administrativa documentada sin aviso automático. El panel de Avisos separa tres operaciones.

- **Modales.** Crear desde cero o elegir una plantilla editable. Configurar la portada, el texto, el botón y la vigencia en hora de Bogotá. Sin inicio se activa al publicar y sin cierre continúa hasta que se pause. Los accesos de 24 horas, 4 y 7 días calculan el cierre desde el inicio futuro o desde ahora. Guardar pausado también desactiva un aviso que estaba activo. Probar no registra cierres. Al duplicar se obtiene otro identificador con fechas nuevas por definir.
- **Versiones.** La vigencia de los anuncios publicados y los envíos a la campana conservan su historial independiente.
- **Comunicados.** Permite enviar o programar texto o imágenes para una cuenta o para las cuentas existentes. Cada imagen es un mensaje independiente. Enviar no crea un modal global.

Los modales manuales preceden a los de versión en Inicio. Cada cierre se cuenta una sola vez por cuenta e identificador. La frecuencia «Cada entrada» usa la sesión para ocultar el aviso hasta el siguiente ingreso. «Una vez por cuenta» conserva el cierre aunque se cambie de dispositivo. Editar mantiene el historial. Para comunicar una novedad independiente, duplicar. No se reconstruyen cierres anteriores a la incorporación del registro.

La actualización amplía `modales_globales` sin reemplazar filas y crea `global_modal_seen` al abrir el módulo. Los horarios manuales se comparan con la hora de Colombia. Dar permiso de escritura en `imgs/mobile/notices/` para portadas propias. Verificar con `php tests/notice_studio.php --database` y `php tests/releases.php --database` en una instancia local con permisos para bases desechables.

## Flujo de trabajo para publicaciones con aviso

1. Trabajar en local. Actualizar la documentación del sistema que cambió, el manual de jugadores en `app/guide.php` si corresponde y el [Game UI Kit](GAME_UI_KIT.md) para arte e interfaz. No desplegar ni avisar a jugadores hasta que el titular pida publicar.
2. Al preparar el despliegue autorizado, revisar la diferencia con la última publicación. Definir las áreas de `CAR_COMPONENTS` y reunir los cambios en un solo aviso. Redactar texto comprensible para jugadores, sin nombres, datos internos ni credenciales. Crear el arte con ImageGen al preparar el anuncio. La aplicación sirve el archivo estático, sin usar servicios de generación en los teléfonos.
3. Ejecutar las pruebas. Para una publicación que incluya campaña, contrastar los libros y los niveles con Administración → Contenido. El preparador lee la campaña efectiva con `content_scan` y `content_public_campaign`. Solo cuenta niveles continuos con todas sus preguntas válidas y jugables. Si el número de niveles disminuye, revisar la causa antes de modificar la historia.
4. Generar y revisar una vista previa mediante el comando correspondiente. Los ejemplos siguientes ilustran publicaciones posibles. Ejecuta solo el que describa el cambio real.
5. Para preparar los archivos definitivos en local, ejecutar el mismo comando una vez con `--save`. Así se actualizan `data/public-campaign.json` y `data/releases.json`. Verificar la fecha de Colombia, el número, la revisión y el arte en `documentacion#versiones`. Revisar también Información, Descarga y Ajustes. Hacer la prueba en 320–430 px y escritorio. Actualizar el README y su distintivo cuando cambie la versión pública.
6. Respaldar y desplegar los datos jugables, el servidor, la interfaz y los recursos que corresponda. Conservar la configuración privada y los datos de los jugadores. Verificar las rutas y la campaña en el destino. **Activar `data/releases.json` al final**, sustituyendo el archivo completo de forma atómica cuando sea posible. El empaquetador lo coloca al final del ZIP. Si el hosting extrae en otro orden, subir el historial por separado al terminar.
7. Abrir Inicio con la cuenta administradora en el servidor y comprobar el aviso, la campana y el enlace a la publicación. En Administración → Estudio de diseño → Avisos del Reino revisar el número de envíos registrados y cierres. Al recargar tras cerrar el aviso, no debe volver a abrirse. El historial sigue disponible.

### Ejemplos desde la raíz del repositorio

```sh
php tests/routes.php http://localhost/juego/
php tests/content_progress.php
php tests/wisdom.php
php tests/releases.php
php tests/releases.php --database

php tools/prepare-release.php --type=content
php tools/prepare-release.php --type=content --title="Pistas revisadas" --summary="Revisa el contexto de las respuestas de Génesis." --change="Mejoramos las justificaciones de los primeros niveles."
php tools/prepare-release.php --type=patch --areas=pwa,rooms --title="Más espacio para jugar" --summary="Ahora puedes ver el código de sala completo." --change="Ajustamos la pantalla de los teléfonos pequeños."
php tools/prepare-release.php --type=minor --guide --areas=docs,notifications,admin,design,pwa --title="¡Llega la Guía del Reino!" --summary="Descubre cómo jugar y qué ha cambiado desde tu última visita." --change="Busca respuestas en la guía desde Ajustes." --change="Revisa los avisos del servidor en la campana." --image=imgs/mobile/dispatch-v1.webp
```

- Sin `--save` se imprime una propuesta. El comando no publica, no sube archivos ni envía mensajes. Con XAMPP se puede usar `C:\xampp\php\php.exe` en lugar de `php`.
- `content` conserva la versión de la aplicación. Cuando hay nuevos niveles, el título y el texto se proponen automáticamente, con un mensaje especial si algún libro alcanza sus 30 niveles. Si solo hay correcciones editoriales, aporta título, resumen y cambios.
- `patch`, `minor` y `major` actualizan la aplicación. Indica las áreas afectadas con `--areas`. La ampliación de campaña incrementa además la revisión editorial. Si también se revisaron preguntas sin cambiar los totales, añade `--editorial`. Para una tanda exclusiva de Sala, incluye `rooms` en las áreas. Si además se revisaron preguntas de campaña sin cambiar los totales, incluye también `campaign`. Puedes repetir `--change` para enumerar mejoras.
- `--database` crea y elimina una base desechable en 127.0.0.1. Usa las variables opcionales `CAR_TEST_USER` y `CAR_TEST_PASSWORD`. Las pruebas simulan jugadores sin copiar filas del juego.
- En un reintento de subida, reutiliza exactamente la misma publicación y su ID. Si hay un fallo de red después de activar el historial, comprueba primero el registro administrativo. Un aviso entregado permanece en la campana. Una rectificación posterior lleva otro ID.

## Entrega y privacidad

Inicio y la consulta autenticada de la campana llaman a `release_sync`. La primera de esas solicitudes tras la activación distribuye el aviso en el servidor a las cuentas existentes en ese momento. Todas las cuentas, incluidas las nuevas, pueden ver los modales vigentes en Inicio. El historial público sigue disponible al vencer el plazo. Es una notificación interna, sin push del sistema operativo, correo ni permisos del navegador.

En Windows, CLI y servidores en loopback, la entrega está desactivada por defecto. En el alojamiento Linux se activa con dirección de servidor no local. La variable de entorno de servidor `CAR_RELEASES_ENABLED=0` permite deshabilitarla en un entorno de ensayo. El valor `1` la activa de forma explícita. Para ensayar entregas, usar exclusivamente una base desechable. Nunca habilitarla en una copia conectada a producción.

La primera entrega crea de forma idempotente `game_release_log` y `game_release_seen`. El registro único y la inserción en `notifications` se confirman en una misma transacción InnoDB. Un fallo de entrega se revierte y se reintenta. Una nueva consulta con el mismo número no reenvía. Los cierres se guardan por cuenta y publicación. El endpoint `php/api/release_seen.php` exige POST, sesión, origen admitido, token CSRF y un aviso vigente para registrar un nuevo cierre. Si falla el guardado del cierre, el aviso puede reaparecer. La campana conserva su propio estado de lectura.

Si se acumulan varios avisos, Inicio los presenta del más reciente al más antiguo y respeta los comunicados que ya están en pantalla. El historial público usa el mismo componente en modo de lectura. Su botón de prueba no genera recibos. El Estudio de diseño muestra los envíos y los cierres registrados, sin identificar jugadores.

## Dirección artística

Arte original creado con la herramienta integrada ImageGen. Fuente [PNG](../imgs/mobile/dispatch-v1.png) y [WebP móvil](../imgs/mobile/dispatch-v1.webp) de 1100 px. El ZIP excluye la fuente de alta resolución. Para futuras publicaciones, usar una ruta nueva por ilustración, conservar el PNG y documentar el prompt. La paloma se usa como portada y como recurso predeterminado. El texto se representa con HTML accesible.

**Prompt de la paloma mensajera**

> Wide 2.35:1 illustrated panoramic splash art for a family-friendly mobile biblical adventure game 'Camino al Reino', a royal dispatch from the Kingdom. Original stylized hand painted cartoon art, warm and joyful, bold readable silhouettes, sculpted round shapes, soft cel shadows, luminous edges, highly polished 2D casual game quality. Absolutely not realistic. No text, lettering, UI, frames, human figures or watermarks. Single continuous image. Hero subject centered in middle 45% of canvas: a beautiful plump white messenger dove in lively three-quarter view flying LEFT across the turquoise sky, bright shiny eyes, tiny coral beak carrying a small rolled cream parchment with elegant blue ribbon and a small golden star wax seal, wings joyfully outstretched. Silhouette, face and scroll clearly visible even at 320 pixels. Keep all important parts inside central horizontal band because banner will be cropped above and below. Behind it, layered sunlit olive groves, turquoise lake and a distant golden sandstone ancient Judean hilltop village with cypress trees, terracotta roofs, arched gateway on the right, misty lilac mountains, creamy puffy clouds. Olive branches with a few golden leaves framing the edges. Saturated azure blue and golden sunshine, clear focal contrast between bird and blue sky, gentle painterly details in background.

## 1.1.1 · R001 · #3 · 17 de diciembre de 2026

Parche de tutoriales. Se amplía el acompañamiento en Inicio, Camino, partidas y premios, con repetición desde Ajustes. El [Estudio de tutoriales](GUIAS_Y_VOCES.md) permite activar las guías para cuentas existentes y nuevas sin reiniciar las terminadas u omitidas. El estudio narrativo recibe voces para los encuentros. Cada estudio valida el MP3 y separa borrador y publicación. Se conserva la campaña de 165 niveles con 1.650 preguntas y 17 desafíos.

Arte de la publicación generado con ImageGen a partir de los retratos de cuerpo entero de Peregrino y Peregrina. Original en imgs/mobile/dispatch-guides-v1.png. Exportación WebP de 1100 px para Inicio y Documentación.

> Panoramic wide 2.4:1 illustrated announcement banner, original mobile biblical cartoon adventure game. Use these two official characters faithfully, the curly brown haired boy Peregrino on the left, the cream veiled girl Peregrina on the right, as friendly guides together. Both waist up near the center, smiling with delight as they consult one large open cream parchment map between them with a winding dotted golden path to a star. Boy pointing to the star, girl holding the map, their eyes looking at each other. Staff beside them. Sunlit ancient Judean hills, turquoise lake, olives, far sandstone village with blue banners, puffy white clouds. Rich blue and golden hour lighting, vivid polished 2.5D cartoon, round sculpted cheerful shapes, same faces, hair and clothing as the two official sprites. Faces and map form a tight central focal group, entirely contained within middle 65% height to allow cropping. No text, no letters, no numbers, no UI, no watermark. Landscape, no realism.

Verificación de publicación en InfinityFree el 17/12/2026. Se activó la audiencia global. El aviso #3 registró cuatro notificaciones y un cierre durante la comprobación. Se validaron la ruta de novedades desde la campana y el tutorial de Inicio tras cerrar el aviso. La carpeta de diálogos usa el controlador MP3 nativo del hosting y una regla de acceso limitada a pistas MP3.

## 1.1.2 · Guías narradas · R001 · Publicación #4

Peregrino y Peregrina avanzan al terminar la voz o al cumplirse el tiempo de lectura. La repetición manual desde Ajustes queda reservada a administración. El reinicio global restablece guías completadas, omitidas y en curso, incluida la introducción. Mantiene intactos los niveles, las recompensas y la selección del personaje. Conservar los MP3 del servidor y publicar los borradores completos desde el estudio antes de activar el aviso #4. El cliente usa la caché v84.

Ilustración `imgs/mobile/dispatch-welcome-v1.webp` con original PNG y los dos guías oficiales. Prompt de ImageGen

New illustration, a panoramic 2.4:1 banner for children's biblical adventure game. Use these two official cartoon characters faithfully, curly chestnut haired boy Peregrino and cream veiled girl Peregrina, half length in center grouped together, smiling and welcoming the viewer with a friendly wave, girl carrying an ancient blue book with gold trim, boy with his wooden walking staff. They stand in front of the gate of a bright sunlit biblical town, white limestone arch, flags blue and gold, olive leaves and pink flowers, turquoise sky with fluffy puffy clouds. Vibrant high-end soft sculpted 2.5D cartoon illustration, match characters' faces and clothes. Faces and waving hands entirely contained in center 65% of height for safe cropping. No text, no lettering, no interface or logos, no realism.

Verificación de producción el 17/12/2026. Se reiniciaron las 38 guías en las cuatro cuentas y se publicaron 33 borradores completos. Quedaron 140 voces publicadas. El aviso #4 registró cuatro notificaciones y un cierre de prueba. Inicio avanzó automáticamente de bienvenida a experiencia y puntos. La guía de Inicio de ADMIN quedó nuevamente pendiente tras la prueba. Se verificó la ficha pública de la versión.

## 1.1.3 · Vigencia de los avisos · R001 · Publicación #5

En Administración → Avisos y mensajes, cada versión tiene vista previa, número de cierres, envíos originales y una fecha de fin en hora de Colombia. Pausar oculta el modal en las siguientes visitas a Inicio. Reactivar conserva la fecha futura o abre un plazo de 96 horas si ya venció. Cambiar vigencia permite sumar 96 horas al plazo restante o elegir una fecha y hora futuras. Gestionar todos activa todas las versiones durante al menos cuatro días y respeta cualquier fecha posterior. Estas operaciones conservan los cierres y las notificaciones originales. Las cuentas nuevas pueden cerrar modales sin recibir mensajes retroactivos.

La tabla game_release_windows guarda la vigencia en segundos Unix y una revisión por aviso. La migración conserva los envíos previos y sus fechas. Las versiones nuevas tienen 96 horas de vigencia desde su distribución. La ficha histórica de lanzamiento se activa únicamente por decisión administrativa. El servidor comprueba la fecha al preparar la cola de Inicio. Los avisos manuales de eventos conservan su programación independiente.

Ilustración `imgs/mobile/dispatch-dove-v1.webp`. Original PNG y prompt de ImageGen

A panoramic 2.4:1 announcement banner for Camino al Reino, a polished mobile biblical cartoon adventure game. A charming small white messenger dove with warm golden rimlight, big expressive eyes and uplifted wings swoops in with a little rolled parchment invitation tied with a royal blue ribbon and gold seal in its beak, by a chunky golden hanging bell on an old sandstone arch on the right. Behind, a sunlit ancient hilltop town, blue sky, olive trees, red flower pots. Large iconic shapes, cheerful sculpted 2.5D cartoon illustration, painterly Mediterranean afternoon, saturated blue and amber palette. Keep bird face, scroll and bell near center height for a wide crop. Landscape. No text, no letters, no UI, no watermarks, no realism.

Comprobación en producción del 17/12/2026. Se activaron las cuatro fichas anteriores hasta el 21/12/2026 a las 17:17 de Colombia. La publicación #5 quedó activa hasta las 17:18 del mismo día y registró cuatro envíos. Inicio mostró la ficha y el enlace a la publicación #5. La activación del lanzamiento #1 conservó cero envíos a la campana.

## 1.1.4 · Avisos por entrada al juego · R001 · Publicación #6

Desde esta versión, cada entrada con contraseña o con el botón Entrar de la cuenta guardada inicia una visita. Los avisos vigentes se muestran en orden descendente, aunque se hayan cerrado en otra visita. Ver detalle abre la publicación correspondiente o Cómo jugar para el aviso de la guía. La X y la consulta de un detalle cierran ese aviso durante la visita. Volver a Inicio o recargar continúa con los que falten. Los avisos vencidos y pausados quedan fuera de la cola. El registro permanente game_release_seen sigue contando cuentas únicas y la campana recibe un único envío por publicación. El panel y la documentación permiten consultar la vista previa sin registrar cierres.

Verificación de publicación. Cerrar los avisos y recargar Inicio no debe volver a mostrarlos. Volver a entrar sí debe restaurar todos los vigentes sin duplicar notificaciones. Caché de la PWA v85.

Ilustración `imgs/mobile/dispatch-book-v1.webp` con fuente PNG. Prompt de ImageGen

New panoramic 2.4:1 illustration for Camino al Reino, a mobile biblical adventure game's news banner. An inviting big leather-bound blue and gold chronicle book open on a wooden desk, with thick parchment pages depicting a tiny colorful map of ancient Judea, a golden star and a few simple dotted paths, no letters. A red bookmark is dangling. Magnifying glass with chunky wooden handle over one page, small glowing oil lamp beside it. Through the sandstone window a blue Mediterranean lake, olive tree, little biblical hillside village and sailing boat at sunset. Polished bright 2.5D animated cartoon aesthetic, oversized rounded proportions and sculpted shapes, hand painted highlights, saturated teal sky and honey amber sunlight, no realism. Cinematic close-up with the book and magnifying glass prominently framed at center height. No logos, no text, no numbers, no UI, no watermark, no humans.

Comprobación en producción el 17/12/2026. Inicio mostró el aviso #5 pese a su cierre histórico. Ver detalle abrió su publicación y al regresar apareció el #4. Tras activar el registro, se verificó la publicación #6, su enlace, las seis tarjetas activas y cuatro envíos de la versión 1.1.4. Se probó el reingreso con cuenta guardada en una base local aislada.

## 17/12/2026 · Contador de contenido bíblico · Solo documentación

Resumen y Contenido comparten el encabezado de campaña con una clase específica para evitar que se oculte como un anuncio. Ambas vistas solicitan la revisión 2 de la hoja de estilos. Se conserva el cálculo de preguntas válidas sobre la capacidad total. No hay migración ni cambios de niveles.

Verificado en producción con Brave. La cabecera de Contenido muestra el 8,33 % de avance, con 1.650 preguntas válidas de 19.800. La última publicación pública sigue siendo la #6, versión 1.1.4.

Ilustración de reserva `imgs/mobile/dispatch-scribe-v1.webp`, original PNG y prompt de ImageGen

Panoramic extra wide 2.4:1 announcement artwork for Camino al Reino, a cheerful cartoon biblical mobile adventure game. A gorgeous ancient scribe's workshop overlooking sunny leafy hills above a tiny sandstone village, a neat little stack of colorful royal blue, crimson and emerald leather bound manuscript books with gold details, a tall plump white quill in a round cobalt blue inkpot, a cream scroll with a red ribbon, on a rustic desk near the center. A little curious brown sparrow perched on the books looking toward the quill. Sunbeams and soft shade from olive branches. Charming bright chunky 2.5D cartoon shapes, crisp hand-painted textures, golden light and saturated blues. Large focal objects grouped in middle 65 percent of image. Landscape. No text, no letters, no numbers, no UI, no people, no watermark, not photorealistic.

## 1.2.0 · Sala · R002 · Publicación #7

17/12/2026 · [Reglas y mantenimiento de Sala](SALA.md). La partida comienza con una cuenta atrás sincronizada de cinco segundos. Cada ronda muestra categoría, testamento, dificultad y reloj. Tras un fallo, los demás pueden contestar. El cierre muestra la solución, su explicación y la referencia bíblica durante cinco segundos.

El primer acierto suma 10 puntos a la cuenta y el bono opcional de rapidez añade 5. El resumen distingue victoria, empate y objetivo compartido. El servidor acredita puntos y sabiduría durante la ronda, con control de intentos y sin repetir el abono al abrir los resultados. No hay migración de cuentas. Caché de la PWA v86.

El banco de Sala tiene 800 preguntas independientes. R002 recoge el estado ya visible de la campaña en producción, con Josué completo, 180 niveles, 1.800 preguntas y 20 desafíos. El despliegue de Sala conserva esos archivos y no anuncia otra vez la ampliación de Josué.

Un único aviso de versión enlaza a la publicación #7 desde Inicio y la campana. El modal se mantiene durante las primeras 96 horas y se puede gestionar en Administración → Avisos y mensajes → Versiones.

Verificación de producción del 17/12/2026. La sala mostró 800 preguntas y 100 al combinar Nuevo Testamento con Doctrina bíblica. Se comprobaron los dos bancos en el alojamiento, la carga de la portada y el acceso a [la publicación #7](https://caminoalreino.gt.tc/documentacion#publicacion-7) desde el modal y la campana. El panel registró cinco envíos para cinco cuentas sin duplicarlos al volver a Inicio. El cierre de prueba corresponde a la cuenta administradora. Vigencia inicial hasta el 21/12/2026 a las 22:04 de Bogotá, ajustable en [Avisos y mensajes](https://caminoalreino.gt.tc/admin/modales#publicaciones). El aviso manual de Josué conserva prioridad.

El modal se revisó en escritorio y en 320, 390 y 430 px. El duelo de dos jugadores, los puntos y las reglas de Sala se probaron en una base local aislada. No se otorgaron puntos de prueba en producción.

Ilustración `imgs/mobile/dispatch-sala-v1.webp`. Fuente PNG del mismo nombre. Prompt de ImageGen

Original wide panoramic 2.4:1 update banner for Camino al Reino, a polished youth mobile Bible quiz game. Two friendly youthful ancient biblical pilgrims with warm olive skin, facing each other in friendly competition, smiling: curly dark brown haired young man in sapphire blue mantle on left and girl with long chestnut hair and red shawl over cream tunic on right. They lean towards a big open golden edged Bible at bottom center, a single bright gold star floating over its pages centered between them. Behind, sunny ancient stone courtyard, distant olive hills, Mediterranean turquoise sky, blue and red pennants. Cheerful stylized 2.5D casual cartoon game art, big expressive eyes, chunky proportions, painterly highlights, honey amber and royal blue. Keep faces and star within the central horizontal band for a wide crop. No text, no letters, no numbers, no UI, no watermark, no realism.

## 1.3.0 · Salas de grupo y clanes · R003 · Publicación #8

18/12/2026 · [¡Reúne a tu equipo!](https://caminoalreino.gt.tc/documentacion#publicacion-8). La revisión editorial R003 incorpora el banco ampliado de Sala. La campaña conserva la revisión R002 con seis libros completos, 180 niveles, 1.800 preguntas y 20 desafíos. La PWA usa la caché v87.

- [Sala de espera](SALA.md#sala-de-espera) · 18/12/2026. Nueva presentación de los jugadores y las reglas, invitaciones filtradas, fichas de participantes y controles adaptados a la altura disponible. El contador y el marcador cooperativo identifican al clan. La vista previa administrativa comparte la presentación del juego.
- [Centro de Sala](SALA.md#centro-de-sala) · Simulador privado para administración, edición del banco, reglas por modalidad y consulta de ocupación. Duelo y Rápida son 1 vs 1. Desafío entre amigos y Eliminación admiten grupos con marcador individual. Cooperativo valida el clan activo. La sala de espera, el contador y el marcador de grupo muestran hasta diez participantes. La tabla `room_studio` se inicializa al abrir el panel.
- [Sala](SALA.md) · 400 preguntas adicionales con cita y explicación. Cada categoría incorpora 50 del Antiguo Testamento y 50 del Nuevo. El selector cuenta 1.200 en total. La explicación permanece 10 segundos tras cerrar la ronda y la cuenta atrás inicial sigue en 5. No modifica el catálogo de campaña.

Se verificaron los paquetes de la publicación anterior antes de desplegar los 42 archivos de la actualización. El historial se activó por separado después de comprobar el formulario de creación de Sala, la guía, la portada y el simulador administrativo. El respaldo local conserva las 26 rutas sustituidas, incluido el historial anterior. No incluye la base de datos. La configuración y las ediciones de Sala viven en `room_studio`, que se conserva al actualizar los archivos.

**Comprobaciones.** Las pruebas locales cubrieron las 1.200 preguntas, 75 combinaciones de filtros y tamaños, las reglas por modalidad, las rutas y los envíos en una base de prueba. Se revisó el aviso en 320, 390, 430 y 1.280 px. En producción se confirmó el banco de 1.200 preguntas con cinco modalidades abiertas y se probó un cooperativo de diez participantes en el simulador privado. Se revisaron la espera, la cuenta atrás, el marcador y la explicación. No se generaron puntos de prueba en cuentas reales.

**Aviso.** Inicio y la campana enlazan a la publicación #8. El [panel de avisos](https://caminoalreino.gt.tc/admin/modales#publicaciones) registró cinco envíos y un cierre de prueba de la cuenta administradora. Volver a Inicio no duplicó los envíos. Vigencia inicial hasta el 22/12/2026 a las 12:24 de Bogotá. Información, Descarga, Ajustes y la Guía mostraron la versión 1.3.0.

**Ilustración.** [Fuente PNG](../imgs/mobile/dispatch-sala-grupos-v1.png) y [WebP móvil](../imgs/mobile/dispatch-sala-grupos-v1.webp) de 1.100 × 458 px. Prompt de ImageGen

> Original promotional artwork for Camino al Reino, wide panoramic 2.4:1 banner. Bright biblical cartoon mobile game adventure. Four joyful ancient travelers gathered shoulder to shoulder around a wide unfurled golden parchment with a blue wax seal in a sunny ancient courtyard, sharing a discovery. Left to right a smiling curly brown-haired young man in a sapphire mantle, a cheerful olive-skinned young woman in a coral headscarf, a friendly white-bearded elderly man in a cream turban, and an exuberant young dark-skinned man with curly black hair in teal. Large expressive eyes, charming rounded faces. A royal blue pennant with a simple golden olive branch hangs at each edge. Tiny faraway sandstone hill village and blue sky, olive trees. Chunky sculpted shapes and polished hand painted cel shading, glowing rim light, golden highlights and deep colored shadows. Busts only. All four faces in one horizontal row centered around the middle of the picture, fully visible even after a wide 2.4:1 central crop. Keep edges simple. No lettering, no text, no UI, no watermark, no photorealism.

## Trabajo local · 18 de diciembre de 2026 · Banco de Sala

Seguimiento de 4.800 preguntas, revisión por tandas y selección estricta por dificultad. [Registro y controles editoriales](SALA.md#registro-de-producción). La tanda SALA-001 añade 50 borradores. Se conserva la versión pública 1.3.0 y el banco de Sala R003. No hubo despliegue, aviso ni cambio en campaña.

**Segunda tanda local SALA-002.** Se añaden 48 preguntas fáciles y dos medias de Historia bíblica del Antiguo Testamento. El total local alcanza 1.300 preguntas técnicamente válidas. Ambas tandas siguen pendientes de revisión. Las pruebas simulan la publicación de cada una en memoria y comprueban que la segunda conserva las preguntas de la primera. Sin cambios en producción.

**Tandas locales SALA-003 a SALA-005.** Se suman 138 preguntas medias y 12 difíciles de Historia del Antiguo Testamento. La matriz alcanza 1.450 de 4.800. El [registro de Sala](SALA.md#registro-de-producción) detalla cada tanda y las siguientes. La herramienta local de importación valida las cuotas y la capacidad de las partidas antes de incorporar un archivo. Para partidas que excederían el tamaño de la columna TEXT se añade una representación compacta v2 compatible con la lectura del formato anterior. El cambio queda en local, sin migración ni publicación.

**18 de diciembre de 2026 · Banco de Sala en local.** SALA-012 a SALA-016 agregan 250 borradores de Historia bíblica del Nuevo Testamento (138 medios y 112 difíciles). El catálogo llega a 2.000 de 4.800. Desde SALA-017 se preparan y revisan 150 preguntas por tanda, con cierre de 100 y compatibilidad con las 16 anteriores. [Flujo editorial](SALA.md#preparación-de-nuevas-tandas). Se mantiene la versión pública 1.3.0 y el banco R003.

**18 de diciembre de 2026 · Audio de juego en local.** Se integran las diez pistas de `sonidos/sounds/` en Aventura, Sala y las entregas de premios. La música de preguntas se detiene al terminar y los efectos de victoria siguen las estrellas de la partida. Incluye las vistas de prueba de victoria y tesoros. [Catálogo y criterios de reproducción](GAME_UI_KIT.md#audio-de-juego). Sin cambios de versión pública, avisos ni modificaciones de progreso.

**18 de diciembre de 2026 · Mezclador persistente en local.** Se mantiene el reproductor del juego entre pantallas PHP y se integran la navegación del historial, las transiciones de música y las preferencias de volumen. La señal de entrada acompaña la aparición del libro. El worker local v88 distingue la navegación exterior de las pantallas internas. [Arquitectura y verificación](AUDIO.md). Sin cambio de versión pública, despliegue ni avisos.

**18 de diciembre de 2026 · Interfaz sonora en local.** Se incorporan cinco efectos para navegación, controles secundarios, bloqueos, notificaciones y advertencias de salida. Se regulan desde la mezcla avanzada. Se evita repetir el mismo aviso al navegar entre pantallas. [Uso y pruebas](AUDIO.md#sonidos-de-interfaz). Sin despliegue ni aviso público.

## 1.4.0 · Música, efectos y banco de Sala · R004 · Publicación #9

18/12/2026 · [¡El Reino suena a aventura!](https://caminoalreino.gt.tc/documentacion#publicacion-9). La campaña conserva R002, seis libros, 180 niveles, 1.800 preguntas y 20 desafíos. El banco de Sala pasa de 1.200 a 2.150 con la aprobación expresa del titular para SALA-001 a SALA-017. [Registro editorial](SALA.md#registro-de-producción).

El [mezclador](AUDIO.md) permite ajustar música, efectos, botones, premios y voces. El fondo continúa al navegar. El libro, las ayudas, los resultados, la forja, el HUD y las notificaciones usan señales específicas. La caché PWA pasa a v88. El paquete conserva las grabaciones de producción y las ediciones administrativas.

[Fuente PNG](../imgs/mobile/dispatch-musica-v1.png) y [WebP de 1.100 × 619](../imgs/mobile/dispatch-musica-v1.webp). Prompt de ImageGen

> Create a polished original horizontal 16:9 game update banner, full bleed landscape, no lettering anywhere. Camino al Reino biblical cartoon mobile quiz adventure. Golden twilight on a hillside terrace in ancient Judea, a charming curly brown haired young male pilgrim in a cream plain tunic and blue scarf playing a handheld wooden lyre on the left, and a happy female pilgrim in a simple warm ochre hood on the right looking down at an open radiant blue and gold illuminated book with blank pages. Tiny luminous golden musical notes curl out of its pages linking the figures, rich deep azure and turquoise sky, palm trees, little sandstone town behind, warm gold rim light, dimensional rounded 3D stylized children's game art, expressive happy faces, clean silhouettes, friendly and inviting, large subjects in central 70 percent to allow cropping in a thin banner. No text, no numbers, no logo, no icons or UI.

Verificación en InfinityFree el 18/12/2026. El Centro de Sala registró 2.150 activas y válidas, 950 con revisión documentada, cero errores y cero duplicados. Siguen 182 alertas de criterio del catálogo base. El servidor registró seis notificaciones y un cierre al probar el modal. El enlace de la campana abrió la publicación 9. El fondo respondió con HTTP 206 y el efecto de navegación con HTTP 200. El servidor recibió los 15 MP3 de sonidos, el fondo y 82 archivos de la aplicación antes de activar el historial. Respaldo local de las 58 rutas sustituidas reconstruido a partir de paquetes previos, sin datos de jugadores.

**18/12/2026 · Ajuste de la PWA 1.4.0.** Se corrige el recorte del HUD inferior al limitar el marco persistente al área visible del teléfono. Inicio sigue fijo y se mantiene el desplazamiento interior en las secciones que lo requieren. Cambio menor sin aviso adicional ni nueva revisión editorial.

## 1.4.0 · Personajes en Sala · R005 · Publicación 10

19/12/2026. El titular aprobó SALA-018 a SALA-023. Se incorporan 850 preguntas para llegar a 3.000 en Sala con 1.500 por testamento. Historia y Personajes cuentan con 1.200 cada una. Se mantienen los 180 niveles, 1.800 preguntas y 20 desafíos de la campaña. [Registro de Sala](SALA.md). La guía y el aviso resumen las novedades.

La simulación del catálogo registró 3.000 preguntas válidas, cero duplicados y 182 alertas anteriores de dificultad. Se comprobaron 195 partidas y 30 rechazos de capacidad. La partida de prueba con las 100 entradas más largas ocupó 61.472 bytes. El aviso se comprobó en 320, 390, 430 y 1.366 px.

Arte de ImageGen en [PNG](../imgs/mobile/dispatch-sala-personajes-v1.png) y [WebP](../imgs/mobile/dispatch-sala-personajes-v1.webp). Descripción de generación original

> Wide landscape banner, polished animated cartoon mobile game illustration for Camino al Reino, an exciting biblical quiz. In the center a luminous open ancient book. Three distinct joyful waist-up biblical figures leaning towards us in a friendly lineup, ancient Israelite shepherd boy David on left with curly brown hair, a smiling Esther with rich purple veil and detailed gold crown in center, aged apostle Paul with trimmed gray beard and a rolled parchment on right. Behind them warm sandstone Jerusalem on a hill, bright clear blue sky, gold motes and soft shafts of sunlight. Big expressive warm eyes, dimensional hand-painted shading, vivid turquoise gold and purple. All faces in the central horizontal band so the image can be cropped to 3:1. No lettering, text, logos or UI.

R005 actualiza el modal 9 de Inicio mediante `modal_id`. La publicación 10 conserva su propia entrada en la guía y un único envío a la campana. El modal conserva los cierres históricos y su identificador de gestión. Su vigencia se renueva por al menos cuatro días al despachar el aviso. Verificado en base aislada con reintentos, sin crear una segunda ventana.

## 1.5.0 · Corazones del Camino y Puntos de Sala · R005

19/12/2026. La publicación 11 reúne el cambio de economía y la nueva recuperación de vidas. Reutiliza la ilustración de Sala en grupo. El marcador interno se mantiene. La victoria entrega 10 Puntos de Sala, con un máximo inicial diario de 100 y sin abono al ranking global. La revisión editorial y los bancos se conservan. [Informe, administración, migración y pruebas](BALANCE.md).

## 19/12/2026 · Mantenimiento local de audio y PWA

Motor Web Audio 17, Cámara y Forja 6 y caché 89. Continúa la versión pública 1.5.0 · R005 · #11. Esta revisión interna mantiene el historial de avisos sin cambios. [Arquitectura, memoria, pruebas y procedimiento de entrega](AUDIO.md).

## 19/12/2026 · Indicadores locales del HUD

Perfil, Inicio y Premios avisan de entregas disponibles. El Pase del Reino mantiene la barra llena hasta reclamar. Comprobado con `php tests/progression.php` y en Chrome con cuentas de prueba a 320, 390, 430 y 1366 px. Se probaron dos metas consecutivas, un premio de rango y dos logros en bloque. Caché 90. Sin publicación, migración ni avisos globales.

## 19/12/2026 · Presentación de premios y Centro de Jugadores en local

La revisión de caché 94 incluye cartas de compañero, ascensos con el importe de Sabiduría, paneles ilustrados de premios y previsualización administrativa. El Centro de Jugadores incorpora una acción individual auditada para retirar premios reclamados y permitir una nueva reclamación. [Alcance, pruebas y entrega](REWARD_SHOW.md). Sin cambios en el historial público, avisos, base de producción ni banco de preguntas.

## 19/12/2026 · Publicación de audio, HUD y premios en InfinityFree

Publicadas las revisiones locales anteriores sobre 1.5.0 · R005 · #11. Se desplegaron 55 archivos distintos, incluidos Web Audio 17, los indicadores de premios, el Pase, las presentaciones de desbloqueo y la gestión individual de premios. Tras comprobar la revisión 94 se corrigió la zona táctil de la carta en ventanas bajas. El juego y el estudio cargan `reward-show.css?v=6`. El Service Worker publicado usa `camino-reino-pwa-v95`.

Se verificó el ZIP SQL del titular (96 tablas) y se preparó una copia de reversión del código desde Git `ce992f9`. Sin migración SQL, cambios editoriales, retiradas de premios ni avisos globales. Ver [pruebas y precauciones de reversión](REWARD_SHOW.md) y [validación de audio](AUDIO.md).

## Preparación inicial · Colección de apariencia

Se prepararon 20 marcos, 40 títulos, 20 paisajes y 10 estilos de estrellas. Incluye [taller, inventario y procedimiento de publicación](APARIENCIA.md), conservación de claves, selección directa en la colección, reclamación y equipamiento atómicos, exportación de estandartes con nombre, marcos ampliados, fondo en el HUD y medias estrellas. Se ajustó el centrado de los marcos sobre el retrato en la vista previa, el perfil y el HUD superior sin cambiar su tamaño. Las 16 metas del Pase suman una pieza de apariencia a su premio base. Con los efectos incluidos, se distribuyeron 19 piezas en los cofres, 58 en metas y logros, y 5 en la bienvenida. Se conserva la propiedad previa y se pueden recuperar piezas de metas ya cobradas. Economía muestra cada vínculo y el Taller permite editarlo. Los 40 títulos incluyen el nombre ilustrado con ImageGen. El perfil da más espacio a Mi apariencia y se retiraron de esa pantalla el desplegable de beneficios y el botón Inventario. Se mantienen las bonificaciones y la bolsa. En el HUD superior, el estandarte se alinea con el nombre y alterna con el nivel cada tres segundos sin superposición, incluso al cambiar de título. La transición ahora incluye fundido y desplazamiento suave con una alternativa para movimiento reducido.

Se renovó Lluvia del firmamento y se incorporaron siete efectos de personaje con [ilustraciones y condiciones de obtención](APARIENCIA.md). Se pueden probar en el vestidor, equipar desde la cuadrícula y editar en el Taller. Los efectos se ven en el perfil y al superar un nivel. Se añadió una prueba de perfil y de victoria y un filtro por origen. Las metas de una misma actividad se reparten en hitos distintos. Almendros en flor y Llamas de Pentecostés acompañan las metas de 1.000 y 30.000 XP del Pase. Celestial y Victoria pasan a los 5 y 20 niveles perfectos. Se conserva la propiedad anterior, sin migración SQL. Se validaron catálogo, equipo, premios, victoria y alternancia del HUD en local. La revisión local de caché es 100. La versión pública y los avisos permanecen intactos.

## 21/12/2026 · Publicada 1.6.0 · R005 · #12

La [guía pública](https://caminoalreino.gt.tc/documentacion) pasó de 1.5.0 a 1.6.0 y el Service Worker de v95 a v102. Las 98 piezas se distribuyen entre 16 metas del Pase, 19 sorteos, 53 metas, 9 logros y una edición limitada. La presentación incorpora dos voces, tiempos propios para Peregrina y Peregrino, movimiento de boca y control de escucha. Se registraron 39 premios pendientes para 5 cuentas. El regalo Joven explorador se activó el 21 de diciembre y admite confirmaciones hasta el día 25 inclusive, hora de Colombia.

Se publicó un solo aviso, «Tu colección del Reino», con el paisaje Jardín del Edén. Se comprobó el modal en Inicio y el registro de 8 destinatarios para el envío 12. El [informe de producción](AGRADECIMIENTO.md) detalla las copias, la migración, los controles, las limitaciones y la reversión.

## 21 de diciembre de 2026 · Ajustes locales posteriores a 1.6.0

Pendientes de publicación. Caché del Service Worker preparada en v103. Se mantiene la versión pública y el historial de envíos. Este ajuste no crea avisos de lanzamiento ni requiere migraciones.

- Corrección del espacio reservado a los marcos de perfil, clasificación y vistas sociales. Actualización del diario y la bolsa en Premios. El podio presenta los premios de los lotes por turnos, con pausa, miniaturas y controles. Se conservan las presentaciones de personajes y ascensos. Ver [Game UI Kit](GAME_UI_KIT.md).
- Inicio y la campana comparten la misma consulta. Con el juego visible se vuelve a consultar tres segundos después de cada respuesta, o siete con ahorro de datos. Al recuperar visibilidad o conexión se comprueba de nuevo. Los errores espacian los intentos hasta un minuto. Las invitaciones y solicitudes nuevas actualizan la campana y su lista abierta.
- El parámetro `watch` de `get_notifications.php` compara una huella privada por jugador de los últimos 50 avisos, su programación y lectura, el estado de la sala y las solicitudes pendientes de amistad y clan. Si coincide, devuelve HTTP 204. La sincronización completa se fuerza cada 30 segundos aproximadamente y al abrir la campana o responder. Las consultas intermedias omiten la escritura de presencia en `db.php` y conservan los controles de sesión. No se usa Firebase ni se piden permisos de notificación. No hay entrega en segundo plano.
- Validación local con Chrome y datos simulados en 320, 360, 390, 430 y 1280 px. Pruebas de presentación, apariencia, recuento de avisos, respuesta 204 y rotación. La consulta de huella se probó con tablas temporales de MariaDB, incluidas altas de solicitudes, aislamiento de cuentas, cambios de sala, lectura y programación. Al desplegar, mantener las credenciales del hosting y comprobar con dos cuentas la latencia real y la carga del servidor.
