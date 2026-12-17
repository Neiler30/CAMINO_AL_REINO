# Salón de Logros · primera fase

> Actualización V2 / organización definitiva: la descripción histórica de esta primera fase queda como referencia. El catálogo actual tiene 228 logros oficiales (189 activos y 39 pendientes), 18 áreas visibles y 260 recursos planificados. Los 249 registros anteriores están archivados y ya no forman parte del salón oficial. Informe individual actualizado: `docs/ACHIEVEMENTS_CATALOG_V2.md` y `.csv`.

## Instalación y cambios V2

Después de las migraciones base, ejecutar en orden `php/migrations/achievements_v2.php`, `achievements_v2_links.php` y `achievements_organization.php`. Son CLI, transaccionales e idempotentes; conservan IDs antiguos, recibos, personajes y economía. `achievement_catalog_migrations` registra versiones 2, 201 y 202. El seeder V1 se detiene cuando V2 está instalada. El catálogo nuevo tiene `catalog='official-v2'`; el anterior `archived-v1`, inactivo. La migración de organización añade solo 16 objetivos de actividad y reorganiza categorías; no reinicia progreso.

Antes de V2 se creó `C:/Users/TASAJERARTES/.codex/backups/camino-achievements-v2-before.sql`. La única relación FK a definiciones era `user_reward_progress.reward_id`; las referencias técnicas en entregas, inventario, vitrina y personajes se auditaron también. Se archivan definiciones completas en auditoría. Las reclamaciones equivalentes ya entregadas se trasladan como reconocidas sin volver a pagar; las cuentas se reevalúan con estadísticas reales y sin reclamar automáticamente.

`php/includes/achievement_presentation.php` traduce las condiciones del mismo motor en requisitos comprensibles, unidades, restante, récord y actividad relacionada. No evalúa reglas independientes. El backend devuelve secretos redactados; las rutas públicas de catálogo, manifiesto e informes están protegidas mediante `.htaccess`. El administrador consulta el archivo y descarga el informe por una ruta autenticada.

Las metas bíblicas finales comparten una sola entrega: 1.980 niveles / 66 libros; 5.940 estrellas / 66 oros / 1.980 perfectos. Hechos y Apocalipsis comparten medallón. Camino de oro comparte los trofeos dorados de Testamento. La colección de personajes se congela a la versión V2.

Se corrigió además el bloqueo transaccional de `save_avatar.php`: se consume y cierra el resultado `SELECT ... FOR UPDATE` antes de consultar la colección, evitando «Commands out of sync». La propiedad siempre se valida en backend. El selector recibe `?character=ID`; el Salón recibe `?achievement=ID` y `?category=ID`.

Las nuevas metas de actividad tienen 8 umbrales de días acumulados y 8 de mejor racha. La racha actual se muestra junto al récord; no hay una tercera familia con premios repetidos. Completar un nivel válido cuenta una vez por día de Bogotá; visitas y regalos no son actividad. Gran recuperación exige 15 estrellas sobre la primera marca registrada de un libro completado; Regreso triunfal, 7 días sin actividad y tres estrellas. Valores en `policy` del catálogo.

Reproducción editorial: `output/achievements/v2/build.py` construye la fase V2; `organize.py` aplica la expansión desde `official-v2-base.json`. Los scripts no escriben en DB. No ejecutar los antiguos generadores V1 para despliegues nuevos. La auditoría `audit.php.txt` contrasta cada definición de DB con la semilla; `report.py` coteja nombres contra el documento oficial y genera el informe completo. Los scripts de fixtures solo usan cuentas QA con prefijo verificado, nunca usuarios reales.

Implementado el 12 de diciembre de 2026. Entrada: `rewards.php`. Administración: `admin/premios.php`. Reinicio de pruebas: `admin/reset-progress.php`.

## Auditoría y decisiones

El sistema previo tenía 33 definiciones en `reward_definitions` y progreso en `user_reward_progress`; existía además `user_rewards`, sin registros en la auditoría inicial. `rewards.php` calculaba libros desde el nivel desbloqueado, registraba accesos solo al visitar Premios y reclamaba sin una transacción que incluyera la entrega. `check_rewards.php` era una segunda implementación sin llamadas activas y con un nombre de columna incompatible. Se sustituyó por una entrada al mismo motor.

`users.level` es el nivel desbloqueado de campaña, **no un nivel de cuenta por XP**. Los 1.980 niveles y 66 libros proceden del catálogo real del Camino. `user_level_progress.stars` admite medias estrellas; se conservan las mejores marcas. Los saldos actuales no permiten reconstruir ganancias históricas: solo se utilizan importes positivos registrados en `recompensas_log`. El saldo previo a ese registro no se inventa.

