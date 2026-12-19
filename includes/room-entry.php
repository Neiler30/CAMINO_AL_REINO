<section class="room-entry">
    <?php if(!empty($_GET['error'])): ?><p role="alert" class="room-error"><?=htmlspecialchars((string)$_GET['error'])?></p><?php endif; ?>
    <header class="room-welcome">
        <div class="room-welcome-copy"><span>MEJOR EN COMPAÑÍA</span><h1>Una sala.<br>Muchas historias.</h1><p>Reúne a tus amigos y descubran cuánto saben de la Biblia.</p></div>
        <img class="room-welcome-art" src="imgs/mobile/room-v2.webp" alt="Compañeros de aventura" width="230" height="230">
    </header>
    <?php if(isset($roomWallet)): ?>
    <div class="room-purse"><img src="imgs/mobile/sala/points-v1.svg" alt=""><div><b>Puntos de Sala</b><small>Por victorias · Fuera del ranking</small></div><strong><?=number_format($roomWallet,0,',','.')?></strong></div>
    <?php endif; ?>
    <section class="room-create-card">
        <div class="room-section-title"><img src="imgs/mobile/icons/clan-v1.webp" width="48" height="48" alt=""><div><span>EL RETO LO ELIGES TÚ</span><h2>Reúne a tu equipo</h2></div></div>
        <p>Prepara la partida y comparte tu código.</p>
        <button class="btn btn-primary room-create-button" onclick="crearSala()">Crear una sala <span aria-hidden="true">›</span></button>
        <div class="room-quick-modes" aria-label="Preparaciones rápidas">
            <button type="button" onclick="crearSala('duel')"><img src="imgs/mobile/icons/ranking-v1.webp" alt="">Duelo</button>
            <button type="button" onclick="crearSala('quick')"><img src="imgs/xp.png" alt="">Rápida</button>
            <button type="button" onclick="crearSala('friends')"><img src="imgs/mobile/icons/clan-v1.webp" alt="">Amigos</button>
        </div>
    </section>
    <section class="room-join-card">
        <h2>¿Ya tienes un código?</h2><p>Tu equipo te está esperando.</p>
        <form class="sala-join-row" onsubmit="event.preventDefault();unirseSala()">
            <label class="room-sr-only" for="codigoSala">Código de sala de seis caracteres</label>
            <input id="codigoSala" type="text" placeholder="ABC123" maxlength="6" pattern="[A-Za-z0-9]{6}" required autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="errorSala" oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')">
            <button class="btn btn-secondary" type="submit">Entrar</button>
        </form>
        <p id="errorSala" class="room-error" role="alert" style="display:none">Escribe los seis caracteres del código.</p>
        <?php if (isset($_GET['error'])): ?><p class="room-error" role="alert"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    </section>
</section>
