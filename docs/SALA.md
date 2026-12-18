# Sala · Partidas bíblicas

## Preparar la partida

En **Sala → Crear una sala**, el anfitrión puede elegir un ajuste rápido o combinar modo, testamento, categoría y dificultad. En la sala de espera, **Ajustar** permite cambiar las reglas antes de empezar. Las personas que juegan comparten la misma pregunta, orden de respuestas y reloj.

| Categoría | Antiguo | Nuevo | Reto |
| --- | ---: | ---: | --- |
| Historia bíblica | 150 | 150 | Reconocer acontecimientos, lugares y acciones |
| Personajes | 150 | 150 | Identificar a alguien a partir de pistas |
| Versículos | 150 | 150 | Localizar un pasaje o completar su idea |
| Doctrina bíblica | 150 | 150 | Interpretar una enseñanza dentro del pasaje |

Sala reúne **1.200 preguntas**. Son 300 por categoría y 600 por testamento. El límite de una partida sigue siendo de 100 rondas.

Los dos archivos [antiguo.json](../data/sala/antiguo.json) y [nuevo.json](../data/sala/nuevo.json) contienen material propio de Sala. Las formulaciones son paráfrasis. La numeración se ha contrastado con la [Reina-Valera de 1909](https://ebible.org/bible/details.php?id=spaRV1909). La ortografía y la numeración de algunos pasajes pueden variar entre ediciones. El banco no afecta al progreso editorial de los 66 libros del Camino.

## Rondas y puntos

- Al entrar en combate, los jugadores comparten una cuenta atrás de **5 segundos**. Se inicia cuando llegan todos o después de 3,5 segundos de margen para cargar. Recargar la página no reinicia el reloj.
- La tarjeta indica la categoría, AT (Antiguo Testamento) o NT (Nuevo Testamento) y la dificultad real de la pregunta. El ajuste de la sala da preferencia a una dificultad y permite que aparezcan otras.
- El anfitrión elige de 5 a 100 segundos por ronda. El servidor inicia el reloj al servir la pregunta. Una vez agotado el tiempo, rechaza respuestas tardías.
- Cada participante tiene un intento por ronda. Un fallo marca la opción y deja responder a los demás durante el tiempo restante. La X de la franja de oportunidad solo oculta el aviso.
- El primer acierto válido cierra la ronda y suma **10 puntos** al marcador y a la cuenta de quien acertó. Si el anfitrión activa velocidad, acertar antes de consumir la mitad del tiempo da **5 adicionales**. Los puntos afectan al rango y a la clasificación. El tope diario de Sabiduría se mantiene separado.
- Al cerrarse la ronda por acierto, tiempo o falta de intentos, el servidor comparte la solución, una explicación y la referencia bíblica durante **10 segundos**. La siguiente ronda empieza automáticamente. Con la ronda abierta la API reserva estos datos para el cierre, salvo las pistas y referencias que formen parte de la pregunta.
- El resultado muestra los puestos, el personaje ganador o el empate y el detalle de lo que recibió cada jugador. El bono de rapidez ya está incluido en los puntos. Cada jugador ve su propio total de sabiduría después de aplicar el tope diario. La animación y el resumen no vuelven a acreditar premios.
- Duelo usa el número de rondas. Con vidas, un fallo consume una vida y el jugador sin vidas queda como espectador. En cooperativo se cuentan los aciertos del equipo para alcanzar la meta. Los puntos se asignan individualmente.
- Si se activan poderes, la pista y el 50/50 se aplican a la ronda. No consumen objetos de campaña.
- Los puntos se registran al acertar, incluso si se sale antes del final. Las partidas anteriores al cambio no se recalculan.

## Mantenimiento

Cada bloque de un testamento tiene un número de tema y una entrada por categoría. La primera opción del archivo es la solución. El servidor baraja las opciones antes de iniciar y solo muestra la solución al cerrar. La dificultad preferida pondera la selección y permite completar partidas largas sin repetir tema dentro del mismo testamento. Mixto distribuye los tipos y Toda la Biblia alterna testamentos.

El bloqueo de la fila de partida protege el avance y el abono. La respuesta identifica la partida y el índice de ronda. La operación de economía incluye ambos datos y comparte transacción con el marcador y la Sabiduría. No se necesita cambiar el esquema de la base.

Ejecutar `php tests/room_questions.php` para verificar el catálogo, la distribución y el tamaño de los lotes. Para comprobar el flujo completo en una base aislada, abrir dos sesiones, fallar con una, cerrar el aviso con la otra y acertar. Verificar un solo movimiento de puntos por ronda en `growth_log`. Repetir con aciertos simultáneos, tiempo agotado, vidas y revancha. Antes de publicar, revisar los textos y desplegar juntos el banco, la vista, el cliente y las API.
