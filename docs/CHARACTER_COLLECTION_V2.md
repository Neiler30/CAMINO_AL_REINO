# Colección de personajes V2

## Alcance y producción

El catálogo jugable incluye dos guías, 38 personajes del Antiguo Testamento y 20 del Nuevo. Las 60 fichas cuentan con cuerpo, retrato y animación en reposo. Los retratos también sirven de miniatura. El número de fichas puede crecer. La rareza mide dificultad de adquisición y carece de efectos sobre el juego o sobre el valor espiritual de las personas.

Los nueve compañeros nuevos del Pentateuco tienen objetivos con preguntas disponibles en la campaña. En la revisión inicial, los otros 35 ya tenían arte y metas evaluables, con preguntas pendientes para alcanzar sus objetivos. El indicador «Campaña pendiente» comprueba si hay diez preguntas en el nivel mínimo que exigiría cada meta usando SQL y los JSON de respaldo. Es una señal editorial, no una auditoría de todos los capítulos. El progreso ya ganado prevalece. El módulo de Contenido sigue siendo la referencia para la auditoría detallada.

### Rarezas y decisiones editoriales

| Nombre | Marco | Tinta | Sello | Fichas |
|---|---|---|---|---|
| Común | #bbc9d9 | #39516a | Concha del peregrino | 2 |
| Poco común | #71df97 | #146039 | Semilla de vida | 13 |
| Raro | #66caff | #075598 | Gota de zafiro | 23 |
| Épico | #d29bff | #682b9b | Amatista alada | 16 |
| Legendario | #ffce53 | #854105 | Corona del Reino | 6 |

Se respetó el reparto individual del encargo. El resumen pedía 14 poco comunes y 15 épicos. Para alcanzar esa distribución habría que reclasificar una ficha épica. Conviene conservar los nombres y dificultades actuales hasta decidirlo. Tampoco se cambiaron los requisitos originales. Hay dos diferencias de dificultad que merecen una revisión editorial.

- José exige 90 estrellas en Génesis, más que las 80 de Jacob. Se propone estudiar su paso a épico.
- Rut y Moisés exigen completar sus libros al igual que Ester, clasificada como rara. Se propone valorar a Ester como poco común si se mide solo el esfuerzo dentro del libro. El acceso más tardío a Ester también puede justificar su rareza.
- Pedro conserva su meta inactiva. No se otorga por nivel mientras el logro siga pendiente.

### Catálogo y tabla de adquisición

La tabla registra la propuesta implementada. Cada objetivo se evalúa por separado. El panel refleja los cambios posteriores del catálogo y las definiciones de la base de datos. El porcentaje de una meta múltiple indica la parte menos avanzada. «Oro» exige las 90 estrellas del libro.

#### Original

| Nº | Personaje | Rareza | Objetivo |
|---|---|---|---|
| 1 | Peregrino | Común | Inicial |
| 2 | Peregrina | Común | Inicial |
| 3 | Noé | Poco común | Primer gran viaje · 30 niveles |
| 4 | Abraham | Raro | Explorador · 100 niveles |
| 5 | Sara | Raro | Perseverancia · 30 días consecutivos |
| 6 | José, hijo de Jacob | Raro | Los sueños del comienzo · 30 niveles y 90 estrellas en Génesis |
| 7 | Moisés | Poco común | Medallón de Éxodo · completar el libro |
| 8 | Josué | Raro | Gran viajero · 300 niveles |
| 9 | Rut | Poco común | Medallón de Rut · completar el libro |
| 10 | David | Épico | Horizonte brillante · 500 estrellas |
| 11 | Salomón | Legendario | Guardián del conocimiento · 15 000 de sabiduría ganada |
| 12 | Ester | Raro | Medallón de Ester · completar el libro |
| 13 | Daniel | Épico | Dominio absoluto · 30 niveles nuevos perfectos consecutivos |
| 14 | María, madre de Jesús | Épico | Evangelios · completar los cuatro |
| 15 | Pedro | Épico | Gran competidor · 50 victorias, pendiente de activación |
| 16 | Pablo | Legendario | Escriba · 750 niveles |

#### Patriarcas y Pentateuco

| Nº | Personaje | Rareza | Objetivo |
|---|---|---|---|
| 17 | Adán | Raro | Supera 16 niveles de Génesis |
| 18 | Eva | Raro | Consigue 45 estrellas en Génesis |
| 19 | Abel | Poco común | Supera 4 niveles de Génesis |
| 20 | Isaac | Raro | Supera 24 niveles de Génesis |
| 21 | Rebeca | Poco común | Supera 9 niveles de Génesis |
| 22 | Jacob | Épico | Consigue 80 estrellas en Génesis |
| 23 | Raquel | Poco común | Supera 12 niveles de Génesis |
| 24 | Aarón | Raro | Completa Levítico |
| 25 | Miriam | Raro | Consigue 65 estrellas en Éxodo |

