# Salón de Logros · catálogo oficial y organización definitiva

Auditoría del 12 de diciembre de 2026. Fuente editorial: especificación V2 y ampliación «Organización definitiva». Los 249 registros archivados no se usan como fuente del catálogo.

**228 logros oficiales · 189 activos · 39 pendientes · 66 medallones · 18 áreas visibles.** Eventos/temporadas permanece reservado. Hay 14 personajes asociados a logros: 13 con desbloqueo activo, Pedro pendiente de resultados competitivos verificados; Peregrino y Peregrina son iniciales. José ya tiene assets y está funcional.

## Resultado de la auditoría

Se compararon individualmente las 228 definiciones de la base de datos contra la semilla oficial (nombre, categoría, familia, condición, rareza, premio, activación y recurso), con 2498 verificaciones. Además, 107 nombres de las tablas oficiales se cotejaron directamente con el documento del propietario; informe de cotejo en `output/achievements/v2/official-table-comparison.json`.

| Área | Total | Activos | Pendientes |
|---|---:|---:|---:|
| Constancia | 8 | 6 | 2 |
| Días de aventura | 16 | 16 | 0 |
| El Camino | 13 | 10 | 3 |
| Coleccionista de estrellas | 11 | 8 | 3 |
| Camino de excelencia | 8 | 6 | 2 |
| Excelencia acumulada | 11 | 11 | 0 |
| Precisión | 6 | 6 | 0 |
| Puntos | 10 | 10 | 0 |
| Experiencia | 7 | 0 | 7 |
| Sabiduría | 8 | 8 | 0 |
| Conocimiento bíblico | 15 | 5 | 10 |
| Colección bíblica | 67 | 67 | 0 |
| Grandes colecciones | 18 | 18 | 0 |
| Personajes | 5 | 5 | 0 |
| Personalización | 6 | 3 | 3 |
| Comunidad | 4 | 3 | 1 |
| Competición | 8 | 0 | 8 |
| Misterios del Camino | 7 | 7 | 0 |
| Eventos y temporadas | 0 | 0 | 0 |

## Familias solicitadas

- Inicio de sesión: 8 metas (3, 7, 14, 30, 60, 90, 180, 365 días).
- Actividad real: 16 metas nuevas, 8 de días acumulados y 8 de mejor racha; la racha actual se muestra junto al récord. No se crea una tercera entrega duplicada por el mismo récord.
- Niveles superados: 13 metas, hasta 1.980.
- Estrellas: 11 metas, hasta 5.940; mejores resultados y medias estrellas.
- Niveles perfectos consecutivos: 8 metas, hasta 200.
- Niveles perfectos acumulados: 7 metas propias; la octava presentación final (1.980 perfectos) comparte La gran perfección.
- Mejoras de puntuación: 4 metas; recuperación, libros sin repetir y primeras finalizaciones perfectas se conservan en Misterios.
- Respuestas correctas consecutivas: 6 metas.
- Colección bíblica: 66 medallones y una meta adicional de José, no 67 medallones.
- Grandes colecciones: 12 grupos consultables. Hay 18 trofeos propios; Hechos/Apocalipsis comparten su medallón, Biblia completa comparte las metas finales.
- Misterios: 7 definiciones propias y 2 presentaciones compartidas (Camino de oro y Colección perfecta), sin una segunda entrega.

## Requisitos de personaje

| Personaje | Logro | Condición | Activación |
|---|---|---|---|
| Noé | Primer gran viaje | Supera 30 niveles diferentes de la campaña. Repetir un nivel no aumenta el total. | Activo |
| Abraham | Explorador | Supera 100 niveles diferentes de la campaña. Repetir un nivel no aumenta el total. | Activo |
| Josué | Gran viajero | Supera 300 niveles diferentes de la campaña. Repetir un nivel no aumenta el total. | Activo |
| Pablo | Escriba | Supera 750 niveles diferentes de la campaña. Repetir un nivel no aumenta el total. | Activo |
| Sara | Perseverancia | Entra a Camino al Reino durante 30 días consecutivos. | Activo |
| Daniel | Dominio absoluto | Supera 30 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino. | Activo |
| David | Horizonte brillante | Acumula 500 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas. | Activo |
| Salomón | Guardián del conocimiento | Gana 15.000 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas. | Activo |
| Moisés | Medallón de Éxodo | Supera 30 niveles de Éxodo. | Activo |
| Rut | Medallón de Rut | Supera 30 niveles de Rut. | Activo |
| Ester | Medallón de Ester | Supera 30 niveles de Ester. | Activo |
| María | Evangelios | Completa los 4 libros de esta colección, superando sus 30 niveles. | Activo |
| Pedro | Gran competidor | Gana 50 partidas multijugador válidas y verificadas. | Pendiente |
| José | Los sueños del comienzo | Supera 30 niveles de Génesis. Además, Reúne 90 estrellas entre tus mejores resultados de Génesis. | Activo |

## Definiciones individuales

Todos los premios incluyen una distinción permanente para la vitrina. Las rarezas miden dificultad o importancia; los metales del medallón indican evolución, no rareza. Las rutas actuales son placeholders verificados; el arte definitivo está planificado en `data/achievement-assets.json`.

### Constancia

Entra cada día. Tu racha de acceso se guarda independientemente de las partidas.

#### El comienzo

- ID estable: `login_best-3` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 3 días consecutivos.
- Rareza: Común.
- Premio: Insignia (el-comienzo).
- Estado: Activo.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-3-v1.webp` (no generado).

#### Una semana de camino

- ID estable: `login_best-7` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 7 días consecutivos.
- Rareza: Común.
- Premio: Trofeo (activity_best-7); 20 XP.
- Estado: Activo.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-7-v1.webp` (no generado).

#### Paso firme

- ID estable: `login_best-14` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 14 días consecutivos.
- Rareza: Poco común.
- Premio: Trofeo (activity_best-14).
- Estado: Activo.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-14-v1.webp` (no generado).

#### Perseverancia

- ID estable: `login_best-30` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 30 días consecutivos.
- Rareza: Raro.
- Premio: Trofeo (activity_best-30); Personaje: Sara.
- Estado: Activo.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-30-v1.webp` (no generado).

#### Caminante constante

- ID estable: `login_best-60` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 60 días consecutivos.
- Rareza: Poco común.
- Premio: Trofeo (activity_best-60); Marco (caminante-constante) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-60-v1.webp` (no generado).

#### Disciplina

- ID estable: `login_best-90` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 90 días consecutivos.
- Rareza: Poco común.
- Premio: Trofeo (activity_best-90); Título: Disciplina.
- Estado: Activo.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-90-v1.webp` (no generado).

#### Viajero incansable

- ID estable: `login_best-180` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 180 días consecutivos.
- Rareza: Raro.
- Premio: Trofeo (activity_best-180); Skin (activity_best-180) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-180-v1.webp` (no generado).

#### Un año en el camino

- ID estable: `login_best-365` · familia: `login_best`.
- Requisito: Entra a Camino al Reino durante 365 días consecutivos.
- Rareza: Legendario.
- Premio: Trofeo (activity_best-365).
- Estado: Activo.
- Métrica: `login_best`.
- Asset provisional: `imgs/mobile/icons/events-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/days/login_best-365-v1.webp` (no generado).

### Días de aventura

Jugar cuenta: completa al menos un nivel válido en el día. Entrar sin jugar no aumenta estos registros.

#### Un día más de aventura

- ID estable: `activity_total-3` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 3 días distintos. No tienen que ser consecutivos.
- Rareza: Común.
- Premio: Insignia (activity_total-3).
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-3-v1.webp` (no generado).

#### Siete días de historias

- ID estable: `activity_total-7` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 7 días distintos. No tienen que ser consecutivos.
- Rareza: Común.
- Premio: Insignia (activity_total-7).
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-7-v1.webp` (no generado).

#### Aprender es avanzar

- ID estable: `activity_total-14` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 14 días distintos. No tienen que ser consecutivos.
- Rareza: Poco común.
- Premio: Trofeo (activity_total-14).
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-14-v1.webp` (no generado).

#### Treinta jornadas

- ID estable: `activity_total-30` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 30 días distintos. No tienen que ser consecutivos.
- Rareza: Raro.
- Premio: Trofeo (activity_total-30); Título: Jornadas de aventura.
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-30-v1.webp` (no generado).

#### Huellas de aprendizaje

- ID estable: `activity_total-60` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 60 días distintos. No tienen que ser consecutivos.
- Rareza: Raro.
- Premio: Trofeo (activity_total-60).
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-60-v1.webp` (no generado).

#### Noventa aventuras

- ID estable: `activity_total-90` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 90 días distintos. No tienen que ser consecutivos.
- Rareza: Épico.
- Premio: Trofeo (activity_total-90).
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-90-v1.webp` (no generado).

#### Una larga travesía

- ID estable: `activity_total-180` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 180 días distintos. No tienen que ser consecutivos.
- Rareza: Épico.
- Premio: Trofeo (activity_total-180).
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-180-v1.webp` (no generado).

#### 365 días de descubrimientos

- ID estable: `activity_total-365` · familia: `activity_total`.
- Requisito: Completa al menos un nivel válido en 365 días distintos. No tienen que ser consecutivos.
- Rareza: Legendario.
- Premio: Trofeo (activity_total-365); Título: Un año descubriendo.
- Estado: Activo.
- Métrica: `activity_total`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_total-365-v1.webp` (no generado).

#### Aventura encendida

- ID estable: `activity_best-3` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 3 días consecutivos.
- Rareza: Común.
- Premio: Insignia (activity_best-3).
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-3-v1.webp` (no generado).

#### La llama sigue viva

- ID estable: `activity_best-7` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 7 días consecutivos.
- Rareza: Común.
- Premio: Insignia (activity_best-7).
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-7-v1.webp` (no generado).

#### Ritmo de explorador

- ID estable: `activity_best-14` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 14 días consecutivos.
- Rareza: Poco común.
- Premio: Trofeo (activity_best-14).
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-14-v1.webp` (no generado).

#### Un mes en marcha

- ID estable: `activity_best-30` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 30 días consecutivos.
- Rareza: Raro.
- Premio: Trofeo (activity_best-30); Título: Explorador de cada día.
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-30-v1.webp` (no generado).

#### Fuego constante

- ID estable: `activity_best-60` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 60 días consecutivos.
- Rareza: Raro.
- Premio: Trofeo (activity_best-60).
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-60-v1.webp` (no generado).

