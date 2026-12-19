# Balance de campaña y Sala · 1.5.0 · R005

Publicación del 19 de diciembre de 2026. [Guía del jugador](../app/guide.php) · [Kit visual](GAME_UI_KIT.md) · [Sala](SALA.md) · [Historial](RELEASES.md)

## Resultado en producción

En caminoalreino.gt.tc se comprobaron las 35 huellas SHA-256 del paquete. Quedaron cero archivos pendientes y cero cuentas sin inicializar. Se respaldaron los 26 originales que ya existían. El cambio se aplicó con cero salas en carga o partida. Se retiró el instalador temporal tras verificar la publicación. El respaldo cubre los archivos sustituidos y no constituye una copia completa de la base de datos.

El historial remoto terminaba en el envío 9. Se verificaron 3.000 preguntas activas y cinco modalidades abiertas. El envío 10 actualizó el modal 9 de Sala y el 11 presentó los corazones y los Puntos de Sala. Se registraron siete destinatarios por envío en la campana. La cifra indica entregas internas, no lecturas. Se comprobó en Inicio el modal 11, su imagen y el destino de «Ver detalle» hacia la guía. No se modificó el banco editorial.

## Corazones del Camino

- Cada cuenta tiene inicialmente tres corazones. La campaña lee la reserva común al entrar, responder y usar ayudas. El mapa y el HUD comparten el diálogo. El servidor impide iniciar un intento con cero vidas. Un intento terminado permanece cerrado aunque se recupere una vida.
- Con la primera pérdida se fija el próximo vencimiento. Perder más vidas mantiene ese plazo. Cuando el reloj SQL alcanza el vencimiento, se suman `min(faltantes, 1 + floor((ahora - vencimiento) / intervalo))` vidas. El vencimiento se adelanta tantos intervalos como vidas ganadas y se anula al completar la capacidad. El intervalo inicial es de 600 segundos. Desde cero, tras 30 minutos sin operaciones, se recuperan tres.
- El cálculo se materializa con la siguiente operación del servidor, incluso después de una desconexión. La pantalla usa una referencia monotónica para dibujar el contador. Sincroniza al volver a la pantalla, recuperar conexión, vencer el plazo y cada 30 segundos mientras está visible. Las notificaciones internas aparecen al volver a tener vida desde cero o al completar el máximo, según las preferencias administrativas.
- Vida añade una unidad real y se conserva si la reserva está completa. Escudo absorbe la pérdida y mantiene el fallo en la respuesta. 50/50 y Pista mantienen su inventario. Las vidas internas de Sala pertenecen a su propia partida.

| Corazones faltantes | Recuperar uno | Recuperar todos |
| --- | ---: | ---: |
| 1 | 15 | 15 |
| 2 | 15 | 30 |
| 3 | 15 | 40 |

La ficha indica saldo, precio, saldo posterior y la alternativa gratuita. Solo permite una unidad o todas las faltantes. El servidor bloquea la cuenta y la reserva dentro de la transacción, comprueba revisiones de vidas y reglas, saldo, cantidad y precio. Una propuesta desactualizada exige revisar la compra. El descuento de Sabiduría y el abono de vidas se confirman juntos. Una recarga parcial conserva el vencimiento.

Tras la confirmación, la vista revela cada corazón comprado en orden a partir de 90 ms, con 440 ms entre inicios y un efecto de estrella por unidad. Con tres faltantes se ve 1/3 → 2/3 → 3/3 por un único cargo de 40. Cerrar interrumpe la presentación y conserva la transacción. Con movimiento reducido se presenta el resultado directamente.

## Recompensas de Sala

El anfitrión puede cambiar «Puntos de Sala» antes del inicio. Las salas nuevas lo tienen activo inicialmente si la modalidad lo permite. Conviene revisar «Ajustar» en las salas de espera anteriores a la migración, que pueden aparecer con el premio desactivado. Las reglas y los participantes quedan registrados al iniciar. Las partidas antiguas no reciben premios retroactivos.

