<dialog id="daily-gifts" class="daily-gifts" aria-labelledby="daily-title">
    <section class="daily-shell">
        <header class="daily-heading"><span class="daily-handle" aria-hidden="true"></span><span class="daily-kicker">REGALOS DEL CAMINO</span><h2 id="daily-title">Un regalo para ti</h2><button type="button" class="daily-close" data-daily-close aria-label="Cerrar recompensas">×</button><p data-daily-subtitle>Cada día, un nuevo comienzo.</p></header>
        <div class="daily-content">
            <div class="daily-loading" data-daily-loading role="status">Preparando tu regalo…</div>
            <div data-daily-body hidden>
                <section class="daily-treasure" aria-label="Regalo del día">
                    <span class="daily-day-ribbon" data-daily-day></span>
                    <div class="daily-chest"><img class="daily-chest-closed" src="imgs/mobile/daily/chest-closed-v1.webp" alt="Cofre de regalos" width="480" height="480"><img class="daily-chest-open" src="imgs/mobile/daily/chest-open-v1.webp" alt="Cofre abierto" width="480" height="480"></div>
                    <div class="daily-awards" data-daily-awards></div>
                </section>
                <section class="daily-week" data-daily-week aria-label="Calendario semanal">
                    <div class="daily-week-heading"><h3>Tu semana de regalos</h3><span data-daily-progress></span></div>
                    <div class="daily-days" data-daily-days role="group" aria-label="Explorar regalos por día"></div>
                    <section class="daily-bonus" aria-label="Bonus semanal"><img src="imgs/mobile/icons/crown-v1.webp" alt="" width="45" height="45"><div><h3>El regalo de la constancia</h3><p data-daily-bonus></p><div class="daily-progress-track" role="progressbar" aria-label="Días recogidos esta semana" aria-valuemin="0" aria-valuemax="7" data-daily-bar><i></i></div></div></section>
                    <p class="daily-rule" data-daily-rule></p>
                </section>
                <section class="daily-receipt" data-daily-receipt hidden aria-label="Recompensas guardadas"><span class="daily-saved-mark" aria-hidden="true">✓</span><h3>Ya está en tu cuenta</h3><p>Tu aventura sigue creciendo.</p><div class="daily-wallet" data-daily-wallet></div></section>
            </div>
            <p class="daily-error" data-daily-error role="status" aria-live="polite"></p>
        </div>
        <footer class="daily-footer"><button type="button" class="daily-claim" data-daily-claim disabled>Preparando…</button><p data-daily-timer></p></footer>
    </section>
</dialog>
<script id="daily-player" type="application/json"><?= json_encode(['id'=>(int)$userId], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script>
<script src="js/daily-rewards.js?v=4" defer></script>
