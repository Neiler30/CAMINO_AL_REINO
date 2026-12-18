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

En la primera entrega de un histórico, usa `allow_trailing_empty_levels: true` y conserva los 30 niveles. Solo pueden quedar listas vacías al final. Al completar el libro retira esa opción. Los desafíos se identifican con `is_wisdom_challenge: true` y en Josué tienen `difficulty: "advanced"`. Las preguntas normales usan la dificultad predeterminada y una `pista` para el Pergamino. No se añaden pistas a los desafíos.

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

## Incorporar el siguiente libro

1. Consulta Sabiduría y abre el libro para ver los niveles locales previstos.
2. Prepara el JSON con el nombre admitido por el catálogo y el esquema del repositorio. Usa identificadores únicos, cuatro opciones distintas, respuesta textual y justificación.
3. Si ya hay filas en MySQL, contrasta ambas versiones y usa el importador de Preguntas para sincronizarlas cuando corresponda. El centro de producción es de solo lectura respecto al contenido.
4. Abre el resumen o usa **Actualizar estadísticas**. Para archivos sustituidos conservando tamaño y fecha, o una modificación SQL externa sin marca de tiempo, usa **Reescanear**.
5. En **Validación**, selecciona campaña, Testamento, colección, libro o nivel y pulsa **Validar**. Revisa los resultados y abre las fichas para contrastar las fuentes. Verifica el estado de publicación y el historial.
6. Desde la raíz, ejecuta `php tests/content_progress.php` con MySQL disponible y `php tests/wisdom.php`. Las pruebas contrastan los niveles publicados desde Génesis hasta Josué con el cargador real y verifican la distribución de los desafíos sin modificar las preguntas.

### Indicador de campaña

La cabecera muestra el porcentaje de preguntas válidas sobre la capacidad de la campaña con dos decimales. Se comparte entre Resumen, Contenido y la respuesta al actualizar las estadísticas. Para verificar una publicación, comprobar el porcentaje y la barra en las tres vistas con los filtros habituales del navegador activos.
