# Kingdom Pulse 2.0 · DEKLAN STUDIO

## Publicación y alcance

En [Avisos y mensajes](https://caminoalreino.gt.tc/admin/modales) se publica el contenido y se eligen los destinatarios. El sistema agrega el trabajo en la misma transacción. Cada comunicado, modal o versión tiene una clave por cuenta. Cada trabajo admite una entrega por dispositivo activo de esa cuenta. Las versiones usan un único identificador para la campana, el modal y el envío. Los comunicados con varias imágenes generan un aviso por mensaje independiente. No se recuperan campañas antiguas. Se puede pausar un modal pendiente. Volver a abrirlo o editarlo después del envío no lo duplica para cuentas ya atendidas.

El dispositivo puede recibir avisos con la PWA cerrada. La salida conserva la suscripción y el cambio de cuenta elimina la anterior. El servidor entrega el contenido al dispositivo que presenta su cookie y el ticket de envío de un solo uso, aunque la sesión haya caducado. El toque se valida en el servidor. Si hace falta iniciar sesión se reserva el destino durante 15 minutos para la misma cuenta e instalación. Se solicita la ruta completa, incluidos evento, nivel o sección. La apertura de una partida activa se protege evitando cambiar esa ventana desde la notificación.

## Operación

[Kingdom Pulse](https://caminoalreino.gt.tc/admin/pulse) ofrece 18 variantes. Cada regla mantiene su motivo interno. El identificador editable es un alias único. Se validan variables, claves de diseño, rutas, activación, prioridad, guía, vibración e iconos. Las publicaciones administrativas conservan su texto y destino propios con el diseño de Noticias. Los ejemplos de prueba se identifican como tales y solo pueden dirigirse al administrador habilitado. El historial separa intento por dispositivo, aceptación de FCM, recepción, presentación comunicada, apertura, acción y visita si la página permite medirla. Sin datos significa que no llegó confirmación. El formato de imagen indica qué se suministró al navegador, no qué decidió dibujar el sistema.

La cola del servidor procesa lotes de dos cuentas al publicar, con el panel abierto y con actividad del juego. Se respetan la hora de Bogotá, la programación, los descansos (por defecto de 21 a 8), la suspensión y las bajas. Las pruebas individuales son inmediatas. El alojamiento gratuito carece de cron. Sin tráfico, una notificación programada puede salir tarde. El trabajador de recordatorios personalizados [tools/pulse.php](../tools/pulse.php) requiere un ejecutor compatible para una cadencia garantizada. No se creó una tarea recurrente en Windows.

## Implementación y reversión

- php/includes/pulse_{engine,rules,rich,device,admin,notices}.php, php/api/pulse.php y pulse_dispatch.php. Se conserva FCM HTTP v1 y la credencial existente. El catálogo de ilustraciones y las acciones se separan del adaptador web. Se agrega pulse_visual con CREATE TABLE IF NOT EXISTS al usar el panel o enviar un diseño. No se alteran las tablas de jugadores ni se reemplaza la configuración guardada.
- app/pages/logout.php y home.php, includes/pulse.php, js/pulse.js y service-worker.js. Registro paralelo, estado compacto verificado, revocación explícita, acciones y navegación. El navegador obtiene únicamente el arte elegido. Caché v109. La imagen WebP viaja al teléfono en la respuesta privada al ticket, fuera del mensaje FCM. En navegadores compatibles se verifica que se pueda decodificar antes de usarla. Se conserva la URL de respaldo y la versión de texto si falla el formato enriquecido.
- admin/pulse.php, admin/css/pulse.css, admin/js/pulse.js, admin/design-studio.php, admin/modales.php, admin/usuarios.php, admin/includes/notice_studio.php, admin/js/notice-studio.js, js/pulse-dispatch.js, php/api/admin_send_notification.php, php/includes/release_notifications.php y tools/pulse.php.
- tools/production_ftps.py usa un temporal .tmp también para PNG. Los archivos sustituidos están en los respaldos privados de CaminoAlReino en LocalAppData. Para revertir detener los procesos de cola, recuperar las versiones anteriores en orden inverso de publicación y actualizar por último la caché de la PWA. Conservar las tablas y el historial de entregas.
- [Opciones de notificación](https://developer.mozilla.org/en-US/docs/Web/API/ServiceWorkerRegistration/showNotification), [acciones](https://developer.mozilla.org/en-US/docs/Web/API/ServiceWorkerGlobalScope/notificationclick_event) y [apertura de ventana](https://developer.mozilla.org/en-US/docs/Web/API/Clients/openWindow). El sistema controla la presentación y el enfoque de la PWA.

## Arte

ImageGen, dos hojas de diez ilustraciones con los modelos de Peregrino y Peregrina. Exportación en WebP a calidad 85, 771 582 bytes entre las veinte escenas. Se reutilizan los iconos del juego y el trazado de la campana de Ajustes sobre transparencia. Los originales privados de ImageGen corresponden a exec-61eff47e-8130-4c25-b4fa-e5d3fa059d9b y exec-4c779f96-56aa-407a-a246-6b59b36f6050.

```text
Produce a single rectangular SPRITE SHEET of exactly TEN independent extra-wide original mobile game notification illustrations. Portrait canvas ratio 4:5. Exact regular GRID, TWO equal columns by FIVE equal horizontal rows. Each cell is a full bleed horizontal panoramic banner 2:1 aspect. Zero gaps, zero margins, NO borders, frames, text, logos, UI, numbers or typography anywhere. Every panel must be a separate simple scene clearly readable at thumbnail size. Use the attached reference image as exact guide character, matching the face, age, outfit, hair, cartoon style and colors. The one guide appears waist-up to the left in EACH panel with a DIFFERENT joyful expression and gesture, gazing at a large featured object on the right. Original biblical adventure mobile game Camino al Reino, luminous polished cartoon painted 3D like the reference, expressive big eyes, strong clean silhouettes, saturated colors, beautiful light, warm highlights, distinct scenery in each cell. Keep eyes and featured objects well inside each cell. Follow exactly this row order, two illustrations per row:
ROW 1 left: amazed at a CLOSED jewel blue and gold daily reward chest radiating golden rays, coins on the grass, sunny valley. Right: celebrating an OPEN red chest overflowing with gold, a large sparkling sapphire and jewels, rich violet cave.
ROW 2 left: proudly presenting a large polished golden trophy with star between golden laurels and blue sky. Right: cheering at a wide three-stepped winners podium with rising central gold cup flanked by smaller silver and bronze cups, orange sky. NO NUMBERS.
ROW 3 left: curiously pointing to an unrolled parchment treasure map with dotted path, green mountains in background. Right: smiling lovingly at three bright glowing glossy red heart gems floating amid warm rose and gold rays, verdant meadow.
ROW 4 left: enthusiastically inviting to a festival with royal blue and gold pennant banners, confetti and ancient city. Right: holding an ornate emerald and gold shield with a lion crest on green hill overlooking camp tents.
ROW 5 left: excited to discover floating rolled scroll tied with red seal and white messenger dove in morning sky. Right: celebrating a large ornate purple and gold star MEDAL hanging on a royal ribbon, sparkling purple rays.
Make all 10 scenes, exactly 2 columns x 5 rows. No written marks.
```

## Pruebas

- tests/pulse.php en esquema temporal, con transporte simulado. Dos dispositivos de la misma cuenta, aislamiento de destinatarios, deduplicación, programación y pausa, comprobaciones de diseño y de permisos, entrega con guía e imagen, sesión caducada y acceso a Inicio.
- tests/releases.php y tests/notice_studio.php con --database en bases aisladas. Historial, permisos, ventanas y concurrencia.
- tests/pulse-permission.cjs y tests/admin-pulse.cjs en Chromium con datos simulados, pantallas de 320 a 1280 px, activación, cancelación, recarga, filtros, guía, variables y prueba sin imagen. tests/pulse-worker.cjs simula acciones, rechazo del formato enriquecido y apertura en ventana existente o nueva.
- Pasaron 93 comprobaciones de Pulse en PHP y seis pruebas automatizadas en Node. Se compararon por SHA-256 los 44 archivos desplegados con sus versiones locales. Los nueve respaldos del despliegue se encuentran en `%LOCALAPPDATA%\CaminoAlReino\backups`, desde `20261227-210648-357555` hasta `20261227-212812-106112`.

### Android en producción · 27 de diciembre de 2026

Pruebas individuales en Chrome, instalación 6 del administrador 77337607. Horas de Bogotá. El usuario confirmó que el interruptor seguía activo al volver a abrir el juego.

| Hora | Caso | Resultado |
| --- | --- | --- |
| 21:31 | Ranking con la PWA cerrada | El dispositivo confirmó recepción y presentación. El toque abrió Ranking a las 21:33. La ilustración no apareció. Se corrigió la entrega de imágenes en la caché v109. |
| 21:36 | Recompensa diaria con la PWA abierta tras actualizar | El dispositivo verificó la ilustración y mostró el aviso. El usuario confirmó el resultado al expandirlo. El historial registró la acción «Ver regalo» y la visita a `inicio#diaria` a las 21:37. |
| 21:38 | Campaña | El dispositivo confirmó presentación con imagen verificada. Sin apertura registrada al comprobar el historial. |
| 21:42 | Logros sin imagen grande | Firebase aceptó la prueba y el dispositivo confirmó recepción y presentación en formato «Sin imagen». No se verificó visualmente el icono ni se confirmó la apertura de esta prueba. |

Las pruebas reales se limitaron al administrador. El envío a varios dispositivos de una cuenta y el regreso tras caducar la sesión se verificaron en pruebas aisladas. No hubo campañas masivas ni pruebas físicas en iOS. La apariencia compacta, la expansión y las acciones visibles dependen del navegador y del sistema.
