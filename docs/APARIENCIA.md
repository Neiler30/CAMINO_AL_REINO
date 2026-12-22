# Apariencia · Colección del Reino

En **Perfil → Mi apariencia** (`perfil#look`) toca una pieza disponible para equiparla sin salir de la cuadrícula. Otro toque en la pieza equipada la retira. Las piezas bloqueadas se pueden probar sin guardarlas. **Detalles** muestra la información sin reemplazar la colección. **Restaurar apariencia** requiere confirmación y quita el equipo, incluido el efecto de victoria, sin tocar inventario, personaje, puntuación ni progreso.

| Colección | Piezas iniciales | Dónde se ve | Arte |
|---|---:|---|---|
| Marcos | 20 | Avatar, HUD y perfil | [PNG](../imgs/mobile/appearance/frames) |
| Títulos | 40 | Estandarte ilustrado con nombre, HUD, vitrina y perfil | [PNG rotulados](../imgs/mobile/appearance/titles/named) |
| Fondos | 20 | Tarjeta del perfil, barra superior y vista previa | [WebP](../imgs/mobile/appearance/backgrounds) |
| Estrellas | 10 | Resultado de campaña y vista previa | [PNG](../imgs/mobile/appearance/victory-stars) |
| Efectos | 8 | Vista previa, perfil y victoria confirmada de campaña | [PNG](../imgs/mobile/appearance/effects) |

Los puntos rojos en las categorías del vestidor indican que hay piezas por recibir. **Recientes** incluye las obtenidas en los últimos siete días. La cuenta empieza con la apariencia predeterminada. Las antiguas piezas de bienvenida pasan a metas de campaña o a la [edición limitada](AGRADECIMIENTO.md). Toda propiedad anterior se conserva.

### Efectos del personaje

Si aún no tienes un efecto equipado, la pestaña muestra una prueba sin modificar tu cuenta. Toca un efecto bloqueado para probarlo con tu personaje y consultar su origen. Pulsa **Ver victoria** o **Ver perfil** para cambiar de escena. El primer filtro de la cuadrícula permite buscar por estado u origen en todas las categorías. Para cambiar entre efectos disponibles basta un toque. Solo se equipa uno a la vez. En el perfil lo ven también quienes te visitan. Si se pierde un nivel o todavía se espera la confirmación del servidor, el resultado no muestra el efecto.

| Efecto | Cómo se consigue |
|---|---|
| Destellos del alba | Completar 2 niveles |
| Hojas del olivo | Completar 6 niveles |
| Almendros en flor | Pase del Reino a 1.000 XP |
| Mariposas del jardín | Abrir 3 cofres |
| Plumas de paz | Completar 7 desafíos de Sabiduría distintos |
| Llamas de Pentecostés | Pase del Reino a 30.000 XP |
| Lluvia del firmamento | Sorteo del cofre épico. Conserva la clave histórica `sky` |
| Gemas del Reino | Sorteo del cofre legendario |

## Origen y entrega

- Cada ficha muestra el origen y, cuando hay una meta medible, el progreso. El servidor calcula niveles superados o perfectos, desafíos distintos, trofeos, logros reclamados, ascensos, premios de evento, miembros del clan y aperturas. Por ejemplo, la Estrella de la Promesa requiere abrir cinco cofres. Las metas de clan y evento se comprueban al reclamar en Apariencia.
- Los cofres conservan sus lotes garantizados y el porcentaje total de premios especiales. Al ampliar el sorteo cambia la probabilidad individual. La ficha del cofre muestra las probabilidades de la cuenta y excluye lo que el jugador ya tiene. Las piezas de meta se reclaman y equipan al tocarlas. Un destello en la vista previa y una marca en la tarjeta confirman la entrega. Los títulos de Logros activos se reciben con el logro. Los títulos de definiciones antiguas inactivas se pueden ganar mediante nuevas metas. Las definiciones antiguas permanecen intactas.
- La presentación global muestra el objeto sobre el personaje o la tarjeta del jugador. Los lotes presentan sus distintas piezas en cola. La entrega especial desde Tesoros deja un recibo privado que el HUD del titular presenta en la siguiente visita compatible. Repetir la presentación nunca crea otra pieza.
- Los 40 títulos oficiales incluyen el nombre en el PNG transparente. El taller permite descargar el arte rotulado. Solo se compone texto para cintas vacías o nombres personalizados. El perfil muestra el acceso a Mi apariencia a todo el ancho. La bolsa sigue en Tesoros y los beneficios de campaña se mantienen activos. El HUD usa una animación CSS de seis segundos con dos fases de tres. Cada texto sale hacia arriba y el siguiente entra desde abajo con un fundido suave. Con movimiento reducido cambia sin desplazamiento. No hay temporizadores de navegación. El resultado de victoria sigue recortando el relleno sobre el mismo dibujo en gris, con valores de 0 a 100 % por estrella.

### Distribución inicial de las 98 piezas

