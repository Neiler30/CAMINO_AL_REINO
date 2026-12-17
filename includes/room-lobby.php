<section class="lobby-container room-lobby">
    <header class="lobby-header room-lobby-header">
        <span class="room-eyebrow">EL ENCUENTRO COMIENZA AQUÍ</span><h1>Tu equipo</h1>
        <p>Comparte el código y prepárense para el reto.</p>
        <button type="button" class="room-code" onclick="copiarCodigo(currentRoomCode)" aria-label="Copiar código de sala"><span>CÓDIGO DE SALA</span><strong><?php echo htmlspecialchars($roomData['room']['code']); ?></strong><small>Copiar código <span aria-hidden="true">⧉</span></small></button>
        <span class="status-text room-status">Esperando al equipo</span>
    </header>
    <section class="players-list room-team-stage" aria-label="Equipo de la sala">
        <h3>Tu equipo se está reuniendo</h3>
        <div class="players-grid"></div>
    </section>
    <section class="room-rules-card">
        <div class="room-section-title"><img src="imgs/mobile/icons/bible-v1.webp" width="40" height="40" alt=""><h2>El desafío</h2><?php if ($roomData['room']['is_host']): ?><button class="room-text-action" type="button" onclick="configurarSala()">Ajustar</button><?php endif; ?></div>
        <div id="roomRules" class="room-rules"></div>
    </section>
    <div class="room-tools">
        <?php if ($roomData['room']['is_host']): ?>
            <button type="button" onclick="openInviteFriendsModal()"><img src="imgs/mobile/icons/clan-v1.webp" alt="">Invitar amigos</button>
            <button type="button" onclick="closeRoom()"><img src="imgs/mobile/icons/path-v1.webp" alt="">Cerrar sala</button>
        <?php else: ?>
            <p>El anfitrión prepara las reglas de la partida.</p><button type="button" onclick="leaveRoom()"><img src="imgs/mobile/icons/path-v1.webp" alt="">Salir de la sala</button>
        <?php endif; ?>
    </div>
    <footer class="lobby-actions room-ready-bar">
        <p id="roomReadyHint" role="status"><?php echo $roomData['room']['is_host'] ? 'Invita a alguien para empezar.' : 'El anfitrión iniciará la partida.'; ?></p>
        <?php if ($roomData['room']['is_host']): ?><button onclick="startGame()" id="startBtn" class="btn btn-primary" disabled>¡Comenzar el reto!</button><?php else: ?><span class="room-waiting"><i aria-hidden="true"></i> Esperando al anfitrión</span><?php endif; ?>
    </footer>
</section>
<?php if ($roomData['room']['is_host']): ?>
<dialog id="inviteFriendsModal" class="room-config-sheet" aria-labelledby="room-invite-title">
    <div class="config-modal"><span class="room-sheet-handle" aria-hidden="true"></span><h2 id="room-invite-title">La aventura se comparte</h2><p class="room-sheet-intro">Invita a tus amigos conectados a esta sala.</p>
        <div id="inviteFriendsList" class="invite-friends-list"></div>
        <button type="button" class="btn btn-secondary room-sheet-close" onclick="closeInviteFriendsModal()">Volver al equipo</button>
    </div>
</dialog>
<?php endif; ?>
<script id="room-presentation" type="application/json"><?php echo json_encode(['room'=>$roomData['room'],'playerId'=>identity_public_id($conn,(int)$userId)], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
