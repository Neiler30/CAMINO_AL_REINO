# Gracias por caminar con nosotros

**DEKLAN STUDIO · Primera edición limitada · gracias2026**<br>
Publicada el 21 de diciembre de 2026 en [Camino al Reino](https://caminoalreino.gt.tc/documentacion). La versión pasó de **1.5.0 · R005 · #11** a **1.6.0 · R005 · #12** y la caché de v95 a v102. El contenido bíblico se conserva.

## Estado y alcance

El [panel del evento](https://caminoalreino.gt.tc/admin/agradecimiento) registró la activación el 21/12/2026 a las 12:14:16. El cierre es el 25/12/2026 a las 23:59:59, hora de Bogotá. Al abrir había 8 cuentas elegibles y ningún propietario previo. El primer reclamo quedó registrado a las 12:17:25. En esa comprobación había 1 confirmado, 7 pendientes y 0 errores. La entrega es permanente para quien confirme a tiempo.

### Conciliación en producción

El 21/12/2026 a las 12:13:41 se registraron **39 piezas por recibir para 5 de las 8 cuentas**. De ellas, 5 corresponden al Pase, 21 a la campaña y 13 a otras metas. Se registraron derechos de cobro sin repetir premios base ni efectuar cobros por los jugadores. La simulación posterior indicó cero registros nuevos. Las pruebas de reclamación repetida se hicieron sobre una copia.

### Controles del despliegue

- Antes del cambio se verificó la integridad del ZIP privado de `htdocs` del 20/12/2026, con 1.661 archivos. El historial coincidía hasta el envío 11. Dos ilustraciones anteriores de tarjetas diferían del manifiesto previo y se conservaron. El respaldo SQL manual es del día anterior y no incluye las altas posteriores.
- Se comprobó en phpMyAdmin el paso de 96 a 100 tablas tras la migración aditiva. Se instalaron 193 archivos en nueve lotes, incluidos 138 recursos gráficos, 2 MP3, 6 archivos de catálogo y dependencias, 45 de integración, el Service Worker y el historial. Se verificaron las huellas locales de los paquetes. No se sustituyeron la conexión, las cuentas, el banco de Sala ni las voces anteriores del Estudio.
- El Taller mostró las 98 piezas. Al recorrerlo se cargaron las 151 imágenes de la vista final, sin imágenes fallidas. Se abrió Mi apariencia desde Perfil. En ambos ensayos de voz se comprobó el avance del texto, la opción de silenciar y el cierre sin reclamar. Inicio mostró la presentación del regalo.
- El servidor entregó el Service Worker v102. La guía y el modal de Inicio mostraron «Tu colección del Reino». El botón Ver detalle apunta a la guía y la base registró un envío 12 con 8 destinatarios. El envío no acredita la lectura en cada dispositivo.
- Con el historial publicado, `php tests/releases.php --database` pasó en una instancia temporal de MariaDB en bucle local. Se ensayaron las ventanas de avisos, altas, pausa, vencimiento, concurrencia, lectura y reintentos. La instancia se apagó al terminar.
- La descarga de comprobación posterior del sitio agotó el tiempo de espera. No se verificó la igualdad binaria de todos los archivos remotos. El respaldo anterior sí se validó.

El titular entregó el ZIP SQL del 20 de diciembre a las 13:22 de Colombia. Se comprobó la integridad del archivo y se restauraron sus 96 tablas en una base desechable de MariaDB local. No se realizó otra exportación. En desarrollo se instaló la migración aditiva. El panel local también registra una revisión y la publicación de Peregrina. El evento está activo en desarrollo. Su activación local no se incluye en los archivos de producción. El paquete de hosting del 16 de diciembre es anterior a la última revisión y no sirve como copia actual de archivos.

## Simulación previa sobre la copia del 20 de diciembre

| Comprobación sobre la copia | Resultado |
|---|---:|
| Cuentas reales activas analizadas | 7 |
| Cuentas con piezas pendientes | 5 |
| Piezas por metas cobradas del Pase | 4 |
| Piezas por niveles y niveles perfectos | 21 |
| Piezas por logros, trofeos y aperturas | 11 |
| Pendientes distintos registrados en la copia | 36 |
| Filas añadidas por la segunda ejecución | 0 |
| Propietarios anteriores de Joven explorador en la copia | 0 |

Se probaron las 36 reclamaciones con sus 36 reintentos en la copia. La siguiente consulta encontró las 36 piezas en propiedad y cero pendientes. Las tablas de usuarios, recibos del Pase, progreso de niveles y personajes mantuvieron sus huellas. La operación ordinaria de recogida escribe inventario y recibos, guarda el estado de Tesoros y vuelve a evaluar logros. La simulación de pendientes por sí sola no cobra premios. Las cifras de la copia no constituyen un recuento del día de activación.

### Catálogo y seguridad

El catálogo de [Mi apariencia](APARIENCIA.md) contiene 98 piezas. Se retiran las cinco entregas de bienvenida sin tocar la propiedad existente. Cada nivel distinto superado con estrellas cuenta una vez.

| Niveles | Premio |
|---:|---|
| 1 | Marco Madera antigua |
| 2 | Destellos del alba |
| 3 | Dorada del Reino |
| 4 | Marco Bronce |
| 5 | Jardín del Edén |
| 6 | Hojas del olivo |
| 7 | Caminante |
| 10 | Devoto |

El título **Joven explorador** conserva su identidad de inventario, clave `title1`, rareza común y estandarte rotulado. La procedencia exclusiva es el regalo del creador. Queda fuera de la bienvenida, metas, lotes, cofres, sorteos, edición en el Taller y concesión ordinaria. La reposición administrativa de premios no debe borrar el título. Se conserva la titularidad previa y se registra por separado al confirmar. Después del 25 de diciembre de 2026 los titulares pueden seguir usándolo. Los demás verán la edición finalizada.

El servidor cruza las posiciones del Pase con los recibos cobrados en `growth_marks`, el progreso y la propiedad actual. Una meta sin cobrar conserva su flujo normal. Para las ya cobradas, el jugador solo recoge la pieza faltante. La revisión registra una fila por cuenta, clave y origen. La lista visible y la validación al cobrar se calculan a partir de los datos reales, incluso si el administrador cambia una condición. Basta entrar en Premios y pulsar **Ver mis recompensas**, o usar **Perfil → Mi apariencia → Por recibir**. Los indicadores del Pase permiten abrir la pieza específica. No se conceden recursos al iniciar sesión.

La API exige sesión, mismo origen, POST y CSRF. El servidor elige la cuenta, el título, el guía y el reloj. La confirmación adquiere el bloqueo de jugador con `st_tx`, verifica elegibilidad y plazo, respeta la propiedad anterior, cambia solo el título mediante `wt_title` y guarda un recibo único dentro de la misma transacción. Un reintento recupera la confirmación sin volver a equipar o premiar. Una vista previa administrativa nunca concede el objeto. Los datos privados usan `no-store`. Se mantienen las restricciones del sitio a fuentes PHP internas, migraciones y datos. La sesión de pruebas de campaña queda excluida.

## Operación en el panel

En **Contenido → Regalo del creador** (`admin/agradecimiento`) se muestran estado, inicio, cierre, cuenta regresiva, jugadores, confirmaciones, propiedad anterior, pendientes, expirados, errores e historial. La cuenta regresiva es informativa. Se cierra a las **23:59:59 del 25 de diciembre de 2026 en Bogotá**, con límite exclusivo a las 05:00 UTC del día 26. El servidor revalida al confirmar aunque la escena lleve abierta varios minutos. No hay prórroga ni reactivación automática.

1. Ensayar cada narrador. El MP3 del titular dura unos 69,8 s. Las once marcas iniciales de Peregrino son aproximadas y editables. Peregrina utiliza la edición publicada en el panel local, de 76,83 s. Se comprobó la huella del fichero contra el MP3 de Descargas. Se corrigieron las once marcas de la edición local y las del paquete. La revelación comienza a los 53,26 s para Peregrina y a los 48,2 s para Peregrino. Las ediciones posteriores conservan sus propios tiempos. Si falta la voz se muestra el guion con subtítulos.
2. Para reemplazar la voz, en la sección de Peregrina elegir el MP3, ajustar los once tiempos de inicio en segundos y guardar el borrador. Empezar en 0. Usar valores crecientes y punto decimal. Ensayar el borrador y pulsar **Publicar voz**. Se valida el formato y la duración en el servidor. Las ediciones se guardan por huella, conservando la voz anterior hasta publicar. Véase [Game Audio Kit](GAME_AUDIO_KIT.md).
3. Pulsar **Simular** y comparar contra el progreso actual. **Registrar pendientes** crea la fotografía auditable, sin mover saldos ni activar la presentación. Repetir si hubo altas o cambios.
4. Solo tras verificar el despliegue, usar **Activar edición limitada** y confirmar con el nombre del estudio. Verificar hora y métricas. Inicio espera los avisos, tutoriales y cuadros abiertos. Omitir la narración lleva a la tarjeta final. Solo **Continuar mi aventura** solicita la entrega. Cerrar la PWA antes de confirmar permite retomar desde Inicio dentro del plazo.

## Auditoría de Sala y campaña

Se conserva el premio de **10 Puntos de Sala por victoria**, independiente del ranking global, con límite predeterminado de 100 diarios. El respaldo no contenía una configuración económica personalizada. Siguen las validaciones de victoria y abandono. La campaña mantiene 180 niveles, 1.800 preguntas y 20 desafíos. No se cambiaron los bancos, corazones, precios ni límites de partida.

El catálogo local de Sala tiene 3.000 preguntas jugables de las 10.000 proyectadas. Hay 1.500 por testamento, 1.200 de historia, 1.200 de personajes, 300 de versículos y 300 de doctrina. Son 770 fáciles, 1.049 medias y 1.181 difíciles. La auditoría técnica comprueba estructura, opciones, citas, justificaciones y duplicación. Se registraron cero duplicados y 182 advertencias a revisar. El campo individual de revisión marca 1.800 revisadas y 1.200 pendientes aunque existen aprobaciones por lotes y 3.000 activas. No se alteraron los estados editoriales ni se hizo una nueva revisión teológica. La matriz interna de 4.800 es un objetivo intermedio de la herramienta. El Centro de Sala del respaldo no tenía ediciones personalizadas. No se contó de forma independiente el catálogo de archivos del hosting.

## Despliegue y reversión

- Confirmar en el administrador de archivos el dominio, su raíz real, la versión previa y que el historial termine en #11. Guardar una copia privada actual de los archivos desplegados, con imágenes y voces subidas desde el panel. Comparar el manifiesto y detenerse ante diferencias sin revisar. Nunca subir la carpeta de preparación completa, el SQL, copias, documentos internos ni credenciales.
- Aplicar únicamente [gratitude.sql](../php/migrations/gratitude.sql) con la base correcta en phpMyAdmin. Crea `gratitude_event`, `gratitude_claims`, `gratitude_log` y `appearance_review` sin truncar ni sustituir tablas. Repetir conserva la fila inicial, el inicio y los recibos. Comprobar InnoDB, PHP compatible, límites de carga y escritura de las carpetas de voz y arte.
- Instalar los ZIP numerados de recursos, luego el código nuevo y después las integraciones. Usar una publicación atómica o ventana sin partidas activas. No sobrescribir voces del estudio ni configuraciones del servidor. Verificar el panel y el catálogo antes de aplicar el Service Worker. Comprobar una actualización desde caché 95, versión 102 y ausencia de páginas privadas en Cache Storage.
- Verificar entrega, expiración, indicadores, perfil y Pase con previsualización y cuentas autorizadas. Registrar pendientes y activar solo si el plazo sigue abierto y las pruebas son correctas. El historial final se instala al último. Regenerar fecha y revisar texto si cambió el día. Si el período ya terminó, no abrir el regalo ni anunciarlo como disponible. Una entrada pública nueva puede iniciar notificaciones al visitar Inicio. Revisar el panel de avisos, la campana, métricas y errores tras publicar.
- Ante fallos detener la publicación, desactivar el aviso desde Avisos y suspender la ruta de entrega si es necesario. Restaurar el código y recursos de la copia real en orden inverso, respetando las voces posteriores. Publicar una revisión de caché superior con el código estable. Conservar las tablas nuevas, inventarios, recibos, envíos y progreso posterior. Si ya hubo entregas, mantener la reserva de `title1` y corregir hacia adelante antes de reabrir. Nunca restaurar sobre producción toda la base histórica ni reutilizar un número de envío distribuido.

## Verificación y archivos

- `php tests/gratitude.php` prueba doble migración, permisos, dos guías, marcas, panel, activación única, cierre exacto, concurrencia en dos conexiones, reconexión, propietario previo y equipamiento. El ensayo positivo se ejecutó dentro del período de 2026.
- `node --test tests/gratitude-voice.cjs` comprueba la salida del canal Voces con un analizador, el cambio de boca en el atlas, el silencio previo, la reanudación y la salida. Con `CAR_FULL_VOICE=1` reproduce ambos MP3 completos y mide cada cambio de párrafo frente al reloj de audio.
- `node --test tests/gratitude.cjs` prueba en Chrome la cola inicial, la omisión, confirmación, expiración y fallo de red con respuestas simuladas. Se revisaron 320, 390, 430 y 1280 px, incluidas las vistas del panel. Las pruebas de navegador de audio pasaron en Chrome, Chrome móvil emulado y Firefox. El binario WebKit disponible carece de Web Audio y solo probó el arranque en silencio.
- Se probaron progresión, Tesoros, Centro de Jugadores, balance, guías, publicaciones, apariencia, presentaciones, audio y banco de Sala. Queda pendiente comprobar la actualización desde v95 en instalaciones físicas de Android e iOS y escuchar ambos guiones completos con la animación de boca en esos dispositivos.
- El manifiesto privado detalla las rutas y huellas del paquete. Los componentes principales son `php/includes/appearance*.php`, `php/includes/gratitude*.php`, `php/api/gratitude.php`, `admin/agradecimiento.php`, `admin/apariencia.php`, los datos, scripts y hojas de estilo de ambos módulos, las integraciones de Inicio, HUD, Perfil, Premios, Tesoros y Pase, el arte, las dos voces y el Service Worker. El índice local de versiones conserva el último envío público.