| Concepto | Regla |
| --- | --- |
| Marcador | Conserva las reglas de la modalidad, incluida rapidez. Solo determina el resultado de la partida. |
| Puntos de Sala | 10 por victoria válida con el premio activo. Saldo acumulado por cuenta, reservado para una mecánica futura. |
| Ranking | El marcador, la rapidez y la victoria no aportan puntos globales. Se conservan el histórico y las sanciones. |
| Límite | 100 por jugador y día de Bogotá. Al agotarlo se avisa una vez y se puede seguir jugando. |
| Sabiduría | Los aciertos válidos se liquidan al finalizar según las tarifas y límites existentes de Economía. |

Se prioriza a los supervivientes del modo de eliminación. Un empate por el primer puesto individual queda sin premio. En cooperativo todos ganan al cumplir la meta. Se exigen cuentas distintas. Un abandono, una plantilla alterada o un participante activo sin señal durante más de 45 segundos al liquidar anulan la recompensa. Una red inestable puede provocar este último caso.

El servidor registra una respuesta por partida, ronda y jugador. Bloquea la partida, las cuentas en orden y el cupo del día. Una clave única por partida y ganador evita repetir el abono. Las alertas señalan tres o más aciertos de menos de 450 ms por jugador, o un grupo que alcanza cuatro partidas puntuables en una hora con un único anotador de al menos tres aciertos en la partida examinada. Se revisan manualmente. Jugar habitualmente con amigos no genera por sí solo una sanción. No se puede inferir con certeza que dos cuentas diferentes pertenecen a la misma persona.

## Administración

En **Economía → Balance · Puntos de Sala y corazones** se configuran disponibilidad general y por modalidad, estado inicial, premio, límite múltiplo del premio, mínimo de participantes, alertas y umbral de repetición. Para campaña se configura capacidad de 1 a 6, intervalo en minutos, tienda, precios por cantidad y notificaciones. Los precios iniciales para cuatro, cinco y seis son 55, 70 y 85, solo aplicables si se amplía la capacidad.

El resumen muestra puntos emitidos, cupos agotados, partidas con y sin premio, abandonos, alertas, recuperaciones gratuitas, compras y gasto de Sabiduría. La ficha del jugador muestra saldo de Sala, vidas, próxima recuperación e historial. Permite ajustar la cantidad o restaurar la reserva con un motivo. Los cambios se validan en el backend con permisos, CSRF, revisión y registro de actor. El panel consulta los últimos 50 eventos, 20 alertas de partida y hasta 100 jugadores al límite del día.

## Migración, publicación y recuperación

1. Comprobar destino, copias recuperables, versión e historial. Comparar los archivos de destino antes de sustituirlos y conservar los originales. Mantener fuera del paquete las credenciales, los audios cargados por administración y los bancos de preguntas.
2. Aplicar [balance_schema.sql](../php/includes/balance_schema.sql) antes del código. Crea siete tablas InnoDB mediante `IF NOT EXISTS` y usa `INSERT IGNORE` para conservar las reglas y vidas existentes. La alta de nuevas reservas ocurre al primer acceso. El esquema es aditivo. MySQL confirma el DDL por separado.
3. Confirmar que no queden cuentas sin reserva y esperar a que no haya salas en carga o partida. Subir dependencias, servicios, API, interfaz y guía. Comparar las huellas con el paquete. Probar Economía, el mapa y el interruptor sin gastar recursos reales.
4. Publicar `data/releases.json` al final. Abrir Inicio y comprobar el registro de envíos, sus destinatarios y la guía. Retirar el instalador. Mantener las copias de recuperación en almacenamiento protegido.
5. Ante un fallo, desactivar los premios o la tienda afectados y evitar nuevas partidas durante la recuperación. Comparar los originales respaldados con el manifiesto y restaurar únicamente el conjunto compatible de código. La versión anterior puede volver a dar puntos globales, por lo que Sala debe permanecer fuera de uso durante esa reversión. Conservar tablas, movimientos y envíos ya realizados. Corregir hacia delante cualquier saldo afectado mediante operaciones auditadas. No restaurar una base antigua sobre el progreso de jugadores.

## Validación

