# Salón de tesoros · Game UI Kit

## Contratos y auditoría

El salón público requiere sesión. La auditoría de la instalación encontró 228 definiciones oficiales, 189 activas, 39 en preparación, 18 áreas visibles, 12 colecciones bíblicas, 60 personajes y 66 libros. Estas cifras describen la revisión, nunca alimentan el marcado. Los filtros, contadores y permisos provienen de `php/api/achievements.php`. Cada secreto y sus pistas se filtran antes de responder. Los dos nombres compartidos de grandes conquistas se presentan en Misterios sin volver a contarlos.

El porcentaje del salón compara conquistas con definiciones activas o ya obtenidas. Las categorías muestran el catálogo visible, incluidas las metas en preparación. El trofeo es la constancia permanente de cualquier logro reclamado, aunque el premio sea una insignia, personaje o experiencia. Un medallón evoluciona con el progreso del libro y su entrega se puede reclamar por separado. La propiedad de un personaje exige `owned`. Una prueba de administrador no equivale a una compra ni a una entrega.

La auditoría detectó 66 centros de medallón que solo usaban el recurso provisional y una diferencia entre perfil y vitrina sin configurar. Se produjeron los centros y se comparte el mismo criterio de exposición. Sin una fila guardada, se muestran los tres reclamos más recientes, desempate por ID descendente. Una selección vacía explícita se conserva. Los cambios del editor son borradores locales hasta pulsar Guardar vitrina. Los huecos se compactan al guardar según el orden de los pedestales.

## Rutas y componentes

`rewards.php` contiene los dos HUD y un diálogo nativo. `js/achievements.js` organiza la presentación con funciones DOM. Los textos del servidor se asignan como texto. `css/rewards-v3.css` delimita componentes con `.rv`. El desplazamiento pertenece al panel central. ResizeObserver mide los límites de las dos barras. Al abrir una ficha se conserva la lista, se aísla el foco y al cerrar se vuelve al disparador. La navegación guarda posición y filtros en el historial.

| Función o clase | Uso | Ejemplo |
| --- | --- | --- |
| summary, hall, heading | Resumen, progreso global y contador | `heading('Medallones', total)` |
| categoryCard | Pieza compacta con ilustración, contador y acceso | `categoryCard(c.name,c.id,n,total,open)` |
| goalCard | Requisito corto, premio, estado, seguimiento o acción | `goalCard(a,'next')`, `goalCard(a,'claim')`, `goalCard(a,'past')` |
| meter, progress | Barra accesible con valor y meta, relleno limitado al 100 % | `progress(a.explanation.progress)` |
| badge, characterCard | Sello oficial y retrato de catálogo | `badge(c.rarity)`, `characterCard(c)` |
| filtered | Búsqueda sin tildes, filtros plegables, orden y paginación | `filtered(host,key,rows,spec,match,draw,sort,limit)` |
| pieceArt, trophyMark | Arte principal, sello de tipo y meta de serie | `pieceArt(a,'trophy')` |
| medal, evolution | Centros propios y aros por avance | `medal(b,'silver')` |
| sheet, breakdown | Cabecera de detalle, requisitos, pasos, récord y restante | `sheet(name,state,art,badge(rarity))` |
| characterDetail | Ficha con fuente oficial, biografía, referencias, selector y un idle | `characterDetail(c)` |
| empty, state | Vacíos, preparación, secretos, progreso, cerca, logrado, por reclamar y reclamado | `empty('Sin coincidencias','Prueba con otros filtros.','telescope')` |
| claimButton, reveal, sparkle | Reclamación directa o secuencial, celebración y sonido opcional | `claimButton([a])` |
| showcase, pick | Tres pedestales y título adquirido | `rewards.php#showcase` |

Los accesos admiten `#summary`, `#achievements`, `#album`, `#books`, `#rewards`, `#showcase`, `?category=characters`, `?category=days` y `?achievement=ID#achievements`. El enlace al selector emplea `profile.php?character=ID`. Las grandes colecciones enlazan las metas reales por ID y reutilizan las de un solo libro cuando corresponde.

## Arte y comportamiento

