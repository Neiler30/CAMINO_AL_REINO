# Historias Vivientes · Game UI Kit

Esta guía cubre la primera entrega de Encuentros, Historias y Ayudas del Camino. Hay seis encuentros publicados, cinco personajes del catálogo y cuatro consumibles. La aventura sigue siendo opcional y la ruta de preguntas se conserva.

## Mapa de pruebas

En Ajustes del juego → Encuentros del Camino, el administrador elige Normal (progreso real), Todos (ensayo de los publicados) o Ninguno (mapa sin encuentros). El modo pertenece a la sesión de esa cuenta. Todos enfoca el primer marcador y permite probar cada guion desde su libro. Los ensayos usan la voz correspondiente al perfil, simulan los premios y mantienen intactos el diario y la bolsa. Los cambios globales de publicación se gestionan en el Estudio Narrativo.

## Recorrido

Al superar el nivel, una luz destaca al personaje junto al libro. Toca al personaje o «Toca para conversar» para oír el saludo sobre el mapa. Desde el segundo fragmento, la ventana aparece con enfoque progresivo y la narración avanza sola hasta la pregunta. Después de responder sigue hasta la despedida. Puedes pausar o adelantar. Se puede pasar de largo, volver, salir en mitad del diálogo o reanudarlo desde Premios → Colección → Historias del Camino. La primera respuesta válida a cada pregunta queda fijada. Volver después de responder recupera la reacción y luego continúa el relato. Al continuar desde la enseñanza se confirma el premio, si corresponde, y después llega la despedida. Cerrar la escena conserva el desplazamiento. El sello verde permite recordar el diálogo con la elección original.

| Libro y nivel local | Global | Encuentro | Lectura | Primera resolución |
| --- | ---: | --- | --- | --- |
| Génesis 6 | 6 | Noé · Un arco para todos | Gn 9,8–17 | Escudo |
| Génesis 17 | 17 | Abraham · Un destino por descubrir | Gn 12,1–3 y Heb 11,8 | 10 Sabiduría |
| Génesis 28 | 28 | José · En lugar de su hermano | Gn 37, 44 y 45 | Enseñanza |
| Éxodo 9 | 39 | Moisés · Un llamado en el desierto | Ex 3–4 | 50/50 |
| Éxodo 23 | 53 | Aarón · Dos versiones de un día | Ex 32,1–6 y 21–24 | 10 Sabiduría |
| Levítico 12 | 72 | Aarón · Cuando Moisés escuchó | Lv 10,1–3 y 16–20 | Enseñanza |

Los diálogos son dramatizaciones educativas. El texto bíblico, lo que un personaje recuerda, el comentario interpretativo y la aplicación deben distinguirse. El segundo encuentro con Aarón explora otro acontecimiento. Las distancias son 11, 11, 11, 14 y 19 niveles. La identidad misteriosa se revela al responder. Ningún diálogo cambia el personaje equipado, su rareza ni la condición de adquisición.

## Producción desde cero

1. En Administración → Estudio Narrativo → Distribución, localiza el pasaje en un nivel disponible. Contrasta la pregunta y el contexto con el JSON del libro. Coloca el encuentro después del contenido estudiado. La regla global es 30 × (orden del libro − 1) + nivel local. La distancia mínima inicial es 8, incluso al cruzar libros. Busca de 10 a 20 niveles de separación.
2. Pulsa Crear encuentro. Usa un identificador estable de 2 a 60 caracteres en minúsculas ASCII, dígitos, guiones o guion bajo. Al guardar, el ID queda fijo. Define un título interno para producción y otro público para el diario. Elige un actor del catálogo oficial, el libro, el nivel y la aparición al llegar o al superar. En las curvas estrechas se prioriza el lado libre para que el nivel siga siendo táctil.
3. Elige entre identidad, historia personal, conocimiento, reflexión, decisión, conversación y desafío narrativo. Selecciona el paisaje temático del encuentro o uno de los ambientes del Salón. Elige animación idle o reposo. Usa conversación para relatos sin preguntas. Los demás tipos requieren interacción.
4. Comienza con saludo. Usa {player_name} para el nombre público. Agrega relatos o preguntas con una opción por línea, entre dos y seis distintas. La primera opción se numera 1 en el editor. Escribe las dos reacciones y explica el razonamiento sin humillar al jugador. En identidad, conserva el misterio hasta la primera reacción. Termina con enseñanza y despedida, en ese orden. Incluye referencias con capítulo. Cada texto admite hasta 600 caracteres, cada opción 300 y cada secuencia 32 pasos. Reordena con las flechas.
5. Configura un único premio. Elige enseñanza, 5, 10 o 15 de Sabiduría o una unidad de una ayuda. Si hay preguntas se requieren todos los aciertos en la primera resolución. Una conversación puede llevar un premio fijo. Un error conserva el aprendizaje. Reproducir un recuerdo nunca entrega otro premio.
6. Guarda un borrador. Los estados son Borrador, En producción, Pendiente de revisión, Listo para publicar, Publicado y Desactivado. Ensayar permite recorrer las dos ramas, el mapa y el cierre en móvil y escritorio con datos simulados. Finaliza la revisión editorial antes de publicar. El servidor valida estructura, referencias, actor, premio, disponibilidad de diez preguntas y separación. El administrador debe comprobar la fidelidad exegética. Las voces son opcionales.
7. Para retirar una historia, guarda el estado Desactivado. Para pausar un sistema usa Ayudas y reglas. Se conservan los datos. Los encuentros iniciados guardan su guion original y premio incluso si se edita la versión pública. Evita cambiar el sentido o la ubicación de un ID ya publicado. Una nueva historia debe tener otro ID.