El catálogo único de personajes sigue siendo `data/characters.json`; propiedad en `user_characters`, personaje equipado en `users.avatar`, administradores verificados por `users.is_admin`. Amigos y clanes se consultan en sus tablas reales. Las salas actuales conservan estados y puntuaciones de sesión, pero no un historial fiable de victorias verificadas; no se deducen victorias de una sala marcada como terminada. Las preguntas no tenían clasificación académica: se añadió `questions.academic_discipline`, inicialmente nulo.

Respaldo previo al cambio: `C:/Users/TASAJERARTES/.codex/backups/camino-achievements-before.sql`. Se conservaron las páginas anteriores en `output/achievements/*before.php.txt`.

## Arquitectura

- `data/achievements.seed.json`: 216 metas iniciales, 16 categorías, orden canónico y agrupación de libros. Los 33 premios antiguos permanecen como Legado: 249 definiciones en total, antes de añadir contenido desde el admin.
- `php/migrations/achievements.php`: amplía las tablas existentes. No sustituye definiciones modificadas por el administrador; las inserciones de semilla son idempotentes. Versiones administrativas prevalecen sobre ajustes de textos provisionales.
- `php/includes/achievements.php`: métricas permitidas, condiciones AND/OR, agregación, evaluación, presentación pública y entrega. Nunca ejecuta código o SQL recibido como condición.
- `php/api/achievements.php`: lectura autenticada y acciones POST con CSRF: reclamar, seguir una meta y guardar vitrina/título.
- `php/api/admin_achievements.php`: categorías y definiciones, validación, versiones, auditoría, consulta por ID público y reevaluación con previsualización sin persistencia.
- `achievement_state`: agregados actuales y última instantánea evaluada. Se evita recalcular en aperturas repetidas dentro de 30 segundos; al evaluar, solo se escriben familias cuyas métricas cambiaron. Los cambios de versión invalidan la caché.
- `achievement_events`, `achievement_first_levels`, `achievement_answers`, `achievement_days`: hechos deduplicados y trazabilidad desde la implementación.
- `achievement_deliveries`: recibo único por jugador/logro. `achievement_inventory`: distinciones adquiridas. `achievement_showcase`: tres trofeos como máximo y título elegido.

Despliegue en otra instalación: ejecutar primero `php/migrations/achievements.php` y luego `php/migrations/progress_reset.php`, usando el PHP de XAMPP. No son páginas públicas. El esquema anterior del juego debe estar instalado. No ejecutar herramientas de fixtures en cuentas reales.

## Reglas de progreso

| Dato | Regla |
|---|---|
| Niveles completados | IDs diferentes entre 1 y 1.980 con más de cero estrellas. |
| Estrellas | Suma de mejores marcas, calculada en unidades de media estrella. Máximo 5.940. |
| Libro | Requiere superar los 30 niveles; no basta con desbloquear el siguiente. |
| Medallón | Bronce al completar; plata desde 75 estrellas; oro a 90. Es el mismo coleccionable que evoluciona. |
| Racha perfecta | Primera finalización válida de niveles distintos y consecutivos. Una marca inferior a tres rompe la racha. Repetir no suma ni la rompe. |
| Días | Acceso y actividad se almacenan por separado, con fecha de Bogotá. La actividad actual registra niveles superados, no visitas ni reclamaciones de regalos. |
| Preguntas | Texto normalizado e identificador hash, para no contar el mismo contenido repetido por fallbacks de niveles. Una respuesta repetida correcta no aumenta la racha de preguntas nuevas; una incorrecta la rompe. |
| Ganancias | Importes positivos de los registros de economía; separados de los saldos gastables. |
| Mejora | Aumento real de la mejor marca de un nivel en un intento distinto. |
| Historial antiguo | Se recuperan estrellas, niveles, libros, adquisiciones, fechas y economía verificables. No se reconstruyen rachas perfectas o preguntas anteriores sin evidencia. |

`get_level_questions.php` conserva en sesión las preguntas emitidas y un token aleatorio de intento. `save_level_progress.php` valida las opciones enviadas y vuelve a calcular los aciertos. Un número de aciertos suministrado por el cliente ya no basta. El contenido de respuestas sigue siendo visible para la mecánica educativa del juego; esto no pretende ser un sistema antitrampas competitivo. Los recibos existentes evitan volver a otorgar la economía del mismo intento.

