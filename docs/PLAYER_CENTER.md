# Centro de jugadores

## Recompensas diarias

En Jugadores → Detalles del jugador → Recompensas se ven los siete días de la semana de Bogotá. Cada casilla distingue recibido, disponible hoy, sin reclamar o próximo. Las cantidades se consultan en la configuración vigente de Economía. El total de bonos recibidos cuenta las semanas registradas con bono cobrado, incluidas las entregas administrativas. Se indica la semana más reciente.

1. Selecciona **Entregar** en un día pendiente de la semana actual, hasta hoy inclusive. Comprueba la cuenta y escribe el motivo.
2. Previsualiza el cambio de saldo y confirma. Se registra en Historial. Si la ficha cambió, vuelve a cargarla. La vista previa caduca en cinco minutos.
3. El domingo, con los primeros seis días completos, puedes usar **Entregar bono**. El regalo del domingo y el bono se gestionan por separado. El cobro habitual del jugador sigue entregando ambos cuando corresponden.

La operación individual `grant_daily` reutiliza la transacción de la ficha y la acreditación de `daily_rewards.php`. La cuenta y la semana se bloquean antes de validar. El servidor calcula la fecha y los importes, comprueba el rol, rechaza duplicados y excluye lotes, escenarios y reevaluaciones. No se reinician semanas ni se crean saldos paralelos.

## Acceso y componentes

Se entra por [Jugadores](../admin/usuarios.php) → **Detalles del jugador**. La URL utiliza el Player ID público de ocho dígitos, incluidos sus ceros iniciales. El directorio mantiene el alta, las notificaciones y la búsqueda paginada. «En línea» estima presencia por actividad en los últimos cinco minutos. El filtro de activos cubre 30 días y el de altas, siete días.