#### Siempre en marcha

- ID estable: `activity_best-90` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 90 días consecutivos.
- Rareza: Épico.
- Premio: Trofeo (activity_best-90).
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-90-v1.webp` (no generado).

#### La llama del viajero

- ID estable: `activity_best-180` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 180 días consecutivos.
- Rareza: Épico.
- Premio: Trofeo (activity_best-180).
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-180-v1.webp` (no generado).

#### Un año de aventura

- ID estable: `activity_best-365` · familia: `activity_best`.
- Requisito: Completa al menos un nivel válido cada día durante 365 días consecutivos.
- Rareza: Legendario.
- Premio: Trofeo (activity_best-365); Título: Fuego de la aventura.
- Estado: Activo.
- Métrica: `activity_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/activity/activity_best-365-v1.webp` (no generado).

### El Camino

Niveles diferentes superados a lo largo de los 66 libros. Repetir uno no suma otro nivel.

#### Primer paso

- ID estable: `levels-1` · familia: `levels`.
- Requisito: Supera 1 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Común.
- Premio: Insignia (primer-paso).
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-1-v1.webp` (no generado).

#### Aprendiz

- ID estable: `levels-10` · familia: `levels`.
- Requisito: Supera 10 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Común.
- Premio: Trofeo (levels-10); 20 XP.
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-10-v1.webp` (no generado).

#### Primer gran viaje

- ID estable: `levels-30` · familia: `levels`.
- Requisito: Supera 30 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Raro.
- Premio: Trofeo (levels-30); Personaje: Noé.
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-30-v1.webp` (no generado).

#### Caminante

- ID estable: `levels-50` · familia: `levels`.
- Requisito: Supera 50 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Poco común.
- Premio: Trofeo (levels-50).
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-50-v1.webp` (no generado).

#### Explorador

- ID estable: `levels-100` · familia: `levels`.
- Requisito: Supera 100 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Raro.
- Premio: Trofeo (levels-100); Personaje: Abraham.
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-100-v1.webp` (no generado).

#### Aventurero

- ID estable: `levels-200` · familia: `levels`.
- Requisito: Supera 200 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Poco común.
- Premio: Trofeo (levels-200); Marco (levels-200) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-200-v1.webp` (no generado).

#### Gran viajero

- ID estable: `levels-300` · familia: `levels`.
- Requisito: Supera 300 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Raro.
- Premio: Trofeo (levels-300); Personaje: Josué.
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-300-v1.webp` (no generado).

#### Estudioso

- ID estable: `levels-500` · familia: `levels`.
- Requisito: Supera 500 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Raro.
- Premio: Trofeo (levels-500); Título: Estudioso.
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-500-v1.webp` (no generado).

#### Escriba

- ID estable: `levels-750` · familia: `levels`.
- Requisito: Supera 750 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Raro.
- Premio: Trofeo (levels-750); Personaje: Pablo.
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-750-v1.webp` (no generado).

#### Mitad del camino

- ID estable: `levels-990` · familia: `levels`.
- Requisito: Supera 990 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Épico.
- Premio: Trofeo (levels-990).
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-990-v1.webp` (no generado).

#### Viajero extraordinario

- ID estable: `levels-1250` · familia: `levels`.
- Requisito: Supera 1.250 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Épico.
- Premio: Trofeo (levels-1250); Skin (levels-1250) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-1250-v1.webp` (no generado).

#### Guardián de las Escrituras

- ID estable: `levels-1500` · familia: `levels`.
- Requisito: Supera 1.500 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Legendario.
- Premio: Trofeo (levels-1500); Marco (levels-1500) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-1500-v1.webp` (no generado).

#### Camino al Reino

- ID estable: `levels-1980` · familia: `levels`.
- Requisito: Supera 1.980 niveles diferentes de la campaña. Repetir un nivel no aumenta el total.
- Rareza: Legendario.
- Premio: Trofeo (levels-1980).
- Estado: Activo.
- Métrica: `levels`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/path/levels-1980-v1.webp` (no generado).

### Coleccionista de estrellas

Conserva tu mejor resultado por nivel. Cada media estrella cuenta.

#### Primer resplandor

- ID estable: `stars-10` · familia: `stars`.
- Requisito: Acumula 10 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Común.
- Premio: Insignia (primer-resplandor).
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-10-v1.webp` (no generado).

#### Luz creciente

- ID estable: `stars-50` · familia: `stars`.
- Requisito: Acumula 50 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Común.
- Premio: Trofeo (stars-50); 20 XP.
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-50-v1.webp` (no generado).

#### Camino iluminado

- ID estable: `stars-100` · familia: `stars`.
- Requisito: Acumula 100 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Común.
- Premio: Trofeo (stars-100).
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-100-v1.webp` (no generado).

#### Coleccionista de estrellas

- ID estable: `stars-250` · familia: `stars`.
- Requisito: Acumula 250 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Poco común.
- Premio: Trofeo (stars-250); Marco (stars-250) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-250-v1.webp` (no generado).

#### Horizonte brillante

- ID estable: `stars-500` · familia: `stars`.
- Requisito: Acumula 500 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Raro.
- Premio: Trofeo (stars-500); Personaje: David.
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-500-v1.webp` (no generado).

#### Mil luces

- ID estable: `stars-1000` · familia: `stars`.
- Requisito: Acumula 1.000 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Poco común.
- Premio: Trofeo (stars-1000); Título: Mil luces.
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-1000-v1.webp` (no generado).

#### Resplandor del camino

- ID estable: `stars-2000` · familia: `stars`.
- Requisito: Acumula 2.000 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Épico.
- Premio: Trofeo (stars-2000).
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-2000-v1.webp` (no generado).

#### Gran lumbrera

- ID estable: `stars-3000` · familia: `stars`.
- Requisito: Acumula 3.000 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Raro.
- Premio: Trofeo (stars-3000); Skin (stars-3000) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-3000-v1.webp` (no generado).

#### Constelación

- ID estable: `stars-4000` · familia: `stars`.
- Requisito: Acumula 4.000 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Legendario.
- Premio: Trofeo (stars-4000); Marco (stars-4000) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-4000-v1.webp` (no generado).

#### Luz extraordinaria

- ID estable: `stars-5000` · familia: `stars`.
- Requisito: Acumula 5.000 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Legendario.
- Premio: Trofeo (stars-5000); Título: Luz extraordinaria.
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-5000-v1.webp` (no generado).

#### La gran perfección

- ID estable: `stars-5940` · familia: `stars`.
- Requisito: Acumula 5.940 estrellas en la campaña. Solo cuenta tu mejor resultado de cada nivel, incluidas las medias estrellas.
- Rareza: Legendario.
- Premio: Trofeo (stars-5940).
- Estado: Activo.
- Métrica: `stars`.
- Asset provisional: `imgs/mobile/icons/crown-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/stars/stars-5940-v1.webp` (no generado).

### Camino de excelencia

Primeras finalizaciones perfectas, en orden y sin interrupciones. Una mejora posterior no cambia esta racha.

#### Buen comienzo

- ID estable: `perfect_best-3` · familia: `perfect_best`.
- Requisito: Supera 3 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Común.
- Premio: Trofeo (perfect_best-3); 20 XP.
- Estado: Activo.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-3-v1.webp` (no generado).

#### Paso brillante

- ID estable: `perfect_best-5` · familia: `perfect_best`.
- Requisito: Supera 5 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Común.
- Premio: Insignia (paso-brillante).
- Estado: Activo.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-5-v1.webp` (no generado).

#### Camino de excelencia

- ID estable: `perfect_best-10` · familia: `perfect_best`.
- Requisito: Supera 10 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Común.
- Premio: Trofeo (perfect_best-10).
- Estado: Activo.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-10-v1.webp` (no generado).

#### Imparable

- ID estable: `perfect_best-20` · familia: `perfect_best`.
- Requisito: Supera 20 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Poco común.
- Premio: Trofeo (perfect_best-20); Marco (imparable) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-20-v1.webp` (no generado).

#### Dominio absoluto

- ID estable: `perfect_best-30` · familia: `perfect_best`.
- Requisito: Supera 30 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Raro.
- Premio: Trofeo (perfect_best-30); Personaje: Daniel.
- Estado: Activo.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-30-v1.webp` (no generado).

#### Mente brillante

- ID estable: `perfect_best-50` · familia: `perfect_best`.
- Requisito: Supera 50 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Épico.
- Premio: Trofeo (perfect_best-50); Título: Mente brillante.
- Estado: Activo.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-50-v1.webp` (no generado).

#### Excelencia extraordinaria

- ID estable: `perfect_best-100` · familia: `perfect_best`.
- Requisito: Supera 100 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Legendario.
- Premio: Trofeo (perfect_best-100).
- Estado: Activo.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-100-v1.webp` (no generado).

#### Maestro del camino

- ID estable: `perfect_best-200` · familia: `perfect_best`.
- Requisito: Supera 200 niveles distintos y consecutivos de la campaña con tres estrellas en su primera finalización, siguiendo el orden del Camino.
- Rareza: Legendario.
- Premio: Trofeo (perfect_best-200); Skin (perfect_best-200) [pendiente].
- Estado: Pendiente. Recompensa de personalización pendiente de implementación y arte.
- Métrica: `perfect_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_best-200-v1.webp` (no generado).

### Excelencia acumulada

Cada nivel dominado y cada marca mejorada. Aquí no necesitas que sean consecutivos.

#### Primer nivel perfecto

- ID estable: `perfect_levels-1` · familia: `perfect_levels`.
- Requisito: Consigue tres estrellas en 1 niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.
- Rareza: Común.
- Premio: Trofeo (perfect_levels-1).
- Estado: Activo.
- Métrica: `perfect_levels`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_levels-1-v1.webp` (no generado).

#### Diez pasos perfectos

- ID estable: `perfect_levels-10` · familia: `perfect_levels`.
- Requisito: Consigue tres estrellas en 10 niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.
- Rareza: Común.
- Premio: Trofeo (perfect_levels-10).
- Estado: Activo.
- Métrica: `perfect_levels`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_levels-10-v1.webp` (no generado).

#### Treinta luces

