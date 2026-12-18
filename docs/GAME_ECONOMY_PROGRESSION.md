# CAMINO AL REINO — GAME ECONOMY & PROGRESSION DESIGN

## Reglas vigentes · diciembre de 2026

El HUD muestra el nivel de campaña. El número del nivel identifica una etapa del Camino. La XP se acumula entre etapas y abre metas del Pase del Reino. Las estrellas registran el dominio de cada nivel. El servidor conserva la mejor nota y el progreso de personajes y colecciones.

| Recurso | Obtención | Uso |
| --- | --- | --- |
| Puntos | Campaña, sala, regalos diarios, eventos y premios configurados | Clasificación y rango actuales. Pueden bajar por abandono |
| XP | Estrellas de campaña, calendario, eventos y logros configurados | Alcanzar metas permanentes. Reclamar conserva la XP |
| Sabiduría | Avances, desafíos, rachas, sala, encuentros, pase y premios | Intercambio por ayudas. La cantidad histórica obtenida se conserva |
| Ayudas | Bolsa compartida por encuentros, pase, prestigio y Tesoros | Aventura. El consumo queda en story_ledger |
| Colección | Logros y eventos, hitos y medallones | Perfil y vitrina. Los cambios de rango conservan lo adquirido |

## Competición

Orden descendente por puntos actuales, desempate por ID ascendente. Las cuentas de prueba se excluyen del ranking público y de la contribución de clanes. Los clanes activos suman los puntos de sus integrantes elegibles. El emblema del rango es independiente del escudo elegido por cada clan.

- Jugadores con valores predeterminados. Bronce 0, Plata 1.000, Oro 2.500, Platino 5.000, Diamante 10.000, Maestro 25.000, Gran Maestro 50.000 y Legendario 100.000. Los ascensos desde Plata ofrecen una vez 5, 10, 15, 20, 25, 30 y 35 de Sabiduría en Premios. Una subida múltiple registra cada hito y agrupa el aviso. Un descenso conserva los recibos.
- Clanes. Peregrino 0, Creyente 25.000, Discípulo 75.000, Testigo 150.000, Vencedor 300.000 y Heredero 500.000. La fuente compartida es realm_clan_ranks en php/includes/ranks.php.
- Deudor se aplica por debajo de cero puntos. El perfil indica la diferencia para llegar a cero. La recuperación es automática al obtener suficientes puntos. Véase [Disciplina](DISCIPLINE.md).

## Primera victoria y repeticiones

La respuesta aislada en campaña aporta al resultado. Se liquida al terminar el intento verificado. Fallar puede costar una vida y agotar las vidas supone derrota. Una derrota inicial conserva la posibilidad de obtener la primera victoria íntegra. Los importes de referencia están en php/includes/economy_rules.php.

| Aciertos | Estrellas | Puntos | XP |
| --- | --- | --- | --- |
| 0 a 4 o derrota | 0 | 0 | 0 |
| 5 | 0,5 | 30 | 7 |
| 6 | 1 | 50 | 15 |
| 7 | 1,5 | 60 | 22 |
| 8 | 2 | 75 | 30 |
| 9 | 2,5 | 90 | 37 |
| 10 | 3 | 100 | 45 |

La XP inicial es la parte entera de estrellas por 15. Mejorar una victoria a tres estrellas por primera vez aporta 10 puntos y 5 XP. Repetir una victoria perfecta aporta cero. El diseño anterior premiaba la repetición perfecta indefinidamente y podía consumir la primera victoria con un intento fallido.

Se ganan 10 de Sabiduría al superar un nivel, 2 al conseguir por primera vez tres estrellas, 5 por desafío nuevo resuelto en una victoria, 5 al completar cada racha de cinco primeros avances perfectos consecutivos, 20 al terminar el libro y 30 al alcanzar sus 90 estrellas. La lógica de marcas únicas está en php/includes/progression_campaign.php.

## Pase del Reino

