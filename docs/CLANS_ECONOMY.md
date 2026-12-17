# Clanes y Economía · Administración

## Instalación

En otra instalación con el Centro de jugadores actualizado, ejecutar por CLI `php php/migrations/clan_center.php` y `php php/migrations/economy_center.php` antes del despliegue. Las migraciones son idempotentes y añaden historiales sin crear clanes ni publicar importes. Requieren MariaDB, las tablas del juego y los catálogos instalados.

## Clanes

[Directorio](../admin/clanes.php) → Detalles del clan. Permite buscar por nombre, miembro, líder, número de clan y Player ID. El directorio incluye inactivos, solicitudes e invitaciones. El resumen compara los puntos de integrantes reales con los umbrales de realm_clan_ranks. Las cuentas de prueba aparecen en la lista, pero sus puntos no se suman al ranking. El rango se calcula, sin saldo ni inventario paralelos de clan.

- **Identidad** permite editar nombre, descripción y uno de los seis estandartes del juego. La fundación requiere un líder disponible. Los nombres de clanes inactivos continúan reservados. Para reutilizar uno, cambia antes el nombre de la ficha inactiva.
- **Miembros** muestra cada cuenta y enlaza con [Jugadores](PLAYER_CENTER.md). Se puede incorporar directamente, invitar durante 24 horas, aceptar o rechazar solicitudes, cancelar invitaciones, retirar a una o varias personas y transferir el liderazgo. Las respuestas de juego y los cambios de administración comprueban membresía y capacidad. Se admite un clan activo por jugador, con 30 plazas y un líder. El liderazgo es independiente del permiso de administración.
- **Recursos y premios** aplica el cambio a cada integrante elegido. Selecciona sumar, retirar o fijar para puntos, XP, Sabiduría y ayudas. Para personajes usa el catálogo publicado. Cambia el equipado en Jugadores antes de retirarlo. Para logros puedes dejar pendiente, entregar o revocar. La revocación conserva las entregas ya pagadas. La vitrina, los trofeos y las piezas publicadas pueden gestionarse separadamente. Los medallones dependen de campañas individuales. La cuenta de otro administrador está protegida de ajustes de recursos. Los avisos se crean en las notificaciones internas de los seleccionados.
- **Desactivar** oculta el clan y conserva su lista. **Disolver** cierra el clan y retira la lista sin borrar cuentas ni progresos. Ambas operaciones cierran trámites pendientes. Para reactivar una lista conservada retira antes las entradas de quienes ya tienen otro clan. Para reactivar un clan disuelto comprueba el líder elegido e incorpora después a los demás. La reactivación no reabre trámites anteriores.
- **Historial** lista las últimas cien operaciones del panel y permite revisar diferencias. El historial de reglas de Economía es independiente. No hay botón de borrado de auditoría.

El cliente es admin/js/clan-center.js. admin/clan-api.php valida sesión, origen y CSRF. php/includes/clan_center.php lee las tablas groups, group_members, group_join_requests y group_invitations. clan_membership.php procesa las respuestas en el juego. clan_actions.php realiza una vista previa con rollback, compara el estado al confirmar y guarda los cambios y clan_admin_log en la misma transacción. Las altas de prueba pueden dejar saltos de numeración de autoincremento. Un lote de premios utiliza player_actions y agrega entradas vinculadas en player_admin_log. Si falla un ajuste, se revierte el lote.

## Economía

[Economía](../admin/economia.php) muestra saldos actuales de cuentas reales. La deuda abre el filtro de jugadores. Movimientos combina recompensas_log y abandonment_history, con conversión de texto para instalaciones antiguas. Permite buscar por nombre, ID o detalle. Los totales son los saldos de users y pueden incluir operaciones históricas anteriores al registro de movimientos. Para modificar una cuenta utiliza Jugadores y para un conjunto de integrantes utiliza Clanes.

- Campaña paga la primera victoria, aunque haya intentos fallidos. La mejora a tres estrellas tiene un extra único. Consulta [Economía y progresión](GAME_ECONOMY_PROGRESSION.md).
- Rachas y sala configura la bonificación por cinco victorias perfectas consecutivas en primeros avances y el límite diario de Sabiduría de sala.
- Regalos diarios admite puntos y XP por cada día, más los tres importes del bonus semanal. El reloj usa Bogotá. Mientras no se publique un valor semanal independiente, se respeta la configuración antigua de Sabiduría de racha. Los regalos cobrados permanecen registrados.
- Abandonos conecta con [Disciplina](DISCIPLINE.md). El coste depende de la etapa del ciclo. Se comprueba de nuevo al confirmar.
- Los importes admiten enteros de 0 a 1 000 000, con mínimo 1 para XP base. Se pueden simular, recuperar valores originales por sección o cargar valores anteriores desde el historial. El borrador vive en la página y se pierde al recargar. Solo se publica tras revisar la comparación, indicar un motivo y escribir APLICAR. Las reglas publicadas afectan las siguientes liquidaciones y no recalculan saldos retroactivamente.

php/includes/economy_rules.php define importes y fórmulas. economy_center.php valida, simula, lee movimientos y escribe config_economia y economy_admin_log dentro de la misma transacción. El panel exige permisos administrativos y CSRF. Tanto Economía como Clanes utilizan comprobantes de cinco minutos, de un solo uso, ligados al estado revisado.

## Verificación

Ejecutar con PHP CLI tests/clan_center.php, tests/economy_center.php, tests/player_center.php y tests/stories.php. Las pruebas de integración de los centros requieren permiso para crear y eliminar su propio esquema temporal. Utilizan cuentas ficticias. La comprobación visual incluye el directorio, la identidad, los premios, el simulador y los movimientos. No publicar operaciones experimentales en cuentas reales.


## Economía y progresión V2

El editor del Pase de XP define el umbral, tipo de ayuda o Sabiduría y cantidad por posición. Una edición conserva los recibos. Los estandartes de clan se cargan desde realm_clan_ranks. Véase [Diseño de economía y progresión](GAME_ECONOMY_PROGRESSION.md).