- ID estable: `perfect_levels-30` · familia: `perfect_levels`.
- Requisito: Consigue tres estrellas en 30 niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.
- Rareza: Común.
- Premio: Trofeo (perfect_levels-30).
- Estado: Activo.
- Métrica: `perfect_levels`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_levels-30-v1.webp` (no generado).

#### Cien desafíos dominados

- ID estable: `perfect_levels-100` · familia: `perfect_levels`.
- Requisito: Consigue tres estrellas en 100 niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.
- Rareza: Poco común.
- Premio: Trofeo (perfect_levels-100).
- Estado: Activo.
- Métrica: `perfect_levels`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_levels-100-v1.webp` (no generado).

#### Dominio creciente

- ID estable: `perfect_levels-300` · familia: `perfect_levels`.
- Requisito: Consigue tres estrellas en 300 niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.
- Rareza: Poco común.
- Premio: Trofeo (perfect_levels-300).
- Estado: Activo.
- Métrica: `perfect_levels`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_levels-300-v1.webp` (no generado).

#### Horizonte perfecto

- ID estable: `perfect_levels-660` · familia: `perfect_levels`.
- Requisito: Consigue tres estrellas en 660 niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.
- Rareza: Poco común.
- Premio: Trofeo (perfect_levels-660).
- Estado: Activo.
- Métrica: `perfect_levels`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_levels-660-v1.webp` (no generado).

#### Mil desafíos perfectos

- ID estable: `perfect_levels-1000` · familia: `perfect_levels`.
- Requisito: Consigue tres estrellas en 1.000 niveles distintos. No necesitan ser consecutivos; cuentan también tus mejoras.
- Rareza: Raro.
- Premio: Trofeo (perfect_levels-1000).
- Estado: Activo.
- Métrica: `perfect_levels`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/perfect_levels-1000-v1.webp` (no generado).

#### Un paso mejor

- ID estable: `improvements-1` · familia: `improvements`.
- Requisito: Mejora tu puntuación histórica en 1 ocasiones. Solo cuenta aumentar tu mejor marca.
- Rareza: Común.
- Premio: Trofeo (improvements-1).
- Estado: Activo.
- Métrica: `improvements`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/improvements-1-v1.webp` (no generado).

#### Superación

- ID estable: `improvements-10` · familia: `improvements`.
- Requisito: Mejora tu puntuación histórica en 10 ocasiones. Solo cuenta aumentar tu mejor marca.
- Rareza: Común.
- Premio: Trofeo (improvements-10).
- Estado: Activo.
- Métrica: `improvements`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/improvements-10-v1.webp` (no generado).

#### Siempre aprendiendo

- ID estable: `improvements-50` · familia: `improvements`.
- Requisito: Mejora tu puntuación histórica en 50 ocasiones. Solo cuenta aumentar tu mejor marca.
- Rareza: Común.
- Premio: Trofeo (improvements-50).
- Estado: Activo.
- Métrica: `improvements`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/improvements-50-v1.webp` (no generado).

#### Gran superación

- ID estable: `improvements-100` · familia: `improvements`.
- Requisito: Mejora tu puntuación histórica en 100 ocasiones. Solo cuenta aumentar tu mejor marca.
- Rareza: Poco común.
- Premio: Trofeo (improvements-100).
- Estado: Activo.
- Métrica: `improvements`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/perfect/improvements-100-v1.webp` (no generado).

### Precisión

Respuestas distintas correctas consecutivas. Un error interrumpe la racha.

#### Concentración

- ID estable: `answer_best-5` · familia: `answer_best`.
- Requisito: Acierta 5 preguntas distintas consecutivas. Un error interrumpe la racha; puede continuar entre niveles y sesiones.
- Rareza: Común.
- Premio: Trofeo (answer_best-5).
- Estado: Activo.
- Métrica: `answer_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/answers/answer_best-5-v1.webp` (no generado).

#### Mente despierta

- ID estable: `answer_best-10` · familia: `answer_best`.
- Requisito: Acierta 10 preguntas distintas consecutivas. Un error interrumpe la racha; puede continuar entre niveles y sesiones.
- Rareza: Común.
- Premio: Trofeo (answer_best-10).
- Estado: Activo.
- Métrica: `answer_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/answers/answer_best-10-v1.webp` (no generado).

#### Precisión

- ID estable: `answer_best-25` · familia: `answer_best`.
- Requisito: Acierta 25 preguntas distintas consecutivas. Un error interrumpe la racha; puede continuar entre niveles y sesiones.
- Rareza: Común.
- Premio: Trofeo (answer_best-25).
- Estado: Activo.
- Métrica: `answer_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/answers/answer_best-25-v1.webp` (no generado).

#### Conocimiento firme

- ID estable: `answer_best-50` · familia: `answer_best`.
- Requisito: Acierta 50 preguntas distintas consecutivas. Un error interrumpe la racha; puede continuar entre niveles y sesiones.
- Rareza: Poco común.
- Premio: Trofeo (answer_best-50).
- Estado: Activo.
- Métrica: `answer_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/answers/answer_best-50-v1.webp` (no generado).

#### Memoria extraordinaria

- ID estable: `answer_best-100` · familia: `answer_best`.
- Requisito: Acierta 100 preguntas distintas consecutivas. Un error interrumpe la racha; puede continuar entre niveles y sesiones.
- Rareza: Poco común.
- Premio: Trofeo (answer_best-100).
- Estado: Activo.
- Métrica: `answer_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/answers/answer_best-100-v1.webp` (no generado).

#### Mente prodigiosa

- ID estable: `answer_best-200` · familia: `answer_best`.
- Requisito: Acierta 200 preguntas distintas consecutivas. Un error interrumpe la racha; puede continuar entre niveles y sesiones.
- Rareza: Poco común.
- Premio: Trofeo (answer_best-200).
- Estado: Activo.
- Métrica: `answer_best`.
- Asset provisional: `imgs/mobile/icons/path-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/answers/answer_best-200-v1.webp` (no generado).

### Puntos

Frutos ganados durante toda tu aventura. Gastarlos no borra tus conquistas.

#### Primeros frutos

- ID estable: `points_earned-100` · familia: `points_earned`.
- Requisito: Gana 100 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Común.
- Premio: Trofeo (points_earned-100).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-100-v1.webp` (no generado).

#### Sembrador

- ID estable: `points_earned-500` · familia: `points_earned`.
- Requisito: Gana 500 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Común.
- Premio: Trofeo (points_earned-500).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-500-v1.webp` (no generado).

#### Buena cosecha

- ID estable: `points_earned-1000` · familia: `points_earned`.
- Requisito: Gana 1.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Común.
- Premio: Trofeo (points_earned-1000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-1000-v1.webp` (no generado).

#### Cosecha abundante

