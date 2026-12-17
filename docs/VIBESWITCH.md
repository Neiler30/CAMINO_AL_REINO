# VibeSwitch · Gestor IA

Módulo administrativo manual para cuatro cuentas de ChatGPT Plus. Acceso: `admin/vibeswitch.php`, menú «Gestor IA», widget en la barra superior de todas las pantallas que usan el shell compartido. Implementado el 12 de diciembre de 2026.

## Decisiones técnicas

Se reutiliza PHP, MySQL/MariaDB, sesión existente, validación `auth_is_admin`, tokens CSRF y estilos del shell. JavaScript nativo y `dialog` para formularios y confirmaciones. No se añadieron paquetes, frameworks, llamadas a OpenAI ni procesos externos.

Los datos son privados por `admin_id`. Cada administrador obtiene cuatro posiciones estables (1–4), inicialmente disponibles, con nombres «Cuenta 1» a «Cuenta 4». No se guardan contraseñas, cookies, tokens ni credenciales de ChatGPT. El correo es solo una etiqueta opcional. La sección nunca se incluye en las pantallas de jugadores.

`reset_at` y `exhausted_at` son timestamps Unix en segundos. El navegador muestra `max(0, reset_at - ahora)` cada segundo y formatea fechas en su zona horaria. Usa la hora del servidor para compensar desfases de reloj. La duración predeterminada es 18.000 segundos (cinco horas), configurable entre un minuto y siete días. Cambiar el valor predeterminado no modifica las esperas actuales.

La edición permite horas/minutos restantes o fecha/hora local exacta, convertida a timestamp antes de guardar. El progreso usa el intervalo entre inicio de la espera y fin configurado. Cada cuenta tiene su propio tiempo; recargar, cerrar sesión o apagar el equipo no modifica esos timestamps.

Al leer o modificar el módulo, el backend convierte esperas vencidas a disponibles. Mientras el panel esté visible, hay actualización local cada segundo, sincronización cada 15 segundos y una consulta al detectar expiración o recuperar foco/conexión. No se necesita cron para reflejar correctamente una cuenta vencida al volver a abrir el admin.

## Concurrencia y notificaciones

Cada operación bloquea primero la fila del administrador y después su configuración. Así se serializan cambios entre pestañas y se mantiene una sola cuenta en uso. «Usar cuenta» libera la anterior; una agotada debe restablecerse o esperar. Pulsar dos veces «Límite agotado» no reinicia un temporizador ya activo.

Las expiraciones generan un evento `ready` una sola vez. La entrega de avisos marca `notified_at` dentro de la misma transacción: pestañas, ventanas y dispositivos compiten por el mismo aviso, sin duplicarlo. `BroadcastChannel` acelera sincronización entre pestañas compatibles; el polling mantiene compatibilidad en otros navegadores.

Avisos dentro del panel activados inicialmente. Sonido y notificaciones nativas desactivados por defecto. El permiso del navegador se solicita únicamente al pulsar el botón de autorización. El sonido necesita una interacción previa por las políticas del navegador. Las preferencias se guardan por administrador.

Solo una pestaña visible y con foco recoge los avisos. No se prometen notificaciones con el navegador cerrado, el equipo apagado o el panel en segundo plano suspendido. Al volver se sincroniza el estado y se avisa de expiraciones pendientes de las últimas 24 horas. La entrega es como máximo una vez: si se cierra la pestaña justo después de recibir la respuesta, puede perderse ese toast; el estado y el evento siguen guardados.

## Historial

Registra uso, agotamiento, cambios de tiempo, edición y restablecimiento. Lista paginada de 50 movimientos con filtro por cuenta. Estadísticas diarias y semanales se calculan en la zona local del navegador (semana desde lunes), sobre eventos de agotamiento manual. Cuenta con más agotamientos por total histórico, sin inventar medidas de consumo real de ChatGPT.