## Voces y guía V2

Peregrino y Peregrina narran en tercera persona. Consulta el [Voice Kit](VOICE_KIT.md) para los dos juegos de grabaciones, la selección de guía y el flujo de producción. En el [Game UI Kit](GAME_UI_KIT.md) se documentan las escenas y animaciones V2.

## Arte, componentes y accesibilidad

El Estudio de Diseño contiene la sección Historias Vivientes. Las 12 piezas WebP transparentes de `imgs/mobile/stories/*-v1.webp` pesan en conjunto unos 246 KiB. La fuente de ImageGen, prompt, exportador y hoja de revisión quedan en `output/mobile/stories/`. El exportador utiliza Playwright y Chrome para recortar y comprimir el atlas. Mantén transparencia y márgenes al sustituir una pieza y versiona sus rutas.

| Componente | Arte y comportamiento |
| --- | --- |
| `.st-guest`, `.st-talk` | Personaje oficial de cuerpo completo, sombra sobre el suelo, burbuja talk y sello done. Se monta con la región visible y solo se anima un actor. |
| `.st-scene`, `.ec-panel` | Paisaje, protagonista, cinta de identidad, progreso, guía y panel de lectura. Opciones azules, acción de avance dorada y referencia en la enseñanza. |
| `.ec-prize`, `.st-guide` | Presentación del premio con icono, sonido de acierto y variante sin premio con journal. Guía con retrato de medio cuerpo. |
| `.st-portals`, `.st-entry` | Accesos al diario y la bolsa. La entrada cerrada usa secret. La abierta presenta retrato, título, fecha, enseñanza, referencia y recuerdo. |
| `.st-bar`, `.st-tool` | Iconos half, hint, heart, shield. Cantidad, indicador de límite, desafío, restricción o activación. Se toca para consultar o confirmar una unidad. |
| Estudio | Banner con terraza y studio. La pieza bell queda disponible para avisos. El ensayo usa la geometría SagaModel y las franjas reales del libro. |

Usa el tipo heredado de la pantalla y texto en negrita. Títulos de 18–21 px, texto de 14–16 px y etiquetas pequeñas de 12 px. Azul tinta #173c5e, azul acción #085394, oro #ffb020, pergamino #ffedc8 y verde activo #16806c. Separaciones de 5–12 px, paneles de 12–18 px de relleno y esquinas de 16–28 px. La ventana V2 llega a 474 × 550 px, con lectura independiente y botones visibles. Los diálogos nativos mantienen el foco y tienen cierre explícito. El mapa conserva la posición detrás del fondo atenuado. En movimiento reducido o ahorro de datos permanece el póster. Los fotogramas usan el atlas oficial 4 × 2 y tiempos del catálogo. Las animaciones de entrada, recuperación, despliegue de pista y protección respetan movimiento reducido. No hay sincronización labial ni nuevos sprites de actuación.

## Economía y persistencia