- Se verificó la sintaxis PHP y JavaScript. Pruebas locales superadas en `tests/` con balance, stories, discipline, player_center, room_studio, room_catalog, room_questions, economy_center, progression y releases. El validador editorial registró 182 advertencias de dificultad preexistentes. No se editaron preguntas.
- [Prueba de balance](../tests/balance.php) usa una base aislada y plazos simulados del servidor. Comprueba niveles consecutivos con dos y una vidas, derrota, entrada bloqueada, recuperación durante la partida y tras desconexión, repetición de migración, compras parcial y completa, saldo insuficiente, dos procesos simultáneos con una sola compra aceptada, duplicados, abandono, rapidez, premios desactivados, empate, eliminación, cooperativo, cupo y aviso único.
- En Chrome local con sesiones sintéticas se revisaron anchos de 320, 390, 430 y 1366 px, persistencia al recargar y compra de tres con saldo de 90 a 50. Se observaron inicios de animación separados por 427 y 449 ms. En el duelo de prueba hubo 15 puntos internos, 10 de Sala para el ganador, cero para el rival y cero cambios al ranking. Una cuenta sin permisos recibió 403 al solicitar administración.
- La comprobación en producción fue visual y de lectura para las recompensas. No se hicieron compras ni partidas de prueba con cuentas reales. Queda pendiente probar dos dispositivos físicos simultáneos y la PWA instalada. Los diálogos antiguos con reglas sustituidas pueden necesitar una nueva grabación para acompañar los textos actualizados.

## Archivos de la entrega

El orden siguiente corresponde a los índices del paquete, desde cero. En este despliegue los originales existentes se guardaron en el directorio protegido `php/includes/bal150/` como `prev-N.bak`.

- `0` · [php/includes/balance.php](../php/includes/balance.php)
- `1` · [php/includes/room_balance.php](../php/includes/room_balance.php)
- `2` · [php/includes/combat_room_helpers.php](../php/includes/combat_room_helpers.php)
- `3` · [php/includes/guide_editions.php](../php/includes/guide_editions.php)
- `4` · [php/includes/room_studio.php](../php/includes/room_studio.php)
- `5` · [php/includes/stories.php](../php/includes/stories.php)
- `6` · [php/api/hearts.php](../php/api/hearts.php)
- `7` · [php/api/get_level_questions.php](../php/api/get_level_questions.php)
- `8` · [php/api/submit_answer.php](../php/api/submit_answer.php)
- `9` · [php/api/get_combat_state.php](../php/api/get_combat_state.php)
- `10` · [php/api/start_game.php](../php/api/start_game.php)
- `11` · [php/api/leave_room.php](../php/api/leave_room.php)
- `12` · [php/api/close_room.php](../php/api/close_room.php)
- `13` · [php/api/kick_player.php](../php/api/kick_player.php)
- `14` · [admin/balance-api.php](../admin/balance-api.php)
- `15` · [admin/js/balance.js](../admin/js/balance.js)
- `16` · [admin/css/balance.css](../admin/css/balance.css)
- `17` · [admin/economia.php](../admin/economia.php)
- `18` · [admin/jugador.php](../admin/jugador.php)
- `19` · [admin/design-studio.php](../admin/design-studio.php)
- `20` · [imgs/mobile/sala/points-v1.svg](../imgs/mobile/sala/points-v1.svg)
- `21` · [css/balance.css](../css/balance.css)
- `22` · [js/campaign-hearts.js](../js/campaign-hearts.js)
- `23` · [js/level-entry.js](../js/level-entry.js)
- `24` · [js/progression.js](../js/progression.js)
- `25` · [js/room-presentation.js](../js/room-presentation.js)
- `26` · [js/room-combat.js](../js/room-combat.js)
- `27` · [js/stories.js](../js/stories.js)
- `28` · [includes/room-entry.php](../includes/room-entry.php)
- `29` · [app/pages/camino.php](../app/pages/camino.php)
- `30` · [app/pages/combate.php](../app/pages/combate.php)
- `31` · [app/pages/game.php](../app/pages/game.php)
- `32` · [app/guide.php](../app/guide.php)
- `33` · [data/peregrino-guides.json](../data/peregrino-guides.json)
- `34` · [data/releases.json](../data/releases.json)

También se actualizaron en el repositorio el esquema SQL, `tools/export-clean-db.php`, las pruebas de balance, historias, disciplina y centros de jugador y economía, `README.md`, `docs/readme/estado.svg`, este informe, el Game UI Kit y las guías de Sala y publicaciones.