- ID estable: `points_earned-5000` · familia: `points_earned`.
- Requisito: Gana 5.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Poco común.
- Premio: Trofeo (points_earned-5000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-5000-v1.webp` (no generado).

#### Gran recolector

- ID estable: `points_earned-10000` · familia: `points_earned`.
- Requisito: Gana 10.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Poco común.
- Premio: Trofeo (points_earned-10000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-10000-v1.webp` (no generado).

#### Tesoros del camino

- ID estable: `points_earned-25000` · familia: `points_earned`.
- Requisito: Gana 25.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Poco común.
- Premio: Trofeo (points_earned-25000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-25000-v1.webp` (no generado).

#### Abundancia

- ID estable: `points_earned-50000` · familia: `points_earned`.
- Requisito: Gana 50.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Raro.
- Premio: Trofeo (points_earned-50000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-50000-v1.webp` (no generado).

#### Gran tesoro

- ID estable: `points_earned-100000` · familia: `points_earned`.
- Requisito: Gana 100.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Raro.
- Premio: Trofeo (points_earned-100000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-100000-v1.webp` (no generado).

#### Coleccionista legendario

- ID estable: `points_earned-250000` · familia: `points_earned`.
- Requisito: Gana 250.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Raro.
- Premio: Trofeo (points_earned-250000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-250000-v1.webp` (no generado).

#### Tesoro extraordinario

- ID estable: `points_earned-500000` · familia: `points_earned`.
- Requisito: Gana 500.000 puntos en total durante tu aventura. Gastarlos no reduce este registro.
- Rareza: Épico.
- Premio: Trofeo (points_earned-500000).
- Estado: Activo.
- Métrica: `points_earned`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/points/points_earned-500000-v1.webp` (no generado).

### Experiencia

Metas de nivel de cuenta, separadas de los niveles de campaña. Pendientes de la curva de experiencia.

#### Aprendiz aventurero

- ID estable: `account_level-5` · familia: `account_level`.
- Requisito: Alcanza el nivel de jugador 5. El nivel de campaña no cuenta para este objetivo.
- Rareza: Común.
- Premio: Trofeo (account_level-5).
- Estado: Pendiente. El juego usa nivel de campaña; no existe una curva de nivel de cuenta.
- Métrica: `account_level`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/account/account_level-5-v1.webp` (no generado).

#### Caminante experimentado

- ID estable: `account_level-10` · familia: `account_level`.
- Requisito: Alcanza el nivel de jugador 10. El nivel de campaña no cuenta para este objetivo.
- Rareza: Común.
- Premio: Trofeo (account_level-10).
- Estado: Pendiente. El juego usa nivel de campaña; no existe una curva de nivel de cuenta.
- Métrica: `account_level`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/account/account_level-10-v1.webp` (no generado).

#### Viajero destacado

- ID estable: `account_level-20` · familia: `account_level`.
- Requisito: Alcanza el nivel de jugador 20. El nivel de campaña no cuenta para este objetivo.
- Rareza: Común.
- Premio: Trofeo (account_level-20).
- Estado: Pendiente. El juego usa nivel de campaña; no existe una curva de nivel de cuenta.
- Métrica: `account_level`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/account/account_level-20-v1.webp` (no generado).

#### Explorador veterano

- ID estable: `account_level-30` · familia: `account_level`.
- Requisito: Alcanza el nivel de jugador 30. El nivel de campaña no cuenta para este objetivo.
- Rareza: Poco común.
- Premio: Trofeo (account_level-30).
- Estado: Pendiente. El juego usa nivel de campaña; no existe una curva de nivel de cuenta.
- Métrica: `account_level`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/account/account_level-30-v1.webp` (no generado).

#### Gran aventurero

- ID estable: `account_level-50` · familia: `account_level`.
- Requisito: Alcanza el nivel de jugador 50. El nivel de campaña no cuenta para este objetivo.
- Rareza: Poco común.
- Premio: Trofeo (account_level-50).
- Estado: Pendiente. El juego usa nivel de campaña; no existe una curva de nivel de cuenta.
- Métrica: `account_level`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/account/account_level-50-v1.webp` (no generado).

#### Peregrino veterano

- ID estable: `account_level-75` · familia: `account_level`.
- Requisito: Alcanza el nivel de jugador 75. El nivel de campaña no cuenta para este objetivo.
- Rareza: Poco común.
- Premio: Trofeo (account_level-75).
- Estado: Pendiente. El juego usa nivel de campaña; no existe una curva de nivel de cuenta.
- Métrica: `account_level`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/account/account_level-75-v1.webp` (no generado).

#### Leyenda del Camino

- ID estable: `account_level-100` · familia: `account_level`.
- Requisito: Alcanza el nivel de jugador 100. El nivel de campaña no cuenta para este objetivo.
- Rareza: Raro.
- Premio: Trofeo (account_level-100).
- Estado: Pendiente. El juego usa nivel de campaña; no existe una curva de nivel de cuenta.
- Métrica: `account_level`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/account/account_level-100-v1.webp` (no generado).

### Sabiduría

Sabiduría ganada y registrada. Es una recompensa del juego, no un contador de respuestas.

#### Semilla de sabiduría

- ID estable: `wisdom_earned-100` · familia: `wisdom_earned`.
- Requisito: Gana 100 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Común.
- Premio: Trofeo (wisdom_earned-100).
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-100-v1.webp` (no generado).

#### Buscador de sabiduría

- ID estable: `wisdom_earned-500` · familia: `wisdom_earned`.
- Requisito: Gana 500 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Común.
- Premio: Trofeo (wisdom_earned-500).
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-500-v1.webp` (no generado).

#### Aprendiz de las Escrituras

- ID estable: `wisdom_earned-1000` · familia: `wisdom_earned`.
- Requisito: Gana 1.000 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Común.
- Premio: Trofeo (wisdom_earned-1000).
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-1000-v1.webp` (no generado).

#### Escriba de sabiduría

- ID estable: `wisdom_earned-2500` · familia: `wisdom_earned`.
- Requisito: Gana 2.500 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Poco común.
- Premio: Trofeo (wisdom_earned-2500).
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-2500-v1.webp` (no generado).

#### Entendimiento

- ID estable: `wisdom_earned-5000` · familia: `wisdom_earned`.
- Requisito: Gana 5.000 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Poco común.
- Premio: Trofeo (wisdom_earned-5000).
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-5000-v1.webp` (no generado).

#### Luz del conocimiento

- ID estable: `wisdom_earned-10000` · familia: `wisdom_earned`.
- Requisito: Gana 10.000 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Poco común.
- Premio: Trofeo (wisdom_earned-10000).
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-10000-v1.webp` (no generado).

#### Guardián del conocimiento

- ID estable: `wisdom_earned-15000` · familia: `wisdom_earned`.
- Requisito: Gana 15.000 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Raro.
- Premio: Trofeo (wisdom_earned-15000); Personaje: Salomón.
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-15000-v1.webp` (no generado).

#### Gran sabiduría

- ID estable: `wisdom_earned-20000` · familia: `wisdom_earned`.
- Requisito: Gana 20.000 de sabiduría durante tu aventura. No equivale a la cantidad de preguntas acertadas.
- Rareza: Raro.
- Premio: Trofeo (wisdom_earned-20000).
- Estado: Activo.
- Métrica: `wisdom_earned`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/wisdom/wisdom_earned-20000-v1.webp` (no generado).

### Conocimiento bíblico

Estudia las Escrituras y descubre sus disciplinas. Los títulos son distinciones del juego.

#### Buscador de las Escrituras

- ID estable: `unique_correct-100` · familia: `unique_correct`.
- Requisito: Responde correctamente 100 preguntas diferentes. Repetirlas no aumenta el contador.
- Rareza: Común.
- Premio: Trofeo (unique_correct-100).
- Estado: Activo.
- Métrica: `unique_correct`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/unique_correct-100-v1.webp` (no generado).

#### Investigador bíblico

- ID estable: `unique_correct-500` · familia: `unique_correct`.
- Requisito: Responde correctamente 500 preguntas diferentes. Repetirlas no aumenta el contador.
- Rareza: Común.
- Premio: Trofeo (unique_correct-500).
- Estado: Activo.
- Métrica: `unique_correct`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/unique_correct-500-v1.webp` (no generado).

#### Estudioso de las Escrituras

- ID estable: `unique_correct-1000` · familia: `unique_correct`.
- Requisito: Responde correctamente 1.000 preguntas diferentes. Repetirlas no aumenta el contador.
- Rareza: Común.
- Premio: Trofeo (unique_correct-1000).
- Estado: Activo.
- Métrica: `unique_correct`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/unique_correct-1000-v1.webp` (no generado).

#### Gran investigador

- ID estable: `unique_correct-2500` · familia: `unique_correct`.
- Requisito: Responde correctamente 2.500 preguntas diferentes. Repetirlas no aumenta el contador.
- Rareza: Poco común.
- Premio: Trofeo (unique_correct-2500).
- Estado: Activo.
- Métrica: `unique_correct`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/unique_correct-2500-v1.webp` (no generado).

#### Conocedor de las Escrituras

- ID estable: `unique_correct-5000` · familia: `unique_correct`.
- Requisito: Responde correctamente 5.000 preguntas diferentes. Repetirlas no aumenta el contador.
- Rareza: Poco común.
- Premio: Trofeo (unique_correct-5000).
- Estado: Activo.
- Métrica: `unique_correct`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/unique_correct-5000-v1.webp` (no generado).

#### Intérprete

- ID estable: `discipline-hermeneutica` · familia: `discipline.hermeneutica`.
- Requisito: Acierta 100 preguntas distintas de hermenéutica.
- Rareza: Común.
- Premio: Trofeo (discipline-hermeneutica).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.hermeneutica`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-hermeneutica-v1.webp` (no generado).

#### Exegeta

- ID estable: `discipline-exegesis` · familia: `discipline.exegesis`.
- Requisito: Acierta 100 preguntas distintas de exégesis.
- Rareza: Común.
- Premio: Trofeo (discipline-exegesis).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.exegesis`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-exegesis-v1.webp` (no generado).

#### Teólogo

- ID estable: `discipline-sistematica` · familia: `discipline.sistematica`.
- Requisito: Acierta 100 preguntas distintas de teología sistemática.
- Rareza: Común.
- Premio: Trofeo (discipline-sistematica).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.sistematica`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-sistematica-v1.webp` (no generado).

#### Teología a través de la Biblia

- ID estable: `discipline-teologia_biblica` · familia: `discipline.teologia_biblica`.
- Requisito: Acierta 100 preguntas distintas de teología bíblica.
- Rareza: Común.
- Premio: Trofeo (discipline-teologia_biblica).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.teologia_biblica`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-teologia_biblica-v1.webp` (no generado).

#### Historiador bíblico

- ID estable: `discipline-historia` · familia: `discipline.historia`.
- Requisito: Acierta 100 preguntas distintas de historia y contexto cultural.
- Rareza: Común.
- Premio: Trofeo (discipline-historia).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.historia`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-historia-v1.webp` (no generado).

#### Explorador bíblico

- ID estable: `discipline-geografia` · familia: `discipline.geografia`.
- Requisito: Acierta 100 preguntas distintas de geografía bíblica.
- Rareza: Común.
- Premio: Trofeo (discipline-geografia).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.geografia`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-geografia-v1.webp` (no generado).

#### Entre lenguas

- ID estable: `discipline-idiomas` · familia: `discipline.idiomas`.
- Requisito: Acierta 100 preguntas distintas de idiomas bíblicos.
- Rareza: Común.
- Premio: Trofeo (discipline-idiomas).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.idiomas`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-idiomas-v1.webp` (no generado).

#### Conexiones de las Escrituras

- ID estable: `discipline-intertextualidad` · familia: `discipline.intertextualidad`.
- Requisito: Acierta 100 preguntas distintas de intertextualidad.
- Rareza: Común.
- Premio: Trofeo (discipline-intertextualidad).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.intertextualidad`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-intertextualidad-v1.webp` (no generado).

#### Géneros de las Escrituras

- ID estable: `discipline-generos` · familia: `discipline.generos`.
- Requisito: Acierta 100 preguntas distintas de géneros literarios.
- Rareza: Común.
- Premio: Trofeo (discipline-generos).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `discipline.generos`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/discipline-generos-v1.webp` (no generado).

#### Maestro de la sabiduría

- ID estable: `all-disciplines` · familia: `all_disciplines`.
- Requisito: Acierta 100 preguntas diferentes en cada una de las nueve disciplinas de conocimiento bíblico.
- Rareza: Común.
- Premio: Trofeo (all-disciplines).
- Estado: Pendiente. Las preguntas todavía no tienen clasificación verificable por disciplinas.
- Métrica: `all_disciplines`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/knowledge/all-disciplines-v1.webp` (no generado).

### Colección bíblica

66 historias y 66 medallones que evolucionan de bronce a plata y oro.

#### Medallón de Génesis

- ID estable: `book-genesis` · familia: `book.genesis.levels`.
- Requisito: Supera 30 niveles de Génesis.
- Rareza: Raro.
- Premio: Medallón (genesis).
- Estado: Activo.
- Métrica: `book.genesis.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/genesis-v1.webp` (no generado).

#### Medallón de Éxodo

- ID estable: `book-exodus` · familia: `book.exodus.levels`.
- Requisito: Supera 30 niveles de Éxodo.
- Rareza: Raro.
- Premio: Medallón (exodus); Personaje: Moisés.
- Estado: Activo.
- Métrica: `book.exodus.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/exodus-v1.webp` (no generado).

#### Medallón de Levítico

- ID estable: `book-leviticus` · familia: `book.leviticus.levels`.
- Requisito: Supera 30 niveles de Levítico.
- Rareza: Raro.
- Premio: Medallón (leviticus).
- Estado: Activo.
- Métrica: `book.leviticus.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/leviticus-v1.webp` (no generado).

#### Medallón de Números

- ID estable: `book-numbers` · familia: `book.numbers.levels`.
- Requisito: Supera 30 niveles de Números.
- Rareza: Raro.
- Premio: Medallón (numbers).
- Estado: Activo.
- Métrica: `book.numbers.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/numbers-v1.webp` (no generado).

#### Medallón de Deuteronomio

- ID estable: `book-deuteronomy` · familia: `book.deuteronomy.levels`.
- Requisito: Supera 30 niveles de Deuteronomio.
- Rareza: Raro.
- Premio: Medallón (deuteronomy).
- Estado: Activo.
- Métrica: `book.deuteronomy.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/deuteronomy-v1.webp` (no generado).

#### Medallón de Josué

- ID estable: `book-joshua` · familia: `book.joshua.levels`.
- Requisito: Supera 30 niveles de Josué.
- Rareza: Raro.
- Premio: Medallón (joshua).
- Estado: Activo.
- Métrica: `book.joshua.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/joshua-v1.webp` (no generado).

#### Medallón de Jueces

- ID estable: `book-judges` · familia: `book.judges.levels`.
- Requisito: Supera 30 niveles de Jueces.
- Rareza: Raro.
- Premio: Medallón (judges).
- Estado: Activo.
- Métrica: `book.judges.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/judges-v1.webp` (no generado).

#### Medallón de Rut

- ID estable: `book-ruth` · familia: `book.ruth.levels`.
- Requisito: Supera 30 niveles de Rut.
- Rareza: Raro.
- Premio: Medallón (ruth); Personaje: Rut.
- Estado: Activo.
- Métrica: `book.ruth.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/ruth-v1.webp` (no generado).

#### Medallón de 1 Samuel

- ID estable: `book-1_samuel` · familia: `book.1_samuel.levels`.
- Requisito: Supera 30 niveles de 1 Samuel.
- Rareza: Raro.
- Premio: Medallón (1_samuel).
- Estado: Activo.
- Métrica: `book.1_samuel.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_samuel-v1.webp` (no generado).

#### Medallón de 2 Samuel

- ID estable: `book-2_samuel` · familia: `book.2_samuel.levels`.
- Requisito: Supera 30 niveles de 2 Samuel.
- Rareza: Raro.
- Premio: Medallón (2_samuel).
- Estado: Activo.
- Métrica: `book.2_samuel.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_samuel-v1.webp` (no generado).

#### Medallón de 1 Reyes

- ID estable: `book-1_kings` · familia: `book.1_kings.levels`.
- Requisito: Supera 30 niveles de 1 Reyes.
- Rareza: Raro.
- Premio: Medallón (1_kings).
- Estado: Activo.
- Métrica: `book.1_kings.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_kings-v1.webp` (no generado).

#### Medallón de 2 Reyes

- ID estable: `book-2_kings` · familia: `book.2_kings.levels`.
- Requisito: Supera 30 niveles de 2 Reyes.
- Rareza: Raro.
- Premio: Medallón (2_kings).
- Estado: Activo.
- Métrica: `book.2_kings.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_kings-v1.webp` (no generado).

#### Medallón de 1 Crónicas

- ID estable: `book-1_chronicles` · familia: `book.1_chronicles.levels`.
- Requisito: Supera 30 niveles de 1 Crónicas.
- Rareza: Raro.
- Premio: Medallón (1_chronicles).
- Estado: Activo.
- Métrica: `book.1_chronicles.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_chronicles-v1.webp` (no generado).

#### Medallón de 2 Crónicas

- ID estable: `book-2_chronicles` · familia: `book.2_chronicles.levels`.
- Requisito: Supera 30 niveles de 2 Crónicas.
- Rareza: Raro.
- Premio: Medallón (2_chronicles).
- Estado: Activo.
- Métrica: `book.2_chronicles.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_chronicles-v1.webp` (no generado).

#### Medallón de Esdras

- ID estable: `book-ezra` · familia: `book.ezra.levels`.
- Requisito: Supera 30 niveles de Esdras.
- Rareza: Raro.
- Premio: Medallón (ezra).
- Estado: Activo.
- Métrica: `book.ezra.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/ezra-v1.webp` (no generado).

#### Medallón de Nehemías

- ID estable: `book-nehemiah` · familia: `book.nehemiah.levels`.
- Requisito: Supera 30 niveles de Nehemías.
- Rareza: Raro.
- Premio: Medallón (nehemiah).
- Estado: Activo.
- Métrica: `book.nehemiah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/nehemiah-v1.webp` (no generado).

#### Medallón de Ester

- ID estable: `book-esther` · familia: `book.esther.levels`.
- Requisito: Supera 30 niveles de Ester.
- Rareza: Raro.
- Premio: Medallón (esther); Personaje: Ester.
- Estado: Activo.
- Métrica: `book.esther.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/esther-v1.webp` (no generado).

#### Medallón de Job

- ID estable: `book-job` · familia: `book.job.levels`.
- Requisito: Supera 30 niveles de Job.
- Rareza: Raro.
- Premio: Medallón (job).
- Estado: Activo.
- Métrica: `book.job.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/job-v1.webp` (no generado).

#### Medallón de Salmos

- ID estable: `book-psalms` · familia: `book.psalms.levels`.
- Requisito: Supera 30 niveles de Salmos.
- Rareza: Raro.
- Premio: Medallón (psalms).
- Estado: Activo.
- Métrica: `book.psalms.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/psalms-v1.webp` (no generado).

#### Medallón de Proverbios

- ID estable: `book-proverbs` · familia: `book.proverbs.levels`.
- Requisito: Supera 30 niveles de Proverbios.
- Rareza: Raro.
- Premio: Medallón (proverbs).
- Estado: Activo.
- Métrica: `book.proverbs.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/proverbs-v1.webp` (no generado).

#### Medallón de Eclesiastés

- ID estable: `book-ecclesiastes` · familia: `book.ecclesiastes.levels`.
- Requisito: Supera 30 niveles de Eclesiastés.
- Rareza: Raro.
- Premio: Medallón (ecclesiastes).
- Estado: Activo.
- Métrica: `book.ecclesiastes.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/ecclesiastes-v1.webp` (no generado).

#### Medallón de Cantares

- ID estable: `book-song_of_songs` · familia: `book.song_of_songs.levels`.
- Requisito: Supera 30 niveles de Cantares.
- Rareza: Raro.
- Premio: Medallón (song_of_songs).
- Estado: Activo.
- Métrica: `book.song_of_songs.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/song_of_songs-v1.webp` (no generado).

#### Medallón de Isaías

- ID estable: `book-isaiah` · familia: `book.isaiah.levels`.
- Requisito: Supera 30 niveles de Isaías.
- Rareza: Raro.
- Premio: Medallón (isaiah).
- Estado: Activo.
- Métrica: `book.isaiah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/isaiah-v1.webp` (no generado).

#### Medallón de Jeremías

- ID estable: `book-jeremiah` · familia: `book.jeremiah.levels`.
- Requisito: Supera 30 niveles de Jeremías.
- Rareza: Raro.
- Premio: Medallón (jeremiah).
- Estado: Activo.
- Métrica: `book.jeremiah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/jeremiah-v1.webp` (no generado).

#### Medallón de Lamentaciones

- ID estable: `book-lamentations` · familia: `book.lamentations.levels`.
- Requisito: Supera 30 niveles de Lamentaciones.
- Rareza: Raro.
- Premio: Medallón (lamentations).
- Estado: Activo.
- Métrica: `book.lamentations.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/lamentations-v1.webp` (no generado).

#### Medallón de Ezequiel

- ID estable: `book-ezekiel` · familia: `book.ezekiel.levels`.
- Requisito: Supera 30 niveles de Ezequiel.
- Rareza: Raro.
- Premio: Medallón (ezekiel).
- Estado: Activo.
- Métrica: `book.ezekiel.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/ezekiel-v1.webp` (no generado).

#### Medallón de Daniel

- ID estable: `book-daniel` · familia: `book.daniel.levels`.
- Requisito: Supera 30 niveles de Daniel.
- Rareza: Raro.
- Premio: Medallón (daniel).
- Estado: Activo.
- Métrica: `book.daniel.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/daniel-v1.webp` (no generado).

#### Medallón de Oseas

- ID estable: `book-hosea` · familia: `book.hosea.levels`.
- Requisito: Supera 30 niveles de Oseas.
- Rareza: Raro.
- Premio: Medallón (hosea).
- Estado: Activo.
- Métrica: `book.hosea.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/hosea-v1.webp` (no generado).

#### Medallón de Joel

- ID estable: `book-joel` · familia: `book.joel.levels`.
- Requisito: Supera 30 niveles de Joel.
- Rareza: Raro.
- Premio: Medallón (joel).
- Estado: Activo.
- Métrica: `book.joel.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/joel-v1.webp` (no generado).

#### Medallón de Amós

- ID estable: `book-amos` · familia: `book.amos.levels`.
- Requisito: Supera 30 niveles de Amós.
- Rareza: Raro.
- Premio: Medallón (amos).
- Estado: Activo.
- Métrica: `book.amos.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/amos-v1.webp` (no generado).

#### Medallón de Abdías

- ID estable: `book-obadiah` · familia: `book.obadiah.levels`.
- Requisito: Supera 30 niveles de Abdías.
- Rareza: Raro.
- Premio: Medallón (obadiah).
- Estado: Activo.
- Métrica: `book.obadiah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/obadiah-v1.webp` (no generado).

#### Medallón de Jonás

- ID estable: `book-jonah` · familia: `book.jonah.levels`.
- Requisito: Supera 30 niveles de Jonás.
- Rareza: Raro.
- Premio: Medallón (jonah).
- Estado: Activo.
- Métrica: `book.jonah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/jonah-v1.webp` (no generado).

#### Medallón de Miqueas

- ID estable: `book-micah` · familia: `book.micah.levels`.
- Requisito: Supera 30 niveles de Miqueas.
- Rareza: Raro.
- Premio: Medallón (micah).
- Estado: Activo.
- Métrica: `book.micah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/micah-v1.webp` (no generado).

#### Medallón de Nahúm

- ID estable: `book-nahum` · familia: `book.nahum.levels`.
- Requisito: Supera 30 niveles de Nahúm.
- Rareza: Raro.
- Premio: Medallón (nahum).
- Estado: Activo.
- Métrica: `book.nahum.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/nahum-v1.webp` (no generado).

#### Medallón de Habacuc

- ID estable: `book-habakkuk` · familia: `book.habakkuk.levels`.
- Requisito: Supera 30 niveles de Habacuc.
- Rareza: Raro.
- Premio: Medallón (habakkuk).
- Estado: Activo.
- Métrica: `book.habakkuk.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/habakkuk-v1.webp` (no generado).

#### Medallón de Sofonías

- ID estable: `book-zephaniah` · familia: `book.zephaniah.levels`.
- Requisito: Supera 30 niveles de Sofonías.
- Rareza: Raro.
- Premio: Medallón (zephaniah).
- Estado: Activo.
- Métrica: `book.zephaniah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/zephaniah-v1.webp` (no generado).

#### Medallón de Hageo

- ID estable: `book-haggai` · familia: `book.haggai.levels`.
- Requisito: Supera 30 niveles de Hageo.
- Rareza: Raro.
- Premio: Medallón (haggai).
- Estado: Activo.
- Métrica: `book.haggai.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/haggai-v1.webp` (no generado).

#### Medallón de Zacarías

- ID estable: `book-zechariah` · familia: `book.zechariah.levels`.
- Requisito: Supera 30 niveles de Zacarías.
- Rareza: Raro.
- Premio: Medallón (zechariah).
- Estado: Activo.
- Métrica: `book.zechariah.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/zechariah-v1.webp` (no generado).

#### Medallón de Malaquías

- ID estable: `book-malachi` · familia: `book.malachi.levels`.
- Requisito: Supera 30 niveles de Malaquías.
- Rareza: Raro.
- Premio: Medallón (malachi).
- Estado: Activo.
- Métrica: `book.malachi.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/malachi-v1.webp` (no generado).

#### Medallón de Mateo

- ID estable: `book-matthew` · familia: `book.matthew.levels`.
- Requisito: Supera 30 niveles de Mateo.
- Rareza: Raro.
- Premio: Medallón (matthew).
- Estado: Activo.
- Métrica: `book.matthew.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/matthew-v1.webp` (no generado).

#### Medallón de Marcos

- ID estable: `book-mark` · familia: `book.mark.levels`.
- Requisito: Supera 30 niveles de Marcos.
- Rareza: Raro.
- Premio: Medallón (mark).
- Estado: Activo.
- Métrica: `book.mark.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/mark-v1.webp` (no generado).

#### Medallón de Lucas

- ID estable: `book-luke` · familia: `book.luke.levels`.
- Requisito: Supera 30 niveles de Lucas.
- Rareza: Raro.
- Premio: Medallón (luke).
- Estado: Activo.
- Métrica: `book.luke.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/luke-v1.webp` (no generado).

#### Medallón de Juan

- ID estable: `book-john` · familia: `book.john.levels`.
- Requisito: Supera 30 niveles de Juan.
- Rareza: Raro.
- Premio: Medallón (john).
- Estado: Activo.
- Métrica: `book.john.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/john-v1.webp` (no generado).

#### Medallón de Hechos

- ID estable: `book-acts` · familia: `book.acts.levels`.
- Requisito: Supera 30 niveles de Hechos.
- Rareza: Raro.
- Premio: Medallón (acts).
- Estado: Activo.
- Métrica: `book.acts.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/acts-v1.webp` (no generado).

#### Medallón de Romanos

- ID estable: `book-romans` · familia: `book.romans.levels`.
- Requisito: Supera 30 niveles de Romanos.
- Rareza: Raro.
- Premio: Medallón (romans).
- Estado: Activo.
- Métrica: `book.romans.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/romans-v1.webp` (no generado).

#### Medallón de 1 Corintios

- ID estable: `book-1_corinthians` · familia: `book.1_corinthians.levels`.
- Requisito: Supera 30 niveles de 1 Corintios.
- Rareza: Raro.
- Premio: Medallón (1_corinthians).
- Estado: Activo.
- Métrica: `book.1_corinthians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_corinthians-v1.webp` (no generado).

#### Medallón de 2 Corintios

- ID estable: `book-2_corinthians` · familia: `book.2_corinthians.levels`.
- Requisito: Supera 30 niveles de 2 Corintios.
- Rareza: Raro.
- Premio: Medallón (2_corinthians).
- Estado: Activo.
- Métrica: `book.2_corinthians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_corinthians-v1.webp` (no generado).

#### Medallón de Gálatas

- ID estable: `book-galatians` · familia: `book.galatians.levels`.
- Requisito: Supera 30 niveles de Gálatas.
- Rareza: Raro.
- Premio: Medallón (galatians).
- Estado: Activo.
- Métrica: `book.galatians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/galatians-v1.webp` (no generado).

#### Medallón de Efesios

- ID estable: `book-ephesians` · familia: `book.ephesians.levels`.
- Requisito: Supera 30 niveles de Efesios.
- Rareza: Raro.
- Premio: Medallón (ephesians).
- Estado: Activo.
- Métrica: `book.ephesians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/ephesians-v1.webp` (no generado).

#### Medallón de Filipenses

- ID estable: `book-philippians` · familia: `book.philippians.levels`.
- Requisito: Supera 30 niveles de Filipenses.
- Rareza: Raro.
- Premio: Medallón (philippians).
- Estado: Activo.
- Métrica: `book.philippians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/philippians-v1.webp` (no generado).

#### Medallón de Colosenses

- ID estable: `book-colossians` · familia: `book.colossians.levels`.
- Requisito: Supera 30 niveles de Colosenses.
- Rareza: Raro.
- Premio: Medallón (colossians).
- Estado: Activo.
- Métrica: `book.colossians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/colossians-v1.webp` (no generado).

#### Medallón de 1 Tesalonicenses

- ID estable: `book-1_thessalonians` · familia: `book.1_thessalonians.levels`.
- Requisito: Supera 30 niveles de 1 Tesalonicenses.
- Rareza: Raro.
- Premio: Medallón (1_thessalonians).
- Estado: Activo.
- Métrica: `book.1_thessalonians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_thessalonians-v1.webp` (no generado).

#### Medallón de 2 Tesalonicenses

- ID estable: `book-2_thessalonians` · familia: `book.2_thessalonians.levels`.
- Requisito: Supera 30 niveles de 2 Tesalonicenses.
- Rareza: Raro.
- Premio: Medallón (2_thessalonians).
- Estado: Activo.
- Métrica: `book.2_thessalonians.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_thessalonians-v1.webp` (no generado).

#### Medallón de 1 Timoteo

- ID estable: `book-1_timothy` · familia: `book.1_timothy.levels`.
- Requisito: Supera 30 niveles de 1 Timoteo.
- Rareza: Raro.
- Premio: Medallón (1_timothy).
- Estado: Activo.
- Métrica: `book.1_timothy.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_timothy-v1.webp` (no generado).

#### Medallón de 2 Timoteo

- ID estable: `book-2_timothy` · familia: `book.2_timothy.levels`.
- Requisito: Supera 30 niveles de 2 Timoteo.
- Rareza: Raro.
- Premio: Medallón (2_timothy).
- Estado: Activo.
- Métrica: `book.2_timothy.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_timothy-v1.webp` (no generado).

#### Medallón de Tito

- ID estable: `book-titus` · familia: `book.titus.levels`.
- Requisito: Supera 30 niveles de Tito.
- Rareza: Raro.
- Premio: Medallón (titus).
- Estado: Activo.
- Métrica: `book.titus.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/titus-v1.webp` (no generado).

#### Medallón de Filemón

- ID estable: `book-philemon` · familia: `book.philemon.levels`.
- Requisito: Supera 30 niveles de Filemón.
- Rareza: Raro.
- Premio: Medallón (philemon).
- Estado: Activo.
- Métrica: `book.philemon.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/philemon-v1.webp` (no generado).

#### Medallón de Hebreos

- ID estable: `book-hebrews` · familia: `book.hebrews.levels`.
- Requisito: Supera 30 niveles de Hebreos.
- Rareza: Raro.
- Premio: Medallón (hebrews).
- Estado: Activo.
- Métrica: `book.hebrews.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/hebrews-v1.webp` (no generado).

#### Medallón de Santiago

- ID estable: `book-james` · familia: `book.james.levels`.
- Requisito: Supera 30 niveles de Santiago.
- Rareza: Raro.
- Premio: Medallón (james).
- Estado: Activo.
- Métrica: `book.james.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/james-v1.webp` (no generado).

#### Medallón de 1 Pedro

- ID estable: `book-1_peter` · familia: `book.1_peter.levels`.
- Requisito: Supera 30 niveles de 1 Pedro.
- Rareza: Raro.
- Premio: Medallón (1_peter).
- Estado: Activo.
- Métrica: `book.1_peter.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_peter-v1.webp` (no generado).

#### Medallón de 2 Pedro

- ID estable: `book-2_peter` · familia: `book.2_peter.levels`.
- Requisito: Supera 30 niveles de 2 Pedro.
- Rareza: Raro.
- Premio: Medallón (2_peter).
- Estado: Activo.
- Métrica: `book.2_peter.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_peter-v1.webp` (no generado).

#### Medallón de 1 Juan

- ID estable: `book-1_john` · familia: `book.1_john.levels`.
- Requisito: Supera 30 niveles de 1 Juan.
- Rareza: Raro.
- Premio: Medallón (1_john).
- Estado: Activo.
- Métrica: `book.1_john.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/1_john-v1.webp` (no generado).

#### Medallón de 2 Juan

- ID estable: `book-2_john` · familia: `book.2_john.levels`.
- Requisito: Supera 30 niveles de 2 Juan.
- Rareza: Raro.
- Premio: Medallón (2_john).
- Estado: Activo.
- Métrica: `book.2_john.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/2_john-v1.webp` (no generado).

#### Medallón de 3 Juan

- ID estable: `book-3_john` · familia: `book.3_john.levels`.
- Requisito: Supera 30 niveles de 3 Juan.
- Rareza: Raro.
- Premio: Medallón (3_john).
- Estado: Activo.
- Métrica: `book.3_john.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/3_john-v1.webp` (no generado).

#### Medallón de Judas

- ID estable: `book-jude` · familia: `book.jude.levels`.
- Requisito: Supera 30 niveles de Judas.
- Rareza: Raro.
- Premio: Medallón (jude).
- Estado: Activo.
- Métrica: `book.jude.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/jude-v1.webp` (no generado).

#### Medallón de Apocalipsis

- ID estable: `book-revelation` · familia: `book.revelation.levels`.
- Requisito: Supera 30 niveles de Apocalipsis.
- Rareza: Raro.
- Premio: Medallón (revelation).
- Estado: Activo.
- Métrica: `book.revelation.levels`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/revelation-v1.webp` (no generado).

#### Los sueños del comienzo

- ID estable: `jose-genesis` · familia: `book.genesis.stars`.
- Requisito: Supera 30 niveles de Génesis. Además, Reúne 90 estrellas entre tus mejores resultados de Génesis.
- Rareza: Raro.
- Premio: Personaje: José.
- Estado: Activo.
- Métrica: `book.genesis.levels`, `book.genesis.stars`.
- Asset provisional: `imgs/mobile/icons/bible-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/books/jose-genesis-v1.webp` (no generado).

### Grandes colecciones

Reúne los libros de cada grupo y conquista sus distinciones doradas.

#### Pentateuco

- ID estable: `collection-pentateuco` · familia: `group.pentateuco.completed`.
- Requisito: Completa los 5 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-pentateuco).
- Estado: Activo.
- Métrica: `group.pentateuco.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-pentateuco-v1.webp` (no generado).

#### Pentateuco de oro

- ID estable: `collection-pentateuco-gold` · familia: `group.pentateuco.gold`.
- Requisito: Completa los 5 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-pentateuco-gold).
- Estado: Activo.
- Métrica: `group.pentateuco.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-pentateuco-gold-v1.webp` (no generado).

#### Históricos

- ID estable: `collection-historicos` · familia: `group.historicos.completed`.
- Requisito: Completa los 12 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-historicos).
- Estado: Activo.
- Métrica: `group.historicos.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-historicos-v1.webp` (no generado).