Los intentos iniciados se registran para distinguir un libro completado sin repeticiones. Los hechos nuevos no se mezclan con marcas antiguas cuyo orden o número de intentos se desconoce. Los logros obtenidos son permanentes aunque baje una racha, se gaste sabiduría o cambie una condición.

## Entrega y compatibilidad

**Todas las recompensas nuevas requieren reclamación.** Alcanzar una meta guarda el desbloqueo y congela su lista de premios. Reclamar bloquea la fila del usuario y guarda economía, propiedad, inventario, estado y recibo en una transacción. Reintentos devuelven el mismo recibo; una animación nunca entrega premios.

XP, puntos y sabiduría utilizan las columnas y registros económicos existentes. Los personajes existentes se conceden con `INSERT IGNORE`, sin cambiar automáticamente el equipado. El selector muestra el logro correspondiente para personajes todavía no adquiridos; los adquiridos, iniciales y permisos de prueba del admin se conservan. El enlace lleva al Salón para reclamar. Los títulos se equipan voluntariamente desde Vitrina.

Premios antiguos reclamados se incorporan al inventario sin volver a pagar moneda. Los títulos equipados y personajes obtenidos se conservan. Los trofeos destacados solo pueden ser logros reclamados; otro jugador ve esa selección en el perfil. Las metas antiguas quedan inactivas para nuevos desbloqueos, evitando ejecutar a la vez reglas incompatibles.

Las condiciones, premios y claves de un secreto no obtenido se ocultan en la API del jugador. Un secreto completamente oculto ni siquiera aparece en la lista; el administrador sí puede auditarlo. El porcentaje del Salón usa el catálogo visible, no delata secretos ocultos.

## Interfaz y experiencia

Cuatro pestañas: Logros, Colección, Premios y Vitrina. Familias agrupadas, búsqueda y categorías, objetivo próximo y seguimiento de una meta; detalle inferior con todos sus rangos. Listas renderizadas por lotes; imágenes estáticas diferidas y ningún atlas de personajes cargado en el Salón. La Colección organiza los 66 libros por grupos del Antiguo y Nuevo Testamento.

Los estados permanentes son bloqueado, en progreso, desbloqueado y reclamado. La presentación añade «Ya casi», secreto y no disponible por fechas. Completado equivale a desbloqueado y pendiente de reclamar; no existe un segundo pago entre esos estados.

Las celebraciones son paneles breves que se pueden cerrar, con tratamientos por rareza y llegada de personaje con su pose transparente del catálogo. No se reproducen decenas de animaciones en el backfill: se muestra un resumen y la lista de premios pendientes. Victoria muestra primero estrellas y economía real; después, un bloque agrupado de logros y el enlace para reclamar. Se respeta movimiento reducido.

## Administración

Crear/editar categorías y logros, familia libre con sugerencias existentes, umbrales progresivos, cinco rarezas, activos/inactivos, pistas y ocultación, assets existentes, ventanas de tiempo, dependencias sin ciclos y premios múltiples. Constructor de condiciones simples y combinación AND/OR; JSON editable para reglas anidadas. No se permiten métricas desconocidas en una definición activa, rutas fuera de `imgs/`, operadores arbitrarios ni cantidades fuera de los límites.

La clave de una definición existente es inmutable. Cada guardado incrementa su versión y registra antes/después. Los premios ya desbloqueados conservan su instantánea, incluso si luego se desactiva o aumenta la meta. El panel muestra cifras de obtención, consulta de progreso/entregas por ID público y previsualizaciones de tarjeta/celebración.

Reevaluación: seleccionar un jugador, previsualizar, aplicar. La previsualización usa una transacción que se revierte; aplicar registra los desbloqueos y auditoría, sin reclamar premios ni alterar moneda automáticamente. No hay un botón de reevaluación masiva que conceda dinero accidentalmente.

## Funciones activas y reservadas

Activas: progreso del Camino, constancia de actividad, excelencia, estrellas, puntos históricos verificables, sabiduría, preguntas diferentes, rachas de respuestas, mejoras, 66 libros y colecciones, personajes existentes, títulos, vitrina, amigos aceptados, pertenencia a clan y secretos apoyados por hechos disponibles.

Reservadas/inactivas: nivel de cuenta por XP, nueve disciplinas académicas y su meta global, victorias/rachas multijugador, objetivos de clan y actividad social no instrumentada, recuperación histórica de libro, eventos y temporadas. No se muestran datos inventados ni contadores competitivos no verificables.

Marcos de perfil y skins se describen como premios pendientes y quedan registrados en el recibo; no existe aún un equipador. José no está en el catálogo actual, por lo que su recompensa de Génesis permanece pendiente. La entrega futura de estos pendientes necesita una migración explícita/idempotente después de implementar los sistemas o publicar el personaje; no se simula un desbloqueo visual que no existe.