- Formato de juego con ancho máximo de 480 px, ficha de hasta 470 px y 91 dvh, margen lateral de 10 a 16 px, separación de 8 a 11 px, navegación de cinco destinos. Dos columnas para categorías y tres para coleccionables. En alturas de hasta 620 px se reduce la cabecera. El contenido de la ficha se desplaza bajo el cierre persistente.
- Trebuchet MS y Arial, texto de 14 a 15 px, nombres de 14 a 16 px, apoyo de 12 px y títulos de 19 a 28 px. En anchos de hasta 360 px se admite 11 px para apoyos breves. Botones de acción desde 40 px. El estado se indica con texto además del color.
- Papel `#fffbec`, tinta `#143e61`, azul `#08639e`, oro `#ffca40`, borde `#d0a665`. Las rarezas usan los emblemas y colores de `data/character-rarities.json` y el catálogo único `data/characters.json`. Plata, verde, azul, violeta y dorado distinguen los cinco grados. El sello queda dentro del retrato.
- Medallones con estado bloqueado, bronce al completar el libro, plata desde 75 estrellas y oro a las 90. El aro se compone en CSS. Los cambios de evolución se comparan por propietario y generación en almacenamiento local. La verdad del progreso sigue en el servidor.
- Entrada de capítulo de 220 ms, panel de 260 ms, barra de 400 ms, realce de 550 ms y partículas de 800 ms. Se omiten con movimiento reducido. Un único IdleStage se destruye al cambiar o cerrar ficha. Ahorro de datos y movimiento reducido usan la pose fija. Las tarjetas cargan imágenes diferidas. La celebración respeta el ajuste de sonido.
- `imgs/mobile/achievements/` incluye tres panoramas de 960 × 312 y 108 piezas transparentes de 256 × 256. De ellas, 66 son centros en `books/`, 18 son categorías y 24 son navegación, tipos, estados y reserva del kit. Los nombres terminan en `-v1.webp`. Los originales de ImageGen están en `output/mobile/rewards-v3/sources/`, los encargos en `prompts.json` y el empaquetado en `pack.cjs`. La hoja de control es `review.png`. Con Playwright y Chrome disponibles se puede ejecutar `node output/mobile/rewards-v3/pack.cjs`. No se envían los originales ni las hojas completas al jugador.
- El plan de 260 entradas de `data/achievement-assets.json` conserva las rutas y los estados para producción posterior. Los 66 motivos de libros figuran listos. Para el resto se combinan emblemas de familia, marcadores, tipo de pieza y retratos oficiales. Las rutas personalizadas fuera de los iconos base prevalecen. Los marcos y variantes pendientes no se conceden. El editor y las fichas usan `php/includes/reward_art.php`. El Estudio muestra los recursos en `admin/design-studio.php#studio-rewards`.
 
## Entregas y ampliaciones

El resumen propone hasta dos metas de familias distintas por distancia y proporción. Solo considera condiciones reconocidas con una ventana de cinco pasos. El servidor consulta disponibilidad consecutiva en SQL y el respaldo de preguntas. Es una ayuda de presentación que no cambia los requisitos. Las metas fijadas se muestran aparte.

Los POST conservan sesión, comprobación de origen, CSRF, bloqueo de usuario, validación de estado y recibo único por usuario y logro. Cada lote es una serie de reclamaciones independientes. Si falla una, se refresca el salón y las anteriores siguen guardadas. Se excluyen opciones, tipos desconocidos, premios pendientes y selecciones de personaje que requieren equipar. Los hitos propios del selector pasan por `save_avatar.php`. Vitrina comprueba cada derecho de exhibición y el título. No se requiere migración de datos.

Los descriptores de premio, el registro de tipos, la ficha y el historial permiten añadir nuevas fuentes cuando existan sus contratos en el servidor. No se registran consumibles, encuentros ni cantidades futuras. Una aparición narrativa nunca implica propiedad.

## Verificación

Ejecutar `php tests/rewards_v3.php` desde la raíz con la base local del proyecto. Usa las tablas temporales de `tests/character_collection_v2.php`, valida recursos, entregas repetidas, propiedad, arte de perfil y vitrina. No se escriben cuentas reales.

Con Playwright y Chrome locales, ejecutar `node output/mobile/rewards-v3/smoke.cjs`. Se puede indicar PHP mediante `PHP_BIN`. Renderiza el HUD y los datos de prueba de PHP, intercepta la red del navegador y prueba la interfaz con respuestas aisladas. Incluye tamaños 320 × 568, 390 × 844, 430 × 932 y 1280 × 800, filtros, fichas, evolución, movimiento reducido, reclamación individual y múltiple, selección de trofeos, secretos, vínculos y estado vacío. Las capturas se escriben junto al script. Este recorrido no incluye instalación física de la PWA ni autenticación contra una cuenta real.


## Economía y progresión V2

Las rutas #experience y #treasures usan el panel de progresión. Cada estación del Pase del Reino abre la ficha inferior compartida. Tras reclamar, la ficha enlaza a Mis ayudas o a Tesoros. El premio de rango pertenece a #rewards. Véase [Diseño de economía y progresión](GAME_ECONOMY_PROGRESSION.md).

## Reconciliación de apariencia

El cobro de una pieza faltante de una meta ya premiada no reabre el premio base. Los estados y las vías para reclamar se detallan en [Mi apariencia](APARIENCIA.md). La única vía nueva para Joven explorador es la [edición limitada](AGRADECIMIENTO.md). Su propiedad queda protegida al reabrir otras recompensas.
