# DEKLAN STUDIO · Operaciones, producción bíblica y API

El portal público expone el contrato de lectura. Las operaciones internas requieren administración. La versión del contrato y la del servidor son independientes de la del juego. La actualización carece de publicación automática, avisos y cambios de progreso.

## Uso

El [centro local](http://localhost/juego/admin/command-center) abre **Producción bíblica**. Un administrador puede iniciar un caso de Rut 1, Génesis 12 o Jueces 13, donde el número indica el nivel dentro del libro. **Crear y reproducir** guarda un expediente privado nuevo. Para repetir una explicación abre una versión guardada o utiliza **Reproducir último expediente**. Un guion propio admite cualquiera de los 66 libros y los niveles 1 a 30. Al elegir el destino se consultan los temas contiguos, los pasajes y los enunciados del nivel y del anterior. Estos ejemplos se leen bajo demanda.

La secuencia reúne 13 nodos y 16 intervenciones. Tras el contexto y la hipótesis aparecen Indubiblia y e‑Sword. Una consulta temática simulada aporta el contexto a la siguiente comparación de referencias. Siguen exégesis, hermenéutica, teología, historia y geografía, redacción, revisión individual de A a D, validación local, calidad y JSON. Cada intervención muestra su entrada, resultado y advertencias. Las dos tarjetas de fuente permiten saltar a la consulta dentro del recorrido.

- Las fuentes y los agentes académicos son **simulaciones guiadas**. Sus textos provienen del caso o del editor. No se envía información al exterior. No hay modelo de IA generando interpretaciones ni conexiones activas a esas plataformas.
- A velocidad normal cada consulta tiene 6 segundos de presentación y 14 de lectura del hallazgo. Las demás intervenciones previas al resultado duran entre 12 y 24 segundos en función del texto y la etapa. El JSON permanece abierto. Se puede pausar, avanzar, retroceder y variar entre 0,5× y 4×. Al ocultar la pestaña se pausa. Las mediciones en milisegundos corresponden al proceso local y se distinguen de los tiempos de lectura.
- Los casos están escritos con material propio. Se contrastaron los motivos del viaje en [Rut 1](https://www.biblegateway.com/passage/?search=Rut+1&version=RVR1960%3BNVI%3BLBLA), la excepción sobre las aves en [Génesis 15](https://www.biblegateway.com/passage/?search=G%C3%A9nesis+15%3A9-21&version=RVR1960%3BNVI) y el relevo en [Jueces 7](https://www.biblegateway.com/passage/?search=Jueces+7%3A19&version=RVR1960). Estas referencias se usaron al preparar los ejemplos.

## Control editorial

El mapa del expediente permite pausar, ampliar hasta el 225 %, restituir el ancho pulsando el porcentaje y centrar la etapa activa con ◎. Para desplazarte usa el ratón, las flechas con el mapa enfocado o el gesto de desplazamiento táctil. Elegir un nodo detiene el avance y muestra su entrada y salida. Las ramas A–D representan cuatro intervenciones sucesivas. Si la validación bloquea el expediente, el retorno rojo permite revisar Redacción. Para corregir el contenido usa **Ver resultado** y **Editar y revalidar**. Recorrer el mapa no modifica la revisión.

Se comprobó la navegación en Chrome local a 320, 390, 430 y 1366 px, el ajuste de zoom y la pausa. La ruta de corrección se verificó con una respuesta de prueba en el navegador, sin editar el expediente almacenado.

El expediente usa identificadores ED-libro-nivel-id y versiones inmutables. La consulta combina los archivos de campaña y MySQL por enunciado con las funciones del informe de contenido. Incluye antecedentes, objetivos propuestos, coincidencias por disciplina y pasaje, y palabras del objetivo ya presentes o aún ausentes. Incorpora las propuestas aprobadas vigentes al comparar. El contexto completo se vuelve a evaluar al aprobar. Si cambia, se pide revalidación. Las versiones antiguas conservan su resultado original.

El programa usa la misma revisión estructural que `campaign_validate`. Verifica cuatro opciones, clave, evidencia por alternativa, referencias en el índice de versificación, duplicados, longitudes relativas y similitud de enunciado, respuesta y objetivo mediante conjuntos de palabras. Prioriza las posiciones menos usadas y evita la última clave y alternancias cortas. Solo cuentan las posiciones conocidas. Las filas SQL que almacenan la solución por separado carecen de orden original. El juego puede barajar después. El plan de desafíos se muestra como referencia. Los guiones entregan preguntas regulares.

Una coincidencia alta, cita inválida, capítulo ajeno al nivel documentado, opción ambigua o justificación insuficiente puede devolver el borrador a redacción. Las alertas de nivel lleno indican propuestas alternativas. El análisis léxico no garantiza originalidad semántica, respaldo doctrinal ni que un distractor no admita otra lectura. Corresponde al editor contrastar las fuentes primarias, la progresión y cada alternativa. Editar genera otra versión y exige anotar el cambio. El dictamen humano requiere una nota y aprobar exige confirmar la revisión. Las versiones en corrección bloquean aprobación y exportación. Descargar un JSON individual guarda un fichero identificado por versión y estado. Nunca se inserta en la campaña.

## Operaciones reales y MCP

En [Operaciones reales](http://localhost/juego/admin/command-center#operaciones), el Inspector de campaña es una rutina determinista de lectura del repositorio JSON. La ficha de MCP indica instalación local por disponibilidad del ejecutable PHP del proyecto. El último uso por stdio se registra aparte de las llamadas del panel. Una instalación no indica que un cliente siga conectado. Registrar un alias planificado o configurado no confiere permisos de ejecución. No guardar datos personales en alias, notas ni guiones.

El servidor CLI se inicia con `php tools/studio_mcp.php` desde un cliente local de confianza mediante [stdio](https://modelcontextprotocol.io/specification/2025-06-18/basic/transports). Utiliza el [ciclo de inicialización MCP](https://modelcontextprotocol.io/specification/2025-06-18/basic/lifecycle) y [tools/list y tools/call](https://modelcontextprotocol.io/specification/2025-06-18/server/tools) de 2025-06-18. La única entrada permitida en cada herramienta es `{"book":7}` con un entero entre 1 y 66. `campaign_inventory` cuenta niveles y preguntas. `campaign_validate` añade la revisión de estructura, duplicados y desafíos del libro. Las citas compuestas se señalan para revisar. Las tareas editoriales no ejecutadas se marcan omitidas.

Panel y CLI comparten las funciones PHP. El panel no abre procesos del sistema. La revisión individual reutiliza el núcleo del validador en proceso. Solo las invocaciones reales de las dos herramientas van al historial operativo. Se registran contadores, origen, tiempos, estados, mensajes predefinidos y alertas en UTC. Los rechazos previos a ejecutar y los fallos de la propia base no se contabilizan. La vista activa comprueba cambios cada 12 segundos y anima la última ejecución al recibirla. Reproducir una traza no ejecuta herramientas.

## API

[Portal público](http://localhost/juego/api) y [documentación administrativa](http://localhost/juego/admin/api-platform) generan el mismo formato de contrato [OpenAPI 3.1](https://spec.openapis.org/oas/v3.1.0.html) con distinto alcance. Añadir `?format=json` a cada URL devuelve el contrato correspondiente. El estado HTTP y la latencia son una sonda del versículo diario. El resto de los servicios se verifica por separado.

El portal público ofrece únicamente la lectura diaria. El interno describe 12 operaciones. El explorador ejecuta solo la lectura diaria, el progreso de aventura propio y `progression` con `action=view`. Los métodos y formularios provienen del contrato. Las acciones que abren intentos, modifican estado o consultan terceros tienen ejemplos editables y ejecución desactivada. Los libros y categorías que aparecen como parte de otras respuestas o parámetros no tienen rutas nuevas. El catálogo documenta una selección del backend y no cambia sus permisos. Las llamadas del juego conservan las comprobaciones existentes. La documentación no concede acceso de administrador a las cuentas de terceros.

## Instalación y pruebas

1. Usar el PHP 8.2 de XAMPP, mysqli con mysqlnd, mbstring, Apache con las reglas del proyecto y la configuración privada de base de datos existente.
2. En instalaciones con consola, ejecutar `php php/migrations/studio_operations.php`. En hosting compartido, al abrir el Centro con una sesión administradora se comprueban las tablas y se ejecuta la misma inicialización si faltan. El código compartido está en `php/includes/studio_schema.php`. Es idempotente y crea únicamente `studio_operations`, `studio_agents`, `studio_dossiers` y `studio_revisions`. Conservar esas tablas para revertir la interfaz sin destruir el historial. Las rutas de administración verifican el rol en servidor, protegen POST con origen y CSRF y envían respuestas privadas sin caché. Los guiones y ejecutables están en directorios bloqueados por Apache.
3. Ejecutar `php tests/studio_platform.php --db` en un entorno de desarrollo con permiso para tablas temporales. La prueba usa tablas temporales de la conexión para aislar los dictámenes. Verifica contratos, filtros, paginación, agentes, casos, revisiones, duplicados, alternativas inválidas, rechazo y aprobación. Sin `--db` se revisa solo el contrato. Ejecutar también `php tests/routes.php`, `php tests/content_progress.php` y `php tests/wisdom.php`.
4. En Chrome local se probaron las vistas de 320, 390, 430 y 1366 px, ambos contratos, las tres consultas permitidas, controles del mapa, historial, movimiento reducido, fuentes consecutivas, pausa y reapertura. Verificar de nuevo en dispositivos físicos antes de desplegar. Las ejecuciones manuales de herramientas quedan en la telemetría local. Un expediente de Rut queda para reproducir con revisión pendiente.
5. Si aumenta el banco, medir el tiempo de lectura completa antes de añadir un índice incremental. Para incorporar fuentes reales se requerirán conectores autorizados, licencias adecuadas, pruebas de procedencia y un registro separado de las simulaciones.

## Archivos

| Área | Archivos del cambio |
|---|---|
| Acceso y navegación | `admin/includes/sections.php`, `admin/includes/navigation.php`, `admin/includes/studio-guard.php`, `admin/design-studio.php`, `app/routes.php`, `index.php` |
| Vistas comunes | `includes/studio-workspace.php`, `css/platform.css` |
| Centro y servidor | `admin/command-center.php`, `admin/js/command-center.js`, `admin/operations-api.php`, `php/includes/studio_operations.php`, `php/migrations/studio_operations.php`, `tools/studio_mcp.php` |
| Expedientes | `admin/js/editorial.js`, `admin/js/editorial-flow.js`, `php/includes/studio_editorial.php`, `data/studio-cases.php` |
| API | `admin/api-platform.php`, `app/pages/api-portal.php`, `app/api-contract.php`, `js/api-portal.js` |
| Pruebas y documentación | `tests/studio_platform.php`, `docs/STUDIO_PLATFORM.md`, `docs/GAME_UI_KIT.md`, `docs/RELEASES.md` |
