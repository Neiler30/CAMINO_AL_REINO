# Victory & Level Results System

Componente real: `js/victory-results.js`, estilos `css/victory-results.css`. Laboratorio sin recompensas: `admin/victory-preview.php`, enlazado desde el Game UI Kit. Reutilizar `showResult(result, context)`; el presentador nunca escribe progreso.

## Segunda iteración visual

En el juego el resultado ocupa el espacio entre los HUD reales, que permanecen visibles e interactivos. No duplicar barras ni crear controles decorativos. La altura se recalcula al redimensionar. En el laboratorio sin HUD se conserva la vista completa.

Título dinámico sobre `imgs/mobile/victory/ribbon-v1.webp`, cinta original generada con ImageGen; prompt en `output/mobile/victory/ribbon-art.json`. El personaje aparece a la izquierda con diálogo lateral. El panel de recompensas reúne las tres monedas y la fila de conquistas agrupa desbloqueos, récords, rachas, personajes y todos los logros devueltos por la partida. Los controles laterales avanzan por grupos de tres y también se puede deslizar con el dedo. Para resultados bajos se conserva el mensaje de ánimo. La estrella central domina la composición; solo tres estrellas activan el énfasis especial. `css/level-preview.css` y `js/saga/controller.js` reutilizan cinta y estrellas al seleccionar niveles, con mejor marca, estado bloqueado y explicación de repetición sin prometer premios adicionales.

La vista usa una fila desplazable vertical para el contenido y una barra de dos acciones siempre visible. Volver al Camino abre el mapa. Seguir apunta al nivel siguiente cuando el servidor lo permite. Al completar un libro, el mapa conserva la transición entre libros y se puede repetir el nivel desde la otra acción. En caso de fallo, Reintentar guardado conserva el mismo intento. El laboratorio de administración intercepta también los enlaces de los emblemas.

## Estrellas y puntuación

El backend conserva el baremo original sobre diez preguntas: 0–4 aciertos = 0 estrellas, 5 = 0,5, 6 = 1, 7 = 1,5, 8 = 2, 9 = 2,5 y 10 = 3. No redondear estrellas. `attempt_stars` es esta partida; `stars` es el mejor resultado histórico. Solo `passed` y `new_max_level` autorizan continuar. Sin vidas es un intento interrumpido, no una puntuación inventada ni un guardado de premios.

Una sola fuente `imgs/mobile/victory/star-v1.webp` generada con ImageGen mantiene silueta, perspectiva y alineación. Capa base gris vacía; capa dorada con `clip-path` al 0/50/100 %. La máscara nunca revela más que la fracción conseguida. El estudio permite probar todas las variantes. Prompt y fuente: `output/mobile/victory/art.json`.

Mensajes para 0 / 0,5 / 1 / 1,5 / 2 / 2,5 / 3: «Un paso para aprender», «¡No te rindas!», «¡Sigue adelante!», «¡Buen progreso!», «¡Muy bien!», «¡Excelente trabajo!», «¡Victoria perfecta!». El rendimiento no mide la fe ni el valor personal.

## Secuencia y accesibilidad

Pantalla completa con jardín existente y compañero equipado. Tres revelaciones a 250/680/1110 ms, duración 480 ms. Recompensas a 1550 ms con contador de 540 ms; acciones a 2300 ms. Botón Ver resultado acelera sin volver a consultar ni reclamar. Movimiento reducido muestra el resultado inmediatamente. Tabulación y foco nativos del diálogo; Escape acelera. Contenido desplazable en móviles pequeños, estrellas con etiqueta accesible y valores visibles.

Sonido original sintetizado con Web Audio: tonos sinusoidales Do/Mi/Sol, envolvente breve de 200 ms y volumen bajo. Solo para estrellas realmente ganadas, con interacción previa y sonido habilitado. Omitir animación cancela tonos pendientes. No usa archivos de terceros ni activa vibración automáticamente. Idle reutilizado; salto visual discreto solo con tres estrellas. No se anuncian poses de celebración nuevas.

