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

## Agradecimiento de DEKLAN STUDIO

El panel **Regalo del creador** permite ensayar, guardar borradores y publicar cada guía de forma independiente. La función `thanks_voice` de `php/includes/gratitude.php` resuelve la pista de cada guía y conserva las rutas históricas. Para Peregrina, el campo `editions` del guion selecciona la grabación versionada que se publicó en el panel de desarrollo. Las sustituciones usan el almacenamiento versionado del estudio y prevalecen sobre los audios incluidos. El reproductor de voz se limita a la escena. Usa `mixMedia` en el canal de voz, reducción temporal de la música con `duck`, y los efectos existentes de estrella y premio. El juego conecta una única fuente decodificada al canal Voces del contexto global. El ensayo administrativo sin mezclador utiliza un contexto temporal que se libera al salir. Los subtítulos y la boca siguen la posición de la pista en el reloj Web Audio. La intensidad se calcula antes de reproducir y se guarda en un byte por cada 55 ms. El retorno desde segundo plano conserva la posición. Escuchar tras silenciar empieza en el párrafo visible. Si el mezclador global está a cero, revisar Ajustes y Mezcla avanzada → Voces.

Las marcas iniciales se guardan en `data/agradecimiento.json`. Peregrina usa `marksByActor.peregrina` y Peregrino usa `marks`. En el panel se guardan tiempos por edición. La corrección del 20 de diciembre se aplicó únicamente a la grabación local de Peregrina cuya huella coincidía con la distribuida y que todavía tenía los tiempos de Peregrino.  Al ocultar, omitir, terminar o salir, pausar o liberar la voz y restaurar la mezcla. Con bloqueo de reproducción se ofrece escuchar mediante un gesto. Con silencio o sin MP3 se mantiene el guion. Nunca se usa la voz de un guía como sustituta del otro. Véase [operación y pruebas](AGRADECIMIENTO.md).
