<div align="center">

<img src="imgs/mobile/icons/home-logo-v1.webp" width="176" alt="Logo de Camino al Reino">

# Camino al Reino

**Explora la Biblia jugando, desde la creación hasta la tierra prometida.**

Una aventura de preguntas bíblicas para móvil. Recorre el mapa, descubre qué pistas ofrece cada pasaje y comparte el desafío con tu grupo.

<p><img src="docs/readme/estado.svg" width="572" alt="Versión 1.6.0 · Jugable · PWA instalable · En desarrollo"></p>

[El juego](#sobre-el-juego) · [Galería](#recorrido-visual) · [Desafío](#prueba-un-desafío) · [Campaña](#estado-de-la-campaña) · [Instalación](#instalación) · [Documentación](#documentación) · [Autoría](#autoría)

</div>

---

## Sobre el juego

**Camino al Reino** sigue el orden de los libros de la Biblia. Peregrino o Peregrina te acompaña desde Génesis. En cada nivel respondes diez preguntas y, después de cada respuesta, recibes una explicación que te ayuda a volver al texto y entender por qué una opción encaja mejor que las demás.

Puedes jugar a tu ritmo, repasar en familia o abrir una sala para tu grupo de jóvenes. Una buena forma de empezar en grupo es leer juntos el pasaje, responder por separado y comparar las pistas que encontró cada persona.

**La versión 1.5.0** añade [corazones persistentes y Puntos de Sala](docs/BALANCE.md). El juego incluye 3.000 preguntas en [Sala](docs/SALA.md) desde la revisión R005 e incorpora [música continua, efectos y controles de volumen](docs/AUDIO.md). Reta a tus amigos, compite en Eliminación o reúne a tu clan para alcanzar una meta entre todos. Las partidas de grupo admiten hasta diez participantes. Duelo y Rápida siguen siendo para dos.

**El parche 1.1.4** muestra los avisos activos en cada entrada al juego con un acceso directo a su detalle. El parche 1.1.3 permite pausar y ampliar los avisos de versiones desde Administración. El parche 1.1.2 incorpora el avance automático de los tutoriales y reinicia sus explicaciones para todas las cuentas. La [versión 1.1.0](docs/RELEASES.md) incorporó la Guía del Reino y los avisos de publicación.

**La versión 1.0.0 es el primer lanzamiento jugable.** La revisión R007 de la versión 1.6.0 incluye ocho libros completos hasta Rut y los primeros 15 niveles de 1 Samuel. Hay 255 niveles con 2.550 preguntas, incluidos 32 Desafíos de Sabiduría. El desarrollo continúa.

## Recorrido visual

<p align="center">
  <a href="docs/readme/inicio.png"><img src="docs/readme/inicio.png" width="31%" alt="Inicio con los accesos a Aventura, Sala, Eventos, Mi clan, Recompensas y La Palabra"></a>
  <a href="docs/readme/camino.png"><img src="docs/readme/camino.png" width="31%" alt="Peregrina en el nivel 4 del sendero de Génesis, junto al arca de Noé"></a>
  <a href="docs/readme/jugar.png"><img src="docs/readme/jugar.png" width="31%" alt="Pregunta sobre Génesis 6 con cuatro respuestas posibles y ayudas de campaña"></a>
</p>

<p align="center"><strong>Inicio · El Camino · Una partida en Génesis</strong><br>
<sub>Capturas a 390 × 844 px con un perfil de ejemplo. Toca una imagen para ampliarla.</sub></p>

| Icono | Cómo se juega |
| :---: | --- |
| <img src="imgs/mobile/icons/path-v1.webp" width="52" alt=""> | **Aventura.** Gana hasta tres estrellas por nivel. El sendero se vuelve dorado al avanzar y puedes regresar a un nivel para mejorar tu marca. |
| <img src="imgs/mobile/room-v2.webp" width="58" alt=""> | **Sala.** Crea una partida y comparte el código para que otras personas se unan desde sus dispositivos. |
| <img src="imgs/mobile/icons/profile-v1.webp" width="48" alt=""> | **Personajes y encuentros.** Conoce la historia de cada personaje, consulta cómo conseguirlo y descubre encuentros en el mapa. |
| <img src="imgs/mobile/icons/clan-v1.webp" width="46" alt=""> | **Comunidad.** Agrega amigos, funda un clan o únete a uno y sigue la clasificación de tu equipo. |
| <img src="imgs/mobile/icons/bible-v1.webp" width="45" alt=""> | **La Palabra.** Desde Inicio puedes leer el versículo del día y consultar su referencia bíblica. |

## Prueba un desafío

<img align="right" src="imgs/mobile/icons/wisdom-bolt-v1.svg" width="52" alt="Rayo de Sabiduría">

En el mapa, un rayo identifica los niveles con un **Desafío de Sabiduría**. Una de las diez preguntas te invita a conectar detalles de distintos pasajes. Este ejemplo pertenece al nivel 10 de Génesis.

> **Génesis 11:31 destaca la iniciativa de Taré. ¿Qué añade Esteban al recordar ese viaje en Hechos 7:2-4?**

- **A.** Taré había recibido en Ur la promesa de una nación para sí mismo.
- **B.** La muerte de Taré en Ur había obligado a Abraham a emprender el viaje.
- **C.** La familia había llegado a Canaán antes de recibir el llamado de Dios.
- **D.** Dios ya se había dado a conocer a Abraham antes de que viviera en Harán.

<details>
<summary><strong>Descubrir la respuesta y su explicación</strong></summary>

**D.** Génesis identifica a quien reúne a la familia para partir. Esteban se interesa por la iniciativa de Dios en Mesopotamia. Las dos perspectivas permiten distinguir quién encabezó el viaje familiar y a quién dirigió Dios su llamado.

[Ver la pregunta GEN-10-09 en el banco de Génesis](php/api/questions/antiguo/genesis.json)

</details>

## Estado de la campaña

**1.800 preguntas** en **180 niveles jugables**, con **20 desafíos de sabiduría** incluidos. La colección reúne **60 personajes publicados**.

### Preguntas por libro

| Libro | Niveles | Total |
| --- | ---: | ---: |
| Génesis | 1–30 | 300 |
| Éxodo | 31–60 | 300 |
| Levítico | 61–90 | 300 |
| Números | 91–120 | 300 |
| Deuteronomio | 121–150 | 300 |
| Josué | 151–180 | 300 |

La meta es cubrir **66 libros, 1.980 niveles y 19.800 preguntas**. Las cifras de esta edición proceden del [resumen de campaña](data/public-campaign.json) y del [catálogo de personajes](data/characters.json). Algunos personajes requieren completar libros que siguen en preparación.

### Qué ganas al avanzar

| Icono | Recurso y uso |
| :---: | --- |
| <img src="imgs/mobile/icons/ranking-v1.webp" width="50" alt=""> | **Puntos.** Determinan tu rango y tu puesto en el Salón de la Fama. |
| <img src="imgs/mobile/victory/star-v1.webp" width="46" alt=""> | **Experiencia.** La XP desbloquea premios del Pase del Reino que puedes consultar y reclamar. |
| <img src="imgs/mobile/vault/chest4.webp" width="58" alt=""> | **Sabiduría.** Con ella forjas llaves para abrir cofres. Cada cofre muestra sus posibles premios y probabilidades. |

## Instalación

### En el teléfono

Desde el sitio donde esté alojado el juego, abre **Información → Instalar el juego**. En Android puedes usar el aviso de instalación del navegador. En iPhone, abre la página en Safari y elige **Compartir → Añadir a pantalla de inicio**. Al abrir la aplicación instalada verás el acceso a tu cuenta.

La aplicación web progresiva (PWA) requiere HTTPS o `localhost`. Conserva una pantalla de reintento sin conexión. Para iniciar sesión, jugar y guardar el progreso necesitas conexión al servidor.

### En un entorno de desarrollo

> **Antes de empezar**<br>
> Necesitas una base de datos compatible con el esquema del juego. El repositorio incluye migraciones incrementales y preguntas en JSON. Para reconstruir una instalación completa necesitas también una copia privada del esquema base o un respaldo autorizado.

1. Prepara **Apache 2.4** con `mod_rewrite` y `AllowOverride All`, **PHP 8.2 o superior** con `mysqli`, `mysqlnd`, `mbstring` y `zlib`, y **MySQL o MariaDB**. El servidor integrado de PHP no procesa las reglas de Apache.
2. Coloca el proyecto en la carpeta pública del servidor, por ejemplo `C:\xampp\htdocs\juego`. Conserva los archivos ocultos `.htaccess`.
3. Importa el esquema en una base de pruebas. Revisa las [migraciones](php/migrations/) que correspondan a esa versión y haz un respaldo antes de aplicarlas.
4. [db.php](php/includes/db.php) usa la configuración de cada instalación. En XAMPP con localhost y los valores predeterminados basta con llamar `camino_al_reino` a la base. En el hosting, copia [db.example.php](php/includes/db.example.php) a `php/includes/db.local.php` y completa la copia privada. Las variables `CAR_DB_HOST`, `CAR_DB_NAME`, `CAR_DB_USER`, `CAR_DB_PASSWORD` y `CAR_DB_PORT` tienen prioridad. El archivo privado queda excluido de Git y del ZIP de publicación. Consérvalo al actualizar el servidor.
5. Abre `http://localhost/juego/info` para ver la presentación o `http://localhost/juego/` para iniciar sesión. Si eliges otra carpeta, ajusta la ruta.

### Verificación

Ejecuta desde la raíz del proyecto con Apache y la base de pruebas activos. En XAMPP puedes sustituir `php` por `C:\xampp\php\php.exe` si el ejecutable no está en el PATH.

```sh
php tests/routes.php http://localhost/juego/
php tests/content_progress.php
php tests/wisdom.php
php tests/releases.php
```

Estas comprobaciones cubren rutas y permisos, contenido jugable y desafíos de sabiduría. Otras pruebas pueden cambiar datos. Ejecútalas en un entorno aislado.

<details>
<summary><strong>Publicar en hosting Apache y preparar el respaldo</strong></summary>

Para actualizar una instalación existente, sigue el [flujo de publicaciones y avisos](docs/RELEASES.md). Prepara un único registro por despliegue y activa el historial al final.

1. Habilita la extensión ZIP de PHP y crea una carpeta de salida fuera del proyecto. Desde la raíz ejecuta `php tools/package-hosting.php "C:/ruta/de/salida"`.
2. Extrae el contenido del ZIP en el dominio o subdirectorio elegido. Conserva la configuración privada del servidor en cada actualización y activa HTTPS.
3. Traslada la base de datos por separado y comprueba los permisos de escritura que necesita el panel para catálogos, recursos de eventos y copias privadas de progreso.
4. Sustituye la URL del comando de rutas por la de tu instalación. Comprueba también el acceso, la sesión guardada, el panel y la instalación en un teléfono.

**Qué respaldar por separado.** Guarda una copia privada de la base de datos, la configuración local y el taller de arte `output/`. Las cuentas y partidas residen en la base de datos. El taller conserva originales y fuentes de diseño excluidos de Git y del ZIP.

**Instalación limpia.** Desde una instalación actualizada puedes generar un SQL para una base vacía con [export-clean-db.php](tools/export-clean-db.php). Recibe una ruta de salida privada y el correo del nuevo administrador como argumentos. La contraseña se proporciona por entrada estándar desde un gestor de secretos. El archivo contiene el esquema, los catálogos, los eventos, las reglas y el hash del administrador. Excluye cuentas de origen, partidas, sesiones e historiales personales. Conserva los JSON de preguntas en el despliegue porque la campaña combina MySQL y archivos. Para actualizar una base con jugadores utiliza las migraciones correspondientes.

Antes de subir cambios, revisa `git status` y `git diff --cached`. Mantén fuera de Git las credenciales, los volcados y los datos de jugadores. El banco de preguntas incluye las soluciones. Si deseas reservarlas para el equipo editorial, mantén privado el repositorio.

</details>

## Arquitectura

La aplicación sirve las páginas con PHP y usa JavaScript y CSS para la interfaz móvil. Apache dirige las rutas públicas al controlador de entrada. El servidor valida sesiones, permisos, progreso y recompensas.

- [index.php](index.php) · [.htaccess](.htaccess) · [app/routes.php](app/routes.php) — Entrada HTTP, reescrituras y lista de páginas permitidas.
- [app/pages/](app/pages/) · [app/eventos/](app/eventos/) · [includes/](includes/) — Pantallas, detalles de eventos, plantillas y barras del juego.
- [admin/](admin/) — Gestión de jugadores, clanes, economía, eventos y contenido.
- [php/api/](php/api/) · [php/includes/](php/includes/) — Operaciones del juego, preguntas y lógica del servidor.
- [data/](data/) — Catálogos, configuración y avance editorial de la campaña.
- [imgs/](imgs/) · [sonidos/](sonidos/) · [css/](css/) · [js/](js/) — Arte, audio, estilos e interacciones.
- [manifest.webmanifest](manifest.webmanifest) · [service-worker.js](service-worker.js) — Identidad, inicio y caché de la PWA.
- [sql/](sql/) · [php/migrations/](php/migrations/) — Cambios incrementales de base de datos.
- [tests/](tests/) · [tools/](tools/) · [docs/](docs/) — Pruebas, empaquetado y guías del proyecto.

<details>
<summary><strong>Rutas y compatibilidad</strong></summary>

Las rutas se resuelven respecto a la carpeta de instalación. La PWA arranca en `./` y conserva `./index.php` como identificador para instalaciones anteriores.

| Área | Rutas |
| --- | --- |
| Presentación y acceso | `info`, `descarga`, `documentacion`, `entrar`, `registro` |
| Jugador | `inicio`, `perfil`, `ajustes`, `premios` |
| Partidas y comunidad | `camino`, `jugar`, `combate`, `clanes`, `comunidad`, `ranking`, `eventos`, `eventos/detalle?id=1` |
| Administración | `admin/`, `admin/usuarios`, `admin/design-studio` |

Las visitas GET a las páginas antiguas conservan la consulta al redirigirse. Los formularios antiguos conservan el cuerpo del POST. Para añadir una página, registra su ruta en `app/routes.php` y coloca la vista en `app/pages/`. Evita nombres de carpetas físicas y usa enlaces relativos sin barra inicial.

</details>

## Documentación

La [Guía del Reino](app/pages/documentation.php) está en `/documentacion` dentro de la instalación. Desde Ajustes se puede consultar el historial por versión, explorar la campaña y volver a ver los anuncios.

- **Publicaciones** · [Versionamiento y avisos del servidor](docs/RELEASES.md) · [Historial de cambios](data/releases.json)
- **Contenido bíblico** · [Progreso editorial](docs/CONTENT_PROGRESS.md) · [Historias vivientes](docs/HISTORIAS_VIVIENTES.md) · [Resultados de nivel](docs/VICTORY_RESULTS.md)
- **Diseño y sonido** · [Game UI Kit](docs/GAME_UI_KIT.md) · [Colección de personajes](docs/CHARACTER_COLLECTION_V2.md) · [Audio](docs/GAME_AUDIO_KIT.md) · [Voces](docs/VOICE_KIT.md)
- **Progresión** · [Economía](docs/GAME_ECONOMY_PROGRESSION.md) · [Logros](docs/ACHIEVEMENTS.md) · [Premios](docs/REWARDS_V3.md) · [Tesoros de Sabiduría](docs/WISDOM_TREASURES.md)
- **Administración** · [Jugadores](docs/PLAYER_CENTER.md) · [Clanes y economía](docs/CLANS_ECONOMY.md) · [Disciplina](docs/DISCIPLINE.md) · [Auditoría del repositorio](docs/AUDITORIA_REPOSITORIO.md)

## Autoría

<div align="center">

Desarrollado por<br>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="imgs/mobile/studio/deklan-studio.svg#inverse">
  <img src="imgs/mobile/studio/deklan-studio.svg" alt="DEKLAN STUDIO" width="184">
</picture>

Software Development · Technology · Digital Experiences

**Neyller Castro** · 2026

[Versión 1.6.0](data/releases.json) · Guía y novedades del Reino

[Volver al inicio](#camino-al-reino)

</div>

## Producción de voces

[Guías y voces del Camino](docs/GUIAS_Y_VOCES.md) explica cómo cargar, ensayar, publicar y recuperar narraciones desde el Estudio de tutoriales y el Estudio Narrativo.