[Vista del pase](../rewards.php#experience). Para cada posición se compara la XP acumulada con la meta. La barra muestra XP total dividida por la meta siguiente, limitada al 100 %. Las fichas muestran cantidad, uso, inventario, estado y una lectura breve al alcanzar la meta. Los premios se reclaman individualmente. Se puede abrir Mis ayudas o Tesoros desde la ficha recibida.

| XP | Premio | XP | Premio |
| --- | --- | --- | --- |
| 100 | 1 ayuda 50/50 | 10.000 | 2 corazones |
| 250 | 1 pergamino | 15.000 | 2 escudos |
| 500 | 20 de Sabiduría | 20.000 | 60 de Sabiduría |
| 1.000 | 1 corazón | 30.000 | 3 ayudas 50/50 |
| 2.000 | 1 escudo | 45.000 | 3 pergaminos |
| 3.500 | 2 ayudas 50/50 | 60.000 | 3 corazones |
| 5.000 | 40 de Sabiduría | 75.000 | 3 escudos |
| 7.500 | 2 pergaminos | 90.000 | 100 de Sabiduría |

La posición es la identidad permanente del premio. Al editar el umbral o el contenido se conserva el recibo original con cantidad y umbral. Quitar y volver a añadir la misma posición tampoco duplica el premio. El servidor valida sesión, CSRF, revisión, posición y XP. En una sola transacción bloquea al jugador, inserta la marca única pass-{índice}, entrega el recurso y guarda la auditoría. La interfaz envía posición y revisión. Los cobros por los niveles antiguos de experiencia están deshabilitados. El pase carece de fecha de caducidad.

## Tesoros, fuentes y proyección

[Catálogo](../rewards.php#treasures). 50/50 cuesta 40, Pergamino 50, Segunda oportunidad 75 y Escudo 100 de Sabiduría. Con 12 de Sabiduría por victoria perfecta básica se necesitan cuatro primeras victorias para la ayuda más barata. El catálogo admite paquetes, vigencia, requisito de XP, límite por jugador y tope de almacenamiento para intercambios. Se verifica la cantidad, precio efectivo, disponibilidad, fondos y espacio al confirmar. El identificador único de orden impide el doble cargo. En Aventura se permiten normalmente dos ayudas por nivel y una por pregunta. En desafíos se restringen la pista y 50/50. El escudo depende de las reglas del desafío.

El calendario entrega en una semana completa 695 puntos, 149 XP y 5 de Sabiduría incluido el extra por siete días. En [Sala](SALA.md), el primer acierto de cada ronda suma 10 puntos a la cuenta. Con velocidad activada se añaden 5 si se acierta antes de la mitad del tiempo. También se reciben por defecto 2 de Sabiduría por acierto ganador hasta 20 diarios. Los encuentros, eventos y logros usan sus propios catálogos y recibos. Las recompensas de campaña se calculan en el servidor. La pantalla de resultados solo las presenta y reproduce los avisos de rango antes de navegar.

La campaña prevista de 66 libros contiene 1.980 niveles y 5.940 estrellas. Con los valores iniciales, una campaña perfecta sin abandonos aporta 198.000 puntos y 89.100 XP. Las 1.239 preguntas de desafío previstas, los libros, el oro y las rachas llevan la Sabiduría de campaña a 35.235. Los siete rangos añaden 140 y el pase hasta 75.000 XP añade 120 si se reclama todo lo disponible. La última meta requiere 900 XP de otras fuentes. Es una proyección del plan completo, sujeta a publicación de contenido y a los valores del servidor.

## Administración y mantenimiento

[Economía](../admin/economia.php) permite comparar configuración publicada y borrador. Rangos, Pase de XP y Tesoros se publican juntos con revisión, motivo, confirmación e informe de impacto. El pase admite de 1 a 100 metas estrictamente crecientes y una ayuda o Sabiduría de 1 a 100 unidades por meta. El texto de lectura rota cada 16 posiciones. La política de premios de rango al publicar afecta a los nuevos hitos de prestigio. Las metas pendientes del pase consultan la configuración publicada. Los importes de campaña, sala y calendario tienen su propio flujo.

El simulador compara perfiles de 1,5, 2, 2,5 y 3 estrellas por victoria. Estima desafíos resueltos al 35 %, 65 %, 90 % y 100 %, aplica los abandonos introducidos y supone cobros disponibles. Las cantidades de intercambio son alternativas. Excluye calendario, sala y eventos. Revisar especialmente el coste en victorias de cada ayuda y el máximo por primera obtención antes de publicar.

El Laboratorio del Jugador usa cuentas de prueba y guarda respaldos. Para probar una ficha, coloca la XP justo antes de una meta, comprueba el bloqueo, suma la diferencia y reclama. Verifica el recibo incluso tras recargar. Los casos de deuda, rango máximo, inventario y caída de rango permiten revisar los otros recursos. Las operaciones administrativas requieren permisos del servidor.

## Historial y compatibilidad

- La versión V2 trasladó la clasificación de XP a puntos y añadió auditoría, máximos, canjes y avisos. growth_log identifica recurso, origen, diferencia, antes y después, actor, operación, versión y huella de reglas. growth_base toma el mayor valor demostrable de las fuentes históricas disponibles. Es un mínimo conocido cuando faltan registros antiguos.
- php/migrations/progression.php es de consola. Sin argumentos presenta la simulación. Tras copia de seguridad, --apply instala tablas, marcas iniciales y definiciones sin convertir monedas. Antes de repetir en otra instalación comprobar las migraciones de historias y disciplina. Los registros previos de configuración se conservan en growth_versions.
- El Pase del Reino sustituyó la curva de niveles secundarios. gp_config adapta configuraciones previas en lectura, incluidos requisitos de tienda. El perfil omite el extracto de movimientos. El panel administrativo conserva la auditoría.
- Verificar con tests/progression.php y las pruebas de historias, disciplina y centros administrativos en una instalación de desarrollo. Cada nuevo origen debe definir límites, recibo, efecto en la clasificación y comportamiento en repeticiones.

## Forja y tesoros

La Forja consume Sabiduría mediante el mismo libro de movimientos de progresión. Las llaves, los elixires y las ayudas comparten inventario. El intercambio anterior sigue en rewards.php#barter. Consultar [la auditoría de garantías, extras, llaves y recuperación](WISDOM_TREASURES.md).
