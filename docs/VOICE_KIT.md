# Camino al Reino Voice Kit · Encuentros V2

Peregrino y Peregrina son los narradores oficiales de campaña. Los protagonistas bíblicos se muestran con sus sprites, gestos y expresiones. El guía relata los acontecimientos en tercera persona y conversa con el jugador. Los guiones son adaptaciones educativas. Identifica las citas literales y atribuye las interpretaciones con cuidado.

## Selección de voz

El perfil masculino usa Peregrino y el femenino usa Peregrina. El nombre y el personaje equipado nunca intervienen. Si falta el sexo, toca el nombre del narrador en la ventana para alternar. La elección se guarda por cuenta en campaign_guide_preferences. Sin preferencia previa se utiliza la guía configurada para el inicio, con Peregrino como valor automático inicial. El ensayo permite ambas voces sin cambiar las preferencias personales.

La introducción y los tutoriales cinematográficos siguen usando `data/character-voices.json` y sus marcas de tiempo. Los encuentros usan clips independientes con la misma preferencia de silencio `camino.voiceMuted`, el volumen de voz del sistema de campaña y un solo reproductor activo. No reutilices una voz distinta ni el audio de un personaje bíblico. El texto permanece legible si falta el archivo. Al avanzar, cerrar, ocultar la pestaña o cambiar de guía se detiene la pista. Si el navegador bloquea la reproducción automática, usa Repetir voz.

## Producir las voces en ElevenLabs

1. Abre [Estudio Narrativo → Voces](http://localhost/juego/admin/stories.php#voces). Filtra por narrador, estado y encuentro. La vista reúne una entrada por ruta, incluye los tutoriales del sistema y descuenta las repeticiones.
2. Usa Copiar texto en una tarjeta para pegar el fragmento en la voz oficial correspondiente de ElevenLabs. Copiar todos los textos reúne textos distintos del filtro sin rutas. Copiar guion con rutas incluye cada destino y sirve como lista de producción. No grabes las rutas ni concatenes un lote en un único archivo.
3. Exporta cada fragmento en MP3 y guárdalo en la ruta relativa a la raíz del juego indicada en la tarjeta. Crea las carpetas necesarias. Las pistas automáticas de encuentro se guardan en `sonidos/dialogos/encuentros/{peregrino|peregrina}/{id}/`. El nombre combina posición, tipo y una huella del texto. Un cambio de guion cambia el nombre esperado. El marcador {player_name} se pronuncia «viajero» en las pistas y se sustituye por el nombre público en pantalla.
4. Los premios y despedidas idénticas comparten archivos en `_comunes/` dentro de cada voz. Los tutoriales de encuentro, primera ayuda y bolsa usan `sonidos/dialogos/{guía}/stories_{meeting|found|bag}.mp3`. No cambies las rutas históricas de la introducción.
5. Para nombres propios, despliega Archivos de voz opcionales en cada paso del editor y asigna el nombre .mp3 de cada narrador. Se admiten minúsculas ASCII, números, guiones y guion bajo. El prefijo comun_ permite compartir una línea dentro de la carpeta de un guía. Una advertencia de conflicto indica que dos guiones distintos comparten un nombre. Corrige la colisión antes de producir. Al sustituir una pista personalizada se recomienda versionar el nombre.
6. Actualiza la vista. La duración procede de los metadatos reales del archivo. Comprueba el idioma, entonación, duración, inteligibilidad y final de la pista con el reproductor. Ensaya también en móvil con ambos narradores, silencio, repetición y las dos reacciones. Publica solo después de revisar el texto y su relación con el pasaje.

La V2 inicial tiene 80 rutas únicas de producción entre ambas voces, incluidos seis clips de tutoriales. La interfaz permite trabajar sin credenciales externas. No se crean grabaciones ni se envían datos a ElevenLabs desde el juego.

## Saludo en el mapa y narración continua

Al tocar al personaje, el fragmento saludo se escucha sobre el mapa. En el nivel 6 coincide con la flecha hacia el arcoíris. El evento de fin del audio deja 350 ms entre líneas. Si falta el MP3, hay un error o se silencia la voz, la duración se calcula con el texto (1,1 s más 355 ms por palabra, mínimo 3,8 s). La pregunta espera al jugador. La reacción, la enseñanza, el premio y la despedida continúan automáticamente. La invitación iluminada sustituye al cuadro de ayuda inicial de encuentro. La pista histórica stories_meeting se conserva en el catálogo.

El enlace [Pendientes de Peregrino](../admin/stories.php#voces-peregrino) filtra la producción por voz y por archivos faltantes. Actualizar vuelve a consultar las rutas guardadas.
