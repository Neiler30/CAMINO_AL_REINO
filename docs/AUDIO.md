# Audio y navegación del juego

## Qué permanece abierto

En una pestaña del juego hay un documento exterior, un solo mezclador y una pantalla PHP activa. Cambiar de pantalla reemplaza únicamente el documento interior. El menú, los elementos de audio y los temporizadores de cada pantalla tienen ciclos de vida distintos.

1. [index.php](../index.php) reconoce una navegación GET de documento hacia una ruta jugable del [catálogo](../app/routes.php). Devuelve [player-shell.php](../app/player-shell.php), sin preparar partidas ni modificar progreso. Los POST, las API, rutas antiguas, el acceso y la administración conservan sus controladores. La guía pública puede abrirse dentro del juego.
2. [player-shell.js](../js/player-shell.js) abre la URL original en un único marco del mismo origen. PHP resuelve allí la sesión, permisos, redirecciones, formularios y HTML habituales. Los estilos, scripts, variables globales y escuchas de una pantalla anterior no se injertan en la siguiente. Al salir hacia acceso, instalación o administración se deja el contenedor.
3. El historial nativo incluye las navegaciones del marco. El contenedor refleja URL, parámetros, fragmento y título mediante `replaceState`, sin añadir una segunda entrada. También observa `pushState`, `replaceState`, `popstate` y `hashchange` de la pantalla, por ejemplo al cambiar pestañas de Premios. El identificador de intento `storyRun` se conserva para que el controlador existente pueda solicitar su recuperación al recargar. El servidor sigue validando el intento.
4. [audio.js](../js/audio.js) crea el motor en el documento exterior. Al ejecutarse dentro, registra la pantalla con `CaminoShell.connect(window)` y reutiliza la misma referencia `window.audio`. Los gestos de la pantalla desbloquean el audio exterior. Al descargarla se limpian los efectos transitorios y la atenuación, salvo el toque de interfaz, la notificación y la señal del libro que pueden terminar de sonar en la página siguiente. La música se pausa al ocultar la pestaña completa.
5. [service-worker.js](../service-worker.js) transmite el destino de la navegación en `X-Camino-Dest` porque al reenviar la solicitud puede perderse `Sec-Fetch-Dest`. Ambos son únicamente indicaciones de presentación. Nunca se usan para decidir permisos. Se mantienen fuera de la caché del worker los documentos privados y el audio en streaming.

### Altura del juego instalado

El contenedor exterior se ancla a los cuatro bordes de la ventana. El alto máximo toma la menor medida entre la ventana y el área visible sin zoom. Los márgenes seguros se descuentan dentro de esa caja. El marco conserva su documento al abrir y cerrar el teclado, girar el dispositivo o volver a la PWA. No usar `100dvh` para dimensionar este contenedor. En algunos Android incluye espacio reservado para la barra del sistema.

### Entornos

Usar HTTPS o localhost y servir los MP3 con soporte de solicitudes parciales (HTTP Range). Sin metadatos de navegación ni la indicación del worker, el servidor puede devolver la página PHP independiente. En esa modalidad funciona el audio local de la pantalla, sin la continuidad entre documentos. El punto de reproducción se guarda en `sessionStorage` al ocultar o cerrar el documento exterior. Solo una recarga completa lee esa copia. Un servidor que no admita búsqueda en el MP3 puede reproducir desde el principio al recargar. En el recorrido normal el elemento de música sigue siendo el mismo.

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

El motor transmite la música mediante HTML Audio con bucle y ganancia Web Audio cuando está disponible. Mantiene una pista audible en régimen estable. Al pedir otra espera a que pueda empezar y cruza los dos volúmenes durante 650 ms por defecto. Al volver al fondo se conserva su posición. El catálogo incluye `fondo`, `questions` y `nivel_genesis`. En las guías que usan el fondo habitual se atenúa el mismo reproductor. Una nueva instancia de la pantalla no debe crear otro fondo.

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

## Verificación local

- `node --test tests/audio.cjs` verifica puntuaciones, memoria de muestras, cancelación de efectos, mezcla y continuidad al cambiar la pantalla activa.
- `php tests/routes.php` comprueba las rutas de Apache y las redirecciones de compatibilidad en localhost.
- Con una cuenta de prueba, recorrer Inicio, Perfil, Ranking, Premios, Eventos, Comunidad, Clanes, Ajustes, Sala y Camino. Comparar `audio.music.fondo` por identidad, el avance de `currentTime` y los eventos de pausa, búsqueda y espera. Repetir con el worker activo y navegar atrás y adelante en las pestañas de Premios.
- Confirmar que la transición del libro emite una sola entrada y que las preguntas pasan a su pista. Recargar durante el intento para comprobar que se conserva el identificador. Repetir con reproducción automática bloqueada y con efectos silenciados.