| Vía | Piezas | Entrega |
|---|---:|---|
| Edición limitada | 1 | Joven explorador, reservado al regalo del creador |
| Pase del Reino | 16 | Una por meta junto con la ayuda o Sabiduría |
| Cofres | 19 | 2 de Bronce, 3 de Plata, 2 de Oro, 2 de Épica y 10 de Legendaria |
| Metas del jugador | 53 | 14 por niveles, 8 por niveles perfectos, 8 por desafíos, 5 por ascensos, 3 por logros, 3 por trofeos, 4 por clan, 5 por eventos y 3 por aperturas |
| Logros con título | 9 | Al cobrar el logro correspondiente |

| XP | Pieza | XP | Pieza |
|---:|---|---:|---|
| 100 | Marco Sendero | 10.000 | Marco Zafiro |
| 250 | Título Viajero del desierto | 15.000 | Título Viajero de los siglos |
| 500 | Fondo Montañas de Ararat | 20.000 | Fondo Monte Sinaí |
| 1.000 | Efecto Almendros en flor | 30.000 | Efecto Llamas de Pentecostés |
| 2.000 | Marco Pergamino | 45.000 | Marco Resplandor |
| 3.500 | Título Explorador de Salem | 60.000 | Título Cronista de las Escrituras |
| 5.000 | Fondo Tierra de Canaán | 75.000 | Fondo Amanecer en la Tierra Prometida |
| 7.500 | Estrellas Sabiduría | 90.000 | Estrellas de cristal |

Las metas de cada actividad se escalonan para que el jugador consiga una pieza distinta por hito. Celestial se obtiene con cinco niveles perfectos y Victoria con veinte. Fuego, Jerusalén antigua, Centinela del Reino, Élite y Leyenda se reparten entre los ascensos 2, 3, 4, 5 y 7. Los eventos dan una pieza por cada uno de los cinco primeros premios cobrados. Las piezas adquiridas se conservan. El historial del Pase muestra el regalo del recibo original.

El cofre legendario puede entregar Corona de Salem, Luz del Reino, Eternidad, Heredero de Sabiduría, Custodio del Reino, Viajero de la eternidad, Horizonte celestial, Reino de Gloria, Gloria legendaria o Gemas del Reino. El beneficio de XP sigue en el grupo especial. Las piezas se incorporan al cargar el catálogo inicial y se respetan las ediciones posteriores del estudio. El marco Gloria dorada sigue siendo una meta garantizada al superar 150 niveles.

En **Economía → Pase del Reino** se consultan el premio base y la pieza vinculada. Para cambiar la pieza, en el Taller elige el origen Pase del Reino e introduce la posición desde 1, por ejemplo 3 para la tercera meta. Primero libera la posición anterior cambiando su origen. La posición conserva el vínculo si se ajusta la XP. Para acortar el Pase, reasigna antes las piezas de las metas que se quitarán.

El servidor comprueba la XP, la posición y las revisiones. La transacción guarda en el recibo de `growth_marks` la clave `look` solo si añadió una pieza al inventario. La reapertura administrativa respeta las propiedades previas y permite recuperar el premio original. Si el jugador cobró la meta antes de esta actualización, la pieza se reclama en **Perfil → Mi apariencia** con ese recibo, sin repetir la entrega del recurso base.

## Taller de administración

Abrir **Estudio → Taller de apariencia** (`admin/apariencia`). Buscar por nombre o identificador. Cada pieza muestra cuántas cuentas la poseen y cuántas la usan. Para crear una, elegir **Nueva pieza**, una clave corta en minúsculas y una categoría, subir el archivo, completar los campos, seleccionar el origen y la meta, marcar **Disponible** y guardar con un motivo. Una pieza nueva empieza retirada hasta marcar la casilla.

En **Efectos**, elige un PNG cuadrado transparente y un **Movimiento**. El Taller reproduce la combinación antes de guardar. El servidor comprueba el movimiento contra `LOOK_MOTIONS`. Cambiarlo conserva la propiedad y el equipo de la pieza.

Para subir un estandarte rotulado, marca **La ilustración ya incluye el nombre**. Si cambias el nombre de un título original, el taller usa su base sin letras para mostrar la nueva inscripción. Si el arte rotulado es propio, sube la ilustración con el nombre nuevo. La clave y la categoría permanecen fijas al publicar. Se pueden cambiar el nombre, la descripción, el arte, la disponibilidad, la rareza, el origen y, en títulos, la tipografía y el color. El taller guarda la revisión, el autor, el motivo y los valores anteriores y nuevos. Si otro administrador publica mientras se edita, recargar antes de repetir el cambio. Desactivar una pieza impide nuevas entregas desde el taller y las metas. Los jugadores que ya la poseen la conservan y pueden equiparla. Los logros históricos mantienen sus entregas independientes.

Para incluir una pieza en un cofre, guardar primero la pieza y asignarla al lote o a los premios especiales en **Estudio de Tesoros**. Elegir el origen Tesoros por sí solo no cambia la distribución. Sustituir la pieza en los cofres activos antes de retirarla. Las entregas directas se realizan en Tesoros con el identificador del jugador y cantidad 1.