Limpiar historial pide confirmación y afecta únicamente al administrador actual. No cancela tiempos ni borra etiquetas o preferencias. El reinicio global de pruebas del juego tampoco borra los datos de VibeSwitch.

## Archivos

Nuevos:

- `admin/vibeswitch.php`: dashboard.
- `admin/includes/vibeswitch-widget.php`: acceso rápido y carga del controlador compartido.
- `admin/js/vibeswitch.js`: contadores, formularios, widget, sincronización, estadísticas y avisos.
- `admin/css/vibeswitch.css`: superficies, estados, cuadrícula responsive y movimiento reducido.
- `php/api/vibeswitch.php`: API autenticada y protegida con CSRF.
- `php/includes/vibeswitch.php`: persistencia, transacciones, estados y eventos.
- `php/migrations/vibeswitch.php`: migración CLI idempotente, tablas `vibeswitch_settings`, `vibeswitch_accounts`, `vibeswitch_events`.
- `imgs/mobile/icons/vibeswitch-v1.svg`: icono original vectorial de herramienta de desarrollo, sin dependencia gráfica externa.

Modificados para integración: `admin/includes/sections.php`, `admin/includes/navigation.php`, `admin/includes/toolbar.php`, `admin/dashboard.php`, `admin/design-studio.php`, `docs/GAME_UI_KIT.md`.

Instalación en otra máquina: ejecutar `C:/xampp/php/php.exe php/migrations/vibeswitch.php` antes de publicar la integración. La migración ya se ejecutó en esta instalación y no crea cuentas de ChatGPT reales.

## Verificación

`output/achievements/vibe-results.json`: 45 comprobaciones de interfaz/API: cuatro tiempos independientes, duración predeterminada, edición, exclusión de uso simultáneo, persistencia, autoexpiración, avisos únicos, borrado confirmado de historial, controles de acceso y widget en 14 rutas administrativas.

`vibe-concurrency-results.json`: cuatro procesos PHP concurrentes; una sola cuenta en uso y una sola entrega de notificación. La prueba detectó un conflicto al subir un bloqueo tras `INSERT IGNORE`; se corrigió bloqueando primero el administrador existente.

`vibe-final-results.json`: aislamiento entre administradores, ignorar un propietario enviado por cliente, hora local exacta, etiquetas insertadas como texto, acciones desde el widget sin navegar y ausencia de errores JS o assets faltantes. Capturas revisadas a 320, 390, 430, 768, 1440 y 1720 px. Comprobación PHP con `php -l` y JavaScript con `node --check`; el proyecto no tiene paso de compilación para este módulo.

Limitaciones deliberadas: no consulta límites reales, no inicia sesión, no cambia cuentas, no elude restricciones y no envía avisos push con el navegador cerrado. Es un registro de estimaciones manuales, no una integración oficial con ChatGPT.

## Revisión de organización visual

La cuadrícula de cuatro tarjetas grandes se sustituyó por una lista compacta a la izquierda y un único panel de detalles a la derecha (`admin/css/vibeswitch-workbench.css`). Orden fijo de prioridad: en uso → disponibles → en espera. Las esperas se ordenan por `reset_at` ascendente; los empates, por posición de cuenta. La misma regla se aplica al widget rápido y sus indicadores.

Selección independiente del estado en uso, conservada al sincronizar. Solo se muestran cuentas regresivas para las cuentas en espera. Acciones contextualizadas, preferencias e historial plegables. En móvil, la lista queda encima de los detalles, con navegación de ida y vuelta. Cambiar de estado o vencer un temporizador actualiza el orden automáticamente. No se alteraron cuentas reales ni la lógica de persistencia del backend.

Verificación: `output/achievements/workbench-results.json`, 25 comprobaciones con datos de presentación interceptados en el navegador; capturas a 320, 390, 430, 768, 1100, 1440 y 1720 px. Se verificaron prioridad, selección sin activar, cambios de estado, autoexpiración, widget, foco, desbordamiento y movimiento reducido.
