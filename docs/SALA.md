# Sala · Partidas bíblicas

Disponible en la [versión 1.4.0](https://caminoalreino.gt.tc/documentacion#publicacion-9) desde el 18 de diciembre de 2026. Banco de Sala [R005](https://caminoalreino.gt.tc/documentacion#publicacion-10) del 19 de diciembre de 2026.

## Centro de Sala

En **Administración → Comunidad → Centro de Sala** (`admin/sala`) hay cuatro pestañas.

- **Probar sala** permite elegir el modo, cuántas personas participan, el cupo, la temática, la categoría, la dificultad, las rondas, el tiempo y los extras. Pulsa **Crear sala de prueba** para ver la espera y comenzar desde allí o **Iniciar partida** para ir directamente al contador. Puedes elegir rivales automáticos o que esperen tu respuesta. El selector permite comparar 320, 390 y 430 px según el espacio disponible.
- **Preguntas** separa las cuatro categorías por testamento. Busca por texto, respuesta o cita, filtra por dificultad y estado, o toca una tarjeta de categoría. Puedes crear, reclasificar, editar, pausar y restaurar preguntas. Cada pregunta debe tener cuatro opciones distintas, una solución, una cita y una justificación. Solo las preguntas añadidas desde el panel se pueden eliminar. **Probar** abre una ronda con la pregunta guardada y rivales que esperan tu respuesta. **Volver al sorteo** recupera la selección aleatoria.
- **Modalidades** permite habilitar modos, ajustar su cupo máximo y elegir la dificultad, las rondas y el tiempo iniciales. Habilita o pausa testamentos y categorías. La mezcla en partidas reales respeta esos filtros. Se validan las reglas al crear, modificar, incorporar jugadores e iniciar. Si se reduce el cupo, el anfitrión deberá adaptar la sala antes de iniciar. Los cambios no reescriben partidas en juego.
- **En vivo** consulta hasta 100 salas recientes con anfitrión, código, modo, estado y ocupación. Pulsa **Actualizar** para volver a consultar. **Simular** copia las reglas y la ocupación al laboratorio privado, con personajes ficticios, un mínimo de dos participantes y el cupo vigente. La partida original sigue intacta. Una sala completa puede estar a la espera de comenzar o de una revancha.

La prueba es privada y utiliza las vistas de espera y combate del juego. Los rivales, el tiempo y los puntos se simulan en el navegador. No se crean cuentas, invitaciones ni partidas y no se abonan premios. Permite ensayar modos y categorías en pausa sin clan, con preguntas publicadas en el sorteo. La prueba individual también admite borradores. Para probar la sincronización entre dispositivos se necesitan varias sesiones del juego.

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
| Historia bíblica | 600 | 600 | Reconocer acontecimientos, lugares y acciones |
| Personajes | 600 | 600 | Identificar a alguien a partir de pistas |
| Versículos | 150 | 150 | Localizar un pasaje o completar su idea |
| Doctrina bíblica | 150 | 150 | Interpretar una enseñanza dentro del pasaje |

El catálogo jugable de Sala reúne **3.000 preguntas**. Son 1.500 de cada testamento. El límite de una partida sigue siendo de 100 rondas.

Los dos archivos [antiguo.json](../data/sala/antiguo.json) y [nuevo.json](../data/sala/nuevo.json) contienen material propio de Sala. Las formulaciones son paráfrasis. La numeración se ha contrastado con la [Reina-Valera de 1909](https://ebible.org/bible/details.php?id=spaRV1909). La ortografía y la numeración de algunos pasajes pueden variar entre ediciones. El banco no afecta al progreso editorial de los 66 libros del Camino.

## Banco oficial de Sala · desarrollo local

**Corte del 19 de diciembre de 2026.** Revisión R005, con 3.000 preguntas. El trabajo local agrega 0 borradores. El avance técnico es **3.000 de 4.800 (62,50 %)**. Faltan 1.800. El progreso cuenta una pregunta válida una sola vez por categoría principal, testamento y dificultad, hasta la meta de cada celda. Las etiquetas y las referencias secundarias no suman. Las cifras de producción incluyen borradores. Publicación y revisión académica son indicadores independientes.

| Categoría | Testamento | Fácil / 150 | Media / 200 | Difícil / 250 | Total / 600 |
| --- | --- | ---: | ---: | ---: | ---: |
| Historia bíblica | Antiguo | 150 | 200 | 250 | 600 |
| Historia bíblica | Nuevo | 150 | 200 | 250 | 600 |
| Personajes | Antiguo | 150 | 200 | 250 | 600 |
| Personajes | Nuevo | 150 | 200 | 250 | 600 |
| Versículos | Antiguo | 47 | 66 | 37 | 150 |
| Versículos | Nuevo | 47 | 66 | 37 | 150 |
| Doctrina bíblica | Antiguo | 36 | 64 | 50 | 150 |
| Doctrina bíblica | Nuevo | 40 | 53 | 57 | 150 |
| **Total** | **1.500 AT y 1.500 NT** | **770 / 1.200** | **1.049 / 1.600** | **1.181 / 2.000** | **3.000 / 4.800** |

Cada categoría debe llegar a 1.200 y cada testamento a 2.400. Hay referencias principales de 66 libros. Elegir pasajes pertinentes sin imponer cuotas por libro.

### Registro de producción

**19 de diciembre de 2026 · R005.** El titular confirmó la revisión y aprobación de las 850 preguntas de SALA-018 a SALA-023. Se cierra Personajes con 1.200 fichas y se preservan las aprobaciones de R004. Se cotejaron referencias con Reina-Valera 1909. El corte a 3.000 acorta SALA-023 a 100 sin cambiar los temas de las tandas anteriores.

**Aprobación del titular, 18 de diciembre de 2026.** Se revisaron y aprobaron para jugar las 950 fichas de SALA-001 a SALA-017. Los estados de borrador de las entradas históricas describen su creación. [El registro de publicación](../data/sala/publicadas.json) identifica cada archivo aprobado por su contenido, normalizando los finales de línea. Se conservan originales, ediciones y pausas del Centro de Sala. Una tanda sin registro o con contenido distinto sigue pendiente hasta una nueva aprobación. Las 1.200 preguntas anteriores conservan su historial de revisión independiente.

- **Base**. Se conservaron los 1.200 originales, con sus identificadores de testamento, tema y categoría. La instalación local tenía revisión 0 y ninguna edición en MySQL. El catálogo deriva libro, etiquetas básicas y disciplina de los datos existentes. La ausencia de constancia de revisión se representa como pendiente incluso en material ya publicado.
- **[SALA-001](../data/sala/tandas/SALA-001.json)**. 50 de Historia bíblica fácil del Antiguo Testamento, temas 151–200, de Génesis a Jonás en 18 libros. Soluciones en posiciones A/B/C/D con distribución 13/13/12/12. Aprobada y publicada en R004. Historia fácil del AT tenía 52 preguntas disponibles y alcanza 102 producidas.
- **[SALA-002](../data/sala/tandas/SALA-002.json)**. 48 fáciles y 2 medias de Historia del AT, temas 201–250. Los 25 libros de esta tanda incluyen por primera vez referencias principales de Abdías, Nahúm y Sofonías. Las dos preguntas medias relacionan el permiso de Ciro con la decisión de Darío y el destierro de Joaquín con su liberación. Se comprobaron 50 referencias principales y 18 complementarias. Las posiciones A/B/C/D suman 12/12/13/13, lo que deja 25 de cada una entre las dos tandas. Sin errores técnicos ni alertas automáticas en esta tanda. Aprobada y publicada en R004. Historia fácil del AT alcanza 150 producidas, con 52 disponibles para jugar antes de R004. Historia media queda en 62 de 200.
- **[SALA-003](../data/sala/tandas/SALA-003.json)**. 50 de Historia bíblica AT · Media. Temas 251–300 en 6 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-004](../data/sala/tandas/SALA-004.json)**. 50 de Historia bíblica AT · Media. Temas 301–350 en 4 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-005](../data/sala/tandas/SALA-005.json)**. 38 de Historia bíblica AT · Media y 12 de Historia bíblica AT · Difícil. Temas 351–400 en 10 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-006](../data/sala/tandas/SALA-006.json)**. 50 de Historia bíblica AT · Difícil. Temas 401–450 en 10 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-007](../data/sala/tandas/SALA-007.json)**. 50 de Historia bíblica AT · Difícil. Temas 451–500 en 9 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-008](../data/sala/tandas/SALA-008.json)**. 50 de Historia bíblica AT · Difícil. Temas 501–550 en 6 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-009](../data/sala/tandas/SALA-009.json)**. 50 de Historia bíblica AT · Difícil. Temas 551–600 en 5 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-010](../data/sala/tandas/SALA-010.json)**. 50 de Historia bíblica NT · Fácil. Temas 601–650 en 14 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-011](../data/sala/tandas/SALA-011.json)**. 42 de Historia bíblica NT · Fácil y 8 de Historia bíblica NT · Media. Temas 651–700 en 15 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-012](../data/sala/tandas/SALA-012.json)**. 50 de Historia bíblica NT · Media. Temas 701–750 en 4 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-013](../data/sala/tandas/SALA-013.json)**. 50 de Historia bíblica NT · Media. Temas 751–800 en 5 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-014](../data/sala/tandas/SALA-014.json)**. 38 de Historia bíblica NT · Media y 12 de Historia bíblica NT · Difícil. Temas 801–850 en 14 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-015](../data/sala/tandas/SALA-015.json)**. 50 de Historia bíblica NT · Difícil. Temas 851–900 en 4 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-016](../data/sala/tandas/SALA-016.json)**. 50 de Historia bíblica NT · Difícil. Temas 901–950 en 5 libros. Validación técnica superada. Aprobada y publicada en R004.
- **[SALA-017](../data/sala/tandas/SALA-017.json)**. 100 de Historia bíblica NT · Difícil y 50 de Personajes AT · Fácil. Temas 951–1100 en 36 libros. Validación técnica superada. Aprobada y publicada en R004. La categoría de Historia bíblica alcanza las 1.200 preguntas previstas entre ambos testamentos. Cantares completa la cobertura de los 66 libros como referencia principal. Las 150 fichas incluyen 163 citas complementarias y ya entran en el sorteo.
- **[SALA-018](../data/sala/tandas/SALA-018.json)**. 44 de Personajes AT · Fácil y 106 de Personajes AT · Media. Temas 1101–1250 en 10 libros. Validación técnica superada. Aprobada en R005.
- **[SALA-019](../data/sala/tandas/SALA-019.json)**. 49 de Personajes AT · Media y 101 de Personajes AT · Difícil. Temas 1251–1400 en 8 libros. Validación técnica superada. Aprobada en R005.
- **[SALA-020](../data/sala/tandas/SALA-020.json)**. 100 de Personajes AT · Difícil y 50 de Personajes NT · Fácil. Temas 1401–1550 en 27 libros. Se completa la cuota técnica de Personajes del Antiguo Testamento con 600 preguntas. Validación técnica superada sin alertas nuevas. Aprobada en R005.
- **[SALA-021](../data/sala/tandas/SALA-021.json)**. 47 de Personajes NT · Fácil y 103 de Personajes NT · Media. Temas 1551–1700 en 19 libros. Validación técnica superada. Aprobada en R005.
- **[SALA-022](../data/sala/tandas/SALA-022.json)**. 48 de Personajes NT · Media y 102 de Personajes NT · Difícil. Temas 1701–1850 en 19 libros. Validación técnica superada. Aprobada en R005.
- **[SALA-023](../data/sala/tandas/SALA-023.json)**. 100 de Personajes NT · Difícil. Temas 1851–1950 en 14 libros. Validación técnica superada. Aprobada en R005.
- **Siguiente tanda SALA-024**. 103 de Versículos AT · Fácil y 47 de Versículos AT · Media. Temas 1951–2100.

