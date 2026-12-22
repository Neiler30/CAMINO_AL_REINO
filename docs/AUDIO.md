# Audio y navegación del juego

## Qué permanece abierto

En una pestaña del juego hay un documento exterior, un solo mezclador y una pantalla PHP activa. Cambiar de pantalla reemplaza únicamente el documento interior. El menú, los elementos de audio y los temporizadores de cada pantalla tienen ciclos de vida distintos.

1. [index.php](../index.php) reconoce una navegación GET de documento hacia una ruta jugable del [catálogo](../app/routes.php). Devuelve [player-shell.php](../app/player-shell.php), sin preparar partidas ni modificar progreso. Los POST, las API, rutas antiguas, el acceso y la administración conservan sus controladores. La guía pública puede abrirse dentro del juego.
2. [player-shell.js](../js/player-shell.js) abre la URL original en un único marco del mismo origen. PHP resuelve allí la sesión, permisos, redirecciones, formularios y HTML habituales. Los estilos, scripts, variables globales y escuchas de una pantalla anterior no se injertan en la siguiente. Al salir hacia acceso, instalación o administración se deja el contenedor.
3. El historial nativo incluye las navegaciones del marco. El contenedor refleja URL, parámetros, fragmento y título mediante `replaceState`, sin añadir una segunda entrada. También observa `pushState`, `replaceState`, `popstate` y `hashchange` de la pantalla, por ejemplo al cambiar pestañas de Premios. El identificador de intento `storyRun` se conserva para que el controlador existente pueda solicitar su recuperación al recargar. El servidor sigue validando el intento.
4. [audio.js](../js/audio.js) crea el motor en el documento exterior. Al ejecutarse dentro, registra la pantalla con `CaminoShell.connect(window)` y reutiliza la misma referencia `window.audio`. Los gestos de la pantalla desbloquean el audio exterior. Al descargarla se limpian los efectos transitorios y la atenuación, salvo el toque de interfaz, la notificación y la señal del libro que pueden terminar de sonar en la página siguiente. La música se pausa al ocultar la pestaña completa.
5. [service-worker.js](../service-worker.js) transmite el destino de la navegación en `X-Camino-Dest` porque al reenviar la solicitud puede perderse `Sec-Fetch-Dest`. Ambos son únicamente indicaciones de presentación. Nunca se usan para decidir permisos. Se mantienen fuera de la caché del worker los documentos privados y los MP3.

### Altura del juego instalado

El contenedor exterior se ancla a los cuatro bordes de la ventana. El alto máximo toma la menor medida entre la ventana y el área visible sin zoom. Los márgenes seguros se descuentan dentro de esa caja. El marco conserva su documento al abrir y cerrar el teclado, girar el dispositivo o volver a la PWA. No usar `100dvh` para dimensionar este contenedor. En algunos Android incluye espacio reservado para la barra del sistema.

### Entornos

Usar HTTPS o localhost y servir completos los MP3 accesibles desde el juego. Las pistas externas necesitan permisos CORS. Si el servidor devuelve la página PHP independiente por falta de metadatos de navegación, la continuidad se limita a ese documento.

## Mezcla y ajustes

[Ajustes del HUD](../includes/game-settings-panel.php) y [Ajustes](../app/pages/settings.php) comparten el [mezclador](../includes/audio-mixer.php), el [estilo](../css/audio-mixer.css) y los controles de [game-hud.js](../js/game-hud.js). Se conservan las preferencias existentes de música y sonido. El volumen y el interruptor de cada canal se guardan por navegador en `<canal>Volume` y `<canal>Enabled`. Silenciar conserva el valor del deslizador.

| Canal | Función |
| --- | --- |
| `master` | Volumen general y silencio de toda la mezcla. |
| `music` | Fondo de menús, preguntas y banda musical de introducción. |
| `sound` | Acciones de juego. El deslizador también escala botones y premios. Su interruptor general conserva el silencio previo de efectos y voces. |
| `ui` | Navegación, controles, bloqueos, notificaciones y advertencias. Se regula en **Mezcla avanzada → Botones**. |
| `rewards` | Estrellas, premios, contadores y celebraciones. |
| `voice` | Narración y diálogos, respetando además el volumen de autor y los controles de la guía. |

