# Camino al Reino Game UI Kit

## Campaña · 2 Samuel completo

R009 presenta a [David ante Jerusalén](../imgs/mobile/dispatch-2-samuel-v1.webp) en el aviso y el historial. WebP de 960 × 540 px y 125.238 bytes. El rostro, la corona y la ciudad ocupan la zona central para el recorte móvil. El texto y las acciones se muestran fuera de la ilustración. Referencia de continuidad visual `dispatch-samuel-v1.webp`. Original de ImageGen `exec-a3a776b0-9dcd-4a6e-b566-c4d02f8fda75.png`.

> Create a new wide horizontal 16:9 full bleed announcement illustration for Camino al Reino, the sequel banner to the reference. Reference only for style and identity of David. Same luminous painterly cartoon 3D storybook finish. David is now a grown young king with the same curly auburn hair, short auburn beard and kind brown eyes, wearing a beautiful modest gold crown, rich teal tunic and crimson mantle with gold trim. Waist up just left of center, three-quarter view facing right, he smiles thoughtfully and rests one hand on his heart as he looks toward the sunlit honey-colored ancient walled hill city of Jerusalem on the right. Warm late afternoon light, clear turquoise sky, a few white doves in flight, soft distant mountains, olive foliage framing upper corners. The face, crown and city are in the central 70 percent width and central 75 percent height for mobile cropping. Clear appealing silhouettes, no lettering, no logos or UI, no instruments, no sheep, no modern architecture, no domes.

## Campaña · 1 Samuel completo

R008 reutiliza el mismo [arte de David](../imgs/mobile/dispatch-samuel-v1.webp) en el modal y el historial. WebP de 960 × 540 px y 120.478 bytes. Los textos y las acciones permanecen fuera de la imagen. Referencia del catálogo `david-still-v1.webp`. Original de ImageGen `exec-9fc1cbbd-94b0-4c20-bde7-0c73fb5cbad6.png`.

> Create a wide horizontal 16:9 mobile game announcement illustration for Camino al Reino, polished luminous biblical cartoon in exactly this game's style. Same David from reference with his curly auburn hair, tan headband, gold vest and turquoise tunic, waist up in center-right, playing his small wooden lyre, gentle smile, eyes looking to the left where a small white lamb listens at his elbow. Framing olive tree, golden hillside of Bethlehem, sheep in meadow, distant stone houses, beautiful layered hills at golden hour with beams of sunlight and teal sky. Strong silhouettes, bright painterly 3D storybook finish. Keep face, lamb and lyre inside central horizontal band, full bleed, no lettering, logos, borders or UI.

## Kingdom Pulse 2.0 · Diseño y pruebas

El diseñador usa tarjetas de dos columnas en escritorio y una en móvil, con vista compacta o expandida. El título y el mensaje deben entenderse sin ilustración. Los botones de la maqueta son rótulos de ejemplo. Android decide cuáles se muestran. Las escenas de 554 × 274 px y la máscara de campana de 96 × 96 px se guardan en [pulse](../imgs/mobile/pulse). El catálogo de personajes proporciona los retratos. No precargar la biblioteca. Ver [fuentes y validación](KINGDOM_PULSE_2.md).

## Kingdom Pulse · Preferencias y avisos

El [interruptor de Ajustes](../includes/pulse.php) incluye una campana SVG, un estado escrito y un control con dos posiciones. Toda la fila es pulsable. Permite usar el teclado, mantiene el foco visible y muestra el estado del dispositivo actual. El movimiento de la perilla respeta la preferencia de movimiento reducido. El [diálogo de Inicio](../js/pulse.js) presenta una sola acción dorada y espera a que terminen los avisos de bienvenida. La [ilustración original](../imgs/mobile/pulse-invite-v1.webp) se carga bajo demanda en WebP de 828 × 466 px. Fondo completo, sin texto incrustado. Mantener el título sobre la unión del paisaje y el pergamino. El botón y el texto siguen disponibles si la imagen falla. Los destellos y la entrada respetan movimiento reducido en [pulse.css](../css/pulse.css).

<details><summary>Fuente y prompt de ImageGen · Avisos del Reino</summary>

Wide landscape 16:9 original hero illustration for the Spanish biblical adventure mobile game Camino al Reino. One edge-to-edge magical scene only, an in-game announcement about receiving mobile notifications. Absolutely NO TEXT, no letters, no numbers, no logo, no frames, no UI copy. Polished AAA family-friendly mobile game key art, painterly cartoon 3D with rich dimensional forms, strong graphic silhouettes, bright warm rim lighting, clean crisp detailing readable when reduced to 340 pixels. Center stage: an oversized very recognizable smartphone upright, tilted 10 degrees, in a thick glossy royal-blue and gold beveled case, bright blue screen. A big beautiful golden notification bell with a glowing red alert dot bursts OUT of the phone screen, ringing, accented with two small curved golden ringing marks. To the left a cute joyful white messenger dove in flight with spread wings, carrying a tiny sealed parchment scroll in its beak, looking toward the bell. To the right near the phone base a jewel-blue gift box with a lavish golden bow. A few four-point star glints and a swooping trail of light tie the three together. They sit against a sapphire-to-turquoise blue sky with fluffy ivory clouds, heavenly sunshine and golden rays behind the bell, a softly painted sunlit hillside ancient Jerusalem with sandstone towers on the far right and green olive tree branches at the outer corners. Make the bell the clear star, charming high-end bespoke game splash art. Compose as a compact triangular group keeping all main objects within central 85% width and 84% height, full silhouettes, no cropping. No text whatsoever. No mockup or composite, no borders.

</details>

El selector de pruebas de Kingdom Pulse presenta categoría, variante y vista previa con destino y etiqueta de prueba. En pantallas pequeñas se apilan los selectores. El botón de envío se separa de invalidar y desvincular. La vista de [administración](../admin/pulse.php) sigue el tema global de DEKLAN STUDIO. Su símbolo de pulso es un trazado SVG original dentro de la cabecera. La gráfica usa barras HTML y etiquetas legibles. Ningún componente solicita permisos al cargarse. Ver [arquitectura, variantes y pruebas](KINGDOM_PULSE.md).

## Administración · Modo oscuro