#### Históricos de oro

- ID estable: `collection-historicos-gold` · familia: `group.historicos.gold`.
- Requisito: Completa los 12 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-historicos-gold).
- Estado: Activo.
- Métrica: `group.historicos.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-historicos-gold-v1.webp` (no generado).

#### Poéticos y sapienciales

- ID estable: `collection-poeticos` · familia: `group.poeticos.completed`.
- Requisito: Completa los 5 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-poeticos).
- Estado: Activo.
- Métrica: `group.poeticos.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-poeticos-v1.webp` (no generado).

#### Poéticos y sapienciales de oro

- ID estable: `collection-poeticos-gold` · familia: `group.poeticos.gold`.
- Requisito: Completa los 5 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-poeticos-gold).
- Estado: Activo.
- Métrica: `group.poeticos.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-poeticos-gold-v1.webp` (no generado).

#### Profetas mayores

- ID estable: `collection-mayores` · familia: `group.mayores.completed`.
- Requisito: Completa los 5 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-mayores).
- Estado: Activo.
- Métrica: `group.mayores.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-mayores-v1.webp` (no generado).

#### Profetas mayores de oro

- ID estable: `collection-mayores-gold` · familia: `group.mayores.gold`.
- Requisito: Completa los 5 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-mayores-gold).
- Estado: Activo.
- Métrica: `group.mayores.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-mayores-gold-v1.webp` (no generado).