## Producción artística posterior

No se generó arte definitivo en esta fase, de acuerdo con el alcance solicitado. `data/achievement-assets.json` describe 233 recursos planeados: 216 identificadores de logros/medallones más 17 capas compartidas. Cada entrada incluye prompt orientativo, ruta futura, placeholder real cuando existe, formato, tamaño, transparencia, componentes y lote.

Paquetes de 8 trofeos o 5 medallones: cuadrícula uniforme, separación y 12% de margen seguro, sin letras integradas. Conservar fuente original, prompt y alpha; recortar sin reilustrar y exportar WebP. Medallón = ilustración central + marco intercambiable bronce/plata/oro. No generar 198 versiones completas para los 66 libros. Marcos de rareza y efectos deben reutilizarse entre familias. Las rutas futuras son planificación, no archivos cargados por la interfaz.

## Reinicio global autorizado para pruebas

Se restauró por petición expresa del propietario, como excepción a la conservación normal del progreso. El agente dejó el botón disponible y no ejecutó el reinicio sobre las cuentas reales. Durante la revisión final se observó un reinicio iniciado desde una cuenta administrativa del usuario, registrado el 12 de diciembre de 2026 a las 17:37:38 (hora del servidor), con su respaldo y recibo. Ese reinicio se respetó.

`admin/reset-progress.php` y `php/api/admin_reset.php`: solo admin comprobado en base de datos, POST, CSRF, ticket de solicitud y frase `REINICIAR TODAS LAS CUENTAS`. Muestra el número de cuentas y el alcance. Si cambió el número de usuarios, exige actualizar el resumen.

Borra progreso, mejores estrellas, rachas, conocimientos registrados, logros, recibos, inventario, personajes adquiridos, vitrina, títulos, registros de economía, regalos diarios, abandonos y sesiones de sala. Restablece nivel 1, monedas/XP/sabiduría a cero y un personaje inicial del catálogo. Preserva cuentas y credenciales, IDs, permisos, amistades, clanes y todo el contenido/configuración del juego. Los admins conservan acceso de prueba a todos los personajes por permiso, no por propiedad.

Antes de borrar crea JSON Lines comprimido con los campos de progreso de usuarios y las tablas afectadas en `C:/xampp/backups/camino-al-reino/`, fuera de `htdocs`. No contiene contraseñas. Guarda ruta y SHA-256 en `admin_progress_resets`; registra auditoría. Si falla el respaldo o una sentencia SQL, se revierte la transacción. Un ticket repetido devuelve el mismo recibo y no vuelve a borrar progreso creado después. El contador de generación invalida los intentos anteriores; el guardado lo comprueba después de bloquear al usuario y las penalizaciones de abandono también lo respetan.

El acceso antiguo `reset_rewards.php` lleva a la nueva pantalla: nunca borra por GET. No se incluye un restaurador automático; el backup permite recuperar las filas y campos afectados bajo control administrativo.

## Verificación

Pruebas y capturas en `output/achievements/`:

- `engine-results.json`: 25 comprobaciones de condiciones, rachas, libros, medios puntos, máximos, secretos e historial; fixtures revertidos.
- `browser-results.json`: 29 comprobaciones de interfaz/API, reclamación, personajes, vitrina, perfil, victoria, permisos y movimiento reducido.
- `admin-results.json`: 14 casos de categorías, condiciones anidadas, programación/expiración, secreto oculto, versiones congeladas, títulos y validación de assets/dependencias.
- `concurrency-results.json`: cuatro procesos PHP simultáneos, una sola entrega de 20 XP y recibos idénticos.
- `reset-results.json`: 34 comprobaciones en una base temporal aislada, eliminada al terminar; confirma explícitamente que los datos del juego real no cambiaron.
- `reset-ui-results.json`: controles de reinicio sin ejecutar el borrado real y revisión de 320/390/430/768/1440 px.

La migración se ejecutó repetidas veces; las adquisiciones anteriores no se retiran. Las cuentas, categorías y definiciones artificiales usadas en pruebas se eliminan al finalizar; sus IDs públicos permanecen reservados por el mecanismo existente.


## Economía y progresión V2

El servicio de progresión entrega las metas del pase en sus propias fichas. Las definiciones antiguas por nivel secundario de XP quedan fuera de nuevas entregas. Los logros leen hitos de rango y adquisición histórica de Sabiduría. Véase [Diseño de economía y progresión](GAME_ECONOMY_PROGRESSION.md).
