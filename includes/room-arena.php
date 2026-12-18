    <main class="combat-layout" data-room="<?=htmlspecialchars($currentRoom)?>" data-player="<?=htmlspecialchars((string)$combatPlayerId)?>" data-host="<?=$isHost?1:0?>">
        <section class="arena-banner" aria-label="Marcador de la sala">
            <div id="combatClan" class="assembly-clan" hidden></div>
            <span hidden id="groupRank"></span><div id="playersRoster" class="combat-roster"></div>
        </section>
        <div class="round-strip">
            <strong id="roundText">Preparando…</strong>
            <span id="stageLabel">En juego</span>
            <time id="seconds" role="timer">—</time>
            <div class="timer-wrapper"><div id="timerBar"></div></div>
        </div>
        <section class="question-card">
            <div class="subject"><span id="category"></span><span id="difficulty"><i aria-hidden="true"></i><b></b></span></div>
            <p id="qText">¡Prepárate!</p></section>
        <section id="review" role="status" hidden>
            <header><strong id="verdict"></strong><b id="award"></b></header>
            <div id="mistake"></div>
            <div id="solution"></div>
            <p id="reason"></p>
            <div class="citation"><img src="imgs/mobile/icons/bible-v1.webp" alt=""><span id="passage"></span></div>
        </section>
        <div class="round-feedback">
            <div id="statusText" role="status"></div>
            <button id="dismiss" type="button" aria-label="Cerrar aviso de oportunidad" hidden>×</button>
        </div>
        <div id="answers"></div>
        <footer class="combat-footer">
            <div id="powers" hidden>
                <button id="hintBtn"><img src="imgs/mobile/icons/bible-v1.webp" alt="">Pista</button>
                <button id="halfBtn">50/50</button>
            </div>
            <button id="exitBtn"><?=$isHost?'Cerrar sala':'Salir del reto'?></button>
        </footer>
    </main>
</div>
<?php
$introRoom=$roomData['room'];
$introMode=$introRoom['config']['mode']??'puntuacion';
$introArt=array_column(character_catalog(),'assets','id');
$introPlayers=[];
foreach($introRoom['players'] as $p){
    $introPlayers[]=['player_id'=>$p['player_id'],'name'=>$p['name'],'still'=>$introArt[$p['avatar']]['still']??$introArt['peregrino']['still']];
}
?>
<script type="application/json" id="assembly-data"><?=json_encode([
    'title'=>ROOM_MODES[$introMode][0]??'Desafío entre amigos','mode'=>$introMode,'clan'=>$introRoom['clan']??null,
    'players'=>$introPlayers,'playerId'=>$combatPlayerId
], JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR)?></script>
<div id="loadingOverlay" class="overlay-full">
    <div class="arena-scene assembly-intro">
        <header>
            <h2 class="assembly-title" id="loadingTitle">¡Prepárate!</h2>
            <div class="assembly-clan" id="countClan" hidden></div>
            <div id="matchType"></div>
        </header>
        <div class="countdown-big" role="timer"><img class="count-laurels" alt="" src="imgs/mobile/sala/laurel-v1.svg"><span id="loadingCount">…</span></div>
        <div class="assembly-lineup" id="countCast" aria-label="Participantes"></div>
        <p id="loadingSub">Reuniendo a los jugadores…</p>
    </div>
</div>
<div id="resultOverlay" class="overlay-full" role="dialog" aria-modal="true" aria-labelledby="resultTitle" hidden>
    <div class="arena-scene">
        <div class="arena-kicker" id="resultKicker"></div>
        <h2 class="arena-ribbon" id="resultTitle"></h2>
        <div class="champions" id="champions"></div>
        <div id="resultLead"></div>
        <section class="standings">
            <h3>Resultados de la sala</h3>
            <ol id="places"></ol>
            <div class="earnings">
                <strong id="resultText"></strong>
                <span id="breakdown"></span>
            </div>
        </section>
        <button id="resultBtn">Volver a la sala</button>
    </div>
</div>