#### Profetas menores

- ID estable: `collection-menores` · familia: `group.menores.completed`.
- Requisito: Completa los 12 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-menores).
- Estado: Activo.
- Métrica: `group.menores.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-menores-v1.webp` (no generado).

#### Profetas menores de oro

- ID estable: `collection-menores-gold` · familia: `group.menores.gold`.
- Requisito: Completa los 12 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-menores-gold).
- Estado: Activo.
- Métrica: `group.menores.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-menores-gold-v1.webp` (no generado).

#### Evangelios

- ID estable: `collection-evangelios` · familia: `group.evangelios.completed`.
- Requisito: Completa los 4 libros de esta colección, superando sus 30 niveles.
- Rareza: Raro.
- Premio: Trofeo (collection-evangelios); Personaje: María.
- Estado: Activo.
- Métrica: `group.evangelios.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-evangelios-v1.webp` (no generado).

#### Evangelios de oro

- ID estable: `collection-evangelios-gold` · familia: `group.evangelios.gold`.
- Requisito: Completa los 4 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-evangelios-gold).
- Estado: Activo.
- Métrica: `group.evangelios.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-evangelios-gold-v1.webp` (no generado).

#### Epístolas

- ID estable: `collection-epistolas` · familia: `group.epistolas.completed`.
- Requisito: Completa los 21 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-epistolas).
- Estado: Activo.
- Métrica: `group.epistolas.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-epistolas-v1.webp` (no generado).

