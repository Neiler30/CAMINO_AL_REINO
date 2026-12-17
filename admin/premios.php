<?php
session_start();require __DIR__.'/../php/includes/db.php';require __DIR__.'/../php/includes/auth.php';auth_require_admin($conn,'../index.php');$activePage='premios';
?>
<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Logros y recompensas · Administración</title>
    <link rel="stylesheet" href="css/admin-shell.css?v=2">
    <link rel="stylesheet" href="css/admin-workspace.css?v=2">
    <link rel="stylesheet" href="css/achievements.css?v=2">
    <link rel="stylesheet" href="../css/achievements.css?v=2">
    <script src="js/achievements.js?v=4" defer></script>
</head>

<body class="admin-app">
    <div class="wrapper"><?php include __DIR__.'/includes/navigation.php';?><div id="content">
            <nav class="top-navbar"><button type="button" class="admin-menu-toggle" aria-controls="sidebar"
                    aria-expanded="false" aria-label="Abrir menú">☰</button>
                <h1 class="page-title">Logros y recompensas</h1>
            </nav><?php include __DIR__.'/includes/toolbar.php';?><main id="admin-workspace" class="aa-workspace">
                <header class="aa-intro"><img src="../imgs/mobile/icons/ranking-v1.webp" width="80" height="80" alt="">
                    <div><small>EL SALÓN DEL REINO</small>
                        <h2>Cada conquista, bajo control</h2>
                        <p>Catálogo oficial V2. El archivo histórico está separado; las entregas legítimas y el progreso
                            se conservan.</p><a href="../premios">Abrir el salón del jugador ↗</a> · <a
                            href="achievement-report.php">Informe completo del catálogo</a> · <a
                            href="achievement-report.php?format=csv">Descargar CSV</a> · <a
                            href="reset-progress">Reiniciar todas las cuentas</a>
                    </div>
                </header>
                <nav class="aa-tabs"><button data-view="catalog">Catálogo</button><button
                        data-view="categories">Categorías</button><button data-view="players">Jugadores y
                        entregas</button><button data-view="collections">Medallones y colecciones</button><button
                        data-view="assets">Producción artística</button><button data-view="archive">Archivo
                        V1</button><button data-view="audit">Auditoría</button></nav>
                <p id="aa-status" role="status">Cargando catálogo…</p>
                <section id="aa-catalog">
                    <div class="aa-toolbar"><input id="aa-search" type="search" placeholder="Buscar logro, familia o ID"
                            aria-label="Buscar logro"><select id="aa-category" aria-label="Categoría">
                            <option value="">Todas</option>
                        </select><select id="aa-state" aria-label="Estado">
                            <option value="">Todos los estados</option>
                            <option value="1">Activos</option>
                            <option value="0">Reservados / inactivos</option>
                        </select><button id="aa-new" type="button">Crear logro</button></div>
                    <p id="aa-count"></p>
                    <div id="aa-list" class="aa-grid"></div>
                </section>
                <section id="aa-categories" hidden><button id="aa-new-category" type="button">Crear categoría</button>
                    <div id="aa-category-list" class="aa-grid"></div>
                </section>
                <section id="aa-players" hidden>
                    <h2>Progreso y entregas verificadas</h2>
                    <p>Las reevaluaciones desbloquean metas cumplidas; nunca reclaman ni suman monedas automáticamente.
                    </p>
                    <form id="aa-player-form" class="aa-toolbar"><label>ID público <input id="aa-player"
                                inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8"
                                required></label><button>Consultar</button><button type="button"
                            id="aa-preview-player">Previsualizar reevaluación</button><button type="button"
                            id="aa-apply-player" hidden>Aplicar reevaluación</button></form>
                    <div id="aa-player-result"></div>
                </section>
                <section id="aa-collections" hidden>
                    <h2>Colecciones oficiales</h2>
                    <p>66 medallones evolutivos. Las colecciones finales comparten el desbloqueo de campaña; no repiten
                        premios.</p>
                    <div id="aa-collection-list" class="aa-grid"></div>
                </section>
                <section id="aa-assets" hidden>
                    <h2>Inventario de producción</h2>
                    <p>Los motivos de los libros están ilustrados. Consulta los paquetes pendientes y las vistas del <a href="design-studio#studio-rewards">Salón de tesoros</a>.</p>
                    <div id="aa-assets-list"></div>
                </section>
                <section id="aa-archive" hidden>
                    <h2>Archivo técnico V1</h2>
                    <p>Solo lectura. No aparece en la colección del jugador ni admite nuevas reclamaciones.</p>
                    <div id="aa-archive-list"></div>
                </section>
                <section id="aa-audit" hidden>
                    <h2>Historial de cambios</h2>
                    <div id="aa-audit-list"></div>
                </section>
            </main>
        </div>
    </div>
    <dialog id="aa-editor" class="aa-dialog">
        <form id="aa-form">
            <header>
                <h2 id="aa-editor-title">Editar logro</h2><button type="button" data-close
                    aria-label="Cerrar">×</button>
            </header><input name="id" type="hidden">
            <div class="aa-form-grid"><label>Clave estable<input name="definition_key" required
                        pattern="[a-z0-9][a-z0-9_-]{1,99}"></label><label>Nombre<input name="name" maxlength="100"
                        required></label><label>Categoría<select
                        name="category_id"></select></label><label>Familia<input name="family" required
                        list="aa-families"><datalist id="aa-families"></datalist></label><label>Rareza<select
                        name="rarity">
                        <option value="common">Común</option>
                        <option value="uncommon">Poco común</option>
                        <option value="rare">Raro</option>
                        <option value="epic">Épico</option>
                        <option value="legendary">Legendario</option>
                    </select></label><label>Visibilidad<select name="visibility">
                        <option value="visible">Visible</option>
                        <option value="hint">Secreto con pista</option>
                        <option value="silhouette">Silueta</option>
                        <option value="hidden">Oculto hasta obtenerlo</option>
                    </select></label><label>Orden<input name="sort_order" type="number" value="0"></label><label
                    class="aa-check"><input name="active" type="checkbox"> Activo</label><label>Inicio (hora del
                    servidor)<input name="available_at" type="datetime-local"></label><label>Fin (hora del
                    servidor)<input name="expires_at" type="datetime-local"></label></div><label>Descripción<textarea
                    name="description" rows="2" maxlength="2000" required></textarea></label><label>Pista secreta<input
                    name="hint" maxlength="255"></label><label>Asset existente<input name="asset_path" required
                    placeholder="imgs/mobile/icons/ranking-v1.webp"></label>
            <p><a href="design-studio#assets" target="_blank" rel="noopener">Consultar biblioteca de assets ↗</a>
            </p>
            <fieldset>
                <legend>Condiciones</legend>
                <p>AND exige todas; OR admite cualquiera. Las métricas sin historial fiable no se pueden activar.</p>
                <div class="aa-toolbar"><select id="aa-metric" aria-label="Métrica"></select><select id="aa-op"
                        aria-label="Operador">
                        <option>&gt;=</option>
                        <option>&gt;</option>
                        <option>==</option>
                        <option>&lt;=</option>
                        <option>&lt;</option>
                    </select><input id="aa-target" type="number" min="0" max="100000000" step="0.5" value="1"
                        aria-label="Meta"><button type="button" id="aa-condition-set">Usar condición</button><button
                        type="button" id="aa-condition-and">Añadir AND</button><button type="button"
                        id="aa-condition-or">Añadir OR</button></div><label>Regla JSON<textarea name="conditions"
                        rows="5" spellcheck="false" required></textarea></label>
            </fieldset>
            <fieldset>
                <legend>Recompensas múltiples</legend>
                <div class="aa-toolbar"><select id="aa-reward-type" aria-label="Tipo de recompensa">
                        <option value="trophy">Trofeo</option>
                        <option value="badge">Insignia</option>
                        <option value="medallion">Medallón</option>
                        <option value="xp">XP</option>
                        <option value="points">Puntos</option>
                        <option value="wisdom">Sabiduría</option>
                        <option value="character">Personaje</option>
                        <option value="title">Título</option>
                        <option value="frame">Marco (reservado)</option>
                        <option value="skin">Variante (reservada)</option>
                        <option value="collectible">Coleccionable</option>
                    </select><input id="aa-reward-value" list="aa-characters" placeholder="Cantidad o ID"
                        aria-label="Valor de recompensa"><datalist id="aa-characters"></datalist><button type="button"
                        id="aa-add-reward">Añadir</button></div><label>Premios JSON<textarea name="rewards" rows="5"
                        spellcheck="false" required></textarea></label>
                <p>Marcos y variantes quedan reservados. Para un personaje aún inexistente usa "pending": true. Los
                    premios ya desbloqueados conservan su versión.</p>
            </fieldset>
            <label>Dependencias (claves separadas por coma)<input name="dependencies"></label>
            <div id="aa-card-preview"></div>
            <p id="aa-editor-status" role="status"></p>
            <footer><button type="button" id="aa-preview-card">Previsualizar tarjeta</button><button type="button"
                    id="aa-preview-animation">Celebración</button><button type="submit">Guardar versión</button>
            </footer>
        </form>
    </dialog>
    <dialog id="aa-category-editor" class="aa-dialog">
        <form id="aa-category-form">
            <header>
                <h2>Categoría</h2><button type="button" data-close aria-label="Cerrar">×</button>
            </header><label>ID<input name="id" required pattern="[a-z0-9_-]{2,40}"></label><label>Nombre<input
                    name="name" required maxlength="100"></label><label>Descripción<textarea
                    name="description"></textarea></label><label>Asset<input name="asset"
                    required></label><label>Orden<input name="sort_order" type="number" value="0"></label><label
                class="aa-check"><input name="active" type="checkbox"> Activa</label>
            <p id="aa-category-status" role="status"></p><button type="submit">Guardar categoría</button>
        </form>
    </dialog>
    <script src="js/admin-shell.js?v=2" defer></script>
</body>

</html>
