# Progreso de contenido bíblico

En el panel, abre **Contenido → Progreso de contenido bíblico** o pulsa **Explorar el contenido** en Resumen. El módulo mide la producción de la campaña. Todas las consultas requieren un administrador vigente. El informe de preguntas contiene respuestas y debe mantenerse dentro del equipo editorial.

## Flujo y fuentes

- `php/includes/questions_repository.php` fija el orden, los nombres de archivo admitidos, los Testamentos y el vínculo entre niveles locales y globales. `journey_catalog()` aporta los nombres visibles del Camino.
- `php/includes/content_audit.php` lee por libro los JSON de `php/api/questions/{antiguo,nuevo}` y las filas de `questions` asociadas por `books.slug`, `book_id` y nivel. Compara enunciado, opciones sin importar el orden, solución y justificación. Empareja una a una las filas que tienen el mismo enunciado normalizado en el mismo nivel.
- En juego, `php/api/get_level_questions.php` usa primero MySQL. Si no devuelve preguntas utilizables, usa el primer JSON decodificable de los alias del libro. Un lote SQL parcial no se rellena con JSON. El informe reproduce los filtros y el límite de diez sin abrir partidas ni modificar sesiones de juego. Con más de diez filas SQL y selección aleatoria indica la capacidad utilizable del lote y señala el exceso. La muestra exacta puede variar. Desde el nivel local 3 de Génesis se respeta el orden por ID.
- `wisdom_publication()` decide qué marcas son efectivamente publicables. Un desafío creado puede estar pendiente de publicación aunque la pregunta sea jugable como normal.
- `admin/content-report.php` valida permisos y origen en servidor, exige token de sesión para POST y no permite escoger rutas de archivo. GET devuelve el informe o las preguntas de un nivel. Las respuestas son privadas y no se guardan en caché del navegador. Los informes CSV resumen los libros y los JSON incluyen niveles, incidencias, distribución e historial sin los textos completos.
- `admin/includes/content-card.php` presenta el resumen. `admin/content-progress.php`, `admin/js/content-progress.js` y `admin/css/content-progress.css` contienen las vistas, filtros, gráficos, exportaciones y diálogo de detalle. Estudio de diseño → Contenido bíblico documenta sus componentes.

## Cálculo y lectura

El nivel global es (orden del libro − 1) × 30 + nivel local. Hay 39 libros del Antiguo Testamento y 27 del Nuevo. Cada libro tiene 30 niveles de 10 preguntas. La capacidad es de 1.980 niveles, 19.800 preguntas y 5.940 estrellas posibles.

- **Creadas** cuenta los enunciados distintos, incluso registros con incidencias. El índice normaliza mayúsculas, signos y espacios. Las coincidencias entre libros se señalan para revisión.
- **Válidas** cuenta los espacios técnicamente correctos hasta diez por nivel. El porcentaje divide las válidas entre la capacidad del grupo, multiplica por 100 y redondea a dos decimales. Pendientes equivale a capacidad menos válidas. Normales equivale a válidas menos especiales. Las estrellas se calculan a tres por nivel.
- **Jugables** mide las preguntas que puede servir el cargador, independientemente del desbloqueo de cada jugador. Un libro se presenta sin publicar, parcial o publicado según sus plazas jugables.
- Un nivel completo tiene diez válidas y ningún error crítico. Un libro con los treinta completos y sin errores cubre la producción estructural, aunque pueda requerir revisión de publicación o planificación. **Sin comenzar** indica ausencia de registros, **En producción** cobertura parcial, **Pendiente de validación** cobertura con discrepancias de fuentes, publicación o desafíos, **Con errores** un fallo crítico y **Completado** cobertura sin esos problemas. El resumen prioriza el primer libro en producción, después errores, el próximo vacío y revisiones.
- **Errores** incluye JSON ilegible, niveles inexistentes en un archivo, exceso, duplicación de ID o enunciado, asignación incorrecta, campos esenciales incompletos, opciones inválidas, solución fuera de las cuatro opciones o tipos incompatibles. **Advertencias** incluye archivos por crear, niveles parcialmente escritos, discrepancias de fuentes, posibles repeticiones por vocabulario, citas mal formadas y desviaciones del plan. **Sugerencias** recoge plazas por escribir y citas no reconocidas. La validación por ámbito usa el índice global para detectar duplicaciones entre libros y limita el informe y el asiento de validación a la selección.
- `referencia` identifica la pregunta. Las citas explícitas se buscan en `referencia_biblica`, `bible_reference` o `biblical_reference`. Una mención de capítulo y versículo en texto se muestra como indicio. Esto no comprueba el pasaje ni su interpretación. El equipo editorial revisa la fidelidad bíblica, teológica y exegética. Disciplina y dificultad se agrupan por metadatos existentes, con «Sin clasificar» si faltan. El valor heredado «Fácil» de MySQL no basta para atribuir una clasificación.

## Plan del catálogo

`php/includes/content_plan.php` es la única configuración editorial. Las colecciones siguen el orden canónico. Pentateuco 1–5, Históricos 6–17, Poéticos y sapienciales 18–22, Profetas mayores 23–27, Profetas menores 28–39, Evangelios 40–43, Hechos 44, Epístolas paulinas 45–57, Hebreos y epístolas generales 58–65 y Apocalipsis 66.

| Libros | Niveles locales con desafío | Preguntas por nivel especial |
|---|---|---|
| 1–5 | 10, 20, 30 | 1 |
| 6–17 | 6, 12, 18, 24, 30 | 1 |
| 18–22 | 5, 10, 15, 20, 25, 30 | 2 |
| 23–39 | 4, 8, 12, 16, 20, 24, 27, 30 | 2 |
| 40–44 | 3, 6, 9, 12, 15, 18, 21, 24, 27, 30 | 2 |
| 45–57 | 3, 5, 8, 10, 13, 15, 18, 20, 23, 25, 28, 30 | 2 |
| 58–65 | Pares del 2 al 30 | 3 |
| 66 | 2, 3, 5, 6, 8, 9, 11, 12, 14, 15, 17, 18, 20, 21, 23, 24, 26, 27, 29, 30 | 3 |