En [Estudio de diseño](../admin/design-studio.php#principles), el interruptor **Modo oscuro** está bajo el buscador del menú lateral. En móvil se accede con el botón de menú. Admite clic, toque, Intro y Espacio. El control mide al menos 44 px de alto y omite la transición con movimiento reducido.

Las vistas administrativas cargan [theme.php](../admin/includes/theme.php) en la cabecera y [navigation.php](../admin/includes/navigation.php) al comienzo del panel. El tema oscuro es el predeterminado. La clave local `camino.admin.theme` guarda `dark` o `light` por navegador y origen. Las pestañas abiertas y el historial recuperan la elección. Si el navegador bloquea el almacenamiento, el interruptor funciona en la página actual.

La [paleta del panel](../admin/css/admin-theme.css) distingue el fondo azul noche, las tarjetas elevadas y los campos. Usar azul para acciones, dorado para selección, verde para confirmación y coral para alertas, siempre con una etiqueta. Conservar el arte original de las vistas del jugador. Los espacios independientes de DEKLAN STUDIO mantienen su propio tema oscuro.

## DEKLAN STUDIO · Espacio de desarrollo

El [mapa editorial](../admin/js/editorial-flow.js) dibuja las rutas con SVG y botones accesibles. Cada etapa lleva un pictograma vectorial original. La conexión activa se ilumina, las cuatro alternativas convergen en Validación y los bloqueos abren una ruta de corrección hasta Redacción. Los controles del mapa comparten el reproductor del expediente. La vista estrecha usa dos columnas, desplazamiento táctil y centrado en la intervención actual. Con movimiento reducido se mantienen las flechas estáticas y el centrado inmediato.

El [centro y el portal](STUDIO_PLATFORM.md) usan el logotipo corporativo existente, fondo #0D1117, blanco #F7F8F7 y azul #B8DCEB. Componentes en `css/platform.css` e `includes/studio-workspace.php`. El mapa de operaciones usa iconos SVG originales en línea, navegación por teclado, acercamiento y arrastre. El recorrido de producción destaca en ámbar las dos fuentes simuladas, en azul las etapas editoriales y en verde los controles locales. Texto y estados acompañan el color. El panel lateral pasa arriba en móvil. El movimiento reducido desactiva destellos y desplazamiento de líneas. La presentación sigue permitiendo pausar o elegir etapas. Sin recursos externos ni cambios al HUD del juego.

## Balance · Corazones del Camino y Puntos de Sala

[Ventana de recuperación](../js/campaign-hearts.js) y [estilos](../css/balance.css). El HUD y el mapa abren un diálogo sobre el paisaje del Reino. Corazones dorados y rojos, huecos grises, contador, barra, pergamino de Sabiduría y ofertas. El botón verde permite esperar. Para una compra múltiple, cada corazón pasa del gris al rojo en 400 ms con 440 ms entre inicios. El sonido de estrella acompaña cada aparición. La celebración termina con destellos. Con movimiento reducido se actualiza todo al instante.

[Moneda de Sala](../imgs/mobile/sala/points-v1.svg) es un SVG original de 96 unidades, con estrella y libro sobre esmalte azul, borde de oro y fondo transparente. El propio archivo es la fuente. Se muestra junto al saldo, al interruptor y al resultado. La ficha se encuentra en Estudio de diseño → Componentes y estados. [Reglas y pruebas](BALANCE.md).

## Centro de Sala · Vista interactiva

[Centro de Sala](../admin/sala.php) comparte [la espera](../includes/room-lobby.php) y [el combate](../includes/room-arena.php) con el juego. El simulador usa la portada de Sala, el escudo VS y los retratos de `data/characters.json`. En grupos, las tarjetas se distribuyen en filas y el marcador destaca la posición propia o la meta de clan. Comprueba el caso de dos y el de diez participantes en el selector de 320, 390 y 430 px. [Reglas y controles](SALA.md#centro-de-sala).

**Producción de Sala** usa las tarjetas de categoría, los iconos y los estilos de Centro de Sala. El medidor distingue avance técnico de publicación. Las celdas muestran cantidades, porcentajes y faltantes, con acceso directo a los filtros. Los 66 libros están en un desplegable de cobertura. Los borradores se prueban en el simulador privado. [Banco oficial](SALA.md#banco-oficial-de-sala--desarrollo-local).

### Personajes en Sala · R005

[David, Ester y Pablo](../imgs/mobile/dispatch-sala-personajes-v1.webp) ilustran el aviso #10 en Inicio y en la Guía. Composición horizontal, con texto fuera de la ilustración. [Fuente y descripción de generación](RELEASES.md).

### Música y Sala

[La lira y el libro](../imgs/mobile/dispatch-musica-v1.webp) acompañan la publicación 1.4.0. Conservar los rostros en el recorte móvil y mantener el título fuera de la imagen. [Fuente y prompt](RELEASES.md#140--música-efectos-y-banco-de-sala--r004--publicación-9).

### Portada de Sala para grupos

El aviso de la versión 1.3.0 usa [la ilustración de los cuatro viajeros](../imgs/mobile/dispatch-sala-grupos-v1.webp) en el modal de Inicio y la Guía. Los rostros ocupan la franja central para que se distingan en móviles pequeños. [Fuente y descripción de generación](RELEASES.md#130--salas-de-grupo-y-clanes--r003--publicación-8).

### Patio y presentación de participantes

[RoomStage](../js/room-stage.js) y [sus estilos](../css/room-stage.css) componen la cinta con título curvo, el distintivo de clan y las formaciones de la espera y la cuenta atrás. Usan el jardín de personajes, el salón del ranking, la cinta de victoria y el cuerpo completo del catálogo de personajes. La corona identifica al anfitrión y la placa dorada al jugador actual. Las animaciones de entrada y de invitación respetan el movimiento reducido.

Los cinco [SVG de Sala](../imgs/mobile/sala/) son dibujos vectoriales originales con fondo transparente. Cada archivo es la fuente editable y también el recurso de producción. `plinth-v1` sostiene al personaje, `copy-v1` permite reconocer el código, `adjust-v1` identifica los ajustes, `clock-v1` indica la duración y `laurel-v1` enmarca la cuenta atrás. Se pueden inspeccionar en **Estudio de diseño → Patrones en contexto**.

La espera mide el espacio entre las dos barras del juego. Usa una fila hasta cuatro participantes y dos filas centradas entre cinco y diez. En pantallas bajas compacta los controles de grupo. En duelo comprueba que el escudo VS queda entre los personajes. Para la prueba de clan revisa también la meta del equipo al iniciar.

## Sala · Marcador y respuestas

El [escudo VS](../imgs/mobile/icons/duel-v1.svg) es un dibujo vectorial original de estrella, alas doradas y esmalte azul. El SVG transparente es la fuente editable y el recurso final. Comparte su uso entre el acceso a Duelo y el centro del marcador. En cooperativo se sustituye por el estandarte de clan. Los retratos se resuelven desde el catálogo de personajes.

[Combate](../app/pages/combate.php) combina el salón ilustrado y los dos colores de equipo con tarjetas de pergamino. El tiempo lleva un valor numérico y una barra. Los aciertos y fallos usan símbolo y color. La franja de oportunidad se cierra sin tapar las respuestas. A poca altura, las opciones se reparten en dos columnas. Al pedir movimiento reducido se omiten las animaciones del emblema, los botones y el reloj. La cuenta atrás y los resultados usan el [salón](../imgs/mobile/ranking/hall-v1.webp), la [cinta](../imgs/mobile/victory/ribbon-v1.webp) y las figuras del catálogo. La dificultad combina nombre, color y barras. La tarjeta de explicación compara la elección con la respuesta correcta y muestra el pasaje. El indicador de [puntos](../imgs/puntos-ui.webp) viaja hasta el marcador una vez por ronda. Con movimiento reducido solo cambian las cifras y los estados. [Reglas de Sala](SALA.md).

[Portada del anuncio de Sala](../imgs/mobile/dispatch-sala-v1.webp) · Encuadre panorámico de los dos peregrinos, la estrella y el libro. [Fuente y prompt](RELEASES.md#120--sala--r002--publicación-7).

## Tablón del Reino · Administración → Avisos y mensajes

El [editor de modales](../admin/modales.php) comparte la tarjeta de Inicio mediante `includes/modal-card.php` y `css/release-dialog.css`. La vista previa es local y nunca registra cierres. Se usan portadas del catálogo con recorte central panorámico, etiqueta azul, botón dorado y cierre independiente. El texto largo se desplaza dentro del diálogo. La animación de entrada respeta la preferencia de movimiento reducido.

Las ocho plantillas están en `admin/includes/notice_studio.php`. Reutilizan las ilustraciones de escriba, jardín, cámara, guías, campamento, salón, libro y paloma. Hay dos portadas adicionales para bienvenida y mensaje general. Las cargas propias se convierten a WebP de hasta 1200 px. Las portadas en uso se pueden reutilizar. Conservar `imgs/mobile/notices/` al desplegar. [Funcionamiento y pruebas](RELEASES.md#tablón-del-reino).

## Guía del Reino y anuncios de versión

- La guía en `documentacion` usa el encabezado público, la paloma mensajera, navegación fija por secciones, búsqueda y preguntas desplegables. Las ilustraciones de cada grupo proceden de los iconos del juego. En el Estudio de diseño, Avisos del Reino enlaza con la última publicación.
- El componente `includes/release-dialog.php` con `css/release-dialog.css` y `js/release-dialog.js` presenta el arte panorámico, la categoría, el resumen, las mejoras, la versión y el cierre. Se comparte entre Inicio y la vista previa de la guía. Para un aviso con destino a la guía, la ilustración, el texto y el botón dorado abren el manual. La X cierra el diálogo y la campana conserva su propia acción de lectura. Conserva la zona central del arte libre de texto. La ventana admite desplazamiento interno, cierre de teclado, controles táctiles y movimiento reducido.
- [Fuente de la paloma](../imgs/mobile/dispatch-v1.png) · [Exportación para el juego](../imgs/mobile/dispatch-v1.webp) · [Prompt y proceso de publicación](RELEASES.md)

## Presentación, instalación y firma

- `includes/public-page.php`, `css/public.css` y `includes/public-footer.php` usan la ilustración original `pilgrims-v1.webp`, las figuras de Aventura y Sala, los iconos del HUD y el lago del login. La firma `includes/developer-credit.php` se comparte con los ajustes.
- La presentación y la descarga son públicas y no enlazan al login ni a las partidas. La navegación conduce a secciones de Info o a Descarga, que comienza con Android y vuelve a Info. La aplicación instalada arranca por el manifiesto.
- En `info.php`, la ficha de lanzamiento comparte la versión y la etiqueta de `app/release.php` con la firma de Ajustes. La ficha cuenta los personajes con `published` y `character_ready`, y solo muestra las figuras de los guías iniciales. Los contadores se animan una vez al entrar en pantalla y mantienen las cifras finales con movimiento reducido. La práctica incluye justificación y el ejemplo de Sabiduría se toma de Génesis 10. Cada análisis guardado por el panel de contenido actualiza `data/public-campaign.json` desde `content_publish_campaign`. Este resumen abarca los niveles consecutivos con diez preguntas válidas y jugables hasta el primer hueco. Al publicar, incluir este JSON y dar permiso de escritura sobre su carpeta al proceso de actualización si se desea regenerarlo en el servidor.
- `includes/pwa-head.php` enlaza el manifiesto y registra el service worker mediante `js/pwa.js`. El identificador se conserva en `./index.php` y el arranque `./` abre el acceso al juego. Mantener `crossorigin="use-credentials"` en el enlace al manifiesto del mismo origen para que InfinityFree entregue JSON en lugar de la página de verificación. La PWA requiere HTTPS o localhost. En Apache, `.htaccess` define el tipo del manifiesto y la revalidación. En otro servidor, usar `application/manifest+json` para `.webmanifest` y `Cache-Control: no-cache` para el manifiesto y el worker.
- El botón azul del acceso y los enlaces de Info llevan a Descarga. El botón dorado «Instalar ahora» acompaña la versión jugable de `app/release.php`. En `js/install.js` se usa una sola vez cada aviso nativo y, si falta, se despliega la guía del dispositivo. Al abrir la guía manualmente se muestra Android de entrada. Al instalar o entrar desde el icono, se ocultan las acciones de instalación.
- Para exportar los PNG de 192 y 512 px, el adaptable de Android y el de Apple, ejecutar `php -d extension=gd tools/export-pwa-icons.php` con la fuente transparente `imgs/mobile/icons/home-logo-original.png`. El nombre del archivo adaptable es `maskable-512.png`.
- Al modificar la pantalla sin conexión o sus imágenes, incrementar la versión de `SHELL` en `service-worker.js`. La caché de instalación contiene solo la página de reintento y los dos recursos de identidad. Las páginas privadas, los datos del jugador, las API y los archivos multimedia en streaming quedan fuera.

## Área útil del juego en móvil

- `css/realm-cartoon.css` ancla el juego a los cuatro bordes de la ventana. Usar `--top` y `--bottom` para reservar las barras y los márgenes seguros una sola vez. En algunas PWA, `100dvh` puede incluir el espacio de las barras de Android.
- Inicio permanece fijo. Los modos, los cuatro accesos y el indicador de regalo se dimensionan con el alto del contenedor `home`. Las pantallas desplazables reservan espacio al final del contenido. En Sala, el teclado puede redimensionar el área de juego.
- Probar a 360 × 716 con una pantalla de 360 × 800, a 320, 390 y 430 px de ancho, con márgenes seguros y en escritorio. Verificar los rótulos de Recompensas y La Palabra, la tarjeta de código de sala completa al final del desplazamiento y las pestañas de Premios tras girar el dispositivo.

## Acciones del campamento de clanes

En `clanes.php`, la fila `.clan-menu` une la ilustración del campamento con el pergamino. El botón azul permite explorar y el dorado permite fundar un clan. Los miembros ven sus dos accesos y los líderes tienen un tercer botón verde. Cada acción conserva un rótulo visible y una zona táctil que abarca toda la pieza. En movimiento reducido se omiten el desplazamiento del botón y el balanceo del estandarte.

`js/clans.js` compone la fila según el rol y `css/clans-mobile.css` define el relieve, el foco y los tamaños compactos. Se reutilizan los WebP transparentes de `imgs/mobile/clans/` y `imgs/mobile/icons/`. Las fuentes originales se documentan en `output/mobile/clans/`.

## Campaign Cinematic System · Génesis y Mateo

La apertura comienza con «¡Bienvenido!» o «¡Bienvenida!» según el perfil. En el diálogo `comienzo`, la marca `testament` presenta el título configurado a los 1,55 s con Peregrino y a los 1,67 s con Peregrina. La marca `genesis` revela el subtítulo a los 3,72 s y 4,03 s respectivamente. Las dos marcas siguen la reproducción, incluso al pausar y repetir. En modo lectura aparecen juntas al mostrar el segundo diálogo. Al retomar un diálogo posterior se muestra el encabezado completo.

En Ajustes → Introducciones y cinemáticas, `admin/cinematics.php` publica los interruptores, guiones, orden, gestos, guías, textos de acción y mezcla. Las pruebas usan POST con sesión de administrador y CSRF. La prueba individual reproduce la grabación oficial, aunque esté desactivada para el juego. El modo de pruebas repite introducción y pista solo en esa sesión. Solo las muestras abiertas desde Administración regresan al panel, sin registrar visitas para logros, intentos, estados de introducción ni desbloqueos. Los reinicios personales afectan exclusivamente a quien los pulsa.

- **Composición.** `camino.php`, `css/campaign.css` y `js/saga/campaign.js` comparten guía, títulos, campanas y cortina de nubes con el paso de Malaquías a Mateo. El Edén usa `imgs/mobile/world/v4/genesis-dawn-v1.webp` optimizado para móvil. Se conservan el PNG de ImageGen y el prompt en `output/mobile/saga/cinematics/`. Belén usa `bethlehem-v1.webp` del mismo directorio de fondos y conserva el mensaje de exploración si aún no se ha llegado a Mateo. Al desactivar la transición se mantienen las reglas de acceso del mapa.
- **Narrative Dialogue System.** Título de Trebuchet MS en marfil y oro #FFCF39 sobre azul profundo. El nombre en azul se superpone al pergamino #FFF2D6 con texto #183E59. Una copia invisible del texto completo mide la burbuja antes de hablar. Así se ajusta a cada intervención sin desplazar líneas ya leídas. Indicadores dorados, acceso opcional al siguiente diálogo y botón final ámbar. La luz, las partículas y los emblemas acompañan al guía y respetan movimiento reducido.
- **Adventure Onboarding System.** Solo al entrar en Camino o Aventura por primera vez con sesión. El servidor excluye cuentas con nivel superior a 1 o registros de progreso, salvo reinicio personal explícito. Se retoma el diálogo en curso desde el inicio de su audio. Las conversaciones completadas u omitidas no se repiten.
- **Contextual Tutorial System.** El sistema de guías de Peregrino sustituye la pista azul. Conserva las decisiones previas guardadas con la clave `first_level`.
- **Persistencia.** En una instalación nueva ejecutar `php php/migrations/campaign_cinematics.php` antes de abrir el panel. La migración es idempotente. `campaign_cinematics` versiona la configuración. `campaign_onboarding` separa jugador y clave con estados `not_started`, `in_progress`, `completed`, `skipped`, paso y generación de reinicio. Las escrituras en `php/api/campaign.php` ignoran pasos anteriores y eventos de generaciones antiguas. Para otra pista se añade su clave al servidor y se enlaza al elemento real una vez montado.

### Entrada a los niveles de aventura

El objetivo de la guía abre el mismo `#level-preview` que el resto del mapa. Se puede cerrar sin gastar un intento. Los enlaces de aventura en Camino y en los resultados comparten `js/level-entry.js` y `css/level-entry.css`. Una apertura circular descubre el amanecer de Génesis, la Biblia azul y nubes laterales. Se reutilizan los WebP `genesis-dawn-v1`, `bible-v1` y `cloud-v2`. No hay vídeo ni solicitudes adicionales de preguntas.

La señal de una sola lectura en `sessionStorage` conserva únicamente nivel y hora durante el salto de página. La escena se retira en `adventure-ready`, también si falla la carga, con una espera máxima de 1,6 s en destino. Movimiento reducido y enlaces en pestaña nueva conservan la navegación directa. No se aplica en Sala ni en las muestras del administrador.

### Peregrina · guía del perfil femenino

Camino lee el campo `sexo` del perfil, independientemente del personaje equipado. La opción automática usa Peregrina con `femenino` y Peregrino en los demás perfiles. Las configuraciones anteriores a la versión 3 que traían Peregrino fijo de fábrica pasan a la opción automática sin modificar la cuenta ni los registros de avance. En una vista previa, la elección de narrador es temporal y solo se acepta con autorización administrativa y CSRF.

El atlas `peregrina-idle-v1.webp` tiene ocho posiciones de boca propias. La mano se encuentra en (265, 198) sobre el fotograma reflejado de 320 × 440. Se usa el mismo cayado articulado con una máscara adaptada a la silueta. El primer gesto apunta al libro a los 8,98 s y el segundo al rayo a los 1,50 s. Las transcripciones, las pausas, la intensidad cada 40 ms y los gestos se guardan en `variants.peregrina` de `data/character-voices.json`. Solo se envían al reproductor los datos de la guía correspondiente.

En `sonidos/dialogos/peregrina/`, las grabaciones de bienvenida, misión y desafíos preceden a `comienzo.mp3`, que contiene la despedida. Los tutoriales usan `primer paso.mp3` y `desafio de sabiduria.mp3`. La segunda intervención usa `genesis.mp3` con marcas de tiempo y envolvente propias para presentar el Antiguo Testamento y Génesis. No se sustituye una grabación ausente por la del otro narrador.

### Peregrino Guide System

En `admin/guides.php` se publican los interruptores global, individual y de narración. El volumen se comparte con las cinemáticas. Cada administrador puede reiniciar una o ambas guías de su cuenta. Solo un POST de vista previa con permiso vigente y CSRF puede devolver al panel. Entrar desde el juego, también al ensayar en la sesión del administrador, conserva la navegación normal. En una muestra no se abre la partida y no se escriben logros ni avance.

| Escena | Clave persistente | Objetivo real | Momento del gesto |
| --- | --- | --- | --- |
| `campaign_first_step` | `first_level` | Portada del nivel 1 tras completar u omitir la introducción | 8,74 s de `peregrino_primer paso.mp3` |
| `first_wisdom_challenge` | `first_wisdom_challenge` | Rayo del primer nivel especial publicado y alcanzado | 1,46 s de `peregrino_desafio de sabiduria.mp3` |

Las voces originales están en `sonidos/dialogos`. El catálogo `data/character-voices.json` registra sus segmentos y la envolvente de energía. `data/peregrino-guides.json` ordena cada explicación por prioridad y define pantalla, disparador, clave, selector, textos por fragmento, efecto, pose, marcas, acción y política. La condición se resuelve en `campaign_guide_queue` con el progreso de la cuenta y el catálogo procesado por `wisdom_map`. Para incorporar una mecánica nueva, declarar su condición y elegir el elemento real que debe recibir el toque. Conservar la clave de estado aunque cambie el nivel. No publicar preguntas ni respuestas en este catálogo.

`js/saga/peregrino.js` espera a que terminen las cortinas, diálogos y celebraciones, centra el nivel y mide la portada o el rayo con el mapa ya montado. `ResizeObserver` y los eventos de desplazamiento actualizan el foco, la posición del guía y el ángulo entre la mano y el objetivo. El cayado SVG de `camino.php` gira sobre la mano del sprite reflejado. Las poses de saludo, mirada, reflexión, sonrisa y alegría, el parpadeo y la boca proceden del mismo atlas y reproductor de la introducción. `css/peregrino.css` aporta el foco azul nocturno, halo de oro, partículas ámbar, distintivo y variantes para pantalla horizontal y movimiento reducido.

La voz usa `CharacterVoice.create` y los controles de `includes/campaign-controls.php`. El fondo musical se atenúa al hablar. Sin MP3 o con sonido desactivado, se leen fragmentos completos en el mismo pergamino, con avance automático o por toque. El nivel recibe el foco del teclado. Pulsar Intro o tocar el libro abre la ficha del nivel. Solo al confirmar se inicia la partida. Escape u Omitir cierra la guía. Una interrupción durante la narración permite repetirla al volver. Al terminar se guarda como completada y el objetivo permanece iluminado hasta interactuar. Si ya se superó la mecánica se omite la presentación, salvo reinicio personal expreso.

### Character Voice & Dialogue System

La lista ordenada en `data/campaign-cinematics.json` define id, texto, gesto, expresión, modo de conversación, eventos en segundos, nota de entrada, escala musical y comportamiento final. El destino de la apertura es la pista del mapa. El catálogo de personajes sigue siendo `data/characters.json`. La biblioteca `data/character-voices.json` asocia cada id con personaje, ruta web, duración decodificada, segmentos y envolvente. Conservar originales y usar nombres estables del tipo `personaje_escena.mp3` para nuevas incorporaciones.

| Diálogo | Original en sonidos/dialogos | Duración |
| --- | --- | --- |
| bienvenida | peregrino_bienvenida.mp3 | 11,00 s |
| comienzo | peregrino_el comienzo.mp3 | 12,36 s |
| mision | peregrino_mision.mp3 | 14,92 s |
| desafios | peregrino_desafios.mp3 | 14,21 s |
| aventura | peregrino_comienza la aventura.mp3 | 13,09 s |

Las cinco pistas son las grabaciones oficiales de Peregrino suministradas para el juego. Si se modifica una transcripción o se elige otro personaje, se ofrece lectura sin sustituir la voz. Restaurar el texto oficial y elegir Peregrino vuelve a asociar la pista. La biblioteca del panel permite comprobar archivo, duración, reproducción y escena individual.

`js/saga/voice.js` decodifica la pista activa y anticipa solo la siguiente, salvo ahorro de datos. El reloj de Web Audio controla los segmentos [inicio, fin, cantidad de palabras] y los eventos. Cada frase interpola la aparición de sus palabras según su longitud. La amplitud RMS en ventanas de 40 ms controla la boca, con posición propia para cada una de las ocho poses de `peregrino-idle-v1.webp`. Es sincronía aproximada por energía, sin reconocimiento de fonemas. El reposo conserva parpadeo y respiración. Los efectos de estrella, rayo, regalo, compañero y logo usan el arte del juego.

El mezclador usa la pista existente `nivel_genesis.mp3`. Durante la narración la música baja suavemente al 20 % del volumen de escena y vuelve al nivel normal al acabar o pausar. Se respetan las preferencias de música, efectos y silencio de voz. Solo hay una fuente de diálogo activa. Repetir reinicia voz, texto y eventos. Un toque en la burbuja revela el texto, otro adelanta. Las líneas automáticas avanzan 820 ms después del final real, con 2,15 s de despedida en la última. Si falta la voz o se bloquea el audio se ofrece el texto completo durante el tiempo de lectura y, cuando procede, el botón Escuchar. Ocultar la pestaña pausa la cuenta y la voz. Omitir, salir o terminar libera los recursos. Tras las nubes se recupera la música del mapa.

## Bienvenida con personaje

La portada de regreso usa `app/pages/login.php`, `includes/auth-screen.php` y `css/auth.css`. La sesión o la credencial de dispositivo válida proporciona el personaje y el nivel actuales. La ficha de bienvenida superpone la figura del catálogo a la izquierda del paisaje y el nombre a la derecha. Al pulsar Entrar se conserva la validación del servidor y se rota el acceso guardado.

`js/characters/welcome.js` entrega una sola ficha a IdleStage y evita consultar la colección privada desde el acceso. El recurso estático se mantiene al ahorrar datos o reducir movimiento. La tarjeta no concede desbloqueos ni muestra el correo. El selector de cuenta, registro y olvido del dispositivo conservan formularios POST independientes.

## Acceso desde la web y la PWA

Logo sobre la tarjeta de acceso y fondo del lago de Galilea en `imgs/auth/galilee-v1.webp`. Fuente de ImageGen y prompt en `output/auth/galilee/`. El engranaje y el panel inferior de música y efectos se comparten con el HUD desde `includes/game-settings-button.php` y `includes/game-settings-panel.php`.

La raíz y `index.php` muestran el acceso con el logo oficial. `info.php` presenta Aventura, Sala y Tesoros, con una pregunta de práctica de Génesis que no modifica la partida. `descarga.php` ofrece la instalación nativa cuando el navegador la permite y los pasos para Android, iOS y escritorio. La opción «Guardar sesión en este dispositivo» permite volver durante 30 días. El saludo muestra el nombre del jugador y espera a que pulse «Entrar». Al cerrar sesión, la bienvenida conserva el acceso guardado. «Entrar» ocupa la primera fila. Debajo, el retrato y el mapa identifican los botones para cambiar de cuenta y registrarse, dispuestos en dos columnas. El control para olvidar el dispositivo ocupa su propia fila. Para otra instalación, ejecutar la migración idempotente `php/migrations/device_sessions.php` antes de actualizar el login. El service worker usa `offline.html` al perder la conexión.

## Camino · paisajes continuos V4

- Génesis conserva el panorama original. Éxodo conserva el mar y el Sinaí e incorpora el desierto entre ambos. Cada libro hasta Mateo tiene su propio paisaje. Desde Marcos se mantienen los escenarios de reserva. El arte es cartoon bíblico, sin rutas ni interfaz pintada.
- Fuentes de ImageGen en `output/mobile/saga/continuity/sources/`. Los archivos `art-prompts.json` y `scroll-prompts.json` documentan las dos series. Cada lámina `scroll` contiene tres panoramas en orden bíblico, de izquierda a derecha y de abajo arriba. Las cuatro láminas `terrain` proporcionan 38 uniones. Cada unión se divide en dos partes contiguas para libros vecinos. Las nubes entran desde los laterales y dejan libre el centro.
- Para reconstruir desde cero, en `output/mobile/saga/continuity` ejecutar primero `build.py` (base V3) y después `node build-scrolls.cjs` (Node con sharp 0.34.5 únicamente durante el empaquetado). Para actualizar los atlas basta el segundo paso. Se conservan las coordenadas lógicas de 724 px y las nuevas franjas WebP tienen 480 px físicos. La PWA carga solo las franjas cercanas. Revisar `books-1.jpg` a `books-3.jpg`, `geometry.cjs` y `verify-scrolls.cjs` con Playwright.
- Paso de testamento en `camino.php#malaquias`. Al pedir Mateo desde Malaquías por flecha, gesto o atlas, `#testament-crossing` abre la ilustración nocturna de Belén. La estrella se sitúa al 50 % del ancho y 18,7 % del alto. Al confirmar, la escena cubre la carga de Mateo. Al volver o pulsar Escape, las nubes cubren el diálogo y se abren en el mismo punto de Malaquías. El acorde respeta `soundEnabled` y el modo de movimiento reducido omite los desplazamientos. El recurso `imgs/mobile/world/v4/bethlehem-v1.webp` se usa solo al abrir el anuncio.
- En `.testament-conversation` aparece de medio cuerpo Peregrina o Peregrino según `users.sexo`, independientemente del avatar equipado. Se reutiliza el catálogo de personajes. Solo se monta el `IdleStage` del guía visible durante el diálogo. Invitados, ahorro de datos y movimiento reducido usan el póster. El saludo de exploración se sustituye por la felicitación de los 39 libros cuando el progreso ya permite entrar en Mateo.
- En el inicio de cada libro, cuatro capas del recurso transparente `cloud-v2.webp` flotan sobre la entrada del sendero y dejan visible la primera estación. Las uniones interiores conservan las nubes laterales. Al viajar entre libros, cinco nubes cruzan el mapa y se retiran después del cambio de paisaje. Con movimiento reducido el cambio es inmediato. Los nombres de tramo se conservan en las etiquetas accesibles de las regiones.
- Contrato de escenarios: `data/saga-landscapes.json` contiene perfiles, alturas, posiciones de cortes, uniones y fuentes. `php/includes/journey.php` asigna perfiles a los 66 libros sin modificar niveles ni progreso. Los títulos narrativos siguen en `data/saga-regions.json`.
- `js/saga/model-v3.js`: geometría responsive, 30 estaciones por libro y coordenadas independientes del arte. `scenery-v3.js`: franjas virtualizadas y sendero ancho en serpiente; solo se montan las franjas visibles y próximas. `view.js`: nodos interactivos, estados y avatar. `css/saga-world-v3.css`: composición y nubes laterales. Movimiento reducido y pestaña oculta pausan la animación.
- El nivel actual se distingue por el halo dorado de la portada. Los libros superados muestran sus estrellas. Desde las nubes de Génesis hasta el nivel actual se usa un único acabado de oro, incluido el enlace entre libros. La capa SVG `.world-route-progress` lleva el degradado reflejado y `.world-route-reflection` repite un destello cada 184 px en 3,8 s. El reflejo se detiene fuera de vista y queda estático con movimiento reducido. El tramo pendiente conserva su color arena y sus puntos.
- Estaciones del Camino: libro azul con cruz dorada, número sobre la portada y pedestal de piedra. Fuente vectorial transparente en `imgs/mobile/world/level-book-v1.svg`. El ancho se adapta a móvil. Cada cambio de libro enlaza la salida y la entrada al 42 % del ancho, con tangente vertical común. El último libro termina en su estación final.
- Navegación libre: flechas anterior/siguiente, atlas y gesto fuerte hacia abajo al llegar al extremo superior. Visitar nunca exige superar 30 niveles. Los libros futuros se identifican como «Vista previa», sus niveles conservan el bloqueo real y «Mi nivel» regresa a la aventura actual. El servidor sigue validando el guardado de resultados. Transición con espera acotada a la decodificación del paisaje.
- Validación: capturas 320/390/430 px y escritorio, navegación, progreso inalterado, movimiento reducido, 7.920 posiciones de niveles en los 66 libros y cuatro anchuras. Pruebas y capturas: `output/mobile/saga/continuity/`. Estudio de Diseño enlaza a la pantalla real y muestra los recursos nuevos.


## Salón de Logros · organización definitiva V2 (12 diciembre 2026)

Esta sección sustituye las cifras y el tratamiento de Legado de la primera fase descrita más abajo. Referencia completa: `docs/ACHIEVEMENTS_CATALOG_V2.md` y exportación CSV; consulta administrativa autenticada en `admin/achievement-report.php`.

- 228 definiciones oficiales, 189 activas y 39 pendientes. Dieciocho áreas visibles, tres grupos plegables (Tu aventura / Aprende y colecciona / Tu identidad y comunidad). Eventos/temporadas reservado. Inicio con encabezado compacto y próxima recompensa basada en progreso real; no dibujar cientos de tarjetas.
- `css/rewards-v3.css` y `js/achievements.js` contienen el salón actual. El seguimiento, las familias, las rachas actuales y sus récords se conservan.
- Constancia (8) cuenta acceso; Días de aventura (16) cuenta días con al menos un nivel válido superado: 8 acumulados y 8 de récord de racha. Mostrar el récord no crea otra entrega por idéntica condición. Excelencia consecutiva (8) y acumulada (7 propias + meta final compartida) son áreas separadas.
- Personajes: identidades desde `data/characters.json`, nunca otra lista de assets. Los 16 originales conservan dos iniciales, 13 recompensas activas y Pedro pendiente de historial competitivo. Moisés/Éxodo, Rut/Rut y Ester/Ester usan los identificadores reales de libros. José ya tiene recursos funcionales. Propiedad previa y permisos admin se respetan en servidor. Retratos estáticos en galería; solo el detalle seleccionado carga IdleStage. Enlace directo al selector y regreso desde selector al logro concreto.
- Medallones: 66 centros de 256×256 con safe area central 76%; marco separado 320×320. Bloqueado silueta gris verdosa; bronce cálido; plata con doble borde; oro con anillo exterior. Número canónico, nombre y estrellas legibles. Galería por Testamento/grupo, panel con siguiente evolución y 12 grandes colecciones. La evolución comparada usa estado verificado y memoria local separada por usuario/generación; no entrega recompensas.
- Rareza y evolución son conceptos distintos. Emblemas provisionales: común redondeado, poco común escudo, raro doble borde, épico contorno ornamental, legendario sello superior. Las diferencias de silueta y etiquetas acompañan al color.
- Celebraciones: común breve toast, otras rarezas panel inferior; épico/legendario partículas breves, nunca permanentes. Personaje con idle existente y acción de equipar. Reclamación múltiple procesa recibos idempotentes y agrupa el resultado. Ninguna animación concede puntos. Todos los paneles son omisibles, con foco, safe area y reduced motion.
- Vitrina: tres trofeos reclamados sobre pedestales; título adquirido, integración con perfil sin rediseñarlo. Las definiciones archivadas no aparecen en la colección oficial.
- Misterios: siete objetivos y dos presentaciones compartidas. Antes de obtenerlos, backend oculta nombres, requisitos, recompensas y progreso. Seed, manifiesto, informe y fixtures no se sirven por HTTP público; informe solo para admin. No exponer secretos en textos alternativos ni atributos.
- `data/achievement-assets.json` registra 260 entradas del plan original. Los 66 centros de libro ya tienen arte. Las piezas individuales restantes conservan sus estados.
- Verificación: 320/390/430 px, tableta y escritorio; categorías, galería de personajes, detalle, filtros, colección y reduced motion. Capturas y reportes en `output/achievements/v2/`. El Estudio de Diseño ofrece accesos a las áreas reales.

Referencia visual y técnica oficial. Biblioteca ejecutable: `/admin/design-studio.php`. Gestión: `/admin/characters.php`. Consultar antes de cambiar interfaces o crear arte.

## Dirección artística

Cartoon animado bíblico, juvenil, familiar y aventurero. Referencia principal: los seis personajes originales en `imgs/mobile/characters`, el jardín del selector, los iconos sin recuadros del HUD y el mapa ilustrado. Cabezas grandes expresivas, siluetas distintas, extremidades redondeadas, contorno marrón cálido y luz superior izquierda. No usar realismo, semi-realismo, materiales fotográficos, brillos exagerados ni añadir ornamentos que oculten la acción.

## Fundamentos

Océano #145c96, cielo #5ba4e5, oro #ffc34e, pergamino #fff3d4, jardín #3b9876, tinta #184e64, tierra #795434, alerta #bd4b40. Títulos Trebuchet MS negrita 24–32 px; interfaz 12–16 px. Base de espaciado 4 px; ritmos 8/12/16/24; controles táctiles de 44 px. Contenido móvil hasta 480 px, con safe areas y espacio reservado para el HUD. No reducir textos para encajar nombres largos: permitir ajuste.

## Componentes reales y estados

- Victoria y resultados: consultar `docs/VICTORY_RESULTS.md`; laboratorio `admin/victory-preview.php`, estrellas de 0 a 3 en pasos de 0,5, recompensas confirmadas y guardado idempotente.

- HUD: `includes/game_hud.php`, `css/realm-cartoon.css`. Iconos propios sin cajas adicionales.
- Confirmaciones: `js/game-dialog.js`, `css/game-dialog.css`. Panel inferior, foco, cierre y movimiento reducido. Usar GameDialog en lugar de alert/confirm nativos.
- Perfil: `css/profile-mobile.css`, personaje a la izquierda y datos a la derecha.
- Selector: `includes/profile-character-selector.php`, `css/character-select.css`, `js/characters/select.js`.
- Botones: superficie cálida, borde claro, sombra corta; presionado baja 2–3 px; seleccionado con contorno visible; deshabilitado legible. Nunca depender solo del color.
- Progreso: barra con texto numérico, verde jardín; vitrinas solo muestran premios reclamados reales.
- Animaciones: entrada breve, idle pausado fuera de pantalla, movimiento reducido y ahorro de datos respetados. Evitar destellos y partículas permanentes.

## Catálogo único

`data/characters.json` contiene IDs estables, nombre, virtud, historia, orden, publicación, especial/inicial, rutas y requisitos. El admin edita el catálogo; frontend y backend lo consumen. No mantener listas paralelas de personajes. No cambiar IDs después de publicarlos.

Cada personaje tiene cuerpo completo WebP 320×440, retrato 128×128 reutilizado como miniatura y atlas WebP 1280×880: 4 columnas × 2 filas, 8 poses de 320×440. Transparencia real, pies en y=426, centro estable, pose final igual a la inicial. Generar gesto propio y parpadeo; no simular diez personajes recoloreando uno. Mantener fuentes y prompts en `output/mobile/characters/expansion/`. La herramienta genera arte; Python solo corta, alinea y comprime.

`IdleStage` decodifica solo el atlas visible, conserva dos atlas y cuatro posters, precarga únicamente posters vecinos, suspende al ocultar pestaña. Un fallo de atlas conserva el poster. Los sprites generan movimiento limitado: no son vídeo ni animación esquelética.

## Colección y permisos

Migración CLI `php/migrations/character_collection.php`: añade propiedad persistente en `user_characters` y conserva los seis personajes anteriormente disponibles a todas las cuentas existentes, una sola vez. Nuevas cuentas comienzan con Peregrino y Peregrina. `is_admin=1` permite probar todo el catálogo incluso borradores; el privilegio se comprueba en servidor, no desde JavaScript.

Estados: equipped, unlocked, locked, claimable. Requisitos admitidos: nivel, estrellas, sabiduría actual, ID de premio reclamado y evento con concesión explícita. Metas iniciales de nivel editables siguen el recorrido bíblico. Reclamar y equipar guarda la propiedad; no resta monedas ni da estadísticas competitivas. Despublicar no elimina adquisiciones. El admin puede conceder personajes por ID público desde Personajes. También se reconocen premios de tipo avatar ya reclamados. La concesión automática de eventos futuros debe integrarse únicamente después de validar el evento en servidor.

## Añadir contenido

1. Revisar arte existente y esta referencia.
2. Generar y revisar ocho poses con alpha, escala y gesto consistente; guardar prompt y fuente.
3. Cortar y optimizar WebP; comprobar atlas y retrato a tamaño real.
4. Añadir desde Personajes, primero como borrador; verificar preview como admin.
5. Configurar requisito y publicar. El estudio indexa automáticamente los recursos de imgs/mobile sin copiarlos.
6. Verificar 320/390/430 px, escritorio, nombres largos, bloqueo real del servidor, selector, perfil, HUD y Camino. Cambiar versiones de caché si se altera un recurso existente.

## Mantenimiento

Nuevos componentes relevantes deben añadir su demostración al estudio, y describir aquí rutas/estados/contrato. Preferir assets existentes; archivos nuevos versionados. No copiar un diseño completo generado como interfaz: controles y textos deben ser accesibles y reales. Registrar límites conocidos y no anunciar recursos aún inexistentes.

## Resultado de aventura

La cinta, las estrellas, la reacción del personaje y la bandeja de premios comparten el espacio entre ambos HUD. Las conquistas se recorren con el dedo o las flechas en una sola fila. Los dos botones principales se mantienen al pie del resultado incluso al abrir el repaso. «Volver al Camino» usa el mapa ilustrado en azul y «Seguir» usa el dorado de aventura. El laboratorio incluye la situación «Victoria con varios logros».

## Reacciones de victoria del Peregrino

- Siete variantes reales de ImageGen: 0 (reflexión), 0,5 (ánimo), 1 (confianza), 1,5 (aprobación), 2 (alegría), 2,5 (entusiasmo) y 3 (celebración). Fuentes, prompts y referencia: `output/mobile/victory/reaction-art.json` y `reaction-sources/`.
- Recursos: `imgs/mobile/victory/peregrino-{0,05,1,15,2,25,3}-{still,idle}-v1.webp`. Atlas 1280×880, ocho celdas 320×440, transparencia original, pies alineados y última pose igual a la primera. Preparación reproducible: `output/mobile/victory/build_reactions.py`.
- `IdleStage` admite opciones de poster, atlas y ritmo para reacciones sin duplicar el catálogo de personajes. Se carga solo la reacción visible, con caché de dos atlas; movimiento reducido, ahorro de datos y pestaña oculta muestran el poster. Los otros personajes conservan su propio idle.
- `js/ribbon-title.js` mantiene los títulos como texto accesible y los curva sobre el cartel ilustrado mediante SVG textPath. Se comparte entre victoria y la entrada de nivel.
- Composición: compañero a la izquierda, diálogo a la derecha, HUD superior/inferior disponible. El contenido central admite scroll en pantallas cortas.
- Laboratorio `admin/victory-preview.php`: controles de puntuación, personaje desde el catálogo, repetición, récord, libro, guardado, error y vidas; tamaños móviles y movimiento reducido. Usa el componente real dentro de un iframe autenticado. Datos ficticios exclusivamente visuales; no concede premios ni guarda resultados. Los enlaces de la demostración anuncian el destino sin navegar.

## La Palabra · versículo del día

- `js/daily-word.js` y `css/daily-word.css`: panel inferior nativo (`dialog`), entrada suave, cierre por Escape/fondo/botón y devolución del foco al acceso original. Respetar movimiento reducido, safe areas y scroll para textos largos.
- Reutiliza el icono cartoon `imgs/mobile/icons/bible-v1.webp` y el jardín `imgs/mobile/characters/garden-v1.webp`, sin nuevas copias ni recursos gráficos. Los assets del panel se solicitan al abrirlo.
- El endpoint existente `php/api/daily_verse.php` sigue eligiendo la lectura diaria. Texto y referencia se insertan con `textContent` en UTF-8. No se modifica economía ni progreso.
- Estados: carga, lectura, copia confirmada/denegada y fallo de conexión con salmo alternativo explícitamente identificado y reintento. Nunca presentar la alternativa como si fuera el versículo del día.
- Demo real disponible en `admin/design-studio.php`, sección «La Palabra · lectura diaria». Acceso del jugador: Inicio → La Palabra. Se retiró el aviso «Tu comunidad te espera» de Inicio.

## Salón de la Fama

`ranking.php`, `css/ranking-hall.css`, `js/ranking-hall.js`: escenario cartoon de honor, podio de los tres primeros, top 10, pestañas accesibles para jugadores/clanes, posición personal real y progreso al próximo rango. HUD compartido; scroll central y guía de rangos en panel inferior con movimiento reducido. No hay animaciones de personajes simultáneas.

Jugadores por puntos actuales y clanes activos por la suma de puntos de sus integrantes, con desempate por ID ascendente. El podio muestra nombre, puntos y emblema sin texto adicional de rango o XP. El catálogo común de php/includes/ranks.php alimenta el perfil, el ranking y el estudio. Los escudos Maestro, Gran Maestro y Legendario y los seis estandartes ilustrados de clan están en imgs/mobile/ranking y en imgs/mobile/clans/rank-*-v1.webp. Se conservan los originales transparentes y las instrucciones en output/mobile/ranking/sources, progression.json y clan-ranks.json.

Cuatro emblemas nuevos transparentes de ImageGen en `imgs/mobile/ranking`, WebP 256×256; escenario `hall-v1.webp` 720×1080. Prompts y fuentes: `output/mobile/ranking/art.json`, `sources/`; empaquetado: `build.py`. El estudio muestra los emblemas y enlaza a la pantalla real. No modifica XP, puntos ni datos de usuarios.

### Deudor y prueba administrativa

Emblema Deudor: `imgs/mobile/ranking/debtor-v1.webp`, transparente 256×256, fuente y prompt en `output/mobile/ranking/debtor-art.json` y `sources/debtor.png`. Se muestra bajo cero puntos. El perfil indica cuántos puntos faltan para volver a Bronce y oculta el historial contable.

Ajustes → Ranking de prueba: visible solo con permiso admin consultado en base de datos. `php/api/ranking_preview.php` valida admin, POST, token CSRF y estado booleano; guarda únicamente una preferencia en sesión. `ranking.php` vuelve a validar admin antes de generar las 15 filas ficticias mediante `php/includes/ranking_preview.php`. Los personajes provienen del catálogo central. No se insertan cuentas ni se alteran posiciones reales, clanes o puntos. Aviso visible mientras está activo y enlaces a perfiles ficticios deshabilitados. La tarjeta personal conserva la clasificación real.

Podios de jugadores: poses estáticas de cuerpo completo del catálogo, transparentes, 77–98 px de ancho; el campeón ligeramente mayor. No se descargan atlas de animación. Los clanes mantienen sus estandartes.

## Comunidad

`social.php`, `css/community.css`, `js/community.js`: jardín cartoon y grupo de compañeros de `room-v2.webp`; iconos existentes de invitación y corazón, sin assets duplicados. Pantalla de 480 px máximo, HUD compartido, contenido desplazable y controles de al menos 44 px. Pestañas accesibles Amigos / Solicitudes / Buscar; filtro local de amigos por nombre o ID; estado real de conexión, nivel, clan y puntos. Copia del ID preserva los ceros iniciales.

Solicitudes recibidas y enviadas separadas, con contadores. Aceptar, rechazar, cancelar invitación y eliminar amistad usan los endpoints existentes y GameDialog para confirmaciones. Tras éxito se actualizan todas las listas; errores permiten reintentar. Las listas vacías no se confunden con errores de red. Actualización manual y al volver a la pestaña; heartbeat solo con la página visible.

`get_friends.php` y `search_players.php` añaden `portrait` desde `character_asset`, sin duplicar IDs de personajes. `js/player-search.js?v=2` consume ese recurso y comunica las nuevas invitaciones a la pantalla. No se modifica el esquema, progreso ni relaciones existentes. Demostración enlazada en el estudio de diseño.

## Salón de Logros y reinicio de pruebas

El Salón de tesoros de `rewards.php` reúne Resumen, Logros, Colección, Premios y Vitrina. La victoria y el perfil siguen usando las entregas oficiales.

Consulta [Rewards Experience V3](REWARDS_V3.md) y [la lógica de logros](ACHIEVEMENTS.md).

Excepción de pruebas solicitada por el propietario: `admin/reset-progress.php` permite reiniciar todas las cuentas, con permisos en backend, frase de confirmación, respaldo comprimido externo y transacción. Conserva identidad y contenido del juego. El agente lo verificó en una base aislada; el usuario lo ejecutó posteriormente desde su panel, con registro y respaldo. No introducir reinicios desde páginas del jugador ni automatizar su ejecución.

## VibeSwitch · herramienta administrativa

`admin/vibeswitch.php`, `admin/css/vibeswitch.css`, `admin/js/vibeswitch.js` y widget compartido en `admin/includes/toolbar.php`. Herramienta compacta de desarrollo, coherente con las superficies claras y la navegación azul del admin. Estado disponible verde, en uso azul, agotado naranja, siempre acompañado de texto. El color personal de la cuenta es una franja independiente del estado.

Icono vectorial original `imgs/mobile/icons/vibeswitch-v1.svg`: editor/código con acento dorado; fuente editable en el propio SVG, sin generación raster. Temporizadores monoespaciados, controles táctiles, popover rápido y formularios/confirmaciones con `dialog`, movimiento reducido. No aparece dentro del juego ni modifica progreso. Documentación, persistencia y pruebas: `docs/VIBESWITCH.md`.

### Revisión compacta de VibeSwitch

Lista de selección y panel de detalles en `admin/css/vibeswitch-workbench.css`. Orden compartido con el widget: en uso, disponibles y en espera; estas últimas por la fecha de restablecimiento más próxima. Azul, verde y ámbar acompañados siempre de etiquetas. La selección de una fila solo inspecciona la cuenta; «Usar» es una acción separada. La selección y el foco se mantienen al sincronizar. En móvil, seleccionar desplaza a los detalles y un botón permite volver a las cuatro filas. Preferencias e historial plegables; sin contadores en cero para cuentas listas o en uso. Conserva temporizadores, datos y API existentes.

## Desafíos de Sabiduría · Aventura

El rayo acompaña una pregunta de análisis dentro del nivel. Génesis tiene **3 niveles con 1 desafío cada uno** y 27 niveles regulares. Siguen siendo 300 preguntas y 90 estrellas posibles. La selección inicial es GEN-10-09 (Génesis y Hechos), GEN-20-08 (dos perspectivas sobre los rebaños) y GEN-30-03 (primogenitura, herencia y liderazgo).

### Fuente, publicación y progresión

Cada pregunta conserva su `referencia`, enunciado, opciones, respuesta y justificación. Los campos opcionales se añaden al mismo objeto.

```json
{
  "difficulty": "advanced",
  "is_wisdom_challenge": true
}
```

- `difficulty` admite `standard` (predeterminado), `intermediate`, `advanced` y `expert`. Solo la marca booleana activa la experiencia. Su valor predeterminado es falso.
- En Administración → Preguntas → Desafíos de Sabiduría, elige el libro y el nivel, prueba la presentación, revisa la justificación y publica. Para mover un desafío, desmarca la pregunta anterior y marca la nueva antes de publicar. «Validar y recargar JSON» lee la versión en disco. El servidor comprueba permisos, origen, token y revisión, y reemplaza el archivo completo de forma atómica. Necesita escritura en la carpeta del libro. Las partidas iniciadas siguen usando su propia selección.
- `php/includes/wisdom.php` deriva la publicación de los JSON de `php/api/questions`. Valida 30 niveles de 10 preguntas, referencias únicas, cuatro opciones distintas, respuesta, explicación, tipos y un máximo de un desafío por nivel. Las filas de MySQL se vinculan por nivel y enunciado, verificando opciones y respuesta. Si el nivel carece de filas se conserva la lectura desde JSON. Si hay discrepancias, revisa el contenido con el importador de Preguntas antes de publicar. Levítico terminó su publicación por tandas y vuelve a requerir treinta niveles completos. El rayo aparece en los niveles globales 70, 80 y 90.
- El plan de producción se define en `php/includes/content_plan.php`. `wisdom_goal` consulta la cantidad de niveles especiales por libro. El plan editorial se distingue de la regla vigente de publicación de un desafío por nivel. Solo la cuota de Génesis es obligatoria. Las sugerencias no publican preguntas.

### Componentes y estados

- Fuente gráfica original y editable en `imgs/mobile/icons/wisdom-bolt-v1.svg`. Vector transparente trazado a mano, sin recursos externos. Usar oro #FFDA6A, ámbar #FFB631 y naranja #D56312 para dificultad. Reservar verde y rojo para acierto y fallo.
- `wisdom_map` suministra al Camino únicamente los recuentos por nivel global. `.wisdom-node` mide 29 × 34 px y queda a la izquierda del número, tanto al bloquear como al desbloquear y completar. `.wisdom-book` acompaña los libros publicados. `#wisdom-preview` explica la regla sin anticipar la pregunta.
- Cargar `css/wisdom.css` y `js/wisdom.js`. Llamar a `WisdomChallenge.mount(area, questions)` una vez, `show(index)` tras pintar cada pregunta y `mark(index, correct)` al contestar. Un nivel regular devuelve null y mantiene su progreso original. En los demás, `.wisdom-track` respeta el orden recibido. El destello dura 1,25 s con ocho partículas, acorde sintetizado según `soundEnabled` y desplazamiento hasta `.wisdom-badge`. Con movimiento reducido la tarjeta aparece directamente. Las opciones permanecen inertes durante la entrada. Aventura no usa reloj de respuesta.
- `wisdom_result` usa la partida guardada en sesión y las respuestas verificadas. `.wisdom-result` distingue acierto, fallo y desafío sin alcanzar, también tras perder las vidas. Se mantienen el coste de una vida, las medias estrellas, las mejores marcas y la economía. Una eventual bonificación se calcularía a partir del resultado verificado dentro de la transacción de `save_level_progress.php`, antes de registrar las recompensas. No hay bonificación activa.
- `wisdom_record` se ejecuta una vez por intento registrado en `ach_level`. En `achievement_state.stats` se guardan `wisdom_attempts`, `wisdom_correct`, `wisdom_distinct`, `wisdom_levels`, `book.<slug>.wisdom`, `wisdom_streak` y `wisdom_best_streak`. Las claves de `wisdom_solved` usan libro y referencia permanente. `wisdom_levels_solved` usa nivel global. Un fallo interrumpe la racha. No alcanzar la pregunta deja las métricas intactas. Repetir permite practicar sin incrementar los recuentos únicos. El catálogo de premios permanece intacto.

Prueba de regresión sin base de datos con `php tests/wisdom.php`. Para revisar la animación usa el enlace de Sabiduría en el Estudio de diseño.


## Progreso de contenido bíblico · Administración

- `admin/includes/content-card.php` comparte el resumen entre el panel y `admin/content-progress.php`. El avance se expresa en texto y por una barra dorada. El inventario editorial es independiente de las estadísticas de jugadores.
- Reutiliza los originales de `imgs/mobile/icons/` (Biblia, mapa, trofeo y rayo de Sabiduría) y los dos fondos WebP de `imgs/mobile/world/v4/` (genesis-dawn-v1 y bethlehem-v1). Sin nuevas ilustraciones. Reservar el rayo tenue para niveles con plazas futuras sin desafíos creados.
- El explorador usa verde para completados, azul para producción, ámbar para revisión, gris para vacíos y rojo para errores. Mantener las etiquetas, las metas numéricas y los botones táctiles de 44 px. En móvil, usar dos columnas de niveles y un diálogo con desplazamiento interior. Respetar movimiento reducido.
- [Fuentes, planificación, validación y procedimiento de importación](CONTENT_PROGRESS.md). Vista integrada en Estudio de diseño → Contenido bíblico.
 
## Colección V2 · compañeros

Consultar la [guía de producción, catálogo y condiciones](CHARACTER_COLLECTION_V2.md) y el Estudio de Diseño, sección Compañeros con vida. La fuente del juego sigue siendo `data/characters.json`. La galería de perfil ofrece búsqueda, filtros de rareza, testamento y disponibilidad, ordenación y una ficha de historia con referencias. Los contadores utilizan adquisiciones reales. Las pruebas del administrador se distinguen de la propiedad.

| Nombre | Marco | Tinta | Sello | Fichas |
|---|---|---|---|---|
| Común | #bbc9d9 | #39516a | Concha del peregrino | 2 |
| Poco común | #71df97 | #146039 | Semilla de vida | 13 |
| Raro | #66caff | #075598 | Gota de zafiro | 23 |
| Épico | #d29bff | #682b9b | Amatista alada | 16 |
| Legendario | #ffce53 | #854105 | Corona del Reino | 6 |


Usar los sellos, nombre y marco de `data/character-rarities.json`. El color solo refuerza el texto. Mantener un protagonista visible, dos botones táctiles sobre la tira de retratos y una sola acción de adquisición. El panel de historia sale desde abajo. `css/companions.css` y `js/characters/reveal.js` comparten la presentación de cada rareza con Logros. La celebración dura entre 0,7 y 1,6 segundos, con destellos para épico y legendario. Respetar silencio y movimiento reducido. La rareza afecta exclusivamente la dificultad de adquisición y su presentación.

## Emblemas y fichas ilustradas

Las siluetas se reconocen por su forma, su nombre y su color. La estrella de cuatro puntas enlaza los cinco motivos. Cada emblema tiene un WebP transparente de 144 × 144 px. Las rutas y los nombres de los motivos pertenecen a `data/character-rarities.json`. En el cliente, `CompanionFX.badge` resuelve la ruta relativa al juego, incluso en administración. Usar 18 px en la galería, 30 px en etiquetas, 47 px en la ficha y 70 px en la celebración. El texto nombra la rareza y la imagen es decorativa para lectores de pantalla.

La sección **Compañeros con vida** del Estudio de Diseño incluye los cinco originales y una prueba de desbloqueo. El pergamino lleva a la historia desde el perfil. La ficha usa un paisaje de ciudad, lago o valle según el testamento o si es una guía. Los fondos son interpretaciones ambientales. El personaje se mueve entre el selector y la ficha con la misma instancia de `IdleStage`. Las flechas siguen el orden y los filtros activos. Al cerrar se mantiene la última figura consultada sin equiparla.

Las ilustraciones se sirven desde `imgs/mobile/characters/kit/`. Se conservan las dos láminas originales de ImageGen, los textos de generación y el empaquetador en `output/mobile/characters/rarity-kit/`. Con Chrome y Playwright disponibles se pueden exportar de nuevo con `node output/mobile/characters/rarity-kit/pack.cjs`. Versionar las rutas cuando se cambie el arte y comprobar las capturas en 320, 390 y 430 px y escritorio.

## Salón de tesoros · Rewards Experience V3

La [guía de componentes, medidas, estados y pruebas](REWARDS_V3.md) forma parte de este kit. La muestra funcional está en [Estudio de Diseño](../admin/design-studio.php#studio-rewards). Las composiciones usan texto vivo y el área entre las dos barras del juego.

| Familia | Uso | Piezas |
| --- | --- | --- |
| Sala | Resumen, ficha y exposición | `hall-v1.webp`, `terrace-v1.webp`, `shelf-v1.webp` |
| Navegación | 18 categorías, tipos, avisos y acciones | `imgs/mobile/achievements/{clave}-v1.webp` |
| Medallón | Motivo transparente y anillo intercambiable | `imgs/mobile/achievements/books/{libro}-v1.webp` y `.medal` |
| Colección | Retrato, sello, progreso, estado y acciones | `characterCard`, `badge`, `meter`, `sheet` |
| Premios | Vista previa, entrega única y celebración | `goalCard`, `claimButton`, `reveal`, `CompanionFX` |

Las fuentes y los prompts están en [output/mobile/rewards-v3](../output/mobile/rewards-v3). El juego solo consume los WebP. Para cambiar un retrato se sigue usando el catálogo de personajes. Un personaje de prueba del administrador no incrementa el contador de propiedad.


## Historias Vivientes · V1

Consulta la [guía de diseño, producción y pruebas](HISTORIAS_VIVIENTES.md). El [Estudio Narrativo](../admin/stories.php) reúne guiones, ensayos, 66 libros, voces, economía y diagnóstico. El [Estudio de Diseño](../admin/design-studio.php#studio-stories) registra las doce piezas de `imgs/mobile/stories/`. Reutiliza `Stories.marker`, `Stories.scene`, `Stories.battle` y `Stories.portals` con `css/stories.css`, los atlas de `data/characters.json` y los escenarios de Premios. El diario, la bolsa y la propiedad de personajes tienen responsabilidades independientes.

## Encuentros del Camino · V2

La ventana oficial se implementa en `Stories.scene` de `js/stories.js` y `css/stories.css`. Camino, el diario del Salón de Premios y el ensayo del Estudio Narrativo usan el mismo componente. El ensayo utiliza una secuencia en memoria y una consulta administrativa de solo lectura. No invoca las operaciones de avance o inventario. Los guiones viven en story_editions, los originales en `php/includes/story_seed.php` y los recursos de voz en `php/includes/story_voice.php`. Consulta el [Voice Kit](VOICE_KIT.md).

### Composición

- Un diálogo modal nativo mantiene el foco y bloquea la interacción con el mapa. La capa posterior aplica azul #062748 al 33 % y desenfoque de 3 px. La entrada dura 300 ms y el cierre 210 ms. Mantén el scroll de #mapWrapper. La ventana mide 92 vw hasta 474 px, con altura de hasta 550 px, 84 dvh en móvil o 80 dvh en escritorio y respeta las áreas seguras. En horizontal bajo, el escenario y la lectura quedan lado a lado.
- La cabecera azul contiene el libro, el título, el progreso por pasos, el altavoz y el cierre. El control de progreso se actualiza también al leer un recuerdo. `.ec-sky` muestra solo el atlas del protagonista visible sobre un paisaje independiente. Un póster cubre movimiento reducido, fallo del atlas y ahorro de datos. Las poses son reacciones visuales. No se sincroniza la boca del personaje bíblico.
- `.ec-panel` reserva aproximadamente la mitad de la ventana para el guía y los controles. Su retrato circular y su nombre identifican al narrador. La onda solo aparece durante reproducción. En las preguntas crece el espacio de opciones y en las enseñanzas el pergamino tiene su propia referencia. La lectura es Arial regular de 15–18 px en azul tinta, con desplazamiento interno independiente y botones táctiles. El botón de repetir aparece cuando existe la pista.
- Las opciones tienen letras A–F y confirmación de selección. En identidad se oculta la placa hasta recibir la respuesta validada. Solo se ve el nombre como una de las opciones posibles. La revelación incluye una entrada dorada del nombre y reacción del sprite. Un error ofrece explicación y respuesta sin quitar vidas. Si procede, la recompensa confirmada muestra cantidad, icono y utilidad. La despedida devuelve al mapa o al diario. Los replays no vuelven a conceder premios.
- Las transiciones y la animación de voz respetan prefers-reduced-motion. Mantén las acciones fuera del bloque de texto con scroll. Prueba lectura, teclado, cierre, avance, recarga y ensayo en 320, 390, 430 px, horizontal y escritorio. Comprueba ambos guías y ambas ramas.

### Arte de producción

Las seis franjas originales de ImageGen se guardan en `imgs/mobile/stories/{clave}-v2.webp` a 552 × 456 px. El atlas, el prompt, el exportador y las capturas están en `output/mobile/encounters-v2/`. El estudio también conserva los escenarios anteriores. Las voces usan los retratos oficiales de `data/characters.json`. No dupliques los personajes.

| Clave | Nivel global | Escenario |
| --- | ---: | --- |
| ark | 6 | El arca después de la lluvia |
| canaan | 17 | Tiendas y rebaños de Canaán |
| egypt | 28 | El Nilo, el grano y el patio egipcio |
| bush | 39 | El llamado junto a la zarza |
| sinai | 53 | El campamento y el becerro |
| tent | 72 | El tabernáculo |


### Entrada a los encuentros · Saludo en el Camino

Al volver de un nivel con un encuentro pendiente, el mapa espera a que termine el recorrido y encuadra al personaje. La luz de .ec-invitation invita a tocarlo durante 6,5 segundos. Es opcional y se disipa al interactuar con el mapa. El botón y el personaje abren la misma conversación.

En js/stories.js el saludo se narra sobre el mapa con el guía oficial del catálogo y una flecha dorada. Noé señala el arcoíris a la derecha de Génesis 6. Los demás encuentros señalan al personaje. El siguiente fragmento abre la ventana con un enfoque de 720 ms de borroso a nítido. El movimiento reducido prescinde de la animación. El diario y el Estudio Narrativo conservan el escenario de lectura al abrirse fuera del mapa.

Los controles permiten pausar, repetir, silenciar, adelantar o cerrar. El diálogo se detiene para recibir una respuesta. El resto avanza al terminar el audio o la lectura. No adelantar al ocultar la pestaña ni tras cerrar. Los estilos se encuentran en css/stories.css. Las capturas de revisión están en output/mobile/encounters-v2/.

El control exclusivo del administrador en Ajustes alterna Normal, Todos y Ninguno. Todos usa una simulación sin entrega real de premios. El indicador de prueba permanece visible durante la conversación.

### Éxodo · Zarza y becerro

La zarza ardiendo aparece a la derecha del libro 39 y el becerro de oro a la izquierda del 53. SagaView.addLandmark coloca el arte estático junto al libro al montar la región y en la muestra del Estudio Narrativo. El personaje ocupa el lado libre y la flecha del saludo señala el elemento. Las piezas decorativas de css/saga-landmarks.css dejan pasar los toques.

Los WebP transparentes de 256 px están en imgs/mobile/world/burning-bush-v1.webp y golden-calf-v1.webp. El atlas original de ImageGen, el prompt y el exportador se conservan en output/mobile/exodus-landmarks/.


## Centro de jugadores · Administración

La referencia interactiva está en [Estudio de Diseño · Jugadores](../admin/design-studio.php#players). El [manual técnico y operativo](PLAYER_CENTER.md) recoge permisos, flujos de prueba y recuperación.

- Usar el espacio de nombres .pc de admin/css/player-center.css. La cabecera azul identifica la cuenta y el dorado destaca el destino o la confirmación. Reservar el rojo para retiradas, suspensiones y reinicios.
- Presentar cifras navegables con .pc-metric, filtros con .pc-tools y catálogos con .pc-grid y .pc-box. Los retratos proceden de characters.json y las piezas del álbum usan el arte oficial. Cargar imágenes estáticas de forma diferida.
- El explorador .pc-levels muestra 30 posiciones por libro. Mantener el estado escrito junto al color, incluidas las medias estrellas y los niveles en preparación.
- El diálogo nativo muestra el motivo y la tabla .pc-changes antes de confirmar. En móvil se apoya en la parte inferior. Mantener controles de 44 px, desplazamiento de pestañas, foco de teclado y movimiento reducido. Comprobar 320, 390, 430 px y escritorio.

- En la ficha de Recompensas, `.pc-week` organiza siete casillas con fecha, estado escrito e importe. A 600 px o menos se presenta como lista. El botón dorado de entrega mide al menos 44 px. El cofre de `.pc-week-bonus` reutiliza los WebP de `imgs/mobile/daily/`. Se comprobó en Chrome con movimiento reducido, tema claro y oscuro, a 320, 390, 430 y 1366 px.

## Centros administrativos de Clanes y Economía

La muestra está en [Estudio de diseño](../admin/design-studio.php#clans) y los procedimientos en [Clanes y economía](CLANS_ECONOMY.md). Se reutilizan la cabecera azul, las métricas, la navegación lateral o desplazable, los controles táctiles y el diálogo de diferencias de Jugadores. Antes de confirmar, se identifica siempre al destinatario o el alcance global.

- Clanes utiliza .cc, .cc-camp, .cc-emblems y .cc-recipients. El selector presenta los seis estandartes desde imgs/mobile/clans/shield-{1–6}-v1.webp. El borde dorado y aria-pressed indican selección. Se usa camp-v1.webp para la portada y los retratos oficiales para los destinatarios. Las fuentes de ilustración siguen en output/mobile/clans/.
- Economía utiliza .ec y #ec-draft. El campo muestra el valor publicado y el borrador queda destacado en ámbar. En las métricas se reutilizan puntos-ui.webp, xp-ui.webp y sabiduria-ui.webp. Las pestañas conservan cambios durante la edición. Las muestras no ejecutan pagos.
- Revisar en 320, 390, 430 y 1366 px. Con movimiento reducido se desactivan transiciones y desplazamientos de botones. No se introducen animaciones de personajes en la administración.

## Centro de eventos

[Estudio](../admin/design-studio.php#events) · [Editor](../admin/eventos.php). Instalar con php php/migrations/event_center.php. La tarjeta event_player_card y css/events-mobile.css se comparten con la vista previa aislada del editor. .ev-hero usa el Jardín del Edén existente, la galería usa los paisajes del mundo, ilustraciones de assets_events y poses estáticas del catálogo oficial. En móvil la vista previa se sitúa tras el formulario.

Los eventos anteriores siguen como anuncios. En Premios se puede activar una entrega única por evento o condicionarla a partidas guardadas durante las fechas del juego. El rango de niveles es inclusivo. Los clanes suman victorias de sus miembros actuales desde su ingreso. Cada cofre multiplica el lote, el factor solo afecta la XP base del lote y los personajes se entregan una vez. Las operaciones se revisan con motivo, versión y ticket. La edición no repite cobros. Duplicar crea una convocatoria independiente. Archivar mantiene los avisos asociados y el historial.

### Pase del Reino, premios y recuperación

El nivel del HUD indica el avance por el Camino. La estrella abre el Pase del Reino en rewards.php#experience. La barra usa XP total dividida por la próxima meta. Las estaciones tienen candado, cofre listo o marca de recibido. La ficha inferior comparte el visor de js/achievements.js, indica uso, cantidad, inventario y XP pendiente. Una meta alcanzada añade una lectura breve con referencia. Tras cobrar, el botón abre Mis ayudas o Tesoros. Los iconos de ayuda y su descripción proceden de la configuración de Historias. Los premios de rango aparecen en Premios.

El código compartido está en js/progression.js y css/progression.css. Se anima el foco de la siguiente meta y se respeta el movimiento reducido. Los avisos de salida usan los WebP de Disciplina V2. Las variantes SVG originales se conservan en imgs/mobile/discipline. El Estudio muestra ambas familias y los emblemas dinámicos. Véanse [Economía y progresión](GAME_ECONOMY_PROGRESSION.md) y [Disciplina](DISCIPLINE.md).


## Tesoros de Sabiduría · Cámara y Forja V2

- **Treasure Chamber Environment** y **Key Forge Environment**. Fondos cuadrados independientes hall2.webp y smith2.webp de 864 px en imgs/mobile/vault/. Se conservan chamber.webp y forge.webp para las presentaciones auxiliares. Las fuentes PNG, instrucciones de generación, export.php para GD y frames.cjs para SVG están en output/mobile/vault/.
- **Spatial Treasure Selector** y **Spatial Key Selector**. VaultScene.world y select disponen cinco botones transparentes en arco, con el oro detrás y los extremos más próximos. El botón seleccionado se traslada al centro sin duplicar el objeto. La Forja usa soportes de luz con contadores. La Cámara usa pedestal.webp. Las posiciones en X/Y y las escalas están en js/vault-scene.js.
- **Treasure Presentation Pedestal**. El apoyo se sitúa al 69 % de la altura del fondo y el yunque al 65 %. Los offsets de caja, punta, bisagra, pivote, cerradura y partículas se expresan como porcentajes de su contenedor local en anchors. El laboratorio permite editarlos y guarda sus pruebas en vaultLab2 por navegador. Para publicar una calibración, trasladarla a anchors y comprobarla en los tres anchos.
- **Treasure Details Expandable Panel**. El elemento details bajo la acción muestra garantías y un extra, probabilidades personales y fichas táctiles. Una familia ofrece un solo cofre. Abrir 1 y Abrir 2 o 3 actúan directamente. Con una llave se deshabilita el segundo botón. Forjar una llave permite recordar la confirmación. Cantidad da acceso a la forja múltiple.
- **Treasure Opening Animation** y **Key Insertion System**. Cada familia usa chestN y su miniatura iconN, con cortes de la misma imagen maestra para lidN, baseN y lockN. La cerradura ya forma parte de la base. El interior y la luz son capas procedurales. La variante abierta y la intermedia se representan rotando la tapa. keyN y smallN identifican la llave con el mismo índice. Una aproximación breve a la cerradura, oclusión, luz y apertura preceden a la entrega. El jugador pidió simplificar el giro, la vibración, el zoom y los rayos.
- **Reward Reveal System**. Los iconos emergen del cofre y la ficha compacta reúne cantidades del recibo. Los extras especiales se destacan individualmente. El historial conserva el detalle. La omisión y el movimiento reducido pasan al mismo resumen. **Key Forging Animation** enlaza preparación, concentración, silueta, materialización, presentación y traslado al inventario.
- **Ambient Effects**. Luz, polvo y tela en la cámara, brasas y humo en la forja. El perfil de pocos recursos reduce partículas. El selector pausa al salir de pantalla y la secuencia se detiene en pestañas ocultas. Rango visual de oliva, celeste, dorado, violeta y turquesa. Las transiciones usan opacidad y transformaciones. El laboratorio y el juego comparten el reproductor.
- Las monturas SVG y title.svg pertenecen al diseño anterior. Mi apariencia se abre desde el perfil y usa el [catálogo ilustrado](APARIENCIA.md). Se mantienen los recursos de beneficios, efectos y elixires. La tarjeta completa del Pase del Reino es interactiva.
- Consultar [Game Audio Kit](GAME_AUDIO_KIT.md), [reglas y recibos](WISDOM_TREASURES.md) y el laboratorio de admin/tesoros.php#lab desde el Estudio de Diseño.


### Avisos de abandono y regreso · V2

En el [Estudio de Diseño](../admin/design-studio.php#avisos-salida) se pueden ensayar los tres avisos iniciales y el regreso sin enviar operaciones ni modificar el progreso. El juego usa el título, mensaje, coste, racha, duración y modos publicados en Disciplina. El servidor envía el número de nivel, el estado de las reglas y las estadísticas del intento en la consulta previa. Solo confirmar aplica la salida. La recuperación de un intento interrumpido es independiente.

La lámina transparente, su prompt y la exportación reproducible con PHP GD están en output/mobile/discipline. Los WebP de imgs/mobile/discipline usan el sufijo -v2. Los cuatro principales de 224 px son warning (Biblia abierta), last (triángulo con olivos), stop (reloj de arena) y return (Biblia con visto bueno). Los de 112 px son streak (llama) y exit (señal de madera). Se reutilizan el fruto de puntos y el paisaje del amanecer.

GameDialog conserva el foco en Seguir jugando. js/discipline.js y css/discipline.css componen el aviso, el reloj de la ficha de nivel y las notificaciones del HUD. Los paneles conservan los controles abajo, permiten desplazar textos largos y respetan movimiento reducido. Al desactivar las penalizaciones se oculta el contador y se indica que se conserva la racha. Al cerrar la pestaña el aviso nativo lo controla el navegador.

## Acompañamiento global y estudios de voz V2

El [manual de guías y voces](GUIAS_Y_VOCES.md) documenta el flujo editorial, el almacenamiento, los permisos, la migración y la reversión.

| Componente | Uso |
| --- | --- |
| Tutorial Spotlight | Foco dorado sobre el control registrado. El resto del juego queda atenuado y bloqueado durante la explicación. |
| Guide Dialogue Card | Pergamino compacto con puntero, texto desplazable y nombre del guía. Elige el lado con espacio. |
| Guide Character Animation | Retrato e idle del catálogo de personajes. Usa el atlas activo y la boca de CharacterVoice. Respeta movimiento reducido. |
| Tutorial Progress Indicator | Paso actual, total de pasos visibles y barra de avance. |
| Tutorial Audio Player | Reproducción y repetición de la voz correcta, atenuación musical y lectura en silencio cuando falta audio. |
| Tutorial Navigation Controls | Continuar, omitir y cerrar el repaso. El gesto sobre el foco puede avanzar sin activar el control del juego. |
| Tutorial Target Registry | Selectores, textos y claves estables en data/peregrino-guides.json. |
| Tutorial Admin Editor | Guion por narrador, objetivos, orden, activación, recuperación y ensayo aislado en admin/guides. |
| Audio Upload Component | Archivo MP3, validación de tramas en servidor, borrador, escucha y publicación versionada. Disponible en ambos estudios. |
| Tutorial Production Dashboard | Recuento de voces, filtros, revisión, exportación y diagnóstico de almacenamiento. |

Las imágenes de admin/media/guide-lab proceden de capturas locales con cuenta ficticia, movimiento reducido y el diálogo temporalmente oculto. scenes.json guarda el rectángulo de cada objetivo y de las cuatro ayudas por tamaño. Para regenerarlas abre la pantalla con datos de ensayo, mide getBoundingClientRect al estabilizar el foco y guarda la vista sin diálogo con el mismo tamaño. El laboratorio usa estas imágenes solo en administración. En partida se ilumina el elemento real. No se generaron ilustraciones ni voces sustitutivas.

## Alcance de tutoriales y aviso 1.1.1

El formulario `.gs-audience` de [Estudio de tutoriales](../admin/guides.php) reúne el alcance actual, la explicación y una acción reversible. En móvil el arte ocupa la cabecera y el botón usa el ancho disponible. El [banner del aviso](../imgs/mobile/dispatch-guides-v1.webp) muestra a los dos guías consultando el mapa. Usar recorte centrado y texto fuera de la ilustración. [Fuente y prompt](RELEASES.md).

### Guías narradas · 1.1.2

El aviso de bienvenida utiliza `imgs/mobile/dispatch-welcome-v1.webp`, con fuente PNG y prompt en RELEASES.md. Los diálogos avanzan con la narración y conservan controles opcionales para adelantar u omitir. Solo los administradores ven el acceso manual de Ajustes.

### Avisos de versiones · 1.1.3

La cuadrícula de Administración → Avisos reutiliza el diálogo real en vista previa sin registrar el cierre. Cada tarjeta muestra la ilustración, vigencia en hora de Colombia, estado, cierres y envíos. La publicación #5 usa `imgs/mobile/dispatch-dove-v1.webp` y conserva el original PNG. Ver RELEASES.md para el prompt.

### Detalle de avisos · 1.1.4

El diálogo compartido de Inicio, Avisos y la Guía del Reino usa un botón dorado Ver detalle y una X de cierre independiente. La imagen de la publicación #6 es `imgs/mobile/dispatch-book-v1.webp`, con fuente PNG y prompt en RELEASES.md.

### Indicador de campaña · 17/12/2026

Resumen y Contenido emplean la cabecera compartida `cp-campaign-overview` en `admin/includes/content-card.php`. Mantener juntos el porcentaje, la barra de preguntas válidas y el libro en producción. Ilustración de novedades `imgs/mobile/dispatch-scribe-v1.webp`, con original PNG y prompt en RELEASES.md.

## Audio de juego

[Motor persistente, controles de volumen y API](AUDIO.md). El panel de Ajustes conserva sus dos interruptores y añade deslizadores de música y efectos. La mezcla avanzada agrupa volumen general, botones, premios y voces.

Los quince MP3 de `sonidos/sounds/` los aportó el desarrollador. Las rutas conservan los nombres originales y se resuelven desde `js/audio.js`. Evitar renombrar archivos sin actualizar el catálogo y las pruebas.

| Señal | Cuándo se escucha |
| --- | --- |
| `select`, `interaction`, `locked` | Acceso principal, toque secundario y acción bloqueada. Cada gesto usa una sola de estas señales. |
| `notification`, `warning` | Campana y avisos nuevos, o advertencia al abandonar un nivel o sala. [Asignaciones y archivos](AUDIO.md#sonidos-de-interfaz). |
| `enter` | Al aparecer el libro en el aviso de transición. La llegada a las preguntas no repite la señal. Se atenúa si el jugador responde enseguida. |
| `questions` | Música en bucle durante las preguntas de Aventura y Sala. El cambio de ronda conserva la posición de reproducción. |
| `aid` | Al confirmar el servidor que se usó una ayuda de Aventura o al activar una pista o un 50/50 en Sala. |
| `star` | Una nota por estrella del intento, separadas por 430 ms. La última media estrella suena más breve, aguda y suave. |
| `win`, `perfect`, `book` | Fanfarria para 2 o 2,5 estrellas, otra para 3 y música de cierre al completar el libro. Al dejar el resultado se corta la secuencia. |
| `wallet` | Una señal para el conjunto de contadores de puntos, XP y Sabiduría. En Sala acompaña los puntos propios y en el regalo diario sigue el vuelo al marcador. |
| `reward` | Entregas de premios, logros, personajes, regalos de encuentros, eventos, ascensos y desbloqueos. Consultar inventarios o abrir una ficha no es una entrega. |
| `forge` | Inicio de la forja. Se desvanece al materializar la llave. Con movimiento reducido se usa un fragmento breve. Si el estudio define un archivo para un paso, tiene prioridad en la animación. |

El [motor global](AUDIO.md) reproduce la música y los ambientes de Cámara y Forja en bucle mediante búferes Web Audio. Los efectos se decodifican bajo demanda. El usuario puede silenciar cada grupo por separado. Si el navegador bloquea la música hasta que haya interacción, se reintenta con el primer toque o pulsación. Los efectos caducados se descartan. Los audios de narración conservan sus controles.

Para verificar los siete resultados, la caché de estrellas y los silencios, ejecutar `node --test tests/audio.cjs`. En el laboratorio de victoria se pueden comparar las puntuaciones con el escenario de repetición y el cierre de libro sin tocar el progreso.

## Indicadores de premios

El componente `[data-gp-mark]` usa un punto rojo de 14 px con borde crema y una entrada de 350 ms que se omite con movimiento reducido. No cambia el área de toque. Perfil señala el Pase del Reino. Premios incluye el pase y los regalos de rango, logros y compañeros reclamables. El contador de la pestaña interior corresponde a los premios de esa pestaña. Inicio señala el calendario diario y los eventos con entrega disponible.

La tarjeta del pase y su cabecera usan `gp_pass_focus` y conservan la primera meta completa pendiente, incluso al superar varias o cobrar fuera de orden. La XP total no se consume. Tras una entrega confirmada, llamar a `window.RealmGrowth?.rewardsChanged()`. El HUD vuelve a consultar la acción privada `pending` al entrar, regresar o recibir un cambio de otra pestaña. El navegador solo comunica la invalidación. La cuenta y los premios los determina el servidor.

## Presentación de recompensas y acciones de jugador

En la escena de compañero, el resplandor del jardín deja pasar los clics y el pie de acciones queda sobre el arte. Comprobar «Equipar personaje» y «Continuar» también en ventanas bajas. La prueba de presentación valida qué elemento recibe el toque en el centro de cada botón.

El [Estudio de diseño](../admin/design-studio.php#reward-studio) utiliza `RewardShow` con el catálogo oficial. [Informe, ejemplos y pruebas](REWARD_SHOW.md).

- **Carta de compañero**. Reverso azul con logo y anverso ilustrado en proporción 2 a 3. Se superponen el personaje de cuerpo completo recortado dentro de la ventana, cinta, nombre, emblema y rareza. El color procede del perfil de la escena. El cambio de cara se produce al 42 % del giro. La opción de omitir conserva el resultado.
- **Ascenso**. Escudo anterior, giro al nuevo, cinta rotulada y pergamino con la cantidad recibida o pendiente. Usa la plaza de Ranking y la cinta de Victoria. El descenso conserva un tratamiento neutro.
- **Panel inferior**. La terraza de Logros, el pedestal de la Cámara y la cinta azul forman un escenario. Sombra de contacto, halo, partículas y sello de rareza. El resumen recoge los complementos de la entrega. La variante compacta reduce la altura del escenario. Se puede desplazar el contenido hasta las acciones.
- **Acción administrativa**. Usar el icono de regalo del HUD, botón de peligro, vista previa «Antes / Después» y confirmación por ID. No insertar una operación administrativa en la cola de presentación.
- **Accesibilidad**. Evitar movimientos con reducción activa, limitar partículas con ahorro de datos o recursos y no montar más de un compañero animado. Verificar el recorte de cada nueva silueta en 320 a 430 px.

### Fuentes y prompts de cartas

Los dos fondos son opacos y se optimizaron en WebP. Personajes y emblemas usan las transparencias existentes. El original de marca es `imgs/mobile/icons/home-logo-original.png`. Los identificadores siguientes corresponden a las fuentes de generación locales, fuera del paquete de la PWA.

**Reverso inicial** · `exec-dc45a612-7268-4e1f-9976-ba68eebdbea2.png`

> Create a single original collectible card BACK illustration for Camino al Reino, a premium casual biblical adventure mobile game for teens. Vertical 2:3 portrait. This is the print texture itself, front-on orthographic, full bleed, fills image all the way to its four edges, no outer margins or mockup, not an object on a table. Saturated royal cobalt blue leather with a subtle tooled olive-leaf pattern, beveled chunky embossed polished gold border with rich turquoise diamond stones and curling olive branch corner protectors. Strong symmetrical design legible at thumbnail size. Central single raised enamel medallion depicts a gorgeous open ivory Bible with red bookmark, from its pages a golden winding path leads to a warm white castle on a hill under a brilliant four pointed golden Bethlehem star. Small gold sun rays, flecks of light, halo. Charming hand-painted dimensional cartoon game art with warm gradients and crisply inked edges. NO letters, words, logos, digits, watermarks, people, backdrops or UI. Artwork goes edge to edge.

**Reverso final** · `exec-8bd662a2-b385-410b-8a2d-ecc5d5205c2b.png`

> Edit the first image of the blue and gold card back. Keep the same edge-to-edge vertical 2:3 texture, straight-on and full bleed, same lavish gold border, corner olive leaves, turquoise stones, deep cobalt embossed background, and golden Bethlehem star. Redesign the central illustration so the HERO is the OFFICIAL LOGO from the second image, huge, centered in the middle of the card. Reproduce that logo faithfully and clearly, with its open Bible silhouette, cream outline, brown bevel and chunky text exactly 'CAMINO' in yellow, 'AL' in white, 'REINO' in cyan, stacked as in the reference. Place the logo on a blue sunburst field with gilded halo, let it span 78 percent of card width, strong contrast. Avoid the redundant extra open book at the bottom. Instead let a little golden path wind through rolling green hills towards the radiant city at the bottom beneath the logo. This should be a polished, unified, premium mobile game collectible card, no other text, no surrounding margins or mock-up.

**Primer marco** · `exec-bafea007-9c94-4aa1-ab17-d7a9af4606e7.png`

> Design the matching FRONT art template for this collectible card. Vertical portrait 2:3 edge-to-edge exact image filling crop like the reference, front-on card texture, thick beautiful gold borders and four corner embossed golden olive leaves. Remove ALL existing central imagery, NO logo, NO text, NO words, NO pictures or subjects, NO buildings or scenery, NO star or Bible. Only the four elegant shiny metallic gold ornamental corners (each 13% width), thin gold frame following rectangular edges of card 4% width and tiny diamonds centered in left and right edge. Leave center 88% width completely blank with just rich, deep dark midnight navy blue leather subtle embossed pattern of olive leaves, slightly lighter at top. Keep decorations strictly on the very outer edges. No white space outside boundaries. Colorful cartoon mobile game collectible card frame prepared for a dynamic character portrait and text to be inserted later. Do not include the portrait, any internal frames, empty circles or writing.

**Anverso final** · `exec-e178ee72-51af-4a48-9517-d487d3324984.png`

> Design a much more art-directed, ultra polished FRONT template of an original collectible character card for the same mobile game as this reference. Replace that entire bland blue interior with a scenic storybook illustration and title furniture as described. STRICTLY a 2:3 vertical image. Full bleed trading card face, occupies the entire canvas exactly edge to edge, viewed orthographically, no background margin, no mockup, no text anywhere. Same polished playful cartoon illustration style for a biblical adventure game, vivid gradients and chunky luxurious metallic highlights. Thin shiny beveled gold frame with tiny ornamental gold olive sprigs, teal gemstone inlays, small beautifully sculpted corners and a bright star centered at top in a little gold crown ornament. UPPER TWO THIRDS is a full scenic window flanked by slender gold arches at the sides. Golden sunbeams and cotton clouds, beautiful turquoise blue sky, distant warm ancient Judean city on green rolling hills, flowering hillside, a few olive branches. Keep middle of landscape luminous and open. NO HUMAN OR FIGURE here, the character artwork will be composited at runtime.
> At precisely 65% of the way DOWN the card center a wide, gently curved rich midnight royal blue satin banner with a thin shiny gold piping, luxurious folds at either end, an EMPTY wide dark flat dark blue field to add character name later. Banner spans the entire width and takes about 15% of card height. Under this ribbon bottom 27% of the card is a rich dark sapphire field with subtle gold filigree, very subtle embossed blue-on-blue swirls, tiny stars. Keep this lower blue area clean with plenty of open space for a rarity emblem and labels that we will add later. Ornamental gold leaf corner mounts at the very bottom. Spectacular craftsmanship. Absolutely NO text, NO letters, NO logo, no numbers, no character or silhouette, no circular portrait frame.

## Colección ilustrada y equipamiento directo

[Guía del Taller de apariencia](APARIENCIA.md) · [Fuentes del arte](appearance-sources.json) · [Catálogo](../data/appearance.json)

El componente `#wt-look` mantiene personaje, avatar, insignia, estrellas y paisaje mientras el jugador recorre las tarjetas. Un toque equipa o quita. En una pieza por recibir, el servidor entrega y equipa en una sola operación. La confirmación usa `RewardShow` de nivel 4 y destello local. Respetar la cuadrícula, la posición de desplazamiento y el movimiento reducido. Las piezas bloqueadas se prueban con una explicación breve.

`RealmRibbon` muestra los 40 [estandartes originales rotulados](../imgs/mobile/appearance/titles/named) con la proporción de la imagen y una etiqueta accesible. Con `lettered` activo el texto ya forma parte del PNG. El lienzo de 600 × 142 queda para bases personalizables sin inscripción. El HUD alinea el título a la izquierda bajo el nombre. `wt-alternate` en el contenedor alterna el nivel y el estandarte en dos fases excluyentes de tres segundos. `wt-breathe` desvanece y eleva la línea durante 210 ms y presenta el siguiente contenido en 270 ms, con un recorrido máximo de 4 px. Con movimiento reducido solo se mantiene la alternancia. El marco del HUD mide 134 % del diámetro de referencia y el de perfil 176 %. El paisaje de `.look-hud` lleva un degradado azul para proteger el contraste de las acciones. En victoria se usa el mismo PNG para la base gris y la capa recortada. La elección del estilo nunca cambia el puntaje.

**Efectos de personaje** · [Ocho motivos](../imgs/mobile/appearance/effects) con origen y movimiento definidos en el catálogo. `RealmEffect(host, pieza, reducido)` de `js/vault-look.js` sustituye la capa anterior. Una pieza vacía la elimina. `.look-fx` usa diez partículas detrás del personaje, sin capturar pulsaciones. Cada trayectoria usa transformaciones y opacidad. Con movimiento reducido los motivos se mantienen quietos. El vestidor pausa el efecto del perfil y solo anima la prueba seleccionada. En Efectos, la escena identifica la pieza y permite alternar entre perfil y victoria sin equipar ni cobrar. El filtro por origen se comparte con las otras cuatro categorías. El mismo componente funciona en el Taller, la entrega de premios y la victoria confirmada. Mantener la cuadrícula estática y el rostro y los textos libres.

En el Pase, `.gp-pass-card` muestra la pieza y el premio base. La ficha `.gp-extra` identifica rareza, estado y nombre. Los títulos se rotulan con `RealmRibbon` en una fila completa. Al cobrar, `RewardShow` presenta ambos premios y ofrece equipar la pieza nueva. Una meta ya cobrada enlaza a Mi apariencia para recoger la pieza pendiente.

## Regalo del creador y pendientes de apariencia

En Inicio, `js/gratitude.js` y `css/gratitude.css` unen diálogo modal, un único IdleStage, luz, partículas y el estandarte oficial rotulado de Joven explorador. Se espera a los avisos, guías y presentaciones en curso. La tarjeta final usa el compañero, el retrato, el marco y el paisaje de la cuenta. La vista previa es informativa hasta confirmar. El modo reducido emplea el póster y elimina transiciones y partículas. Los botones permiten omitir la narración o confirmar por separado. En la cabecera del diálogo, Escuchar y Silenciar controlan únicamente esta escena. Se reutiliza `CharacterVoice.faceFor` sobre los ocho fotogramas del atlas de cada guía. La pose de la boca sigue la intensidad de la voz y se cierra en las pausas. Sin movimiento o al ahorrar datos se mantiene el póster. El panel permite ensayar ambos guías. No crear una segunda entrega al ensayar.

En Premios, `.gp-look-awards` conduce a `perfil?pendientes=1#look`. El Pase usa `perfil?pieza=…#look` para enfocar la pieza vinculada. Mantener los indicadores y la edición cerrada sin barras ficticias. Arte, fuentes y origen en [Mi apariencia](APARIENCIA.md). [Operación](AGRADECIMIENTO.md).

## Marcos, diario y podio de premios · 21 de diciembre de 2026

- En Perfil, el marco ocupa la última columna de `profile-rank.has-frame`. Escudo, rango y retrato tienen espacio propio. Al retirar el marco, vuelve la fila normal. En Amigos, Clan y Ranking el retrato conserva su espacio y se encoge por dentro. El aro se recalcula con el tamaño del contenedor. La miniatura de Sala y del podio va arriba a la derecha, separada del nombre.
- En Premios, `Stories.portals(host)` abre el diario y la bolsa. La cabecera azul conserva el progreso o los límites durante el desplazamiento. Las historias descubiertas incluyen retrato, cita y acceso a la escena. Las bloqueadas ocultan el relato. Al volver de una escena se recupera el desplazamiento. Mis ayudas distingue existencias, usos, restricciones y movimientos.
- Para entregas conjuntas, pasar a `RewardShow.present` una lista `podium` con nombre y recurso gráfico por premio (`name`, `asset`). Opcionalmente incluir `text`, `kind` y `appearance`. Los premios confirmados se turnan cada tres segundos. Tocar una miniatura o una flecha pausa el recorrido. La reproducción automática se detiene al ocultar la página y queda desactivada con movimiento reducido. Continuar cierra el panel. La entrega y el saldo pertenecen al servidor.
- Se reutilizan la terraza, el pedestal, los iconos de historias y el arte del catálogo. No se requieren imágenes nuevas. Las pruebas visuales en `tests/reward-views.cjs` utilizan respuestas simuladas y admiten la variable `CAR_SHOTS` para guardar capturas.

## Firma del estudio

La identidad principal de la PWA, el icono de instalación, la portada y las pantallas de carga pertenecen a Camino al Reino. La firma «Desarrollado por DEKLAN STUDIO» se reserva para créditos, acceso y presentación del estudio.

- Fuentes aportadas por el estudio en «Tres logotipos premium para Deklan Studio.png» e «Identidad visual de Deklan Studio.png». El [SVG](../imgs/mobile/studio/deklan-studio.svg) reproduce en trazados la D con el oso en negativo, las letras y la franja azul. Mantener su transparencia y proporción de 623 × 200. No necesita fuentes ni imágenes externas.
- Sobre fondos claros se usa el SVG directamente en negro #0D1117. Sobre oscuros se añade el fragmento `#inverse` para usar blanco #F7F8F7. Ambas variantes comparten el acento #B8DCEB. Mantener el nombre accesible en el atributo `alt`.
- Cargar `app/studio.php` con `require_once` y llamar a `studio_credit($surface, $prefix)`. El prefijo lleva desde la página al directorio del juego. Usar `auth` debajo de la tarjeta de entrada, `settings` sobre fondo claro, `admin` en el menú lateral y `public` en el pie con lema, autor y versión. El componente enlaza `css/studio.css` una vez por documento.
- La presentación de agradecimiento recibe el nombre y la ruta desde PHP mediante `data-studio` y `data-logo`. Se mantiene la transición de la escena sin añadir animaciones al logotipo.

### Aviso de Jueces · R006

La portada `imgs/mobile/dispatch-jueces-v1.webp` mide 960 × 437 px y pesa 93 770 bytes. Se utiliza la misma imagen en la guía y el aviso. El título y los controles se dibujan fuera de la ilustración. El encuadre conserva a Gedeón y la antorcha en pantallas estrechas.

Referencia de ImageGen en el catálogo del juego, `imgs/mobile/characters/gedeon-still-v1.webp`. Prompt de composición para futuras adaptaciones.

> Panorámica 2,2:1. Gedeón de Jueces 7 con antorcha y cántaro, en primer plano en la franja central. Atardecer azul y dorado sobre el valle con tiendas y luces. Estilo cartoon bíblico 3D, sin texto ni logotipos.

## Campaña · Rut y 1 Samuel

Portada de la revisión R007 en `imgs/mobile/dispatch-rut-v1.webp` (960 × 540). Fuente ImageGen, 27 de diciembre de 2026. La interfaz aporta los textos y controles.

> Horizontal 16:9. Rut con un haz de cebada junto a Noemí con su bastón, de camino a Belén al atardecer. Rostros cercanos y sonrientes en el centro, manto turquesa y pañuelo lavanda. Cosecha dorada y colinas, cartoon bíblico 3D de formas suaves, sin textos ni marcos.