#### Históricos

| Nº | Personaje | Rareza | Objetivo |
|---|---|---|---|
| 26 | Débora | Épico | Consigue 84 estrellas en Jueces |
| 27 | Gedeón | Raro | Supera 20 niveles de Jueces |
| 28 | Sansón | Épico | Completa Jueces · Consigue 75 estrellas en Jueces |
| 29 | Noemí | Poco común | Supera 5 niveles de Rut |
| 30 | Booz | Poco común | Supera 12 niveles de Rut |
| 31 | Ana, madre de Samuel | Poco común | Supera 6 niveles de 1 Samuel |
| 32 | Samuel | Épico | Consigue 82 estrellas en 1 Samuel |
| 33 | Jonatán | Raro | Supera 23 niveles de 1 Samuel |
| 34 | Nehemías | Raro | Completa Nehemías |

#### Profetas y sabiduría

| Nº | Personaje | Rareza | Objetivo |
|---|---|---|---|
| 35 | Job | Épico | Completa Job · Consigue 80 estrellas en Job |
| 36 | Elías | Legendario | Consigue 90 estrellas en 1 Reyes |
| 37 | Eliseo | Épico | Consigue 82 estrellas en 2 Reyes |
| 38 | Isaías | Legendario | Consigue 90 estrellas en Isaías |
| 39 | Jeremías | Épico | Consigue 81 estrellas en Jeremías |
| 40 | Ezequiel | Épico | Consigue 83 estrellas en Ezequiel |
| 41 | Jonás | Raro | Completa Jonás |
| 42 | Esdras | Raro | Completa Esdras |
| 43 | Mardoqueo | Raro | Consigue 62 estrellas en Ester |

#### Nuevo Testamento

| Nº | Personaje | Rareza | Objetivo |
|---|---|---|---|
| 44 | Juan el Bautista | Legendario | Consigue 90 estrellas en Mateo · Consigue 90 estrellas en Lucas |
| 45 | José de Nazaret | Raro | Supera 18 niveles de Mateo |
| 46 | Elisabet | Poco común | Supera 5 niveles de Lucas |
| 47 | Juan el apóstol | Legendario | Consigue oro en los cuatro Evangelios |
| 48 | Mateo | Épico | Consigue 82 estrellas en Mateo |
| 49 | Lucas | Épico | Completa Lucas · Completa Hechos |
| 50 | Marcos | Raro | Supera 24 niveles de Marcos |
| 51 | Andrés | Raro | Supera 16 niveles de Juan |
| 52 | Tomás | Raro | Consigue 65 estrellas en Juan |
| 53 | María Magdalena | Épico | Consigue 85 estrellas en Juan |
| 54 | Marta | Poco común | Supera 12 niveles de Lucas |
| 55 | Lázaro | Raro | Supera 22 niveles de Juan |
| 56 | Esteban | Épico | Consigue 83 estrellas en Hechos |
| 57 | Bernabé | Raro | Supera 18 niveles de Hechos |
| 58 | Timoteo | Raro | Supera 25 niveles de 1 Timoteo |
| 59 | Silas | Poco común | Supera 12 niveles de Hechos |
| 60 | Lidia | Poco común | Supera 6 niveles de Hechos |

## Arte y puesta en escena

