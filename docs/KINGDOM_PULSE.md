# Kingdom Pulse · Smart Notification System
Powered by DEKLAN STUDIO · Camino al Reino

## Interruptor por dispositivo · 27 de diciembre de 2026

En Ajustes, la fila **Notificaciones** activa o desactiva el envío al navegador actual. La ilustración de Inicio conserva una sola acción. Se puede cancelar una vinculación pendiente. En estado bloqueado se dan indicaciones para permitir los avisos desde el teléfono o navegador. El permiso del sistema y los mensajes internos del juego son independientes de este interruptor.

La acción POST `unlink` exige una sesión vigente y CSRF. El servidor verifica la instalación mediante su cookie y la cuenta autenticada, borra el token, su huella y el desafío, y deja el dispositivo en estado `removed`. Conserva la cookie opaca, el historial, los demás dispositivos y las preferencias de la cuenta. Si falla la confirmación, se mantiene el estado anterior y se informa del error. Un aviso que ya mostró el sistema puede permanecer en el teléfono.

Al reactivar se comprueba el permiso y se vuelve a verificar la instalación. La renovación automática con `renew=true` exige que la instalación siga activa al bloquear la fila. La desactivación nunca se revierte por una renovación tardía. La interfaz consulta de nuevo el estado al abrir los ajustes comunes y se sincroniza entre pestañas mediante cambios en el marcador local. El servidor sigue siendo la fuente del estado.

Se verificaron 23 casos PHP en un esquema temporal. La prueba de Chromium con Firebase y HTTP simulados cubre rechazo, activación, desactivación con teclado, fallo de red, reactivación sin repetir el permiso y espera de tutorial a 320, 360, 390, 430 y 1280 px. La prueba física anterior de Android corresponde al alta y apertura de Premios. No se modificó el vínculo del teléfono real al probar el interruptor.

## Registro voluntario en producción · 27 de diciembre de 2026

El registro está abierto a cuentas autenticadas con sesión válida. La gestión en producción y los destinatarios de pruebas siguen restringidos en el servidor al administrador activo 77337607. Cada alta inicia una comprobación individual de posesión del dispositivo. No hay campaña general ni tarea de Windows.

Se verificó el esquema previo de 104 tablas, sin exportar filas personales. La instalación añadió seis tablas vacías y después guardó el remitente cifrado. La conexión de producción superó dos validaciones HTTP v1 sin destinatario. El instalador se retiró del sitio. Los respaldos de FTPS quedaron en el directorio privado de CaminoAlReino, bajo backups del usuario de Windows. El respaldo de estructura está en 20261227-135331-728562 y las vistas anteriores en 20261227-135621-423960.

Prueba física en Android con Chrome y la PWA instalada. El administrador 77337607 vinculó su dispositivo, Firebase aceptó una única prueba del panel, la PWA confirmó la visualización y el usuario confirmó que tocarla abrió Premios. En el historial se detectó un desfase entre PHP y MySQL. Desde la corrección se usa el reloj de MySQL para vencimientos, envío, aceptación, visualización y apertura. Se conserva el registro original. Esta prueba fue previa al rediseño. En el flujo nuevo se verificaron localmente la solicitud bajo un gesto, el rechazo, el estado vinculado y la espera de un tutorial con pruebas simuladas en Chromium a 320, 390, 430 y 1280 px. No se enviaron más pruebas a jugadores.

El envío inmediato desde el panel se realiza en el servidor, sin el PC del desarrollador. Las reglas horarias requieren un trabajador independiente en un hosting compatible. La recepción depende de HTTPS, cookies, conectividad y permisos del dispositivo. No utilizar copias de la base de producción para pruebas de envío.

## Ruta de un aviso