### Preparación de nuevas tandas

Desde **SALA-017** el lote editorial habitual es de **150 preguntas**. SALA-001 a SALA-016 conservan sus 50 fichas, temas e identificadores. A los 1.200 originales y las 800 preguntas de las primeras tandas se añaden 18 tandas de 150 y una de 100 (SALA-023). De SALA-024 a SALA-035 quedan 12 tandas de 150 hasta llegar a 4.800. Esta cantidad solo afecta al banco y su revisión. Las rondas de cada partida se siguen configurando por separado.

Si se completa una cuota a mitad de la tanda, seguir con la siguiente combinación en el orden que indique la utilidad. Preparar las líneas en un archivo temporal UTF-8 fuera del repositorio y enviar la tanda completa por entrada estándar. El importador rechaza cargas parciales. Equilibrar la longitud de las opciones para evitar pistas involuntarias. La distribución de las soluciones entre A, B, C y D difiere a lo sumo en una por tanda.

Ejecutar `php tools/sala-batch.php` para consultar la siguiente combinación del catálogo de archivos. Contrastar con la matriz del Centro si existen ediciones de MySQL. Para registrar una tanda, ejecutar `php tools/sala-batch.php SALA-NNN` con una línea UTF-8 por pregunta por entrada estándar en el orden indicado. Usar el número real de la tanda. Cada línea contiene los siguientes campos separados por barras verticales.