## Contrato y premios

Resultado: `level`, `attempt_stars`, `stars`, `previous_stars`, `passed`, `first_completion`, `improved`, `new_max_level`, `new_level_unlocked`, `book_completed`, `correct_answers`, `points_earned`, `xp_earned`, `sabiduria_earned`, `streak`, `characters_available`. Contexto: `level`, `book`, `avatar`, `poster`, `review` y callback `retry`.

Las tarjetas muestran las cantidades efectivamente añadidas. XP se muestra como el entero que el helper ya añadía, sin alterar estrellas fraccionarias. Una primera mejora a tres estrellas puede aportar un extra único. Una marca inferior conserva el récord histórico. Solo se muestran hitos que devuelve el servidor: avance, libro, récord, racha y personajes listos para reclamar. No se inventan trofeos. Nuevas modalidades deben aportar su propio resultado validado al mismo presentador.

## Guardado idempotente

Migración CLI `php/migrations/level_receipts.php`. `get_level_questions.php` entrega `X-Level-Attempt`, asociado a usuario/sesión, nivel y número de preguntas. `save_level_progress.php` requiere ese intento. El guardado bloquea la fila del usuario y escribe progreso, economía y recibo en una sola transacción. Solicitudes repetidas devuelven el recibo original sin volver a sumar nada. Recargar abre preguntas y no concede premios; repetir exige una nueva partida. Reintentar tras fallo de red usa el mismo intento.

La evaluación de aciertos sigue el contrato existente del juego; este cambio no constituye un sistema completo contra trampas ni una validación servidor a servidor de cada respuesta.

Estados: guardando (sin cantidades), error de conexión con reintento seguro, completado, no superado y sin vidas. No mostrar éxito ni recompensas provisionales antes de recibir un resultado confirmado. En fronteras de libro se vuelve al Camino para mantener su transición por gesto.

## Verificación

Pruebas de los siete valores, medias exactas, mejor marca frente a intento inferior, solicitudes duplicadas, pantalla real al terminar diez preguntas, guardado/error/sin vidas, movimiento reducido y tamaños 320/390/430 px en `output/mobile/victory/`. Las cuentas de prueba se eliminan tras la revisión.

## Laboratorio y reacciones (segunda revisión visual)

`admin/victory-preview.php` incorpora la navegación del administrador y una vista previa aislada con el HUD real. Ambas rutas, normal y `?stage=1`, validan administrador en servidor. Sus datos son simulados y jamás llaman al endpoint de guardado. Controles: siete puntuaciones, todos los personajes del catálogo, primera partida, repetición, récord, final de libro, guardado, error de red, sin vidas, tamaños móviles y movimiento reducido. El botón de reintento del error simula recuperación; los enlaces muestran su destino.

En el juego, Peregrino utiliza la hoja de reacción correspondiente a `attempt_stars`, no a la mejor marca histórica. Las siete hojas tienen ocho poses transparentes; se usa un único atlas visible y un poster pequeño como alternativa. La animación es un bucle de sprites con transiciones breves, no vídeo ni animación esquelética. Otros personajes mantienen el idle del catálogo. No se cambian las reglas ni las recompensas del backend.

Los títulos de la cinta son texto SVG curvo y accesible (`js/ribbon-title.js`), compartido con la ventana de selección de nivel. El compañero ocupa el lado izquierdo y la burbuja el derecho, también con resultados bajos o guardado pendiente.

Arte y prompts: `output/mobile/victory/reaction-art.json`; fuentes: `output/mobile/victory/reaction-sources`; preparación: `build_reactions.py`; pesos: `reactions-report.json`. Los assets de reacción se almacenan en caché al usarse, sin precargar las siete animaciones.


## Economía y progresión V2

La liquidación usa la primera victoria y la mejora única a tres estrellas. La cola de cambios de rango se asocia a la operación del servidor y se presenta tras los resultados. La XP avanza el pase. Los premios del pase se reclaman en el Salón. Véase [Diseño de economía y progresión](GAME_ECONOMY_PROGRESSION.md).
