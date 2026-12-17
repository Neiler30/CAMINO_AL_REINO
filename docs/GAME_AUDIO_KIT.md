# Game Audio Kit

## Cámara y Forja

El módulo js/vault-scene.js emite el evento de ventana `realm:audio`. Su propiedad detail.name contiene el prefijo `treasure.` seguido del nombre de evento. La pestaña Audio de admin/tesoros.php guarda las rutas en vault_versions. Admite archivos existentes bajo sonidos/ en formatos mp3, ogg o wav. No incluye grabaciones de terceros.

|Evento|Uso|
|---|---|
|hallEnter, smithEnter|Entrada a cámara o forja|
|hallAir, smithAir|Ambiente en bucle si hay un archivo configurado|
|chest, key, pedestal|Seleccionar y presentar|
|forge, gather, form, materialize, obtain, fly|Forjar, reunir Sabiduría, formar, materializar, obtener y trasladar|
|insert, unlock|Contacto con la cerradura y apertura breve|
|common, uncommon, rare, epic, legendary|Acordes según rareza|
|reveal, character, benefit, update|Premio, personaje, beneficio y entrega|
|turn, shake|Reservados para previsualización manual en el laboratorio|

Si no hay archivo, Web Audio sintetiza señales de interacción después del primer gesto. Los ambientes permanecen en silencio hasta que se asigne un archivo. El navegador puede bloquear el audio antes del toque. Se respetan soundEnabled, soundVolume y la visibilidad de la página. El sonido no confirma una transacción ni controla la duración de las escenas.
