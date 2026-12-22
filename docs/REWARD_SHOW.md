# Premios, presentación y devolución administrativa

**19 de diciembre de 2026 · Publicado en InfinityFree · Caché 95.** Se conserva el historial de versiones y avisos.

## Resultado visual

| Premio | Ejemplo |
| --- | --- |
| Compañero | [Reverso](media/reward-show/reverso.png) · [Carta de Eva](media/reward-show/eva.png) |
| Ascenso | [Plata](media/reward-show/plata.png) → [Oro](media/reward-show/oro.png) → [Sabiduría recibida](media/reward-show/sabiduria.png) |
| Panel inferior | [Trofeo Compañía creciente](media/reward-show/trofeo.png) |
| Pase | [Perfil con dos metas pendientes](media/reward-show/perfil.png) |
| Administración | [Botón](media/reward-show/jugador.png) · [Vista previa del retiro](media/reward-show/vista-previa.png) |

Capturas en Chrome local con identidades ficticias. La carta de Eva y las fases de giro se reprodujeron con datos de presentación. El trofeo, el saldo de rango y la reapertura se comprobaron mediante operaciones de servidor en una base desechable.

## Auditoría por sistema

| Área | Presentación e integración |
| --- | --- |
| Perfil y Colección | La adquisición usa carta, giro, personaje y contador. El jugador puede continuar sin equipar. Los permisos se comprueban de nuevo al equipar. |
| Logros, títulos, insignias, trofeos y coleccionables | El panel de premio presenta la pieza principal y sus complementos. Las entregas múltiples se resumen. Los títulos de logros admiten equipamiento desde la presentación. |
| Medallones | Se conserva el álbum y se compara el estado al visitar el salón. La evolución pasa de un grado al siguiente con el arte del libro. |
| Pase del Reino | Se conserva la ficha que explica el uso. El panel compacto muestra existencias y acceso a las ayudas o a Tesoros. El HUD y la barra mantienen la primera meta pendiente. |
| Rango | Las subidas consecutivas se agrupan. El aviso usa origen y destino del movimiento. Muestra el total de Sabiduría de los hitos pendientes y el desglose si hay varios. Al cobrar una marca histórica se ilustra el escalón anterior del catálogo y el rango del premio. Solo el recibo de cobro indica el saldo acreditado. |
| Cámara y Forja | Se conserva la apertura de uno a tres cofres, el resumen de botín y la animación de forja. Compañeros y apariencias especiales pueden continuar en el presentador. |
| Eventos | Se usa el resumen del cobro con el personaje recién obtenido, si lo hay. Los eventos informativos conservan su flujo. |
| Campaña, Sala, corazones, encuentros y calendario | Se mantienen las escenas de victoria, puntuación, recarga, diálogo y calendario. Se aprovecha la respuesta breve en el elemento correspondiente y la actualización del HUD. |
| Otros | Los avisos sociales y de clan mantienen su flujo. No se crean recompensas nuevas, variantes de personaje inéditas ni pagos por contenido no publicado. |

## Integración

`includes/game_hud.php` aporta el identificador de jugador y el token de sesión. El presentador en `js/reward-show.js` y `css/reward-show.css` recibe exclusivamente instrucciones visuales de los flujos de entrega. Confirmar antes el resultado del servidor. Para efectos breves usar `RewardShow.feedback(elemento, 'wallet')`. Para una entrega especial se puede usar el siguiente patrón.

```js
await window.RewardShow.present({
  id: 'premio-' + recibo.id,
  kind: 'trophy',
  name: recibo.nombre,
  asset: recibo.imagen,
  rarity: recibo.rareza,
  description: recibo.descripcion,
  items: recibo.complementos
});
```

La promesa concluye al cerrar. No esperar su cierre antes de abandonar una partida que difiere el diálogo. Para un compañero indicar `cast` con IDs del catálogo y pasar la colección verificada o dejar que el motor la consulte. La cola distingue carta, presentación especial, panel compacto y respuesta contextual. Evita IDs simultáneos repetidos y respeta diálogos abiertos. Guarda solicitudes visuales por cuenta hasta 24 horas en el navegador. No garantiza sincronización de escenas entre dispositivos. Borrar el almacenamiento puede omitir la escena, sin alterar una entrega. La cola jamás autoriza dinero o desbloqueos.

El estudio de diseño permite probar personajes, categorías de premio, tiempos, rarezas, dirección de giro, partículas y sonido. Las simulaciones usan el catálogo y omiten las acciones de escritura. La evolución y los importes de la vista previa representan ejemplos. Ver [Game UI Kit](GAME_UI_KIT.md) y [Audio](AUDIO.md).

| Rareza | Carta | Partículas de referencia |
| --- | --- | --- |
| Común | 2,5 s | 7 |
| Poco común | 3,5 s | 11 |
| Raro | 4 s | 15 |
| Épico | 5 s | 21 |
| Legendario | 6 s | 28 |

Se limita la emisión a cinco partículas cuando el cliente declara pocos recursos o ahorro de datos. Movimiento reducido presenta el resultado directamente. El motor mezcla las señales de recompensa, estrella y contador con frases sintetizadas por rareza. El reverso y el frente pesan 160.524 y 155.800 bytes, respectivamente. La carga de la carta comienza solo al presentarla. El atlas de reposo se carga para el personaje visible. No se ha medido la tasa de fotogramas en hardware móvil físico.