El navegador prepara el arte con canvas. El servidor comprueba sesión, permisos, origen, CSRF, revisión, dimensiones, formato y tamaño final de hasta 2 MiB. Para PNG verifica CRC, descompresión y canal alfa. Para paisajes acepta un fotograma WebP VP8 opaco y retira el perfil ICC opcional. Las rutas se calculan en el servidor con la clave y la huella del archivo. Los archivos antiguos se conservan para revisiones anteriores.

## Persistencia y migración

El [catálogo inicial](../data/appearance.json) se integra en la última revisión de `vault_versions` mediante `look_catalog`. Las cinco monturas activas antiguas y las monturas en preparación usaban SVG. Los títulos de Tesoros compartían una sola imagen y Oasis reutilizaba un paisaje de campaña. Las claves históricas se mantienen, incluidos `oasis`, `skyline` y `stars`. Los espacios ajenos a la colección se conservan. La primera edición desde el taller guarda el catálogo combinado. Las revisiones posteriores respetan lo ya editado.

No se necesita SQL de migración. Se reutilizan `achievement_inventory` para propiedad y fecha, `vault_users.equipment` para el equipo, `users.title` y `achievement_showcase` para la clave histórica del título, `vault_receipts` y `vault_audit` para entregas y auditoría. El nombre visible puede cambiar. La clave de inventario del título permanece estable. El servidor controla concesiones, propiedad, revisión y reintentos en la transacción de Tesoros.

La petición `view` con `wardrobe: true` en `php/api/vault.php` devuelve las condiciones de la cuenta. `collect` vuelve a verificar la meta con el registro del jugador bloqueado. La opción `wear` equipa la pieza dentro de la misma transacción. `equip` acepta la clave de la pieza, `off` o el código especial `reset`. El cliente conserva la sesión musical y consulta los recursos por categoría con carga diferida. Los archivos de la colección no se incorporan a la precarga global.

## Dirección artística y reproducción

Usar ilustración bíblica juvenil, contornos cálidos, luz superior, reflejos de esmalte y siluetas reconocibles en miniatura. Reservar más relieve y filigrana para las rarezas altas. Distinguir las familias por motivos y materiales, además del color. Probar sobre fondo oscuro y claro.

- Marcos cuadrados con el centro vacío y sin ornamentos sobre los ojos. Usar un diámetro interior cercano al 60 %.
- Títulos horizontales entre 3 y 7 veces su altura. Integrar el nombre dentro del campo central, con contorno oscuro y letras claras. Mantener los adornos en los extremos y probar nombres largos en el HUD de 320 px.
- Paisajes horizontales de al menos 600 × 360. Separar el plano del personaje a la izquierda de las estadísticas a la derecha. Evitar textos y marcas.
- Estrellas cuadradas de cinco puntas, centradas sobre el eje del recorte de media estrella.
- Efectos en una lámina de cuatro columnas y dos filas. Cada motivo se exporta con transparencia en un cuadrado de 228 px. Usar la clave `effects` para procesar solo esta lámina.

Las once láminas base, la de efectos y las cuatro de títulos rotulados se generaron con la herramienta nativa de imágenes. [Prompts y referencias a originales](appearance-sources.json). Los originales quedan fuera de la aplicación. Para reproducir los recortes con esas mismas láminas, ejecutar `php -d extension=gd tools/appearance-atlas.php "directorio-de-originales"` en una copia de trabajo. El argumento final opcional selecciona una lámina, por ejemplo `frames` o `named0` a `named3` para los títulos rotulados. Revisar los cortes si se generan láminas nuevas.

## Verificación y publicación

- `php tests/progression.php` comprueba la entrega del Pase. `php tests/player_center.php` verifica la reapertura de premios.
- `php tests/vault.php` comprueba con esquema temporal los recibos, los permisos, la propiedad, las metas, el equipamiento, la restauración y la edición sin pérdida.
- `node --test tests/appearance.cjs tests/reward-show.cjs tests/audio.cjs` requiere Chrome y playwright-core. Valida imágenes únicas, transparencia, dimensiones, cadencia, títulos a ancho reducido, los diez estilos con seis puntuaciones, cola de premios y audio.
- Revisión visual local en Chrome a 320, 360, 390, 430 y 1260 px. Se ejercitaron las metas iniciales, las fichas bloqueadas, los filtros, el equipo tras recargar, el taller y la carga de PNG y WebP. También se comprobaron rutas, progresión, premios y administración de jugadores con las pruebas del proyecto.
- Antes de publicar, respaldar la base y los archivos, comprobar permisos de escritura en las cinco subcarpetas, subir primero el arte y el catálogo y después PHP, JS y CSS. Activar la revisión de caché 102 al final. Comprobar en Android e iOS instalados, incluido volver a la PWA durante una entrega. Conservar los archivos subidos desde el taller y las revisiones de inventario durante una reversión. No restaurar una base antigua sobre el progreso posterior.