1. El diálogo de Inicio ofrece una sola acción, **Activar notificaciones**, tras la bienvenida y los tutoriales. El botón solicita permiso en el mismo gesto. El juego conserva la decisión del navegador y no insiste al volver al inicio. El marcador local solo evita repetir la invitación. Ajustes permite reintentar o consultar el estado, sin exponer categorías. Si el sistema bloquea las notificaciones, se deben permitir desde el dispositivo y el sitio. Se mantienen las preferencias existentes y las reglas de administración.
2. La [app web de Firebase](https://console.firebase.google.com/project/camino-al-reino-653e9/settings/general) se registró desde Brave en el proyecto Spark Camino al Reino, sin facturación. Se generó el par Web Push en Cloud Messaging y se verificó HTTP v1. La configuración de cliente y la parte pública VAPID están en [pulse.js](../js/pulse.js). La [integración de Firebase](https://firebase.google.com/docs/cloud-messaging/web/get-started) se carga bajo demanda desde gstatic, en la versión fijada 11.10.0. Requiere conexión, contexto seguro, permiso y soporte de PushManager, Service Worker y almacenamiento del SDK. Un teléfono en una IP de LAN con HTTP no equivale a localhost.
3. El SDK recibe el registro del Service Worker existente. La caché de la PWA es v109. El manifiesto y el alcance permanecen intactos. La API y sus respuestas privadas nunca pasan a la caché. Hay un único controlador de push. Se emplean mensajes de datos para evitar una segunda notificación automática, según la [documentación de recepción](https://firebase.google.com/docs/cloud-messaging/web/receive-messages).
4. La API vincula el token a la sesión de PHP, la generación de la cuenta y la huella de una cookie aleatoria HttpOnly. El alta queda pendiente hasta recibir una prueba aleatoria por FCM y devolverla con esa misma cookie. El servidor guarda la huella de la prueba, válida cinco minutos. Cada instalación y token tienen restricciones únicas. Se permiten hasta diez dispositivos por jugador. Cerrar la PWA y cerrar sesión conservan el vínculo del dispositivo. Cambiar de cuenta, olvidar el dispositivo o desactivar los avisos lo retiran. En teléfonos compartidos, desactiva los avisos antes de salir si prefieres ocultar mensajes en la pantalla bloqueada. Revocar el permiso en el dispositivo también se comprueba al regresar al juego.
5. En una nueva carga o al volver a primer plano se comprueba la autorización del navegador en dispositivos vinculados. Se revalida el token transcurrido un día. El marcador local de registro evita consultas innecesarias. No habilita un dispositivo ni concede permisos. Al detectar UNREGISTERED durante el alta se reintenta una vez tras 1,5 segundos y, si persiste, se intenta regenerar la suscripción una vez. El [tratamiento de errores](https://firebase.google.com/docs/cloud-messaging/error-codes) retira tokens rechazados. Hay que volver a vincular si se borran los datos del sitio.
6. El trabajador PHP evalúa solo cuentas con dispositivos activos. Se registra la tarea con una clave única por jugador, motivo y ciclo. Antes de enviarla comprueba de nuevo preferencias, vigencia y datos del juego. Reserva la tarea con una transición condicional y crea como máximo una entrega por dispositivo. El bloqueo de MySQL impide dos trabajadores simultáneos.
7. FCM recibe solo un ticket aleatorio y el token de destino. Al recibir el ticket, el Service Worker obtiene el contenido desde PHP mediante la cookie y comprueba la vinculación. El navegador confirma por separado la ejecución de showNotification y el evento de apertura. El destino lo elige el servidor y se restringe al alcance del juego. Esta protección implica que el servidor debe estar accesible cuando llega el aviso. La duración en tránsito es de cinco minutos. Un navegador puede mostrar su propio aviso genérico si no consigue recuperar el contenido.

## Operación y seguridad

El envío usa [HTTP v1 y OAuth 2.0](https://firebase.google.com/docs/cloud-messaging/send/v1-api). Se creó la cuenta dedicada kingdom-pulse-fcm con el rol Firebase Cloud Messaging API Administrator en este proyecto. El token de acceso se mantiene únicamente en memoria. PHP usa OpenSSL y cURL o bien streams HTTPS con validación de certificado y sin redirecciones. El servidor local tiene la clave en **%LOCALAPPDATA%/CaminoAlReino/pulse/sender.json** con permisos restringidos al usuario y SYSTEM. En servidores compatibles se recomienda un gestor de secretos o CAR_FCM_CREDENTIALS fuera del repositorio y de todo directorio público. En InfinityFree se usa pulse_sender con AES-256-GCM y una clave derivada por HKDF de un secreto del servidor, con sal e IV aleatorios. Puede definirse CAR_PULSE_MASTER antes de aprovisionar. Sin esa variable se usa la contraseña del perfil privado de MySQL. Antes de cambiarla hay que planificar el recifrado o el nuevo aprovisionamiento. Una copia de la base junto al perfil privado podría permitir el descifrado. Mantenerlos separados y restringidos. No usar FTP público para guardar el archivo. Para rotar, instalar la nueva clave, validar y revocar la anterior en IAM.

La API usa sesión, CSRF, comprobación de origen, límites por cuenta y comprobación de administrador en MySQL. El jugador no elige destinatarios, importes ni texto de prueba. Los tickets de recepción se verifican independientemente de una sesión abierta. El historial administrativo no expone tokens. Proteger también los respaldos de la base, que incluyen los tokens de registro y textos personalizados. Si se restaura producción para pruebas, aislar o excluir las tablas pulse antes de habilitar cualquier envío.

| Tabla | Contenido |
| --- | --- |
| pulse_devices | Cuenta, generación, huella de instalación, token, plataforma, navegador, fechas, estado y reto |
| pulse_preferences | Categorías, horario, primer registro y referencia de posición y puntos |
| pulse_sender | Remitente cifrado del hosting y fecha de instalación |
| pulse_config | Reglas, límites, plantillas y último administrador con fecha |
| pulse_jobs | Asunto único, texto, destino, motivo, prioridad, fechas y resultado por jugador |
| pulse_visual | Diseño por entrega, recepción del dispositivo, formato comunicado por el navegador, acción y destino visitado |
| pulse_deliveries | Intento por dispositivo, aceptación, visualización, apertura y código de error |

La migración es aditiva e idempotente. Antes de desplegar en otro entorno, respaldar archivos y base de datos, verificar el soporte del hosting y aplicar la migración antes de habilitar la interfaz. Para una reversión detener el programador, retirar los puntos de entrada de la interfaz y actualizar el Service Worker conservando la base y los historiales.

## Automatizaciones

| Categoría | Condición y destino |
| --- | --- |
| Diaria | El mismo calendario de Bogotá que el juego, incluidos bonos. Primer aviso y uno más a las 3 h del envío si continúa pendiente. Abre el regalo en Inicio. |
| Premios | Resumen real de logros, rangos, personajes, Pase y apariencia. Un aviso y un recordatorio a las 24 h dentro de un período de 72 h. Prioriza Premios, Pase y Apariencia en ese orden. El resumen se consulta dentro de una transacción que revierte los cambios de evaluación. |
| Ranking | Compara la posición anterior con el orden real por puntos e ID, excluyendo usuarios de prueba. Evita empates, pérdidas de puntos propias y competidores ficticios. Cercanía de hasta 50 puntos. |
| Campaña | Tras 72 h de inactividad si hay vidas y nivel publicado, una vez por nivel. Consulta el catálogo público y el máximo desbloqueado. |
| Vidas | Al completar la recarga secuencial, mientras no se haya vuelto a jugar y durante las 12 h siguientes. Respeta las reglas de Economía. No modifica los corazones. |
| Eventos | Próximas 24 h, inicio, últimas 3 h y premio realmente reclamable. Se prioriza el premio y se descartan fases antiguas. |
| Clanes | Invitaciones pendientes vigentes y actividad relevante del clan actual. Se admiten clan_mission y clan_goal con related_id del clan cuando el juego produzca estos eventos. No se generan misiones ficticias. |
| Noticias | Aviso game_release reciente, no leído, con enlace a la publicación de la guía. |

La ventana de descanso predeterminada es de 21:00 a 08:00 de Bogotá. Se respeta tanto el descanso personal como el global. Inicio y fin iguales desactivan esa ventana. Hay una pausa general de 30 minutos, pausas y máximos por categoría y hasta tres promocionales por día. Regalos, premios, corazones, invitaciones y premios de eventos se clasifican como transaccionales. Conservan los demás límites. La siguiente ejecución cancela tareas que dejan de ser válidas. Un aviso ya entregado al proveedor no se puede retirar.

## Administración

Abrir [Kingdom Pulse local](http://localhost/juego/admin/pulse) con sesión administradora. Resumen muestra cifras y barras de los últimos siete días. Automatizaciones permite editar horarios, topes, pausas, prioridad y disponibilidad. En Diseñador de notificaciones se edita una variante cada vez. Se aceptan {player_name} y {guide} y, según el tipo, {rank_position}, {points_difference}, {current_level}, {book_name}, {pending_rewards}, {achievement_name}, {release_name} y {event_name}. Los títulos admiten hasta 80 caracteres y los cuerpos hasta 220. El servidor valida las variables. No usar información confidencial en textos visibles en el bloqueo de pantalla.

En Dispositivos y pruebas buscar nombre o ID y comprobar la identificación del navegador antes de confirmar. Seleccionar categoría y tipo de aviso. Hay 18 variantes en nueve categorías. La vista previa usa el texto guardado en el diseñador, el nombre y la guía de la cuenta administradora y valores de ejemplo para las variables de la partida. Los avisos se identifican con [Prueba]. Al confirmar, el servidor vuelve a generar el contenido, verifica la revisión y utiliza la ruta oficial. Si la plantilla ha cambiado, actualizar antes de volver a enviar. Solo se admite un dispositivo activo de la cuenta autorizada. El envío es inmediato, no entrega premios ni modifica el progreso y queda en Historial → Pruebas con su categoría y variante.

| Categoría | Variantes | Al tocar |
| --- | --- | --- |
| Recompensas diarias | Regalo, recordatorio | Inicio con el regalo diario abierto |
| Premios pendientes | Premio, recordatorio | Premios |
| Ranking | Adelantamiento, cercanía | Ranking |
| Campaña | Continuar | Camino |
| Vidas | Recarga | Camino |
| Eventos | Próximo, iniciado, últimas horas, premio | Eventos |
| Clanes | Invitación, actividad, misión, objetivo | Clanes |
| Noticias | Novedades | Guía, versiones |

El [ensayo de panel](../tests/admin-pulse.cjs) usa las plantillas PHP y simula el transporte para verificar las variantes, sus rutas, la cancelación y la confirmación individual. Las 28 comprobaciones PHP incluyen plantillas obsoletas, rutas y ausencia de envíos al previsualizar. No se probaron las 17 variantes sobre un teléfono físico.

 Se limita a cinco pruebas por administrador cada diez minutos. El historial permite buscar y filtrar por categoría y estado. Un trabajo enviado significa al menos una aceptación por FCM. Revisar cada dispositivo por separado. La visualización es la confirmación del navegador, no garantiza lectura humana. No hay confirmación independiente de entrega del proveedor. Los estados inciertos por interrupción del trabajador se marcan unknown pasados 30 minutos. Verificar el historial antes de repetir un envío. No se reenvían automáticamente los errores ambiguos.

## Instalación y programación

Ejecutar en la raíz desde PHP CLI. La validación utiliza validate_only sin entregar mensajes. El plan registra y reconcilia tareas en la base, sin enviarlas.

```powershell
C:\xampp\php\php.exe php/migrations/pulse.php
C:\xampp\php\php.exe tools/pulse.php --validate
C:\xampp\php\php.exe tools/pulse.php --plan
C:\xampp\php\php.exe tests/pulse.php
```

En un hosting que lo permita, ejecutar **php tools/pulse.php --run** cada diez minutos desde el programador del servidor, con PHP, CA de confianza, MySQL, salida HTTPS y credenciales privadas. No hay un endpoint público para cron. El trabajador caduca altas pendientes en cinco minutos y registros inactivos en 90 días. Las cuentas suspendidas y generaciones revocadas se excluyen.

En Windows, [pulse-local.ps1](../tools/pulse-local.ps1) admite Install, Status y Remove. Usa php-win.exe y --local con sesión de usuario, sin elevar permisos, cada diez minutos, sin despertar el PC. Se detiene ante una configuración externa de base de datos. Para recibir con el juego cerrado se necesitan Apache y MySQL activos, conectividad y un navegador que pueda recibir push en segundo plano.

[InfinityFree deshabilitó cron en el alojamiento gratuito](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495). No usar pings externos. Para operar en producción se requiere un entorno compatible con tareas programadas, acceso privado a los datos, gestión de secretos y peticiones del Service Worker sin intersticiales. Probar por HTTPS en preproducción, separar credenciales y altas de prueba, comenzar con un único dispositivo voluntario y verificar los acuses antes de ampliar el alcance.

## Validación y límites

- Se validó HTTP v1 en PHP CLI y Apache local. La instalación de Apache no tenía cURL y funcionó mediante HTTPS con validación TLS.
- Se utilizó Chrome de escritorio en un perfil de automatización aislado con una cuenta ficticia y catálogos locales. Se concedió permiso al perfil de prueba y se comprobó el caso de permiso denegado. Se obtuvo un token real, se confirmó el desafío, se envió desde el panel y se mostró el aviso en el registro de notificaciones del navegador. También se comprobó una renovación tras cambiar la suscripción real, la desvinculación, el cierre de sesión y el rechazo por ausencia de CSRF.
- Con la pestaña del juego cerrada, dos ejecuciones del trabajador produjeron un solo envío diario, confirmado por el navegador. El segundo recordatorio quedó programado a tres horas. Se comprobó la cancelación por cobro en la prueba PHP. La prueba de apertura disparó un evento sintético sobre la notificación real, comprobó la ruta y cargó Premios por separado. No se hizo clic físico en el panel del sistema.
- [Pruebas PHP](../tests/pulse.php) crean y eliminan una base temporal, sin copiar jugadores ni enviar mensajes. Cubren los límites, plantillas, personalización, posición, inactividad, recarga, ventanas de evento, noticias, cancelación, duplicados y cambio de cuenta. Se revisó la interfaz a 320, 390, 430 y 1280 px.
- Android con PWA instalada confirmó el alta original y la apertura de Premios en la prueba individual. El [ensayo aislado de la nueva interfaz](../tests/pulse-permission.cjs) simula permiso, SDK y transporte y cubre el gesto, el alta, el rechazo y la ausencia de peticiones al mostrar la invitación. Pendientes en hardware físico el nuevo diseño, iOS, ahorro de batería, pantalla bloqueada y varias sesiones.
- El despliegue del aviso ilustrado consta de 12 archivos. Respaldo privado previo en 20261227-140823-748883. Para revertir recuperar los archivos sustituidos y publicar el Service Worker al final. No eliminar tablas, claves o registros.

## Futuro con Capacitor

Conservar preferencias, categorías, cola e historial. Agregar un adaptador por tipo de instalación. No aceptar un token nativo en la ruta web sin implementar la prueba equivalente de posesión y un canal de recepción autenticado. Separar el entorno de desarrollo del de producción.

- [Android](https://firebase.google.com/docs/cloud-messaging/android/get-started) requiere registrar el applicationId definitivo, añadir google-services.json al módulo y conectar el SDK de mensajería. Definir canales, permisos de notificaciones en Android 13 o superior, renovación del token y navegación desde arranque en frío.
- [iOS](https://firebase.google.com/docs/cloud-messaging/ios/get-started) requiere registrar el bundle ID, añadir GoogleService-Info.plist, habilitar Push Notifications y configurar la clave APNs en Firebase desde una cuenta autorizada. Solicitar permiso y vincular el token APNs con el de FCM. El [plugin de Capacitor](https://capacitorjs.com/docs/apis/push-notifications) puede entregar un token APNs que no sirve directamente como destinatario de HTTP v1.
- Probar en dispositivos reales los permisos, renovación, desvinculación, notificación visible con proceso cerrado, rutas y acuses. Esta etapa no registró aplicaciones nativas ni modificó Capacitor.

## Inventario de archivos

| Área | Archivos |
| --- | --- |
| Esquema, trabajo de servidor y operación local | php/migrations/pulse.php, tools/pulse.php, tools/pulse-local.ps1 |
| Proveedor y reglas | php/includes/pulse_fcm.php, pulse_schema.php, pulse_pilot.php, pulse_vault.php, pulse_engine.php, pulse_rules.php, pulse_device.php y pulse_admin.php en ese mismo directorio |
| API y transiciones de cuenta | php/api/pulse.php, php/includes/player_identity.php, app/pages/login.php, app/pages/logout.php |
| Jugador y PWA | includes/pulse.php, includes/game-settings-panel.php, app/pages/settings.php, js/pulse.js, css/pulse.css, js/daily-rewards.js, imgs/mobile/pulse-invite-v1.webp, service-worker.js |
| Administración | admin/pulse.php, admin/js/pulse.js, admin/css/pulse.css, admin/includes/sections.php, admin/design-studio.php |
| Control de calidad | tests/pulse.php, docs/KINGDOM_PULSE.md, docs/GAME_UI_KIT.md, docs/RELEASES.md y .gitignore |

Se repitió la migración en local y se ejecutaron 19 comprobaciones de Pulse. Pasaron también las tres pruebas de regresión de tests/admin-theme.cjs y tests/admin-daily.cjs. El servidor temporal y su esquema se retiraron. La base de desarrollo quedó sin dispositivos ni tareas de prueba. La prueba de escritorio se realizó con el perfil local.