## Motor ambiental · revisión 17 del 19/12/2026

La versión anterior creaba un elemento HTML por pista registrada y lo conectaba a un nodo de medios. Android podía mostrar el título, la duración y los controles externos. El motor nuevo solicita el MP3 con `fetch`, lo decodifica con `decodeAudioData` y usa un `AudioBufferSourceNode` en bucle. La ruta musical pasa por la ganancia de pista, la atenuación de narración, el canal de música y la salida del contexto compartido. El volumen maestro se aplica al calcular la ganancia de cada canal. La música funciona sin elemento multimedia ni metadatos de sesión.

- El catálogo contiene `fondo`, `questions` y `nivel_genesis`. Registrar una ruta no descarga el archivo. Solicitar otra vez la misma pista activa conserva su fuente. En caso de error al cambiar de pista, se conserva la anterior si está disponible.
- El cruce predeterminado dura 650 ms y utiliza rampas del reloj de Web Audio. Al invertirlo se reutilizan los nodos existentes. Se cancela una descarga obsoleta y se comprueba su destino tras decodificarla. Si llega una tercera solicitud durante el cruce se espera a retirar la primera fuente antes de decodificar la siguiente. Al retirar una pista se conservan su ruta y posición, se desconectan los nodos y se libera la referencia al PCM. Volver a ella puede requerir otra descarga o lectura de caché HTTP y una nueva decodificación.
- `audio.ambience(urlAbsoluta, intensidad)` devuelve una función de parada. Cámara y Forja usan esta vía con un solo bucle auxiliar en el canal de sonido. Cambiar de sección retira el ambiente auxiliar sin detener el fondo. Los efectos cortos siguen usando su caché separada. Las voces puntuales y algunos efectos personalizados todavía pueden utilizar elementos HTML y generar controles propios del sistema.
- El documento exterior atiende `visibilitychange`, `freeze`, `resume`, `pagehide` y `pageshow`. Al pasar al fondo detiene efectos transitorios y suspende el contexto. La fuente permanece conectada, por lo que se detienen a la vez la posición y los fundidos. La salida de una pantalla interior no suspende al juego entero. Una recarga completa restaura el último cursor guardado en `sessionStorage`. Si el sistema termina el proceso y pierde la sesión, se puede perder esa posición.
- El primer gesto válido del documento exterior o de la pantalla activa permite desbloquear el contexto. Ante una interrupción externa en primer plano se intenta reanudar una vez. Si el navegador lo impide, el regreso al juego o un nuevo gesto permiten reintentar. Un dispositivo sin Web Audio puede navegar sin música.

### Memoria de la música

El MP3 de fondo mide 7.394.533 bytes y dura 231,08 segundos. Para PCM de 32 bits, el tamaño en bytes es `muestras por canal × canales × 4`. Se preservan ambos canales. En equipos que informan de 2 GiB o menos mediante `navigator.deviceMemory` se solicita un contexto de 32 kHz para toda la mezcla. Esto reduce la memoria a costa de limitar las frecuencias altas. Si el navegador rechaza esa frecuencia o no informa de la memoria, se usa su valor predeterminado.

| Frecuencia del contexto | Fondo estéreo | Fondo y preguntas durante el cruce |
| --- | ---: | ---: |
| 32 kHz | 56,4 MiB | 106,3 MiB |
| 44,1 kHz | 77,7 MiB | 146,6 MiB |
| 48 kHz | 84,6 MiB | 159,5 MiB |

Las cifras del cruce son estimaciones del PCM de ambas canciones. El navegador necesita espacio adicional para el decodificador, datos comprimidos, efectos y otros recursos. El motor no guarda copias de PCM en la caché del Service Worker. Tras una suspensión se conserva el búfer activo para poder continuar inmediatamente.

### Límites del sistema