El [Game UI Kit](GAME_UI_KIT.md) y el [Estudio de Diseño](../admin/design-studio.php#animation) conservan la referencia visual. La iluminación llega desde arriba a la izquierda. Usar siluetas reconocibles, ojos grandes, manos y objetos cercanos al cuerpo, contornos cálidos y pies a la misma altura. Las vestimentas y el tono de personalidad son decisiones de ilustración. La ficha distingue la biografía respaldada por pasajes de esas decisiones. Los guías son creaciones originales. Se indica la atribución tradicional de Lucas. Ejemplos de consulta para las fichas de Rebeca, Tomás y Lidia en [Génesis 24](https://www.biblegateway.com/passage/?search=G%C3%A9nesis+24&version=RVR1960), [Juan 20](https://www.biblegateway.com/passage/?search=Juan+20&version=RVR1960) y [Hechos 16](https://www.biblegateway.com/passage/?search=Hechos+16&version=RVR1960).

- En `output/mobile/characters/collection-v2` se guardan la referencia de los 16 originales, las láminas transparentes de ImageGen en `sources`, el texto de generación y la correspondencia de cada fila en `production.json`. Es un manifiesto de producción, fuera del juego.
- Para volver a empaquetar con Chrome y Playwright disponibles, ejecutar `node output/mobile/characters/collection-v2/pack.cjs`. Admite índices de lámina opcionales desde 0. Detecta siluetas conectadas, centra los pies en la línea 426, normaliza la altura y extrae el rostro. Revisar los recortes antes de publicar. En una actualización visual versionar los nombres para evitar cachés antiguas.
- En `imgs/mobile/characters`, cada ID usa `{id}-still-v1.webp` (320 × 440), `{id}-portrait-v1.webp` (128 × 128) y `{id}-idle-v1.webp` (1280 × 880). Los nuevos atlas combinan cuatro dibujos originales en una secuencia de ocho celdas con reposo, parpadeo, mirada y gesto. Se conservan los atlas originales. Las marchas son opcionales. Los 44 nuevos carecen de marcha y de grabación de voz. La figura estática sirve en el mapa.
- El selector carga solo el atlas visible. El caché de IdleStage admite dos atlas y cuatro figuras. Con ahorro de datos o movimiento reducido se muestra la figura estática. Los retratos de la galería tienen carga diferida.
- `css/companions.css` y `js/characters/reveal.js` dibujan la insignia, el marco, la luz y la celebración tanto en perfil como en Logros. El motivo musical sube de una a seis notas según la rareza y respeta el ajuste de sonido. Las dos rarezas superiores añaden destellos. La animación se omite con movimiento reducido.

## Datos, administración y seguridad

1. `data/characters.json` contiene el registro único. Conservar el ID aunque cambie el nombre. El orden comienza en cero. Las fichas contienen pack, testamento, categoría, descripción, historia, referencias, personalidad interpretativa, estado de voz y recursos. `roles` contiene el papel jugable. Las voces de los guías están en `data/character-voices.json`. `data/character-rarities.json` define los colores y sellos. Los estados de producción son `pending`, `production` y `ready`. La publicación se controla por separado.
2. En Administración → Personajes se puede filtrar, comprobar los tres archivos obligatorios, editar una ficha, previsualizar su idle, publicar y conceder a un jugador. Despublicar mantiene las adquisiciones. La vista administrativa permite equipar personajes publicados sin crear concesiones por probarlos.
3. `php/includes/characters.php` conserva las concesiones de `user_characters`, premios de avatar antiguos e iniciales. Para las fichas originales, las definiciones activas o pendientes de `official-v2` prevalecen sobre las condiciones históricas de respaldo. Se reclama mediante `ach_claim`. La colección histórica de la política de logros conserva su conjunto original de 16. No se ha resembrado la base de datos.
4. Las metas nuevas son de tipo `milestone`. Se evalúan con `ach_campaign_metrics` y `ach_condition` sobre los mejores resultados por nivel, incluidas medias estrellas. No se crean otros 44 trofeos ni se reescriben recompensas ya reclamadas. Al pulsar «Reclamar y elegir», `php/api/save_avatar.php` comprueba sesión, origen y CSRF. `character_equip` bloquea la fila del jugador, reevalúa, registra la propiedad con origen `achievement` y equipa en la misma transacción. La clave jugador/personaje impide duplicados. Abrir la pantalla no concede nada.
5. La biografía, las referencias y los recursos se pueden reutilizar por ID en escenas futuras. La propiedad no depende de un encuentro. No hay diálogos nuevos, ayudas ni personajes exclusivamente narrativos. No incluir a Jesucristo entre los coleccionables.
6. Prueba de regresión con `php tests/character_collection_v2.php` en CLI y una base local con el esquema del juego. Utiliza tablas temporales que solo existen durante esa conexión. Revisar el selector en 320, 390, 430 px y escritorio, con y sin movimiento, al modificar los estilos.

Ver los tamaños y las fuentes de los [emblemas y fichas ilustradas](GAME_UI_KIT.md#emblemas-y-fichas-ilustradas).

## Presentación y recuperación

Al reclamar, la carta muestra la ilustración estática de la ficha y el emblema de su rareza. Al terminar se puede equipar o continuar. La adquisición queda confirmada antes de la animación. El perfil y el salón comparten la misma presentación. El servidor distingue reclamar, equipar un personaje propio y selección anterior. [Detalles de la presentación](REWARD_SHOW.md) y [reapertura administrativa](PLAYER_CENTER.md#quitar-todos-los-premios-de-un-jugador).
