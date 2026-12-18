<?php
$roomPreview=isset($previewPlayerId);
$roomOwner=$roomData['room']['is_host'];
?>
<section class="room-lobby">
    <header class="assembly-head">
        <h1 class="assembly-title" id="roomModeTitle">Sala</h1>
        <div id="roomClan" class="assembly-clan" hidden></div>
        <div class="room-code-row">
            <div class="room-capacity" aria-label="Jugadores en la sala">
                <img src="imgs/mobile/clans/invite-v1.webp" alt=""><strong id="roomCapacity">…</strong>
            </div>
            <?php if($roomPreview): ?>
                <span class="room-code room-demo-code">Sala de prueba</span>
            <?php else: ?>
                <button type="button" class="room-code" onclick="copiarCodigo(currentRoomCode)" aria-label="Copiar código de sala <?=htmlspecialchars($currentRoom)?>">
                    <span>Código</span><strong><?=htmlspecialchars($currentRoom)?></strong><img src="imgs/mobile/sala/copy-v1.svg" alt="">
                </button>
            <?php endif; ?>
        </div>
    </header>
    <section class="assembly-field" aria-label="Participantes">
        <div class="players-grid assembly-lineup" id="roomCast"></div>
    </section>
    <div class="room-console">
        <section class="room-rules-card" aria-label="Reglas del desafío">
            <header>
                <img src="imgs/mobile/achievements/knowledge-v1.webp" alt="">
                <div><h2 id="roomBook">El desafío</h2><span id="roomCategory"></span></div>
                <?php if($roomOwner): ?><button type="button" id="roomAdjust" class="room-action"><img src="imgs/mobile/sala/adjust-v1.svg" alt="">Ajustar</button><?php endif;?>
            </header>
            <dl id="roomRules" class="room-rules"></dl>
            <p id="roomExtras" hidden></p>
        </section>
        <div class="room-tools">
            <?php if($roomOwner): ?>
                <button type="button" class="room-action room-invite" id="roomInvite"><img src="imgs/mobile/clans/invite-v1.webp" alt=""><span>Invitar amigos</span><span class="room-short">Invitar</span></button>
            <?php else: ?>
                <span class="room-waiting"><i aria-hidden="true"></i>En espera</span>
            <?php endif; ?>
            <button type="button" class="room-action room-leave" id="roomLeave"><img src="imgs/mobile/discipline/exit-v2.webp" alt=""><span><?=$roomOwner?'Cerrar sala':'Salir de la sala'?></span><span class="room-short"><?=$roomOwner?'Cerrar':'Salir'?></span></button>
        </div>
        <footer class="room-ready-bar">
            <?php if($roomOwner): ?><button type="button" class="room-action room-play" onclick="startGame()" id="startBtn" disabled><span>Comenzar el reto</span><span class="room-short">Iniciar</span></button><?php endif;?>
            <p id="roomReadyHint" role="status"></p>
        </footer>
    </div>
</section>
<dialog id="roomPerson" class="room-config-sheet" aria-labelledby="roomPersonName">
    <form method="dialog" class="config-modal">
        <span class="room-sheet-handle" aria-hidden="true"></span>
        <img id="roomPersonArt" alt="">
        <h2 id="roomPersonName"></h2>
        <p id="roomPersonRole" class="room-sheet-intro"></p>
        <button type="button" class="room-action room-leave" id="roomRemove" hidden>Quitar de la sala</button>
        <button class="room-action">Volver a la sala</button>
    </form>
</dialog>
<?php if (!isset($previewPlayerId) && $roomData['room']['is_host']): ?>
<dialog id="inviteFriendsModal" class="room-config-sheet" aria-labelledby="room-invite-title">
    <div class="config-modal"><span class="room-sheet-handle" aria-hidden="true"></span><h2 id="room-invite-title"><img src="imgs/mobile/clans/invite-v1.webp" alt=""> Invitar amigos</h2>
        <p class="room-sheet-intro" id="roomInviteHint"></p>
        <div id="inviteFriendsList" class="invite-friends-list"></div>
        <button type="button" class="room-action room-sheet-close" onclick="closeInviteFriendsModal()">Volver al equipo</button>
    </div>
</dialog>
<?php endif; ?>
<?php
require_once __DIR__.'/../php/includes/characters.php';
$roomArt=[];
foreach(character_catalog() as $hero)$roomArt[$hero['id']]=array_intersect_key($hero['assets'],['still'=>1,'portrait'=>1]);
?>
<script id="room-presentation" type="application/json"><?php echo json_encode(['modes'=>array_map(fn($mode)=>$mode[0],ROOM_MODES),'room'=>$roomData['room'],'art'=>$roomArt,'playerId'=>$previewPlayerId??identity_public_id($conn,(int)$userId)], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