La bolsa empieza vacía. La regla inicial permite una ayuda por pregunta y dos por intento de campaña. No hay consumo en sala. El 50/50 requiere cuatro respuestas distintas y mantiene sus posiciones. El Pergamino solo acepta pistas preparadas en `pista` o `hint` o en el suplemento textual `story_hints.php` para Génesis 1 y 8 del mapa. Si cambia el enunciado, revisa su pista. Los dos recursos de conocimiento se restringen durante el Desafío de Sabiduría. Segunda oportunidad restaura una vida perdida hasta tres mientras el intento siga activo. Escudo absorbe la siguiente pérdida permitida y caduca al cerrar el intento. La protección previa en desafíos y la activación durante el desafío se configuran por separado. El error sigue siendo error y la puntuación procede de los aciertos registrados.

El inventario de Premios muestra hasta 60 movimientos recientes. El historial completo permanece en el servidor. El diagnóstico administrativo usa el ID interno, muestra hasta 25 movimientos y permite ajustes de hasta 100 unidades por operación, con motivo, administrador y referencia única. Para incorporar una fuente nueva, usa `st_move` bajo la transacción y bloqueo del usuario, con un identificador de operación estable. Amplía el catálogo de fuentes, la validación y los textos. Hoy solo se publican encuentros y ajustes auditados. Los registros de obtención incluyen ajustes positivos. El consumo estadístico solo suma usos de campaña.

### Instalación y modelo

Con la base existente y sus tablas de campaña y premios instaladas, ejecuta `C:/xampp/php/php.exe php/includes/story_install.php`. La migración CLI crea tablas InnoDB ausentes, inserta la configuración inicial de `data/story-settings.json` y añade identificadores faltantes o actualiza las seis versiones V1 de fábrica reconocidas por su huella de `story_seed.php`. Las ediciones posteriores viven en MySQL. Protege el JSON de preguntas y las fuentes privadas mediante Apache con AllowOverride habilitado o reglas equivalentes. Sirve el juego mediante PHP y Apache, nunca como directorio estático.

| Tabla | Responsabilidad |
| --- | --- |
| campaign_guide_preferences | Preferencia de guía cuando falta el sexo del perfil. |
| story_settings | Interruptores, límites y catálogo versionado. |
| story_editions | Guion, estado, ubicación global y versión. |
| story_edits | Auditoría de las ediciones y configuración. |
| story_readings | Clave jugador e historia, instantánea, paso, respuestas, resultado, premio y fechas. |
| story_bag | Saldo por jugador y ayuda. |
| story_ledger | Movimientos con origen y clave única por jugador y operación. |
| story_runs | Intento, orden de preguntas, vidas, ayudas, respuestas y estado. |

La disponibilidad se deriva del progreso, la publicación y los interruptores. La primera apertura persiste started. El avance persiste progress. Al cerrar se conserva correct, incorrect o conversation y el campo de premio en la misma transacción. La Sabiduría usa ganarSabiduria y su registro de economía. Los eventos story, aid y aid_result quedan en achievement_events. No se agregan metas al catálogo. El reinicio global de pruebas incluye los datos de juego nuevos y mantiene los guiones y la configuración.

La API de campaña usa POST, sesión y token CSRF. get_level_questions.php abre o recupera el intento por token y usuario. La solución viaja solo al confirmar cada respuesta. stories.php resuelve journal, guide, narrator, open, advance, use y answer. save_level_progress.php calcula el resultado desde el intento bloqueado y guarda el recibo repetible. Los intentos activos caducan en 24 horas y el siguiente inicio limpia su carga. Un abandono confirmado cierra el intento dentro de la transacción de penalización. El cliente conserva el identificador en el historial de la pestaña para recargas. No se ofrece juego sin conexión. admin_stories.php comprueba el rol actual, origen y token. La vista previa solo lee. El service worker versiona los recursos y excluye las operaciones privadas.

### Verificación

Ejecuta con PHP de XAMPP `tests/stories.php`, `tests/wisdom.php`, `tests/content_progress.php` y `tests/rewards_v3.php`. El primero ensaya con tablas temporales el inventario, los límites, el diario, los reintentos, la edición, la reactivación y las recompensas. En un entorno aislado prueba dos pestañas que gasten la misma unidad, recarga después de responder y compara recibos de nivel. Ensaya la rama correcta y la incorrecta, el retorno al mapa y la reproducción desde Premios. Comprueba anchos de 320, 390, 430 y escritorio, movimiento reducido, ausencia de audio y navegación táctil. Para verificar los permisos usa una sesión de jugador y otra administrativa. Nunca uses Reiniciar pruebas para verificar este módulo en datos reales.
