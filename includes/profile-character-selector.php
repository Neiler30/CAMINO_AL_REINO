    <script id="character-config" type="application/json"><?php echo json_encode(['selected'=>$userAvatar,'own'=>$isOwnProfile], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    <?php if ($isOwnProfile): ?>
    <dialog id="character-select" class="character-select" aria-labelledby="character-select-title">
        <div class="character-selection-scene">
            <header class="character-select-header">
                <button type="button" class="character-round" data-close aria-label="Volver al perfil">‹</button>
                <div><span>MI COLECCIÓN</span><h2 id="character-select-title" data-total>Personajes</h2></div>
                <button type="button" class="character-round character-motion" data-motion aria-label="Pausar animación" aria-pressed="false">Ⅱ</button>
            </header>
            <div class="character-nameplate" aria-live="polite" aria-atomic="true"><span class="companion-tier" data-title></span><h3 data-name></h3></div>
            <div class="character-theatre">
                <button type="button" class="character-round character-prev" data-step="-1" aria-label="Personaje anterior">‹</button>
                <div class="character-shadow" aria-hidden="true"></div>
                <div class="idle-character" id="select-character"><img src="<?= profile_escape(character_asset($userAvatar)) ?>" width="320" height="440" alt=""><canvas width="320" height="440" hidden aria-hidden="true"></canvas></div>
                <button type="button" class="character-round character-next" data-step="1" aria-label="Personaje siguiente">›</button>
                <span class="character-counter" data-count aria-hidden="true"></span>
            </div>
            <footer class="character-dock">
                <div class="companion-tools">
                    <button type="button" data-grid><span class="collection-fan" aria-hidden="true"></span><span data-grid-label>Colección</span></button>
                    <button type="button" data-info><img src="imgs/mobile/characters/kit/story-v1.webp" width="29" height="29" alt=""> Ver historia</button>
                </div>
                <p class="character-unlock" data-unlock></p>
                <progress data-gauge max="100" aria-label="Progreso de adquisición"></progress>
                <div class="character-roster" data-roster role="group" aria-label="Colección de personajes"></div>
                <button type="button" class="character-equip" data-save>Elegir compañero</button>
                <p class="character-status" data-status role="status" aria-live="polite"></p>
            </footer>
        </div>
    </dialog>
    <dialog class="companion-sheet" id="companion-sheet" aria-labelledby="sheet-heading">
        <header><h3 id="sheet-heading">Colección</h3><button type="button" class="character-round" aria-label="Cerrar" data-dismiss>×</button></header>
        <section data-finder>
            <input type="search" autocomplete="off" aria-label="Buscar personaje" placeholder="Buscar por nombre">
            <div class="companion-filters">
                <select aria-label="Rareza" data-filter="rarity"><option value="">Rarezas</option></select>
                <select aria-label="Testamento" data-filter="testament"><option value="">Testamentos</option></select>
                <select aria-label="Disponibilidad" data-filter="state"><option value="">Disponibilidad</option><option value="owned">Adquiridos</option><option value="locked">Bloqueados</option><option value="claimable">Por reclamar</option><option value="equipped">Equipado</option></select>
                <select aria-label="Ordenar" data-filter="order"><option value="">Orden original</option><option value="rarity">Mayor rareza</option><option value="date">Más recientes</option><option value="name">Nombre</option></select>
            </div>
            <div class="companion-results"><span aria-live="polite"></span><button type="button" data-reset>Limpiar</button></div>
            <div class="companion-grid"></div>
        </section>
        <article data-story hidden>
            <div class="story-scene">
                <div class="story-figure" aria-hidden="true"></div>
                <div class="story-heading">
                    <span data-era-title></span>
                    <h3 id="story-name" aria-live="polite"></h3>
                    <span data-role></span>
                </div>
                <div class="story-seal" data-seal></div>
            </div>
            <div class="story-paper">
                <h4><img src="imgs/mobile/characters/kit/story-v1.webp" width="43" height="43" alt="">Su historia</h4>
                <p data-narrative></p>
                <div class="story-reference"><img loading="lazy" src="imgs/mobile/icons/bible-v1.webp" width="34" height="36" alt=""><span></span></div>
                <section class="story-goal">
                    <h4><img width="31" height="30" alt="" loading="lazy" src="imgs/mobile/icons/path-v1.webp"><span data-goal-title></span></h4>
                    <div data-targets></div>
                    <small data-pending></small>
                </section>
                <details><summary>Sobre la colección</summary>
                    <p>El aspecto y la personalidad de cada personaje son interpretaciones artísticas. La rareza indica la dificultad de conseguirlo. Todos juegan en igualdad de condiciones.</p>
                </details>
            </div>
            <nav aria-label="Recorrer historias">
                <button type="button" class="character-round" data-page="-1" aria-label="Historia anterior">‹</button>
                <button type="button" data-return>Volver al selector</button>
                <button type="button" class="character-round" data-page="1" aria-label="Historia siguiente">›</button>
            </nav>
        </article>
    </dialog>
    <?php endif; ?>
    <script type="module" src="js/characters/select.js?v=10"></script>