## Administración y estado

[Procedimiento del Centro de Jugadores](PLAYER_CENTER.md#quitar-todos-los-premios-de-un-jugador). La operación `reopen_rewards` se autoriza individualmente por jugador y emplea la transacción, vista previa y auditoría existentes. No hay migración SQL. Se emplean recibos de logros, marcas de rango y pase, inventarios y autorizaciones de restitución. Los movimientos de restitución no se vuelven a contabilizar como ganancias históricas. Se conservan las fuentes de artículos fuera del alcance de la operación. Comprobar las claves compartidas de objetos antiguos antes de aplicar un retiro.

## Verificación

- PHP CLI local con esquema aislado. Pasaron `tests/player_center.php` (47 comprobaciones), `tests/progression.php` (44), `tests/character_collection_v2.php` (60 fichas), `tests/rewards_v3.php` (239 logros, 11 entregas únicas), `tests/vault.php` (38), `tests/event_center.php` (28), `tests/balance.php` (26) y `tests/routes.php`.
- En Chrome se comprobó un retiro con Abel equipado, paso al guía inicial y reducción de Sabiduría de 90 a 80. Al volver a reclamar Oro y Abel, se recuperaron el saldo y la posibilidad de equiparlo. Se verificaron saldos insuficientes, vista previa sin persistencia, ID erróneo, ticket repetido, segunda retirada y reclamación sin duplicados.
- Ejecutar `node --test tests/audio.cjs tests/reward-show.cjs tests/audio-browser.cjs` con Playwright Core y navegadores disponibles. Las 23 pruebas de audio y la de presentación pasaron. Se revisaron giro al 42 %, descarte, cola, repetición del ID, escudos, premios y reducción de movimiento. Pruebas visuales en 320, 390, 430 y escritorio. El audio pasó en Chrome de escritorio, Chrome móvil emulado y Firefox. El binario WebKit disponible carece de Web Audio y se omitió esa prueba. La pista decodificada ocupó 84,6 MiB a 48 kHz y 56,4 MiB a 32 kHz.
- Pendientes de comprobación física en PWA instalada en Android e iOS, interrupciones reales del sistema, sesiones multimedia y rendimiento de teléfonos de gama baja. Revisar en preproducción la combinación de cada lote de cofres con cosméticos y eventos, las claves antiguas y todas las siluetas del catálogo. No se ha validado manualmente cada combinación.

## Archivos de esta revisión local

- Presentador y arte en `js/reward-show.js`, `css/reward-show.css`, `imgs/mobile/reveal/back-v1.webp` y `imgs/mobile/reveal/front-v2.webp`.
- Integraciones en `js/` con achievements, audio, campaign-hearts, characters/reveal, characters/select, daily-rewards, events-mobile, progression, room-combat, stories, vault y victory-results. Estilos adicionales en `css/progression.css`.
- Administración en `admin/` con design-studio, jugador, tesoros, victory-preview y los scripts design-studio y player-center.
- PHP en `php/includes/` con achievements, characters, event_rewards, evento_player, player_actions, player_center, player_engine, player_reopen, progression, ranks y treasures. API en `php/api/` con achievements, save_avatar y save_level_progress.
- Páginas, carga y versiones en `app/player-shell.php`, `app/eventos/evento_detalle.php`, las páginas camino, clanes, combate, eventos, game, home, profile, ranking, rewards, settings y social de `app/pages/`, las plantillas auth-screen, daily-rewards, game_hud y profile-character-selector de `includes/` y `service-worker.js`.
- Pruebas en `tests/` con audio, audio-browser, reward-show, character_collection_v2, player_center y progression. Documentación en AUDIO, CHARACTER_COLLECTION_V2, GAME_UI_KIT, PLAYER_CENTER, RELEASES y este informe.

## Verificación en producción

El 19/12/2026 se revisaron Inicio, Perfil, Premios, la ficha administrativa y el Estudio de diseño. La simulación de Eva permitió reproducir a 859 × 613 un fallo de clic causado por el resplandor del jardín. El estilo 6 aísla la decoración de los controles. Se confirmó el cierre en producción y se añadió una prueba de los botones a 320, 390, 430, 859 y 1366 px. La simulación de Oro mostró +10 de Sabiduría sin entrega. La retirada de premios se ensayó únicamente en local.

## Procedimiento de despliegue y reversión

1. Respaldar la versión publicada y la base. Confirmar las tablas de progresión, recibos y acciones de jugador. Ensayar en una copia sin usuarios reales.
2. Subir arte, estilos y scripts. Publicar juntos los servicios PHP, las páginas y el HUD. Habilitar el botón administrativo después de los controladores de nueva reclamación. No transferir datos de prueba, documentación interna, credenciales ni bases locales.
3. Verificar una cuenta de prueba, dos reclamaciones consecutivas, cambio de rango, recuperación de un personaje, un lote con saldo insuficiente y la protección de usuarios sin privilegios. Actualizar el Service Worker al final. No forzar recargas durante partidas.
4. Para revertir, desactivar el botón y conservar los lectores de restituciones mientras haya marcas abiertas. Consultar `player_admin_flags` con clase `reopen` y reconciliar recibos antes de volver a una versión anterior. Nunca borrar recibos ni restaurar una base antigua sobre progreso nuevo.
