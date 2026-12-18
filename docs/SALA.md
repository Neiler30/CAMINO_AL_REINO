# Sala · Partidas bíblicas

## Centro de Sala

En **Administración → Comunidad → Centro de Sala** (`admin/sala`) hay cuatro pestañas.

- **Probar sala** permite elegir el modo, cuántas personas participan, el cupo, la temática, la categoría, la dificultad preferida, las rondas, el tiempo y los extras. Pulsa **Crear sala de prueba** para ver la espera y comenzar desde allí o **Iniciar partida** para ir directamente al contador. Puedes elegir rivales automáticos o que esperen tu respuesta. El selector permite comparar 320, 390 y 430 px según el espacio disponible.
- **Preguntas** separa las cuatro categorías por testamento. Busca por texto, respuesta o cita, filtra por dificultad y estado, o toca una tarjeta de categoría. Puedes crear, reclasificar, editar, pausar y restaurar preguntas. Cada pregunta debe tener cuatro opciones distintas, una solución, una cita y una justificación. Solo las preguntas añadidas desde el panel se pueden eliminar. **Probar** abre una ronda con la pregunta guardada y rivales que esperan tu respuesta. **Volver al sorteo** recupera la selección aleatoria.
- **Modalidades** permite habilitar modos, ajustar su cupo máximo y elegir la dificultad, las rondas y el tiempo iniciales. Habilita o pausa testamentos y categorías. La mezcla en partidas reales respeta esos filtros. Se validan las reglas al crear, modificar, incorporar jugadores e iniciar. Si se reduce el cupo, el anfitrión deberá adaptar la sala antes de iniciar. Los cambios no reescriben partidas en juego.
- **En vivo** consulta hasta 100 salas recientes con anfitrión, código, modo, estado y ocupación. Pulsa **Actualizar** para volver a consultar. **Simular** copia las reglas y la ocupación al laboratorio privado, con personajes ficticios, un mínimo de dos participantes y el cupo vigente. La partida original sigue intacta. Una sala completa puede estar a la espera de comenzar o de una revancha.

La prueba es privada y utiliza las vistas de espera y combate del juego. Los rivales, el tiempo y los puntos se simulan en el navegador. No se crean cuentas, invitaciones ni partidas y no se abonan premios. Permite ensayar modos y categorías en pausa sin clan, siempre con preguntas activas. Para probar la sincronización entre dispositivos se necesitan varias sesiones del juego.

| Modo | Participantes, incluido el anfitrión | Objetivo |
| --- | --- | --- |
| Duelo 1 vs 1 | 2 | Enfrentamiento por rondas |
| Rápida 1 vs 1 | 2 | Acertar antes que el rival con menos tiempo inicial |
| Desafío entre amigos | 2 a 10 | Cada persona compite por puntos. Se entra por código o invitación sin necesitar clan |
| Eliminación | 2 a 10 | Competición individual con vidas |
| Cooperativo de clan | 2 a 10 | Meta de aciertos compartida. Todos deben pertenecer al mismo clan activo |

El anfitrión puede elegir un cupo inferior al máximo configurado en los modos de grupo. Puede empezar con dos aunque no se haya llenado la sala. El cooperativo conserva la meta de equipo existente. El servidor comprueba la pertenencia al clan al crear, invitar, entrar, ajustar e iniciar.

## Sala de espera

El título indica la modalidad. Toca el código para copiarlo. El contador de plazas se actualiza al entrar o salir participantes. La corona indica quién organiza la sala y el nombre en dorado identifica tu personaje. Toca a cualquier participante para ver su nombre completo, su función y su ID. El anfitrión puede quitar a un invitado desde esa ficha.

La tarjeta del desafío resume el testamento, la categoría, las rondas, el tiempo, la dificultad y la puntuación por acierto. En **Ajustar** puedes revisar el banco disponible y guardar las reglas. **Invitar amigos** muestra a quienes están conectados y aún no han entrado. Si la sala está llena, se desactiva. **Cerrar sala** termina la espera para el grupo. **Salir de la sala** permite a un invitado retirarse. Ambas acciones piden confirmación.

En cooperativo verás el escudo y nombre del clan del anfitrión durante la espera, la cuenta atrás y la partida. La lista de invitaciones se limita a amigos del mismo clan activo. El marcador muestra tanto la meta compartida como los puntos de cada jugador.

En la vista previa, **Añadir rival** incorpora un personaje simulado hasta alcanzar el cupo. **Ajustar** vuelve al formulario del simulador y **Cerrar sala** cierra solo la prueba. El cooperativo usa el clan de ejemplo *Leones de Judá*.

## Preparar la partida

En **Sala → Crear una sala**, el anfitrión puede elegir un ajuste rápido o combinar modo, testamento, categoría y dificultad. En la sala de espera, **Ajustar** permite cambiar las reglas antes de empezar. Las personas que juegan comparten la misma pregunta, orden de respuestas y reloj.

| Categoría | Antiguo | Nuevo | Reto |
| --- | ---: | ---: | --- |
| Historia bíblica | 150 | 150 | Reconocer acontecimientos, lugares y acciones |
| Personajes | 150 | 150 | Identificar a alguien a partir de pistas |
| Versículos | 150 | 150 | Localizar un pasaje o completar su idea |
| Doctrina bíblica | 150 | 150 | Interpretar una enseñanza dentro del pasaje |

El catálogo base de Sala reúne **1.200 preguntas**. Son 300 por categoría y 600 por testamento. El límite de una partida sigue siendo de 100 rondas.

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

El bloqueo de la fila de partida protege el avance y el abono. La respuesta identifica la partida y el índice de ronda. La operación de economía incluye ambos datos y comparte transacción con el marcador y la Sabiduría.

La primera visita administrativa crea de forma idempotente `room_studio` y su registro de configuración. El usuario de MySQL necesita permiso de creación para esa instalación. Sin configuración el juego usa los valores base. Las ediciones se guardan por identificador sobre los JSON originales, con una revisión que evita sobrescribir cambios de otra sesión. Incluye la tabla en los respaldos. Mantén estables los números de tema de los archivos. Una pregunta nueva o reclasificada a otra categoría o testamento recibe un tema independiente. La validación reserva al menos 100 temas completos por testamento y comprueba el tamaño máximo de las partidas.

Ejecutar `php tests/room_studio.php` para verificar reglas, cupos y ediciones, y `php tests/room_questions.php` para verificar el catálogo, la distribución y el tamaño de los lotes. Para comprobar el flujo completo en una base aislada, abrir dos sesiones, fallar con una, cerrar el aviso con la otra y acertar. Verificar un solo movimiento de puntos por ronda en `growth_log`. Repetir con aciertos simultáneos, tiempo agotado, vidas y revancha. Antes de publicar, revisar los textos y desplegar juntos el banco, la vista, el cliente y las API.