- [Directorio](../admin/includes/player-list.php) realiza filtros, orden y paginación en servidor.
- [Ficha](../admin/jugador.php) y [controlador](../admin/js/player-center.js) comparten navegación y sesión con el administrador. Los enlaces con fragmento permiten regresar a una sección. Las operaciones pequeñas utilizan un diálogo y las secciones se renderizan bajo demanda.
- [Componentes visuales](../admin/css/player-center.css) y [muestra](../admin/design-studio.php#players) siguen el [Game UI Kit](GAME_UI_KIT.md).
- [API](../admin/player-api.php) convierte el ID público en identificador interno. GET consulta. POST acepta history, preset, save, preview y apply.
- [Modelo de lectura](../php/includes/player_center.php) reúne catálogos y estado. [Acciones](../php/includes/player_actions.php) modifica los datos del dominio. [Motor](../php/includes/player_engine.php) coordina transacciones, políticas de cálculo, control de concurrencia y auditoría.

## Datos y dependencias

| Área | Fuente oficial | Regla operativa |
| --- | --- | --- |
| Identidad y acceso | users, device_sessions, player_identity, auth | ID permanente. El rango procede de realm_rank y la XP. users.level indica el nivel del Camino. |
| Producción y campaña | content_report, ach_seed, user_level_progress, achievement_first_levels | 66 libros × 30 niveles. El destino y las ediciones requieren diez preguntas válidas y publicadas sin errores. Una ficha con informe obsoleto pide actualizar Contenido bíblico. |
| Resultados | story_runs, level_result_receipts, achievement_events, achievement_answers | Los intentos guardados y los resultados con recibo pueden tener distinta cobertura. La disciplina desconocida permanece sin clasificar. |
| Economía | users, recompensas_log, abandonment_tracking, abandonment_history | Los abandonos permiten llegar a −300 puntos. XP y Sabiduría se mantienen en cero o más. Puntos históricos usa la métrica points_earned y entradas positivas de puntos_nivel. Los cambios de saldo no inventan victorias. |
| Ayudas | st_settings, st_bag, story_bag, story_ledger | La bolsa y el registro utilizan st_move. El panel acepta hasta 10 000 unidades por ayuda. El historial muestra origen y consumo. |
| Personajes | data/characters.json, character_collection, user_characters | Se distinguen personajes adquiridos, iniciales, publicados y vistas de admin. Retirar el equipado exige reemplazo en la misma operación. Se conservan las titularidades heredadas por recompensas antiguas. |
| Logros | reward_definitions, achievement_categories, user_reward_progress, achievement_state | Catálogo official-v2. Se conserva el contenido del premio al desbloquear. Un logro revocado se excluye de la evaluación hasta rehabilitarlo. |
| Premio y álbum | achievement_deliveries, achievement_inventory, achievement_showcase, daily_rewards | El recibo evita un segundo pago. Los trofeos de la vitrina se pueden retirar sin cambiar el saldo. Un recurso en producción permanece pendiente. |
| Libros | ach_campaign_metrics | Un medallón exige 30 niveles superados. Bronce hasta 74,5 estrellas, plata desde 75 y oro con 90. La operación ajusta resultados, sin una concesión contradictoria. |
| Actividad | achievement_days, user_win_streaks, daily_logins, wisdom_record | Las rachas se derivan de fechas y eventos. El ensayo usa preguntas publicadas y el evaluador de resultados. No incluye tiempo jugado ni partidas ficticias en el historial competitivo. |
| Historia | story_editions, story_readings, campaign_onboarding, campaign_guide_preferences | Las escenas dependen del nivel y publicación. El guía es independiente del personaje. Las claves de tutorial proceden de campaign_guides y st_tips. Se respetan las opciones globales. |
| Comunidad | friends, groups, group_members, game_sessions, game_session_players | Consulta de relaciones y últimas 50 salas conservadas. Moderación del clan en Clanes. No se reconstruyen sanciones, ganadores o reportes que no estén registrados. |

## Uso y simulación

1. Para preparar **Josué 12**, elige Campaña → Josué → Posicionar al jugador → nivel 162. Selecciona si quieres completar los libros anteriores y los once niveles previos de Josué. Elige estrellas uniformes o variadas y escribe excepciones como `151=2.5, 156=3`. El destino puede quedar sin resultado. El borrado de resultados posteriores incluye el destino y se elige expresamente.
2. Cero estrellas indica un intento sin superar. Borrar resultado quita el registro. Bloquear desde una posición retrocede el acceso conservando resultados. La edición de campaña invalida intentos abiertos. Un nivel positivo completa la posición y puede avanzar al siguiente publicado.
3. **Solo lo seleccionado** deja la próxima evaluación al juego. **Actualizar datos derivados** ejecuta ach_snapshot. **Evaluar logros** añade ach_evaluate. **Entregar** reclama los nuevos premios implementados con ach_claim_locked. Siempre se aplican los efectos propios de la operación elegida. Un ensayo de preguntas ejecuta ach_level.
4. Para ver la animación de un premio, déjalo pendiente, entra como ese jugador y reclámalo en el Salón. Para probar el objeto directamente usa Entregar. Revocar elimina el reconocimiento y el trofeo sin descontar bienes ya pagados. Recuperar un logro pagado conserva el recibo.
5. Para repetir Noé selecciona Encuentros → Preparar en una cuenta de prueba. Se habilita la posición necesaria y se reinicia la lectura. Al volver a Camino, interactúa con el personaje. El reinicio conserva el pago previo. Solo **Reactivar premio y reiniciar** vuelve a permitir el cobro. Una respuesta simulada registra el desenlace sin pagar.
6. Narradores permite programar la introducción, el paso a Mateo y guías individuales. Las de bolsa necesitan ayudas y la de Sabiduría requiere el nivel correspondiente. Recarga la pantalla del juego donde se activa la guía.

## Laboratorio del Jugador

Crea un jugador con **Cuenta de prueba** marcada. Inicia sesión normalmente con esa cuenta en otro perfil de navegador. La clasificación no da permisos. También se puede convertir expresamente una cuenta sin sala activa. El panel no revierte esa conversión para evitar publicar estadísticas de ensayo. Las pruebas quedan fuera del ranking de jugadores y clanes, totales del dashboard y agregados de logros. Las salas e invitaciones competitivas se separan por tipo de cuenta. Las amistades con cuentas de prueba no aportan logros a terceros.

| Borrador | Preparación |
| --- | --- |
| Jugador nuevo | Reinicio del estado individual de prueba |
| Con ayudas | Nivel y cantidad por ayuda |
| Coleccionista | Génesis perfecto, personajes publicados y piezas del catálogo |
| Premios pendientes | Logro activo sin recibo |
| Antes de un desafío | Desafío activo con inventario |
| Antes de un encuentro | Edición publicada y bolsa |
| Antes de un personaje | Reinicio y resultados hasta justo antes de una meta de campaña interpretable y publicada. Por ejemplo, juega la victoria 30 para comprobar el requisito de Noé. |
| Jugador avanzado | Destino, estrellas, inventario y economía |
| Personalizado | Hasta 40 operaciones desde Añadir al laboratorio |

Cargar un borrador sustituye la cola local. Permite editar sus pasos y guardarlos con nombre antes de aplicarlos. Un escenario guarda operaciones y política para reutilizarlas con otras cuentas de prueba del mismo administrador. Volver a abrirlo no ejecuta operaciones. Combina solamente acciones del juego. La seguridad, el perfil, la restauración y la reversión se gestionan por separado.

## Permisos y auditoría

El backend requiere sesión administrativa y origen válido. POST exige token CSRF. Otro administrador solo se consulta. El administrador puede probar su propio progreso confirmando su ID. El panel protege identidad y seguridad de administradores y carece de acciones para cambiar roles. Un jugador común o de prueba no puede utilizar la API. Los cambios de identidad o seguridad de jugadores requieren ID de destino y contraseña actual del administrador. Suspender, reactivar, cambiar contraseña, revocar sesiones o convertir a prueba incrementa session_epoch y elimina las sesiones guardadas. Las pestañas abiertas pierden acceso en la siguiente petición.

La vista previa ejecuta la operación en una transacción que se revierte. El servidor conserva un comprobante de un solo uso durante cinco minutos, vinculado al operador, jugador, estado, catálogo de niveles, instrucciones y motivo. La confirmación vuelve a bloquear las filas, calcula los efectos y compara las firmas antes de confirmar. Si la ficha cambió, recarga y prepara una nueva operación.

player_admin_log conserva ID de operación, actor, cuenta, fecha, acción, motivo, resultado y diferencias. Los lotes usan una entrada conjunta. Se registran los intentos de aplicación rechazados tras validar el motivo. La ficha muestra las últimas cien entradas, con valores individuales o totales según el recurso. No ofrece borrado de auditoría. No escribas credenciales en los motivos. player_admin_flags guarda excepciones como premios de historias ya pagados o revocaciones. player_admin_saves contiene las copias privadas y los escenarios.

## Reinicios y recuperación

- Guarda una instantánea de prueba con nombre antes de experimentar. Incluye los campos PC_FIELDS y tablas PC_TABLES del modelo de lectura. La biblioteca muestra el detalle. La restauración exige propietario, misma cuenta, esquema compatible y destino publicado.
- Las copias excluyen identidad, credenciales, sesiones, relaciones compartidas, salas, intentos jugables y recibos técnicos de partidas. Restaurar descarta los intentos y mantiene los recibos de partidas existentes en ese momento. No recupera un historial de partidas borrado. Sí restaura los comprobantes de entrega de logros, la bolsa y la economía.
- Reinicios permite seleccionar ámbitos. Campaña quita resultados y sus intentos. Estrellas conserva posiciones abiertas. Premios retira pendientes. Logros conserva los recibos. Las métricas derivadas pueden reaparecer desde el historial restante. El reinicio completo solo está disponible en pruebas, borra también los comprobantes y conserva identidad, registros compartidos, auditoría y copias.
- Historial permite deshacer la última operación directa de saldos si la firma del estado permanece intacta. En los demás casos revisa las diferencias y prepara una corrección específica. Las instantáneas de pruebas no sustituyen un respaldo de base de datos.

## Instalación y mantenimiento

Ejecutar `php php/migrations/player_center.php` antes de publicar los cambios de PHP en otra instalación MariaDB. La migración es idempotente. Añade las tres columnas de users y las tablas administrativas sin reclasificar cuentas existentes. Se requieren los esquemas vigentes de identidad, campaña, historias, logros y contenido. Ninguna dependencia adicional de ejecución.

Para ampliar el módulo, añade el recurso primero a su catálogo y servicio oficial. Si necesita una nueva acción, valídala en player_engine, impleméntala en player_actions, define su comparación, sus permisos y si admite laboratorio. Revisa la compatibilidad de instantáneas antes de cambiar PC_TABLES. Añade la prueba de integración y el componente al Estudio.

Ejecuta `php tests/player_center.php` con permisos para crear y retirar una base temporal. La prueba copia estructuras y catálogos, crea identidades sintéticas y descarta únicamente su esquema aleatorio. Complementa con las pruebas stories, wisdom y content_progress. En Chrome comprueba 320, 390, 430 y 1366 px, acceso denegado a jugadores, rechazo de POST sin CSRF, cambios de saldos, guía y reclamación desde una cuenta de prueba.


## Economía y progresión V2

El laboratorio permite ensayar el estado previo a una meta del pase, cambios de rango, inventario, canjes y deuda. El nivel de campaña se gestiona aparte de la XP acumulada. Las cuentas de prueba quedan fuera del ranking. Consultar también [Disciplina](DISCIPLINE.md). Véase [Diseño de economía y progresión](GAME_ECONOMY_PROGRESSION.md).

## Quitar todos los premios de un jugador

En **Jugadores → Detalles → Recompensas**, la primera tarjeta permite devolver a «Por reclamar» las entregas del Salón activas, los compañeros reclamados por progreso, el Pase del Reino y los premios de rango. No confundir con «Revocar», que bloquea un logro individual, ni con retirar premios pendientes en Reinicios.

1. Verificar nombre e ID. Pulsar **Quitar todos los premios** e indicar el motivo.
2. Revisar en la [vista previa](media/reward-show/vista-previa.png) los saldos, ayudas, coleccionables y personaje equipado antes y después. La previsualización se revierte en la base de datos.
3. Introducir el ID público y confirmar. El ticket es de un uso, caduca en cinco minutos y se invalida si cambian el estado de la cuenta o las reglas económicas. El historial registra operador, jugador, motivo y diferencias.
4. Al volver a Premios, el jugador puede reclamar de nuevo. Si se retiró el compañero equipado se usa el guía inicial. El jugador puede volver a equipar su personaje y recomponer su vitrina después del cobro.

La acción exige rol autorizado y sesión válida, protege la ficha de otros administradores y no admite lotes ni cobro automático. Se procesa en una transacción. Los importes se calculan con los recibos originales y se descuentan del saldo actual. Si no alcanza algún saldo, falta un recibo verificable, un premio del pase salió del catálogo o hay un intento activo de campaña, se cancela el conjunto. No se revierten compras realizadas con lo ganado.

Se conservan niveles, estrellas, cuentas, fechas de desbloqueo, históricos, registros de entrega, personajes iniciales y de otros orígenes. Quedan fuera los archivos históricos e inactivos, obsequios diarios, eventos, forja, cofres y entregas específicas de encuentros. Un premio fungible se revierte por cantidad y no por unidades físicas. Revisar la vista previa si un título de rango comparte exactamente la misma clave que otra fuente sin identificador de logro.

El servidor guarda una autorización de restitución por elemento en `player_admin_flags` con clase `reopen`. Cada nueva reclamación consume su autorización junto con la entrega bajo bloqueo de la cuenta. Los movimientos `revoke_claim` y `reclaim` quedan en el libro económico. Se conserva el recibo primitivo en `achievement_deliveries` y en `growth_marks` para no inflar ganancias históricas. No se necesita migración.

[Informe, pruebas y entrega](REWARD_SHOW.md) · [Botón en la ficha](media/reward-show/jugador.png)