La suma por libro da **587 niveles** frente a los 591 declarados en el resumen editorial. Se muestran ambas cifras, sin asignar cuatro niveles arbitrarios. Se proyectan 1.239 desafíos dentro de las diez preguntas y 18.561 normales. Se suman faltantes por nivel para impedir que un exceso compense una ausencia en otro nivel. El editor y la campaña actuales solo publican un desafío por nivel. El plan desde Job anticipa una ampliación futura.

## Caché e historial

`php/includes/content_progress.php` crea de forma idempotente `content_progress_cache` y `content_progress_history` en la base del proyecto. El resumen lee solo una fila ligera. El detalle se guarda comprimido. Se cotejan tamaño y fecha de los archivos, versiones del analizador y metadatos MySQL. La vigencia máxima es de una hora al consultar de nuevo. Guardar, importar o eliminar desde Preguntas y publicar desde Sabiduría invalidan y recalculan el inventario. Los escaneos usan un bloqueo por base y una transacción para publicar estadísticas e historial juntos. Si falla el análisis, se conserva la última medición y se avisa. Un JSON desaparecido o ilegible que ya tenía preguntas válidas requiere revisión antes de reemplazar las cifras.

La primera observación crea una línea base sin altas históricas. Se registran libros alterados por huella, nuevas claves por libro, nivel e identificador, niveles y libros recién completos, porcentaje y validaciones explícitas. Cambiar el ID puede contar como alta. Las ediciones externas entre escaneos se observan juntas en el siguiente análisis. Los gráficos agrupan los registros por fecha local, semana desde lunes o mes. La fecha de modificación del JSON se etiqueta por separado y nunca se atribuye como creación de una pregunta.

## Producción por tandas

Trabajamos en dos tandas de quince niveles locales por libro (1–15 y 16–30). Cada una contiene 150 preguntas. Para el libro de orden `$order`, consulta `content_plan($order)`. Una clave ausente equivale a cero desafíos. Las preguntas normales de cada nivel son `CONTENT_SLOTS` menos los desafíos de esa clave. El nivel global se obtiene con `($order - 1) * CONTENT_LEVELS + $local`. El panel de Contenido y el validador de Históricos consultan este mismo plan.

En los doce históricos de Josué a Ester, cada libro tiene 25 niveles ordinarios y cinco con nueve preguntas normales y un desafío. La primera tanda aporta 148 normales y dos desafíos. La segunda aporta 147 normales y tres desafíos. El libro completo suma 295 normales y cinco desafíos.

En la primera entrega de un histórico, usa `allow_trailing_empty_levels: true` y conserva los 30 niveles. Solo pueden quedar listas vacías al final. Al completar el libro retira esa opción. Los desafíos se identifican con `is_wisdom_challenge: true` y en Josué y Jueces tienen `difficulty: "advanced"`. Las preguntas normales usan la dificultad predeterminada y una `pista` para el Pergamino. No se añaden pistas a los desafíos.

### Josué · secuencia de lectura

Josué está completo en local. Los niveles 1–15 cubren la entrada y las campañas hasta el recuento del capítulo 12. Los niveles 16–30 recorren el reparto, las ciudades de refugio, la crisis del altar, la renovación del pacto y las tres sepulturas. La segunda tanda añade 147 preguntas con pista y tres desafíos avanzados sin pista. La validación local del 17/12/2026 registró seis libros completos, 180 niveles, 1.800 preguntas jugables y 20 desafíos. La revisión pública se actualiza al desplegar.

| Desafío de la segunda tanda | Lectura principal | Relación que debe explicar el jugador |
|---|---|---|
| 168 · JOS-18-08 | Josué 14:6-14 | La herencia de Caleb y la responsabilidad de Josué según Números 14:22-24 y Deuteronomio 1:35-38 |
| 174 · JOS-24-09 | Josué 21:43-45 | El cumplimiento de la promesa, la ocupación pendiente de 13:1 y la advertencia de 23:15-16 |
| 180 · JOS-30-07 | Josué 24:32 | La esperanza de José en Génesis 50:24-25, el traslado de sus restos en Éxodo 13:19 y la lectura de Hebreos 11:22 |