#### Epístolas de oro

- ID estable: `collection-epistolas-gold` · familia: `group.epistolas.gold`.
- Requisito: Completa los 21 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-epistolas-gold).
- Estado: Activo.
- Métrica: `group.epistolas.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-epistolas-gold-v1.webp` (no generado).

#### Antiguo Testamento

- ID estable: `collection-ot` · familia: `group.ot.completed`.
- Requisito: Completa los 39 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-ot).
- Estado: Activo.
- Métrica: `group.ot.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-ot-v1.webp` (no generado).

#### Antiguo Testamento de oro

- ID estable: `collection-ot-gold` · familia: `group.ot.gold`.
- Requisito: Completa los 39 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-ot-gold).
- Estado: Activo.
- Métrica: `group.ot.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-ot-gold-v1.webp` (no generado).

#### Nuevo Testamento

- ID estable: `collection-nt` · familia: `group.nt.completed`.
- Requisito: Completa los 27 libros de esta colección, superando sus 30 niveles.
- Rareza: Común.
- Premio: Trofeo (collection-nt).
- Estado: Activo.
- Métrica: `group.nt.completed`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-nt-v1.webp` (no generado).

#### Nuevo Testamento de oro

- ID estable: `collection-nt-gold` · familia: `group.nt.gold`.
- Requisito: Completa los 27 libros de esta colección con 90 estrellas en cada uno.
- Rareza: Común.
- Premio: Trofeo (collection-nt-gold).
- Estado: Activo.
- Métrica: `group.nt.gold`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/collections/collection-nt-gold-v1.webp` (no generado).

### Personajes

Compañeros de aventura y metas para ampliar tu colección.

#### Un nuevo compañero

- ID estable: `additional_characters-1` · familia: `additional_characters`.
- Requisito: Consigue 1 personajes adicionales. Peregrino y Peregrina no cuentan para esta meta.
- Rareza: Común.
- Premio: Trofeo (additional_characters-1).
- Estado: Activo.
- Métrica: `additional_characters`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/additional_characters-1-v1.webp` (no generado).

#### Tres compañeros

- ID estable: `additional_characters-3` · familia: `additional_characters`.
- Requisito: Consigue 3 personajes adicionales. Peregrino y Peregrina no cuentan para esta meta.
- Rareza: Común.
- Premio: Trofeo (additional_characters-3).
- Estado: Activo.
- Métrica: `additional_characters`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/additional_characters-3-v1.webp` (no generado).

#### Compañía creciente

- ID estable: `additional_characters-5` · familia: `additional_characters`.
- Requisito: Consigue 5 personajes adicionales. Peregrino y Peregrina no cuentan para esta meta.
- Rareza: Común.
- Premio: Trofeo (additional_characters-5).
- Estado: Activo.
- Métrica: `additional_characters`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/additional_characters-5-v1.webp` (no generado).

#### Gran compañía

- ID estable: `additional_characters-10` · familia: `additional_characters`.
- Requisito: Consigue 10 personajes adicionales. Peregrino y Peregrina no cuentan para esta meta.
- Rareza: Poco común.
- Premio: Trofeo (additional_characters-10).
- Estado: Activo.
- Métrica: `additional_characters`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/additional_characters-10-v1.webp` (no generado).

#### Compañeros del Reino

- ID estable: `complete-characters` · familia: `character_collection_v2`.
- Requisito: Reúne los 16 personajes publicados de la colección V2. Las futuras ampliaciones no cambian esta meta.
- Rareza: Común.
- Premio: Trofeo (complete-characters).
- Estado: Activo.
- Métrica: `character_collection_v2`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/complete-characters-v1.webp` (no generado).

### Personalización

Títulos, marcos, variantes y trofeos para contar tu propia historia.

#### Una nueva distinción

- ID estable: `first-title` · familia: `titles`.
- Requisito: Consigue 1 títulos diferentes.
- Rareza: Común.
- Premio: Trofeo (first-title).
- Estado: Activo.
- Métrica: `titles`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/first-title-v1.webp` (no generado).

#### Cinco historias

- ID estable: `five-titles` · familia: `titles`.
- Requisito: Consigue 5 títulos diferentes.
- Rareza: Común.
- Premio: Trofeo (five-titles).
- Estado: Activo.
- Métrica: `titles`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/five-titles-v1.webp` (no generado).

#### Mi primera vitrina

- ID estable: `first-showcase` · familia: `showcase`.
- Requisito: Equipa tu primer trofeo destacado en la vitrina de tu perfil.
- Rareza: Común.
- Premio: Trofeo (first-showcase).
- Estado: Activo.
- Métrica: `showcase`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/first-showcase-v1.webp` (no generado).

#### Marcos del Camino 1

- ID estable: `frames-1` · familia: `frames`.
- Requisito: Consigue 1 marcos de perfil diferentes.
- Rareza: Común.
- Premio: Trofeo (frames-1).
- Estado: Pendiente. El inventario y el equipamiento de marcos de perfil están pendientes.
- Métrica: `frames`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/frames-1-v1.webp` (no generado).

#### Marcos del Camino 5

- ID estable: `frames-5` · familia: `frames`.
- Requisito: Consigue 5 marcos de perfil diferentes.
- Rareza: Común.
- Premio: Trofeo (frames-5).
- Estado: Pendiente. El inventario y el equipamiento de marcos de perfil están pendientes.
- Métrica: `frames`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/frames-5-v1.webp` (no generado).

#### Una identidad propia

