# Camino al Reino

Juego bíblico para móvil con campaña, salas, clanes y recompensas. Aplicación PHP con base de datos MySQL o MariaDB y PWA instalable.

## Estructura

| Carpeta | Contenido |
| --- | --- |
| `index.php`, `.htaccess`, `app/routes.php` | Entrada HTTP, reescrituras de Apache y lista de páginas permitidas |
| `app/pages/`, `app/eventos/` | Pantallas del jugador y detalle de los eventos |
| `includes/` | Plantillas compartidas, acceso, ajustes y HUD |
| `admin/` | Panel, controles, vistas previas y herramientas de administración |
| `php/api/`, `php/includes/` | Operaciones del juego, banco de preguntas y lógica del servidor |
| `data/` | Catálogos y configuración leídos por el servidor |
| `imgs/`, `sonidos/`, `css/`, `js/` | Recursos de la aplicación |
| `sql/`, `php/migrations/` | Migraciones de la base de datos |
| `tests/`, `tools/`, `docs/` | Verificación, empaquetado y documentación |

El taller local `output/` conserva originales, indicaciones de arte y utilidades históricas. Está excluido de Git y del paquete de hosting. Guarda una copia privada de ese directorio antes de mover el entorno de diseño.

## Direcciones

Las rutas son relativas al lugar de instalación. Para XAMPP en la carpeta `juego`, la raíz es `http://localhost/juego/`. Las páginas usan rutas como `info`, `descarga`, `entrar`, `registro`, `inicio`, `perfil`, `camino`, `jugar`, `eventos`, `eventos/detalle?id=1`, `comunidad`, `premios` y `admin/usuarios`. La PWA arranca en la raíz. Mantiene su identificador anterior para instalaciones existentes.

Las visitas GET a las páginas antiguas se redirigen conservando la consulta. Los formularios antiguos se procesan sin perder el cuerpo del POST. Los permisos siguen siendo responsabilidad del servidor. Las rutas internas de API conservan su compatibilidad. Para una página nueva, añadir su nombre a `app/routes.php` y el archivo a `app/pages/`. Evitar nombres de carpetas físicas y usar rutas relativas sin barra inicial.

## Hosting Apache

1. Usar Apache 2.4 con `mod_rewrite`, `AllowOverride All` para esta carpeta, PHP 8.2 o posterior con mysqli, mysqlnd, mbstring y zlib. Servir el juego por HTTPS. Conservar el archivo oculto `.htaccess` en la raíz y en las carpetas que lo incluyen. El servidor integrado de PHP no procesa estas reescrituras.
2. Preparar una base MySQL o MariaDB compatible con el esquema actual. Antes de migrar, guardar una copia privada y validar la importación en un entorno de prueba. El ZIP incluye las preguntas en JSON y los catálogos. Las cuentas, partidas y demás datos de la base se trasladan por separado. Los scripts de migración son incrementales y no equivalen a un volcado completo.
3. Definir en el servidor `CAR_DB_HOST`, `CAR_DB_NAME`, `CAR_DB_USER` y `CAR_DB_PASSWORD`. Si el proveedor no ofrece variables, copiar `php/includes/db.example.php` como `php/includes/db.local.php` y completar el archivo solo en el servidor. Usar una cuenta específica del juego. Sin configuración propia se conservan los valores de desarrollo de XAMPP.
4. Mantener los permisos de escritura estrictamente necesarios para las funciones de edición del panel, los catálogos, los recursos de eventos y las copias privadas de progreso. Revisar estas operaciones en pruebas antes de publicar.
5. Para crear el paquete, ejecutar desde la raíz `php tools/package-hosting.php "C:/ruta/de/salida"` con una carpeta existente fuera del proyecto y la extensión ZIP habilitada. Extraer su contenido en la carpeta del dominio o subdirectorio. Conservar los archivos locales del servidor al actualizar.
6. Ejecutar `php tests/routes.php https://dominio.example/juego/` con la dirección real. Comprobar acceso, sesión guardada, inicio, panel, recursos y descarga en una ventana normal. Para la campaña local ejecutar `php tests/content_progress.php` y `php tests/wisdom.php`. Otros ensayos pueden cambiar datos y requieren una base aislada.

## Control de versiones

Revisar `git status` antes de confirmar cambios. Las configuraciones privadas, respaldos, archivos generados y ZIP se excluyen mediante `.gitignore`. No subir credenciales, copias de la base ni datos de jugadores. Para nuevos elementos visuales consultar [Game UI Kit](docs/GAME_UI_KIT.md) y el Estudio de diseño.