Para la segunda tanda se consultaron el [panorama de Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/josue-1/lectura-de-jos), el relato del [reparto](https://www.biblegateway.com/passage/?search=Josu%C3%A9%2013-21&version=RVR1960) y el [cierre del libro](https://www.biblegateway.com/passage/?search=Josu%C3%A9%2022-24&version=RVR1960). En las preguntas de interpretación se distingue entre la afirmación directa del pasaje, una inferencia y la lectura de un texto bíblico posterior.

| Local | Campaña | Josué | Eje de lectura |
|---:|---:|---|---|
| 1 | 151 | 1:1-9 | El relevo de Moisés · Valor para vivir la Ley |
| 2 | 152 | 1:10-18 | Un descanso compartido · Las tribus del oriente |
| 3 | 153 | 2:1-14 | Rahab · Una voz inesperada en Jericó |
| 4 | 154 | 2:15-24 | La ventana y el cordón · Una promesa bajo riesgo |
| 5 | 155 | 3:1-17 | El Jordán en crecida · La presencia que abre paso |
| 6 | 156 | 4:1-24 | Piedras para los hijos · La memoria del cruce |
| 7 | 157 | 5:1-15 | Gilgal · Señales del pacto y tierra santa |
| 8 | 158 | 6:1-27 | Jericó · Los límites de la victoria |
| 9 | 159 | 7:1-26 | El valle de Acor · Lo que Acán ocultó |
| 10 | 160 | 8:1-29 | Volver a Hai · Una segunda oportunidad |
| 11 | 161 | 8:30-35 | En el monte Ebal · Una Ley para toda la asamblea |
| 12 | 162 | 9:1-27 | Gabaón · Discernimiento y fidelidad a la palabra |
| 13 | 163 | 10:1-43 | El sur de Canaán · La petición de Gabaón |
| 14 | 164 | 11:1-23 | Hazor y el norte · El alcance del descanso |
| 15 | 165 | 12:1-24 | Dos orillas · De los reyes vencidos a la herencia |
| 16 | 166 | 13:1-14 | La tierra que queda y la herencia de Leví |
| 17 | 167 | 13:15-33 | Rubén, Gad y Manasés al este del Jordán |
| 18 | 168 | 14:1-15 | El reparto en Canaán y la memoria de Caleb |
| 19 | 169 | 15:1-63 | Judá, los manantiales de Acsa y Jerusalén |
| 20 | 170 | 16:1-10 y 17:1-18 | Los hijos de José y la petición de las hijas de Zelofehad |
| 21 | 171 | 18:1-28 | Silo, el reconocimiento de la tierra y Benjamín |
| 22 | 172 | 19:1-51 | Las herencias restantes y la porción de Josué |
| 23 | 173 | 20:1-9 | Ciudades de refugio y juicio comunitario |
| 24 | 174 | 21:1-45 | Las ciudades levíticas y el cumplimiento de las promesas |
| 25 | 175 | 22:1-20 | Despedida de las tribus orientales y crisis del altar |
| 26 | 176 | 22:21-34 | Un altar como testigo y la reconciliación |
| 27 | 177 | 23:1-16 | Último discurso a los dirigentes y fidelidad al pacto |
| 28 | 178 | 24:1-13 | Siquem y el recuento de la iniciativa de Dios |
| 29 | 179 | 24:14-28 | La decisión de servir y los testigos del pacto |
| 30 | 180 | 24:29-33 | Josué, los huesos de José y Eleazar |

Para revisar la estructura, consulta la [guía de Josué](https://bibleproject.com/es/guides/libro-de-josue/). Las notas de [Josué 3:13](https://bible.usccb.org/bible/joshua/3) y [5:9](https://bible.usccb.org/bible/joshua/5) documentan el eco de Éxodo 15:8 y la asociación sonora de Gilgal. La [nota de Josué 12](https://bible.usccb.org/bible/joshua/12) sitúa el catálogo entre las campañas y el reparto. Distinguir una semejanza literaria de una afirmación verificable sobre el origen de un texto.

## Jueces · Primera tanda, niveles 181–195

Jueces 1–8 aporta 150 preguntas en 15 niveles. Las 148 regulares incluyen pista. Los dos desafíos avanzados ocupan un espacio entre las diez preguntas de su nivel y se juegan sin pista. Todas tienen cuatro opciones, una justificación y la referencia del pasaje. El titular revisó y aprobó esta tanda el 23 de diciembre de 2026.

| Local | Campaña | Jueces | Eje de lectura |
|---|---|---|---|
| 1 | 181 | 1:1-15 | Después de Josué · La promesa y los primeros pasos |
| 2 | 182 | 1:16-36 | De Judá a Dan · Una ocupación incompleta |
| 3 | 183 | 2:1-10 | Boquim · Lágrimas y memoria del pacto |
| 4 | 184 | 2:11–3:6 | El ciclo de los jueces · Liberación y recaída |
| 5 | 185 | 3:7-15 | Otoniel · El primer libertador y la vuelta a la opresión |
| 6 | 186 | 3:15-31 | Aod y Samgar · La mano que libera |
| 7 | 187 | 4:1-11 | Débora y Barac · Una palabra antes de la batalla |
| 8 | 188 | 4:12-24 | El Cisón y la tienda de Jael · La caída de Sísara |
| 9 | 189 | 5:1-18 | El canto de Débora · ¿Quién respondió al llamado? |
| 10 | 190 | 5:19-31 | El torrente y la ventana · Dos lecturas de la victoria |
| 11 | 191 | 6:1-24 | Gedeón en Ofra · La pregunta por la presencia de Dios |
| 12 | 192 | 6:25-40 | Jerobaal · El altar, el Espíritu y el vellón |
| 13 | 193 | 7:1-25 | Los trescientos · ¿Quién salvó a Israel? |
| 14 | 194 | 8:1-21 | Más allá del Jordán · El vencedor y sus hermanos |
| 15 | 195 | 8:22-35 | El legado de Gedeón · El gobierno, el efod y la memoria |

### Desafíos de Sabiduría

- **186 · JUE-6-10**. El jugador compara el dominio extranjero de 2:14-18 con la mano que lleva el tributo, la que empuña el arma y las manos de Israel en 3:15, 21 y 28-30. Debe explicar cómo se relacionan la intervención de Dios y la acción humana. Véase el [hebreo de Jueces 3:15](https://biblehub.com/text/judges/3-15.htm).
- **192 · JUE-12-10**. El jugador distingue quién pone a prueba a quién en [Jueces 2:22](https://biblehub.com/text/judges/2-22.htm) y [6:39](https://biblehub.com/text/judges/6-39.htm). El llamado previo de 6:14-16 y la advertencia de Deuteronomio 6:16 orientan la lectura de la petición del vellón.

### Fuentes y revisión

Se cotejaron los pasajes con la [Nueva Reina Valera 1990 para e-Sword](https://bibliotecahispana.net/nrv1990-nueva-reina-valera-1990/). Para el ciclo de los jueces, el lugar de Otoniel y la propuesta de gobierno a Gedeón se consultó la [lectura de Jueces de Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/jueces-1/lectura-de-jue). Para contrastar la redacción se consultó también la RVR1960 en [Jueces 1–3](https://www.biblegateway.com/passage/?search=Jueces%201-3&version=RVR1960), [4–5](https://www.biblegateway.com/passage/?search=Jueces%204-5&version=RVR1960) y [6–8](https://www.biblegateway.com/passage/?search=Jueces%206-8&version=RVR1960).

Las 21 preguntas de hebreo bíblico usan transliteraciones de lectura y explican las palabras por su función en la escena. Ejemplos para el revisor incluyen [la actividad de Débora](https://biblehub.com/text/judges/4-4.htm), [la imagen del Espíritu en el llamado de Gedeón](https://biblehub.com/text/judges/6-34.htm) y [el efod como trampa](https://biblehub.com/text/judges/8-27.htm). Al revisar, distinguir las palabras de los personajes de los mandatos de Dios, las imágenes del canto de la narración en prosa y las inferencias del lector de los detalles explícitos.

La primera tanda cerró con 195 niveles consecutivos, 1.950 preguntas jugables y 22 desafíos activos en local.

## Jueces · Segunda tanda, niveles 196–210

Los capítulos 9–21 añaden **147 preguntas regulares con pista y tres desafíos avanzados sin pista**. Los quince niveles continúan la lectura desde Abimélec hasta las decisiones de Israel tras la guerra con Benjamín. El titular revisó y aprobó la segunda tanda el 23 de diciembre de 2026, independientemente de las pruebas técnicas.

| Local | Campaña | Jueces | Eje de lectura |
|---|---|---|---|
| 16 | 196 | 9:1-21 | Abimélec en Siquem · El rey que ofrece sombra |
| 17 | 197 | 9:22-57 | Dos torres · El juicio sobre Abimélec y sus aliados |
| 18 | 198 | 10:1-18 | Galaad en apuros · ¿A quién pedir auxilio? |
| 19 | 199 | 11:1-28 | El desterrado vuelve · La defensa de Jefté |
| 20 | 200 | 11:29-40 | El voto de Jefté · La victoria que acaba en lamento |
| 21 | 201 | 12:1-15 | Los vados del Jordán · Cuando el acento divide |
| 22 | 202 | 13:1-25 | Antes de nacer · La promesa a la familia de Manoa |
| 23 | 203 | 14:1-20 | La boda de Timna · Lo que los invitados ignoran |
| 24 | 204 | 15:1-20 | Lehi · El vencedor que necesita agua |
| 25 | 205 | 16:1-22 | De Gaza al valle de Sorec · El secreto de la fuerza |
| 26 | 206 | 16:23-31 | La casa de Dagón · El último clamor de Sansón |
| 27 | 207 | 17:1–18:31 | De la casa de Micaía a Dan · Un santuario en movimiento |
| 28 | 208 | 19:1-30 | Una noche en Gabaa · El deber de acoger y proteger |
| 29 | 209 | 20:1-48 | Israel contra Benjamín · La unidad puesta a prueba |
| 30 | 210 | 21:1-25 | Una tribu al borde de desaparecer · Lo recto a sus ojos |

### Desafíos de Sabiduría

- **198 · JUE-18-10**. Comparar 2:18 y 3:9 con [10:16](https://biblehub.com/text/judges/10-16.htm) y 10:18. Separar el cambio de actitud ante la aflicción de Israel de la oferta de mando que hacen los dirigentes de Galaad.
- **204 · JUE-24-10**. Relacionar el alcance del verbo «comenzar» en [13:5](https://biblehub.com/text/judges/13-5.htm) con 14:4, 15:11 y 15:18-20. Distinguir la victoria en Lehi, la necesidad de auxilio del juez y la persistencia del dominio filisteo.
- **210 · JUE-30-10**. Comparar [Deuteronomio 12:8](https://biblehub.com/text/deuteronomy/12-8.htm) y 17:18-20 con [Jueces 17:6](https://biblehub.com/text/judges/17-6.htm) y [21:25](https://biblehub.com/text/judges/21-25.htm). Aplicar el estribillo al culto privado y a la resolución de los juramentos en Silo. Evaluar también qué límites tendría un rey bajo la Ley.

### Criterios de lectura y comprobaciones

Se utilizó la misma [Nueva Reina Valera 1990 para e-Sword](https://bibliotecahispana.net/nrv1990-nueva-reina-valera-1990/), junto con la [lectura de Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/jueces-1/lectura-de-jue) y la [guía literaria de BibleProject](https://bibleproject.com/es/guides/libro-de-jueces/). Las 16 nuevas preguntas de hebreo bíblico abordan, entre otros ejemplos, el sonido de las palabras en [10:4](https://biblehub.com/text/judges/10-4.htm), la prueba de pronunciación de [12:6](https://biblehub.com/text/judges/12-6.htm) y la imagen de una brecha en [21:15](https://biblehub.com/text/judges/21-15.htm).

Al revisar el [voto de Jefté](https://bible.usccb.org/bible/judges/11), comprobar la secuencia de 11:29-32, distinguir la promesa del personaje de un mandato divino y respetar lo que el texto deja sin describir. En 19–21, cotejar el testimonio del levita con la narración anterior y distinguir las decisiones de la asamblea de las respuestas de Dios.

Los 30 niveles de Jueces contienen 300 preguntas, con 295 regulares y cinco desafíos. Se retiró la marca de entrega parcial. Se comprobaron los pasajes principales frente a la numeración del módulo bíblico y se verificó que las pistas no contienen la respuesta completa. Las pruebas de Sabiduría y del cargador local confirmaron **210 niveles, 2.100 preguntas jugables y 25 desafíos** al cierre de Jueces. El siguiente libro es **Rut, nivel 211**.

## Rut · Primera tanda local, niveles 211–225

El 24 de diciembre de 2026 se incorporaron **150 preguntas de Rut 1–2**. Las 148 regulares incluyen pista y los dos Desafíos de Sabiduría ocupan la décima plaza de sus respectivos niveles, sin pista. Cada pregunta tiene cuatro opciones, una explicación y una referencia bíblica. El titular revisó y aprobó esta tanda el 27 de diciembre de 2026.

| Campaña | Pasaje principal | Tema |
|---|---|---|
| 211 | 1:1–2 | La familia que sale de Belén durante el hambre |
| 212 | 1:3–6 | Tres pérdidas y la noticia del pan |
| 213 | 1:7–10 | Las dos bendiciones de Noemí |
| 214 | 1:11–13 | La espera hipotética y los límites del levirato |
| 215 | 1:14–16 | La despedida de Orfa y la decisión de Rut |
| 216 | 1:16–18 | El alcance del juramento de Rut |
| 217 | 1:19–21 | El nombre Mara y el lenguaje del duelo |
| 218 | 1:22–2:1 | La cebada y la presentación de Booz |
| 219 | 2:2–3 | El espigueo y la parcela inesperada |
| 220 | 2:4–7 | El testimonio del encargado |
| 221 | 2:8–10 | La seguridad de la espigadora extranjera |
| 222 | 2:11–13 | La bendición y el refugio bajo las alas de Dios |
| 223 | 2:14–16 | La mesa compartida y las órdenes sobre las gavillas |
| 224 | 2:17–19 | El grano y la comida que llegan a casa |
| 225 | 2:20–23 | El pariente redentor y el final de la siega |

### Desafíos y notas para la revisión

- **216 · RUT-6-10.** Comparar Deuteronomio 10:20 con [Rut 1:14](https://biblehub.com/text/ruth/1-14.htm), [1:16](https://biblehub.com/text/ruth/1-16.htm) y [1:17](https://biblehub.com/text/ruth/1-17.htm). Seguir las dos direcciones de «volver», identificar a quién se adhiere Rut y distinguir a la destinataria de la promesa de aquel a quien invoca.
- **222 · RUT-12-10.** En [Rut 2:12](https://biblehub.com/text/ruth/2-12.htm), relacionar la raíz compartida por el verbo de recompensa y el adjetivo de plenitud con el orden de la escena. Comparar el agua ofrecida antes de la oración con Salmo 36:7–8 y la responsabilidad de Israel hacia el extranjero en Deuteronomio 10:18–19.

Se cotejaron los capítulos 1 y 2 y las referencias cruzadas con el módulo local de [Nueva Reina Valera 1990 para e-Sword](https://bibliotecahispana.net/nrv1990-nueva-reina-valera-1990/). Se consultaron el [estudio de Rut de Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/rut-1/estudio-rt), las [notas de Rut 2](https://bible.usccb.org/bible/ruth/2) y el [comentario sobre el trabajo en Rut](https://www.teologiadeltrabajo.org/antiguo-testamento/rut). Las transliteraciones son orientativas. En las 22 preguntas de hebreo el contexto ayuda a interpretar el término.

Al revisar, distinguir la voz del narrador del lamento de Noemí. Evitar atribuir motivos ocultos a Orfa, fijar la duración exacta de la pausa de 2:7 o exigir una única interpretación del antecedente de la bondad en [2:20](https://tips.translation.bible/story/sil-translators-notes-on-ruth-220/). En 2:16, comparar el grano dejado a propósito con la gavilla olvidada de Deuteronomio 24:19.

La primera tanda llevó el recorrido local a **225 niveles, 2.250 preguntas jugables y 27 desafíos**.

## Rut · Segunda tanda local, niveles 226–240

El 25 de diciembre de 2026 se completó [Rut](../php/api/questions/antiguo/rut.json) con **147 preguntas con pista y tres Desafíos de Sabiduría sin pista**. De las 150 preguntas nuevas, 24 trabajan el hebreo en contexto. Cada nivel sigue una escena y vuelve a pasajes anteriores cuando la interpretación requiere comparar voces o motivos.

| Nivel | Pasaje central | Tema |
|---|---|---|
| 226 | 3:1–2 | Después de la cosecha · Un hogar para Rut |
| 227 | 3:3–7 | La noche en la era · Consejo y acción |
| 228 | 3:8–9 | A medianoche · El ala y el manto |
| 229 | 3:10–11 | Una bondad mayor · La reputación de Rut |
| 230 | 3:12–13 | Otro pariente · Una promesa con condiciones |
| 231 | 3:14–17 | Antes de amanecer · El peso de la cebada |
| 232 | 3:16–4:1 | Esperar y actuar · De la casa a la puerta |
| 233 | 4:1–4 | A la vista de todos · La oferta de rescate |
| 234 | 4:5–6 | La heredad en juego · Un cambio de respuesta |
| 235 | 4:7–8 | La sandalia · Un acuerdo visible |
| 236 | 4:9–10 | Testigos sois · Una casa y un nombre |
| 237 | 4:11–12 | La bendición de Belén · Raquel, Lea y Tamar |
| 238 | 4:13–15 | Un hijo para Rut · La bendición de las mujeres |
| 239 | 4:16–17 | En el regazo de Noemí · La voz de las vecinas |
| 240 | 4:18–22 | De Fares a David · La memoria de Israel |

### Claves para revisar los desafíos

- **228 · RUT-18-10.** Comparar las alas de Dios en [Rut 2:12](https://biblehub.com/text/ruth/2-12.htm) con el borde del manto de Booz en [3:9](https://biblehub.com/text/ruth/3-9.htm). Leer el gesto de Ezequiel 16:8 a la luz de la prioridad del otro pariente en Rut 3:12–13. La petición tiene sentido conyugal y su cumplimiento sigue pendiente.
- **234 · RUT-24-10.** Explicar por qué el pariente dispuesto a rescatar la parcela cambia de decisión. Distinguir la proximidad familiar de Levítico 25:25 de las condiciones del levirato en Deuteronomio 25:5–6. [Rut 4](https://bible.usccb.org/bible/ruth/4) reúne la heredad y el nombre del difunto sin identificar al pariente como hermano de Malón. Comparar también quién se quita la sandalia en 4:7–8 y en Deuteronomio 25:9.
- **240 · RUT-30-10.** Relacionar tres afirmaciones que cumplen funciones distintas. Booz preserva el nombre de Malón sobre la heredad, las vecinas celebran el futuro de Noemí y la genealogía sigue la línea de Booz a través de Obed hasta David. Contrastar 4:9–10, 13–17 y 21–22 con Deuteronomio 25:6.

Se cotejaron los capítulos 3 y 4 y los pasajes relacionados con el módulo local de [Nueva Reina Valera 1990 para e-Sword](https://bibliotecahispana.net/nrv1990-nueva-reina-valera-1990/). Para la revisión, consultar las [notas de Rut 3](https://bible.usccb.org/bible/ruth/3) y la [nota de traducción sobre la cebada](https://classic.net.bible.org/verse.php?book=Rut&chapter=3&theme=wiki&verse=15). En 3:15 el texto no precisa la unidad de las seis medidas. La relación de [Obed](https://classic.net.bible.org/dictionary.php?word=Obed) con el servicio es una posible resonancia del nombre. Distinguir la lectura cristiana posterior propuesta en [Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/rut-1/aplicacion-rut) de las necesidades familiares que el relato describe en Belén.

Se retiró la marca de libro parcial. Las pruebas de Sabiduría y del cargador local verificaron los 30 niveles de Rut, 295 preguntas regulares y cinco desafíos. La campaña local alcanza **8 libros, 240 niveles, 2.400 preguntas jugables y 30 desafíos**. El siguiente libro es **1 Samuel, nivel 241**. El titular confirmó la revisión y aprobación de ambas tandas de Rut el 27 de diciembre de 2026.

## 1 Samuel · Primera tanda local, niveles 241–255

El 27 de diciembre de 2026 se incorporaron al [banco de 1 Samuel](../php/api/questions/antiguo/1_samuel.json) **150 preguntas**. Cada nivel sigue un capítulo y recupera escenas previas cuando hace falta para interpretar el pasaje. Las 148 regulares incluyen pistas. Los dos Desafíos de Sabiduría ocupan la décima plaza de sus niveles, con dificultad avanzada y sin pista.

| Nivel | Capítulo | Tema |
|---|---|---|
| 241 | 1 | Ana en Silo · Pedir y entregar |
| 242 | 2 | El cántico de Ana · Poder y honra |
| 243 | 3 | Una voz en la noche · La palabra confiada |
| 244 | 4 | El arca capturada · La gloria en disputa |
| 245 | 5 | Dagón en tierra · La mano del Señor |
| 246 | 6 | El regreso del arca · Peso, gloria y santidad |
| 247 | 7 | Mizpa · El sentido de Eben Ezer |
| 248 | 8 | Como las naciones · El precio de un rey |
| 249 | 9 | En busca de las asnas · Una cita inesperada |
| 250 | 10 | El ungido entre el equipaje · Señales y elección |
| 251 | 11 | Jabes de Galaad · Una victoria sin represalias |
| 252 | 12 | El alegato de Samuel · El rey y el pacto |
| 253 | 13 | Gilgal · Una espera bajo presión |
| 254 | 14 | Jonatán y la miel · Dos maneras de dirigir |
| 255 | 15 | El manto rasgado · La palabra rechazada |

### Claves para la revisión editorial

- **246 · 1SAM-6-10.** Seguir la familia hebrea *k-b-d* en la [honra](https://biblehub.com/text/1_samuel/2-30.htm), el [peso de Elí](https://biblehub.com/text/1_samuel/4-18.htm), la [gloria perdida](https://biblehub.com/text/1_samuel/4-21.htm), la [mano que pesa](https://biblehub.com/text/1_samuel/5-6.htm) y el consejo de [dar gloria](https://biblehub.com/text/1_samuel/6-5.htm) y [evitar la dureza de corazón](https://biblehub.com/text/1_samuel/6-6.htm). Distinguir el lamento de la madre de Icabod de lo que el relato muestra luego en territorio filisteo. La resonancia entre el peso de Elí y el beneficio de las ofrendas es una lectura literaria.
- **252 · 1SAM-12-10.** Comparar Deuteronomio 17:14–20 con la [petición del rey](https://bible.usccb.org/bible/1samuel/8), la [renovación del reino](https://biblehub.com/text/1_samuel/11-14.htm) y el [fundamento de la promesa](https://biblehub.com/text/1_samuel/12-22.htm). Distinguir el motivo que Samuel cuestiona, la responsabilidad del gobernante ante Dios y el alcance de la advertencia de 12:25. La promesa al pueblo no garantiza la continuidad de una dinastía.
- **255 · Cierre de la tanda.** Comparar el pesar de Dios en [15:11](https://biblehub.com/text/1_samuel/15-11.htm) y [15:35](https://biblehub.com/text/1_samuel/15-35.htm) con la firmeza del veredicto en [15:29](https://biblehub.com/text/1_samuel/15-29.htm). En cada caso, precisar quién habla y a qué decisión se refiere.

Se consultó el módulo local de [Nueva Reina Valera 1990 para e-Sword](https://bibliotecahispana.net/nrv1990-nueva-reina-valera-1990/) y se comprobó la numeración de las 150 referencias principales. El [estudio inductivo de Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/1-samuel/estudio-1s) orientó el seguimiento del arca y de la realeza. Las 18 preguntas de hebreo incluyen contexto para razonar el sentido de las palabras. Las transliteraciones son orientativas.

Las pruebas locales verificaron **255 niveles, 2.550 preguntas jugables y 32 desafíos**. El titular aprobó esta primera mitad de 1 Samuel el 27 de diciembre de 2026, junto con las dos tandas de Rut para R007. Se conserva `allow_trailing_empty_levels` mientras los niveles 16–30 estén vacíos. La siguiente tanda comienza en **1 Samuel 16, nivel 256**, con desafíos previstos en 258, 264 y 270.

## 1 Samuel · Segunda tanda, niveles 256–270

El titular confirmó la revisión editorial de la segunda tanda el 27 de diciembre de 2026. Se completan los capítulos 16–31 con 147 preguntas con pista y tres desafíos avanzados sin pista. El libro conserva las 150 preguntas anteriores y deja de admitir niveles vacíos al final. Campaña R008 con nueve libros completos, 270 niveles, 2.700 preguntas, 35 desafíos y 13,64 % de cobertura. El nivel 271 corresponde a 2 Samuel.

| Nivel | Lectura principal | Eje |
| --- | --- | --- |
| 256 | 16 | La mirada de Dios y la unción en Belén |
| 257 | 17 | El duelo de Ela y las dos audiencias de David |
| 258 | 18 | Amistad, celos y rivalidad en la corte |
| 259 | 19 | Intercesión de Jonatán y rescate de Mical |
| 260 | 20 | El pacto y el futuro de las dos familias |
| 261 | 21 | Pan consagrado y espada en Nob, huida a Gat |
| 262 | 22 | Protección en Adulam, acusación y matanza en Nob |
| 263 | 23 | Consultas de Keila y persecución en Zif |
| 264 | 24 | El límite de la venganza en En-gadi |
| 265 | 25 | La intervención de Abigail |
| 266 | 26 | La lanza y el respeto a la vida |
| 267 | 27–28:2 | Refugio y obligaciones ante Aquis |
| 268 | 28:3–25 | La última consulta de Saúl |
| 269 | 29–30:10 | De Afec a la crisis de Siclag |
| 270 | 30:11–31:13 | El reparto, Gilboa y la memoria de Jabes |

### Lectura de los desafíos

- **258**. Contrastar la investidura de 16:13–14 y el éxito de David con los mensajeros que profetizan en 19:20–24. El desafío anticipa el episodio que estudiará el nivel siguiente.
- **264**. Comparar 15:27–29, 24:4–12 y 26:8–11. El desgarrón interpretado por Samuel y el fragmento que muestra David cumplen funciones distintas. En la última escena, Abisai propone actuar por David.
- **270**. Volver al cántico de Ana y a la sentencia de Samuel. Relacionar el reparto del botín con la atribución de la victoria al Señor. Leer el último gesto de Jabes a la luz del rescate del capítulo 11.

Se comprobó la existencia de los versículos citados en las 150 referencias principales del módulo local de Nueva Reina Valera 1990 de e-Sword. Se contrastaron, entre otros, los términos hebreos de [16:7](https://biblehub.com/text/1_samuel/16-7.htm), [18:1](https://biblehub.com/text/1_samuel/18-1.htm), [25:29](https://biblehub.com/text/1_samuel/25-29.htm), [26:23](https://biblehub.com/text/1_samuel/26-23.htm) y [29:4](https://biblehub.com/text/1_samuel/29-4.htm). Para el marco narrativo se consultaron las notas de [Adulam y Nob](https://bible.usccb.org/bible/1samuel/22), [Endor](https://bible.usccb.org/bible/1samuel/28) y [Siclag](https://bible.usccb.org/bible/1samuel/30). La numeración del juego sigue la referencia castellana.

## 2 Samuel · Primera tanda, niveles 271–285

El titular confirmó la revisión editorial independiente y aprobó la primera tanda el 28 de diciembre de 2026. Los niveles 271–285 de `php/api/questions/antiguo/2_samuel.json` contienen 148 preguntas con pista y dos desafíos avanzados sin pista. Se retiró la marca temporal `allow_trailing_empty_levels` al completar la segunda tanda.

| Nivel | Lectura principal | Eje |
| --- | --- | --- |
| 271 | 1 | Gilboa. Una noticia y un lamento |
| 272 | 2 | Hebrón y Gabaón. Un pueblo dividido |
| 273 | 3:1–21 | Dos casas. La negociación de Abner |
| 274 | 3:22–4:12 | Sangre en Hebrón. Los límites del rey |
| 275 | 5 | Jerusalén. Pastor de todo Israel |
| 276 | 6 | El arca. Gozo, temor y santidad |
| 277 | 7:1–17 | El mensaje de Natán. ¿Quién edifica la casa? |
| 278 | 7:18–29 | La oración de David. Del asombro a la confianza |
| 279 | 8 | Las campañas. Victoria y justicia |
| 280 | 9 | A la mesa del rey. La promesa a Jonatán |
| 281 | 10 | Amón. Una condolencia malinterpretada |
| 282 | 11:1–13 | Jerusalén y el frente. La lealtad de Urías |
| 283 | 11:14–27 | La carta de David. Una muerte encubierta |
| 284 | 12:1–15 | Natán y la cordera. El juez queda al descubierto |
| 285 | 12:16–31 | Después de la sentencia. Súplica y esperanza |

### Criterios de revisión

El [estudio inductivo de 2 Samuel de Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/2-samuel/estudio-2s) orienta la lectura junto con 1 Samuel. Seguir el pacto con Jonatán hasta la mesa de Mefi-boset y contrastar el mensaje de Natán con la oración que le sigue. En el episodio de Betsabé, distinguir las órdenes del rey de las intenciones que el relato no atribuye a la mujer. Evitar convertir el juicio sobre la casa real en regla general sobre la enfermedad y el duelo.

- **276, pregunta 10**. Comparar la raíz de abrir brecha en [5:20](https://biblehub.com/text/2_samuel/5-20.htm) y [6:8](https://biblehub.com/text/2_samuel/6-8.htm). Verificar el agente de cada acción, el momento de la bendición de Obed-edom y el argumento de David ante Mical.
- **282, pregunta 10**. Relacionar el oficio de pastor de 5:2, el contraste entre cedro y cortinas de 7:2, la ayuda recíproca de 10:11–12 y la negativa de Urías en 11:11. Distinguir el eco narrativo de una norma general o del supuesto conocimiento de Urías.

Las 18 preguntas de hebreo usan transliteraciones orientativas y claves contextuales. Entre los contrastes léxicos figuran la casa en [7:11](https://biblehub.com/text/2_samuel/7-11.htm) y [7:13](https://biblehub.com/text/2_samuel/7-13.htm), el juicio en [11:25](https://biblehub.com/text/2_samuel/11-25.htm) y [11:27](https://biblehub.com/text/2_samuel/11-27.htm), y la compasión en [12:4](https://biblehub.com/text/2_samuel/12-4.htm) y [12:6](https://biblehub.com/text/2_samuel/12-6.htm).

Se comprobó que el módulo local de Nueva Reina Valera 1990 para e-Sword contiene los versículos de las 150 referencias principales y las 11 referencias cruzadas de los enunciados. El cargador local confirmó 285 niveles completos, 2.850 preguntas jugables y 37 desafíos activos. Las pruebas técnicas no sustituyen la aprobación editorial.

## 2 Samuel · Segunda tanda, niveles 286–300

El 28 de diciembre de 2026 el titular confirmó también la revisión y aprobación de la segunda tanda, que reúne 147 preguntas con pista y tres desafíos avanzados sin pista. Ambas tandas se publicaron juntas en R009. El archivo conserva los niveles 271–285 y exige los treinta niveles completos. El nivel 301 corresponde a 1 Reyes.

| Nivel | Lectura principal | Eje |
| --- | --- | --- |
| 286 | 13:1–22 | La voz de Tamar. Una injusticia en la casa real |
| 287 | 13:23–14:24 | De la esquila a Tecoa. Venganza y destierro |
| 288 | 14:25–15:12 | La puerta de la ciudad. La conquista de las lealtades |
| 289 | 15:13–37 | El camino de los Olivos. Un rey que se retira |
| 290 | 16 | Entre regalos y acusaciones. El juicio durante la huida |
| 291 | 17 | La noche decisiva. El consejo y el cruce |
| 292 | 18 | En el bosque de Efraín. Dos maneras de oír una victoria |
| 293 | 19:1–23 | De la puerta al Jordán. El regreso del rey |
| 294 | 19:24–20:2 | Las dos orillas. Fidelidad y pertenencia |
| 295 | 20:3–26 | Abel Bet-maaca. La voz que detuvo un asedio |
| 296 | 21 | Rispa y los gabaonitas. Memoria de un juramento |
| 297 | 22:1–30 | El cántico del rescate. De los lazos al espacio abierto |
| 298 | 22:31–23:7 | La Roca de Israel. El rey y la promesa |
| 299 | 23:8–39 | Los valientes. El precio del agua de Belén |
| 300 | 24 | La era de Arauna. El rey responde por su pueblo |

### Lectura y fuentes

El [estudio inductivo de Indubiblia](https://www.indubiblia.org/antiguo-testamento-1/2-samuel/estudio-2s) orienta el seguimiento de la relación de David con sus hijos y la lectura de los capítulos 22–23 junto con la promesa del capítulo 7. En el capítulo 13 se atiende a la negativa de Tamar y a la responsabilidad de Amnón. En el 18 se distingue lo que cuenta el relato sobre la cabeza de Absalón de la asociación posible con su cabello. En el 21 se diferencian la respuesta divina, la demanda de los gabaonitas y la decisión del rey.

Se comprobó la existencia de los versículos de las 150 referencias principales y de cinco citas de otros libros en el módulo local de Nueva Reina Valera 1990 para e-Sword. Las 17 preguntas de hebreo emplean claves contextuales y transliteraciones orientativas. Revisar la [protesta de Tamar](https://biblehub.com/text/2_samuel/13-12.htm), el [corazón de Israel](https://biblehub.com/text/2_samuel/15-6.htm), la lámpara en [21:17](https://biblehub.com/text/2_samuel/21-17.htm) y [22:29](https://biblehub.com/text/2_samuel/22-29.htm), y el eco de [Éxodo 2:10](https://biblehub.com/text/exodus/2-10.htm) en [22:17](https://biblehub.com/text/2_samuel/22-17.htm).

### Desafíos de Sabiduría

- **288**. Comparar quién inicia los casos de Natán, la mujer de Tecoa y Absalón en la puerta. Distinguir la denuncia profética, la analogía que busca el regreso del desterrado y la captación de partidarios.
- **294**. Separar las observaciones del narrador, los testimonios enfrentados de Siba y Mefi-boset y el fallo de David. Contrastar la disposición del nieto de Saúl a ceder sus tierras con el lenguaje político de las tribus.
- **300**. Comparar la fórmula final de [21:14](https://biblehub.com/text/2_samuel/21-14.htm) y [24:25](https://biblehub.com/text/2_samuel/24-25.htm). Revisar la secuencia de la sepultura, la orden de detener al ángel y el altar a la luz del pacto de 7:14–16, 22:51 y 23:3–5.

El cargador local confirmó diez libros completos, 300 niveles, 3.000 preguntas jugables y 40 desafíos activos. La cobertura es del 15,15 %. Se verificaron las cinco posiciones de Sabiduría de 2 Samuel y el rechazo de un libro con el último nivel vacío o el cuarto desafío desplazado.

## Incorporar el siguiente libro

1. Consulta Sabiduría y abre el libro para ver los niveles locales previstos.
2. Prepara el JSON con el nombre admitido por el catálogo y el esquema del repositorio. Usa identificadores únicos, cuatro opciones distintas, respuesta textual y justificación.
3. Si ya hay filas en MySQL, contrasta ambas versiones y usa el importador de Preguntas para sincronizarlas cuando corresponda. El centro de producción es de solo lectura respecto al contenido.
4. Abre el resumen o usa **Actualizar estadísticas**. Para archivos sustituidos conservando tamaño y fecha, o una modificación SQL externa sin marca de tiempo, usa **Reescanear**.
5. En **Validación**, selecciona campaña, Testamento, colección, libro o nivel y pulsa **Validar**. Revisa los resultados y abre las fichas para contrastar las fuentes. Verifica el estado de publicación y el historial.
6. Desde la raíz, ejecuta `php tests/content_progress.php` con MySQL disponible y `php tests/wisdom.php`. Las pruebas contrastan los niveles desde Génesis hasta 2 Samuel 24 con el cargador real y verifican la distribución de los desafíos sin modificar las preguntas.

### Indicador de campaña

La cabecera muestra el porcentaje de preguntas válidas sobre la capacidad de la campaña con dos decimales. Se comparte entre Resumen, Contenido y la respuesta al actualizar las estadísticas. Para verificar una publicación, comprobar el porcentaje y la barra en las tres vistas con los filtros habituales del navegador activos.