```text
referencia,complementaria opcional|etiqueta,otra etiqueta|enunciado|correcta|distractor|distractor|distractor|explicación|disciplina opcional
```

La utilidad asigna los ID, el tema, la dificultad y la categoría según la matriz. Distribuye y baraja las soluciones. Rechaza colisiones, citas inexistentes, coincidencias literales con la campaña y alertas nuevas. Crea el JSON local sin sobrescribir tandas y actualiza este registro. No accede a cuentas, partidas ni MySQL. Comprobar el sentido de cada respuesta leyendo los pasajes y ejecutar las pruebas antes de continuar.

### Auditoría y flujo editorial

1. Abrir **Centro de Sala → Preguntas**. La matriz y la cobertura se calculan con ambos JSON, las tandas y las ediciones de `room_studio`. Pulsar una celda para filtrar. El buscador incluye ID, etiquetas, enunciado, respuestas, explicación y citas. En **Revisar criterio** aparecen posibles coincidencias y enunciados cortos de dificultad alta que podrían exigir solo memoria.
2. En la primera auditoría hubo 0 errores estructurales, 0 duplicados normalizados y 182 alertas de dificultad en la base publicada. Por ejemplo, `antiguo-7-historia`, `antiguo-17-historia` y `nuevo-13-historia` piden recordar alimentos, una prenda o una petición. Conviene reclasificarlas o plantear una relación contextual. La detección de similitud compara palabras significativas con al menos cuatro en común y un coeficiente de Dice de 0,86. Puede omitir paráfrasis y señalar coincidencias legítimas.
3. Añadir tandas de 150 (o el saldo final) con ID permanente, clasificación, libro principal, etiquetas, disciplina, explicación, referencia y complementarias, cuatro opciones y `correcta` de 0 a 3. Conservar `revision: pendiente` y `active: false`. Mantener los temas previos y no sobrescribir archivos. El [índice de versificación](../data/sala/versificacion.json) contiene los límites por capítulo de la [Reina-Valera 1909](https://ebible.org/bible/details.php?id=spaRV1909), en orden canónico, con los 39 libros del AT primero. Comprueba existencia y rango de las citas. El sentido del pasaje requiere lectura.
4. Ejecutar `php tests/room_catalog.php`, `php tests/room_questions.php` y `php tests/room_studio.php`. La prueba de catálogo compara con los JSON de campaña disponibles (1.800 enunciados en este corte), simula el alta en memoria y verifica el aislamiento de los borradores. La campaña permanece independiente. En el panel, **Validar banco** repite los controles técnicos de Sala y **Probar** abre una ronda privada.
5. Un revisor debe comprobar el pasaje en contexto, la exactitud histórica y teológica, la ausencia de ambigüedad, la ortografía, las opciones plausibles y la explicación. Fácil exige reconocer hechos o ideas fundamentales, media exige relacionarlos y difícil requiere análisis textual o histórico. Al editar, marcar la revisión solo tras esa comprobación. Se registran administrador y fecha. Una ficha modificada sin aprobar queda fuera del sorteo.
6. **Publicar tanda** requiere todas las fichas válidas y revisadas según el tamaño previsto para esa tanda, confirmación y permisos de administrador. Guarda la tanda en una sola actualización con control de revisión. El registro se aplica únicamente en la instalación donde se realiza. Respaldar `room_studio` y conservar los archivos. El despliegue a producción y los avisos se gestionan según [Publicaciones](RELEASES.md).

## Rondas y puntos

- Al entrar en combate, los jugadores comparten una cuenta atrás de **5 segundos**. Se inicia cuando llegan todos o después de 3,5 segundos de margen para cargar. Recargar la página no reinicia el reloj.
- La tarjeta indica la categoría, AT (Antiguo Testamento) o NT (Nuevo Testamento) y la dificultad real de la pregunta. La sala respeta la dificultad elegida. El selector muestra cuántas escenas distintas admite la combinación. Si faltan, el anfitrión puede reducir las rondas o ampliar los filtros.
- El anfitrión elige de 5 a 100 segundos por ronda. El servidor inicia el reloj al servir la pregunta. Una vez agotado el tiempo, rechaza respuestas tardías.
- Cada participante tiene un intento por ronda. Un fallo marca la opción y deja responder a los demás durante el tiempo restante. La X de la franja de oportunidad solo oculta el aviso.
- El primer acierto válido cierra la ronda y suma **10 puntos** al marcador y a la cuenta de quien acertó. Si el anfitrión activa velocidad, acertar antes de consumir la mitad del tiempo da **5 adicionales**. Los puntos afectan al rango y a la clasificación. El tope diario de Sabiduría se mantiene separado.
- Al cerrarse la ronda por acierto, tiempo o falta de intentos, el servidor comparte la solución, una explicación y la referencia bíblica durante **10 segundos**. La siguiente ronda empieza automáticamente. Con la ronda abierta la API reserva estos datos para el cierre, salvo las pistas y referencias que formen parte de la pregunta.
- El resultado muestra los puestos, el personaje ganador o el empate y el detalle de lo que recibió cada jugador. El bono de rapidez ya está incluido en los puntos. Cada jugador ve su propio total de sabiduría después de aplicar el tope diario. La animación y el resumen no vuelven a acreditar premios.
- Duelo usa el número de rondas. Con vidas, un fallo consume una vida y el jugador sin vidas queda como espectador. En cooperativo se cuentan los aciertos del equipo para alcanzar la meta. Los puntos se asignan individualmente.
- Si se activan poderes, la pista y el 50/50 se aplican a la ronda. No consumen objetos de campaña.
- Los puntos se registran al acertar, incluso si se sale antes del final. Las partidas anteriores al cambio no se recalculan.

## Mantenimiento

En la base inicial cada tema tiene cuatro perspectivas, una por categoría. La primera opción es la solución. Las tandas permiten escenas independientes con el índice explícito de la solución. El servidor sortea solo la dificultad elegida, prioriza los grupos menos usados y descarta las demás perspectivas de cada escena sorteada. Mixto distribuye las categorías habilitadas y Toda la Biblia combina los testamentos activos. Las posiciones de la solución se barajan en bloques de cuatro. La partida se guarda una sola vez en `game_sessions.questions_json` y todos reciben el mismo orden. Las ediciones posteriores respetan esa copia. Si supera los 65.535 bytes en el formato original, se guarda en formato compacto v2 con campos posicionales e índice de solución. Se leen ambos formatos. En un despliegue futuro instalar los lectores y el catálogo antes de actualizar el inicio de partidas. Conservar los lectores mientras haya partidas v2 pendientes.

El bloqueo de la fila de partida protege el avance y el abono. La respuesta identifica la partida y el índice de ronda. La operación de economía incluye ambos datos y comparte transacción con el marcador y la Sabiduría.

La primera visita administrativa crea de forma idempotente `room_studio` y su registro de configuración. El usuario de MySQL necesita permiso de creación para esa instalación. Sin configuración el juego usa los valores base. Las ediciones se guardan por identificador sobre los JSON originales, con una revisión que evita sobrescribir cambios de otra sesión. Incluye la tabla en los respaldos. Mantén estables los números de tema de los archivos. Una pregunta nueva o reclasificada a otra categoría o testamento recibe un tema independiente. La capacidad cuenta temas distintos dentro de cada testamento y dificultad. Al guardar o publicar se comprueba que las 100 preguntas más largas caben en el límite de 65.535 bytes.

Ejecutar `php tests/room_studio.php` para verificar reglas, cupos y ediciones, y `php tests/room_questions.php` para verificar el catálogo, la distribución y el tamaño de los lotes. Para comprobar el flujo completo en una base aislada, abrir dos sesiones, fallar con una, cerrar el aviso con la otra y acertar. Verificar un solo movimiento de puntos por ronda en `growth_log`. Repetir con aciertos simultáneos, tiempo agotado, vidas y revancha. Antes de publicar, revisar los textos y desplegar juntos el banco, la vista, el cliente y las API.

## 1.5.0 · Corazones del Camino y Puntos de Sala · R005

19/12/2026. La publicación 11 reúne el cambio de economía y la nueva recuperación de vidas. Reutiliza la ilustración de Sala en grupo. El marcador interno se mantiene. La victoria entrega 10 Puntos de Sala, con un máximo inicial diario de 100 y sin abono al ranking global. La revisión editorial y los bancos se conservan. [Informe, administración, migración y pruebas](BALANCE.md).