La [documentación de Chrome sobre notificaciones multimedia](https://developer.chrome.com/blog/media-session) describe la diferencia entre una fuente directa de Web Audio y una fuente HTML. El navegador y el sistema deciden finalmente qué indicadores de reproducción muestran. El juego no solicita permisos ni intenta ocultar controles ajenos. [Suspender el contexto](https://developer.mozilla.org/en-US/docs/Web/API/AudioContext/suspend) detiene su reloj y permite reducir el uso de batería. El comportamiento de [las interrupciones externas y el regreso a Safari](https://developer.mozilla.org/en-US/docs/Web/API/BaseAudioContext/state) depende del navegador.

Los efectos cortos se decodifican al pedirlos. Se almacenan como máximo ocho muestras en la caché del motor y se comparte la misma descarga entre peticiones concurrentes de una muestra. Cada disparo tiene su propio nodo y puede coincidir con otros efectos. Las voces largas y los MP3 personalizados del estudio utilizan elementos de audio conectados al mezclador. El navegador puede exigir un toque real para habilitar el sonido.

## API para nuevas pantallas

Registrar la nueva ruta jugable en `app/routes.php` y cargar el mismo script de audio en su cabecera, con la ruta relativa que corresponda. Las pantallas habituales heredan `fondo`. Usar enlaces normales, `location.assign` o la navegación ya existente. Conservar los controles de abandono y los accesos al servidor. Las pantallas con música especial se distinguen en `connect` para evitar seleccionar una melodía intermedia en el trayecto.

```js
// Si se registra el mismo archivo dos veces se obtiene su clave original.
const pista = audio.registerMusic('puerto', 'sounds/puerto.mp3', 0.25);
audio.playMusic(pista, 800);
audio.duck('relato', 0.24);
audio.duck('relato');              // Retira solo esta atenuación.
audio.playMusic('fondo');          // No reinicia si ya está sonando.
audio.stopMusic(420);              // Salida gradual si la escena pide silencio.
```

El ejemplo de puerto es ilustrativo. Los nombres relativos se resuelven desde `sonidos/`. Para añadir un efecto, guardar el MP3 en `sonidos/sounds/` y registrar en `effects` una entrada con ruta sin extensión, ganancia y canal, por ejemplo `sello: ['sounds/sello', .75, 'rewards']`. Usar una clave estable y disparar la entrega solo después de confirmarla.

```js
audio.prepareSound('reward');       // Opcional, al anticipar una acción.
audio.playSound('reward', {group:'entrega', volume:.8, delay:.1, rate:1});
audio.stopSound('entrega', .08);    // Cancela también muestras pendientes.
audio.setVolume('music', .55);
audio.setEnabled('ui', false);
audio.getVolume('music');
audio.isEnabled('ui');
```

Los fundidos musicales usan milisegundos. El retardo, la duración y la salida de un efecto usan segundos. Los volúmenes van de 0 a 1. Para sonidos sintetizados, conectar el nodo al bus `audio.output('sound')` del contexto `audio.context()`. Para un elemento de voz nuevo, usar `audio.mixMedia(clip, 'voice', intensidad)` una sola vez. La pantalla no debe cerrar el contexto compartido.

## Sonidos de interfaz

El mezclador registra los controles una vez por documento en `bindControls`. Al pulsar una imagen dentro de un botón se identifica el control que la contiene. Los controles deshabilitados se detectan al levantar el dedo, descartando arrastres y gestos cancelados. La selección puede terminar de sonar al cambiar de pantalla. Cada nueva pulsación atenúa la anterior.

| Clave | Archivo original | Uso |
| --- | --- | --- |
| `select` | `interface select.mp3` | Modos, accesos principales de Inicio y navegación del HUD. |
| `interaction` | `otras interacciones.mp3` | Controles secundarios, pestañas y botones normales. |
| `locked` | `select error.mp3` | Acciones deshabilitadas o bloqueadas. Se mantiene la consulta de detalles cuando corresponde. |
| `notification` | `notificacion.mp3` | Campana y llegada de avisos nuevos. |
| `warning` | `advetencia.mp3` | Al mostrarse el aviso de abandono de nivel o de salida y cierre de Sala. |

Un control nuevo puede declarar `data-ui-sound="select"`, `data-ui-sound="locked"` o `data-ui-sound="none"` si tiene una señal propia. Para una intervención sin botón se puede invocar `audio.tap('interaction')`. Las confirmaciones de abandono usan `GameDialog.confirm({warning:true, ...})` o el objeto de penalización `discipline`. La navegación consulta `willWarnOnExit()` para dejar la señal a cargo del diálogo.

Inicio y el HUD pasan la lista de avisos a `audio.observeNotifications(filas)`. La primera consulta establece una referencia, incluso si está vacía. El mezclador conserva el mayor identificador visto durante la sesión de la pestaña y suena una sola vez por lote de avisos nuevos sin leer. Una respuesta atrasada, un cambio de página o un aviso ya leído no repiten la señal.

## Verificación local · 19/12/2026

- `node --test tests/audio.cjs` pasó 23 pruebas. Incluyen efectos y premios, silencio por canal, gestos, bucle, navegación, regreso de caché de página, cancelación durante la decodificación, carga fallida, suspensión, interrupción y cambios rápidos de melodía.
- `node --test tests/audio-browser.cjs` sirve en un puerto local temporal el contenedor PHP real, páginas interiores de prueba, el motor, el Service Worker y los MP3 originales. No requiere credenciales. Necesita PHP disponible en PATH o `PHP_BINARY`, Chrome y una instalación de pruebas de `playwright-core` con Firefox y WebKit. La instalación puede estar fuera del proyecto mediante `NODE_PATH`. No se distribuyen estos paquetes en la PWA.
- Chrome de escritorio, Chrome con pantalla y tacto emulados de 390 × 844 y Firefox de escritorio pasaron las comprobaciones. Se detectó señal con un analizador de Web Audio, se comprobaron la identidad de la fuente y el contexto al navegar entre Inicio, Perfil y Ranking, la posición durante una congelación simulada y el cambio de ida y vuelta a preguntas. El contador de instancias de `Audio` del documento musical quedó en cero. Chrome comprobó también la conservación de volumen y posición al recargar y la limpieza de cachés de la revisión 88. Se midieron 84,6 MiB en escritorio y 56,4 MiB al simular 2 GiB de memoria disponible en Chrome.
- El binario de WebKit para Windows empleado no expone `AudioContext`. Solo se verificó el arranque sin música. La prueba de reproducción figura omitida. `php tests/routes.php`, el análisis de sintaxis de PHP y `node --check` pasaron.

### Verificación pendiente en dispositivos físicos

En Android y iOS probar la PWA instalada y el navegador móvil, primero con el fondo aislado y luego con narración. Comprobar el panel de notificaciones y la pantalla bloqueada, y distinguir una tarjeta anterior del navegador de una nueva sesión. Registrar modelo, sistema y navegador. Alternar aplicaciones, bloquear durante un fundido, recibir una llamada y volver. Verificar pausa, posición, ausencia de doble reproducción y recuperación al tocar si el sistema bloqueó el inicio. Repetir con música silenciada y con los efectos activos. No hay validación física de estas condiciones en esta revisión.

### Entrega

La caché pasa a `camino-reino-pwa-v95`. Los documentos cargan `audio.js?v=17` y los que emplean la cámara incluyen `vault.js?v=8`. Para publicar, subir primero los dos scripts, luego sus referencias en PHP y por último `service-worker.js`. El registro existente solicita actualizaciones sin usar caché de scripts, activa el nuevo worker y retira las cachés obsoletas del juego. Volver a abrir o recargar el documento principal carga el motor nuevo sin reinstalar la PWA. No se recarga una partida abierta por la fuerza.

### Premios

`js/reward-show.js` usa el contexto global y el bus `rewards`. Las frases breves por rareza se sintetizan con osciladores y envolventes de ganancia. La carta atenúa la música al 31 % y las presentaciones especiales al 55 %. Se recupera la mezcla al cerrar. Los grupos `reward-show` y `reward-wallet` aíslan la celebración y el contador de Sabiduría. Se respetan silencio, volumen y desbloqueo por gesto. El estudio puede simular la escena sin acreditar recursos.

## Escena de agradecimiento

El mensaje de Peregrino y la edición de Peregrina del panel local usan la mezcla global existente. El guion, las marcas originales de Peregrino y los once tiempos específicos de Peregrina están en `data/agradecimiento.json`. Se mantienen las preferencias del jugador y el fondo continuo. [Audio y administración](GAME_AUDIO_KIT.md) · [Informe de verificación](AGRADECIMIENTO.md).
