# Cámara de Tesoros y Forja de Llaves

## Instalación y acceso

Aplicar una vez `php php/migrations/vault.php --apply` después de las migraciones de historias, logros y progresión. Se puede volver a ejecutar sin sustituir versiones, recibos ni inventarios. Sin el parámetro solo valida las definiciones. Se requiere InnoDB y PHP 8.1 o superior. La versión activa se carga desde vault_versions. Las dotaciones de pruebas se ejecutan exclusivamente con el permiso administrativo y el distintivo de cuenta de pruebas.

El acceso del jugador está en `rewards.php#treasures`, `#forge` y `#bag`. Apariencia está en `profile.php#look`. El pase abre la ficha al tocar la tarjeta. El estudio `admin/tesoros.php` permite revisar el catálogo, la producción, el historial, las ayudas y la configuración sonora. La pestaña Laboratorio solo representa escenas locales. La publicación y la intervención en una cuenta exigen una razón y confirmación. Se conserva el historial en vault_audit. Los precios que siguen son los de partida.

## Auditoría del premio

El primer modelo definía provisiones repetibles y piezas de colección garantizadas de una sola vez. El modelo de dos ediciones posterior entregaba provisiones fijas y un extra ponderado por apertura en ambas ediciones. La unificación solicitada retiene el nombre y la probabilidad especial de la colección, el lote fijo y la unión de los premios posibles, incluida la XP adicional de provisiones. Por eso cambia el reparto interno de los comunes de colección. La tasa especial anterior de provisiones era 5, 8, 12, 16 y 22 %. La tabla refleja el modelo unificado inicial.

|Llave|Sabiduría|Garantizado por llave|Unidades del extra de ayuda|XP si toca como extra|Especial si queda alguno|
|---|---:|---|---:|---:|---:|
|Bronce|50|1 pista, 1 ayuda 50/50 y 25 XP|1|15|12 %|
|Plata|150|2 pistas, 2 ayudas 50/50, 1 escudo y XP ×1,5 durante 30 min|2|25|16 %|
|Oro|350|3 pistas, 3 ayudas 50/50, 1 corazón, 1 escudo y XP ×2 durante 30 min|4|40|22 %|
|Épica|750|5 pistas, 5 ayudas 50/50, 3 corazones, 3 escudos y XP ×2 durante 120 min|7|70|28 %|
|Legendaria|2.000|10 pistas, 10 ayudas 50/50, 8 corazones, 8 escudos y XP ×3 durante 15 min|15|100|35 %|

Los potenciadores se entregan en inventario. Al activarlos se aplica el factor más alto disponible a la XP de campaña, limitado por el máximo configurado, inicialmente ×3. No se multiplican los regalos, la XP de cofres ni la del pase. Las piezas permanentes se conservan al restaurar la apariencia.

La tirada extra usa 10.000 resultados equiprobables con random_int. Los pesos comunes iniciales son 4 para 50/50, 3 para pista, 2 para corazón, 1 para escudo y 3 para XP. Los especiales de aspecto pesan 2 cada uno. El beneficio permanente, si existe, pesa 1. Se excluyen los únicos obtenidos, incluidos los de otra procedencia y los marcados previamente por el sistema. Cada grupo reparte su cuota de puntos básicos y el último elemento elegible recibe los restos. Si se agotan los especiales, el 100 % pasa a comunes. La ficha presenta la probabilidad de la próxima tirada. Los datos vigentes de la ficha y del recibo tienen prioridad sobre estos ejemplos.

## Apertura y recuperación

Hay un cofre publicado por familia. La lectura del catálogo inicial combina supplyN y jewelN en jewelN. Conserva los recibos originales y suma sus cantidades históricas. Las nuevas versiones no permiten publicar dos cofres para la misma familia. Los 30 personajes reservados siguen pendientes de arte, sin acceso de jugador. Su única fuente es data/characters.json. Para publicar más adelante habrá que revisar la compatibilidad del personaje con la familia y la política de edición activa. Entre las referencias del catálogo está [Hageo 1](https://www.biblegateway.com/passage/?search=Hageo+1&version=RVR1960%3BDHH%3BRVR1995).

Cada pulsación directa elige 1 o hasta 3 del mismo tipo. El cliente desactiva la apertura múltiple con una sola llave. El servidor verifica cantidad, existencias, límites, espera, versión y firma de las probabilidades en una transacción con bloqueo de jugador. Por cada llave entrega el lote y recalcula el sorteo excluyendo los únicos previos del mismo grupo. Las entradas contables usan identificadores separados. Un recibo por usuario y operación registra la suma y cada tirada. El historial muestra las últimas 100 operaciones. Omitir, pausar, cerrar o reproducir de nuevo solo afecta a la presentación. El acuse seen llega después del resumen. Si falla una operación, se revierte el lote completo.

La opción de omitir la confirmación se guarda por identificador público de jugador y navegador, solo para forjar una unidad. Cantidad vuelve a abrir la confirmación y permite desmarcarla. Ni los saldos ni la propiedad se determinan a partir de localStorage.

## Balance y pruebas

Con los precios actuales seis llaves de cada familia cuestan 19.800 de Sabiduría en total. Es una referencia de presupuesto para 30 aperturas. No garantiza obtener 30 piezas distintas. A 10 por primera victoria, los 1.980 niveles previstos aportarían 19.800 antes de bonificaciones. La campaña publicada aún no cubre todos esos niveles. Revisar el balance con movimientos reales antes de habilitar personajes.

Ejecutar `php tests/vault.php` con permisos de creación de un esquema temporal. Cubre permisos, inventario, activación, equipamiento, pesos por enumeración de tiradas, lotes, rechazo de cantidades inválidas, publicación y recuperación idempotente. El ensayo borra únicamente su esquema aleatorio al finalizar.

## Edición limitada de 2026

El catálogo excluye `title1` de los lotes, sorteos y entregas administrativas. [Joven explorador](AGRADECIMIENTO.md) se equipa como los demás títulos después de recibirlo. Las piezas de campaña y del Pase se reclaman por separado. Véase [catálogo actualizado](APARIENCIA.md).