- ID estable: `personalization-collection` · familia: `personalization_collection`.
- Requisito: Completa una colección especial de personalización. El catálogo de estas colecciones está pendiente.
- Rareza: Épico.
- Premio: Coleccionable (personalization-collection).
- Estado: Pendiente. Falta el catálogo funcional de colecciones de personalización.
- Métrica: `personalization_collection`.
- Asset provisional: `imgs/mobile/icons/profile-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/characters/personalization-collection-v1.webp` (no generado).

### Comunidad

Amigos y clanes: conquistas que nacen al compartir el camino.

#### Compañero de viaje

- ID estable: `first-friend` · familia: `friends`.
- Requisito: Ten 1 amistad aceptada.
- Rareza: Común.
- Premio: Trofeo (first-friend).
- Estado: Activo.
- Métrica: `friends`.
- Asset provisional: `imgs/mobile/icons/clan-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/social/first-friend-v1.webp` (no generado).

#### Comunidad

- ID estable: `ten-friends` · familia: `friends`.
- Requisito: Ten 10 amistades aceptadas.
- Rareza: Común.
- Premio: Trofeo (ten-friends).
- Estado: Activo.
- Métrica: `friends`.
- Asset provisional: `imgs/mobile/icons/clan-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/social/ten-friends-v1.webp` (no generado).

#### Hermandad

- ID estable: `join-clan` · familia: `clan`.
- Requisito: Únete a un clan activo.
- Rareza: Común.
- Premio: Trofeo (join-clan).
- Estado: Activo.
- Métrica: `clan`.
- Asset provisional: `imgs/mobile/icons/clan-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/social/join-clan-v1.webp` (no generado).

#### Trabajo en equipo

- ID estable: `clan-objectives` · familia: `clan-objectives`.
- Requisito: Completa un objetivo de clan válido y verificado.
- Rareza: Común.
- Premio: Trofeo (clan-objectives).
- Estado: Pendiente. Los clanes existen; aún falta un registro verificable de objetivos completados.
- Métrica: `clan-objectives`.
- Asset provisional: `imgs/mobile/icons/clan-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/social/clan-objectives-v1.webp` (no generado).

### Competición

Partidas y victorias verificadas. Pendiente del historial competitivo.

#### Primera victoria

- ID estable: `multiplayer_wins-1` · familia: `multiplayer_wins`.
- Requisito: Gana 1 partidas multijugador válidas y verificadas.
- Rareza: Común.
- Premio: Trofeo (multiplayer_wins-1).
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_wins`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/multiplayer_wins-1-v1.webp` (no generado).

#### Competidor

- ID estable: `multiplayer_wins-10` · familia: `multiplayer_wins`.
- Requisito: Gana 10 partidas multijugador válidas y verificadas.
- Rareza: Común.
- Premio: Trofeo (multiplayer_wins-10).
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_wins`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/multiplayer_wins-10-v1.webp` (no generado).

#### Gran competidor

- ID estable: `multiplayer_wins-50` · familia: `multiplayer_wins`.
- Requisito: Gana 50 partidas multijugador válidas y verificadas.
- Rareza: Raro.
- Premio: Trofeo (multiplayer_wins-50); Personaje: Pedro.
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_wins`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/multiplayer_wins-50-v1.webp` (no generado).

#### Estratega

- ID estable: `multiplayer_wins-100` · familia: `multiplayer_wins`.
- Requisito: Gana 100 partidas multijugador válidas y verificadas.
- Rareza: Poco común.
- Premio: Trofeo (multiplayer_wins-100).
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_wins`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/multiplayer_wins-100-v1.webp` (no generado).

#### Campeón

- ID estable: `multiplayer_wins-500` · familia: `multiplayer_wins`.
- Requisito: Gana 500 partidas multijugador válidas y verificadas.
- Rareza: Poco común.
- Premio: Trofeo (multiplayer_wins-500).
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_wins`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/multiplayer_wins-500-v1.webp` (no generado).

#### Leyenda de la arena

- ID estable: `multiplayer_wins-1000` · familia: `multiplayer_wins`.
- Requisito: Gana 1.000 partidas multijugador válidas y verificadas.
- Rareza: Poco común.
- Premio: Trofeo (multiplayer_wins-1000).
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_wins`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/multiplayer_wins-1000-v1.webp` (no generado).

#### Primer desafío

- ID estable: `first-multiplayer` · familia: `multiplayer_games`.
- Requisito: Completa una partida multijugador válida y verificada.
- Rareza: Común.
- Premio: Trofeo (first-multiplayer).
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_games`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/first-multiplayer-v1.webp` (no generado).

#### Imbatible

- ID estable: `multiplayer-streak` · familia: `multiplayer_best`.
- Requisito: Gana 10 partidas multijugador consecutivas válidas y verificadas.
- Rareza: Común.
- Premio: Trofeo (multiplayer-streak).
- Estado: Pendiente. Falta un historial de resultados multijugador validados e idempotentes.
- Métrica: `multiplayer_best`.
- Asset provisional: `imgs/mobile/icons/ranking-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/multiplayer/multiplayer-streak-v1.webp` (no generado).

### Misterios del Camino

Hay historias que se revelan mientras avanzas. Guarda un lugar para la sorpresa.

#### Segunda oportunidad

- ID estable: `second-chance` · familia: `recoveries`.
- Requisito: Mejora un nivel desde media estrella hasta tres estrellas.
- Rareza: Común.
- Premio: Trofeo (second-chance).
- Estado: Activo.
- Métrica: `recoveries`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/secret/second-chance-v1.webp` (no generado).

#### Sin mirar atrás

- ID estable: `no-repeat` · familia: `clean_books`.
- Requisito: Completa los 30 niveles de un libro sin repetir ninguno durante el recorrido inicial registrado.
- Rareza: Común.
- Premio: Trofeo (no-repeat).
- Estado: Activo.
- Métrica: `clean_books`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/secret/no-repeat-v1.webp` (no generado).

#### Precisión absoluta

- ID estable: `precision` · familia: `first_perfect_books`.
- Requisito: Completa los 30 niveles de un libro con tres estrellas en cada primera finalización.
- Rareza: Común.
- Premio: Trofeo (precision).
- Estado: Activo.
- Métrica: `first_perfect_books`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/secret/precision-v1.webp` (no generado).

#### Coleccionista dorado

- ID estable: `gold-5` · familia: `gold_books`.
- Requisito: Consigue 5 medallones de oro: completa cada libro con 90 estrellas.
- Rareza: Común.
- Premio: Trofeo (gold-5).
- Estado: Activo.
- Métrica: `gold_books`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/secret/gold-5-v1.webp` (no generado).

#### Tesoro de las Escrituras

- ID estable: `gold-10` · familia: `gold_books`.
- Requisito: Consigue 10 medallones de oro: completa cada libro con 90 estrellas.
- Rareza: Común.
- Premio: Trofeo (gold-10).
- Estado: Activo.
- Métrica: `gold_books`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/secret/gold-10-v1.webp` (no generado).

#### Gran recuperación

- ID estable: `recovery` · familia: `book_recoveries`.
- Requisito: Gana al menos 15 estrellas adicionales respecto a la primera marca registrada de un libro ya completado.
- Rareza: Común.
- Premio: Trofeo (recovery).
- Estado: Activo.
- Métrica: `book_recoveries`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/secret/recovery-v1.webp` (no generado).

#### Regreso triunfal

- ID estable: `return` · familia: `return_perfect`.
- Requisito: Regresa tras 7 días sin completar un nivel y termina uno con tres estrellas.
- Rareza: Común.
- Premio: Trofeo (return).
- Estado: Activo.
- Métrica: `return_perfect`.
- Asset provisional: `imgs/mobile/icons/gift-v1.webp`.
- Asset previsto: `imgs/mobile/achievements/secret/return-v1.webp` (no generado).

## Equivalencias sin duplicar premios

| Presentación | Desbloqueo canónico |
|---|---|
| Biblia completa / 66 medallones / 1.980 niveles | Camino al Reino (`levels-1980`) |
| Colección perfecta / 66 medallones dorados / 1.980 niveles perfectos / 5.940 estrellas | La gran perfección (`stars-5940`) |
| Camino de oro | Trofeo dorado de Antiguo o Nuevo Testamento |
| Colección Hechos | Medallón de Hechos (`book-acts`) |
| Colección Apocalipsis | Medallón de Apocalipsis (`book-revelation`) |

## Economía, pendientes y límites

La campaña paga 30–100 puntos por primera superación y 10 por repetición perfecta; son 59.400–198.000 puntos en una primera campaña. Por eso 250.000 y 500.000 son metas de largo plazo, no de una sola vuelta. La familia entrega distinciones, no más puntos, para evitar ciclos de recompensa. Los importes quedan editables en el administrador.

La sabiduría base es 10 por superación válida; 1.980 niveles representan 19.800 antes de bonos o repeticiones. Salomón exige 15.000 de sabiduría ganada. No se suman respuestas correctas como sabiduría. Cuatro hitos tempranos entregan 20 XP cada uno (80 XP en total); las nuevas metas de días entregan distinciones y cuatro títulos, sin inflación de moneda.

Los 39 pendientes: 7 niveles de cuenta (no existe curva de cuenta), 10 metas de disciplinas (sin clasificación histórica suficiente), 8 competitivas (falta historial verificable), 10 de marcos/skins (premio principal aún no funcional), 2 de colección de marcos, 1 colección de personalización y 1 objetivo de clan. Se muestran con motivo y sin botón de reclamar. Los personajes previamente adquiridos se conservan incluso si su meta está pendiente.

Gran recuperación: mejora de 15 estrellas desde la primera marca observada de un libro completado. Regreso triunfal: 7 días sin actividad y un nivel con tres estrellas. Ambos valores están en la política del catálogo. No se inventa el historial anterior a su registro.

## Producción artística posterior

260 recursos planificados: distinciones por familias, 66 centros de libro, cuatro marcos evolutivos (incluye bloqueado), cinco marcos de rareza, cuatro capas de celebración y personalización. No se usó ImageGen en esta fase, por instrucción del propietario.

Paquetes de 4–8 ilustraciones por plancha con celdas separadas, fondo transparente y margen seguro del 12% por lado. Validar nombres/IDs y siluetas antes de cortar. Exportar centros 256×256 WebP y marcos 320×320; conservar PNG fuente y prompt. Los atlas de skins se prepararán individualmente según IdleStage, no como iconos estáticos. Revisar cada recorte en móvil antes de marcarlo definitivo.
