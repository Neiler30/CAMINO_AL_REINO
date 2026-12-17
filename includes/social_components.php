<?php
/**
 * social_components.php
 * Componentes reutilizables para el sistema social
 */

if (!session_id()) session_start();
require_once __DIR__ . '/php/includes/db.php';
require_once __DIR__ . '/php/includes/social_helpers.php';

// ============================================
// FUNCIÓN: Mostrar sección de amigos
// ============================================
function renderFriendsSection() {
    ?>
    <div class="social-section">
        <h3><i class="fas fa-users"></i> Mis Amigos</h3>
        
        <div class="social-tabs">
            <button class="social-tab active" onclick="switchTab(this, 'friends-accepted')">Amigos</button>
            <button class="social-tab" onclick="switchTab(this, 'friends-pending')">Solicitudes (Recibidas)</button>
            <button class="social-tab" onclick="switchTab(this, 'friends-sent')">Enviadas</button>
        </div>

        <!-- AMIGOS CONFIRMADOS -->
        <div id="friends-accepted" class="social-tab-content active">
            <ul class="social-list" id="friends-list">
                <div class="empty-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Cargando amigos...</p>
                </div>
            </ul>
        </div>

        <!-- SOLICITUDES PENDIENTES RECIBIDAS -->
        <div id="friends-pending" class="social-tab-content">
            <ul class="social-list" id="pending-requests-list">
                <div class="empty-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Cargando solicitudes...</p>
                </div>
            </ul>
        </div>

        <!-- SOLICITUDES ENVIADAS -->
        <div id="friends-sent" class="social-tab-content">
            <ul class="social-list" id="sent-requests-list">
                <div class="empty-state">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Cargando solicitudes enviadas...</p>
                </div>
            </ul>
        </div>
    </div>

    <script>
        // Cargar amigos al abrir
        async function loadFriendsSection() {
            await loadAcceptedFriends();
            await loadPendingRequests();
            await loadSentRequests();
        }

        async function loadAcceptedFriends() {
            const result = await social.getFriends('aceptada');
            const list = document.getElementById('friends-list');
            
            if (result.success && result.data.friends.length > 0) {
                list.innerHTML = result.data.friends.map(friend => `
                    <li class="social-item">
                        <div class="social-item-info">
                            <div class="social-item-name">${friend.username_html || friend.username}<small class="player-public-id">ID ${friend.player_id}</small></div>
                            <div class="social-item-meta">Nivel ${friend.level}</div>
                        </div>
                        <div class="social-item-actions">
                            <button class="social-btn btn-remove" onclick="removeFriend('${friend.player_id}')">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        </div>
                    </li>
                `).join('');
            } else {
                list.innerHTML = '<div class="empty-state"><i class="fas fa-user-slash"></i><p>No tienes amigos aún</p></div>';
            }
        }

        async function loadPendingRequests() {
            const result = await social.getFriends('pendiente');
            const list = document.getElementById('pending-requests-list');
            
            if (result.success && result.data.friends.length > 0) {
                list.innerHTML = result.data.friends.map(friend => `
                    <li class="social-item">
                        <div class="social-item-info">
                            <div class="social-item-name">${friend.username_html || friend.username}<small class="player-public-id">ID ${friend.player_id}</small></div>
                            <div class="social-item-meta">Solicitud pendiente</div>
                        </div>
                        <div class="social-item-actions">
                            <button class="social-btn btn-accept" onclick="acceptFriend(${friend.request_id})">
                                <i class="fas fa-check"></i> Aceptar
                            </button>
                            <button class="social-btn btn-reject" onclick="rejectFriend(${friend.request_id})">
                                <i class="fas fa-times"></i> Rechazar
                            </button>
                        </div>
                    </li>
                `).join('');
            } else {
                list.innerHTML = '<div class="empty-state"><i class="fas fa-bell"></i><p>Sin solicitudes pendientes</p></div>';
            }
        }

        async function loadSentRequests() {
            const result = await social.getFriends('enviadas');
            const list = document.getElementById('sent-requests-list');
            
            if (result.success && result.data.friends.length > 0) {
                list.innerHTML = result.data.friends.map(friend => `
                    <li class="social-item">
                        <div class="social-item-info">
                            <div class="social-item-name">${friend.username_html || friend.username}<small class="player-public-id">ID ${friend.player_id}</small></div>
                            <div class="social-item-meta">Esperando respuesta</div>
                        </div>
                    </li>
                `).join('');
            } else {
                list.innerHTML = '<div class="empty-state"><i class="fas fa-paper-plane"></i><p>No has enviado solicitudes</p></div>';
            }
        }

        async function acceptFriend(requestId) {
            const result = await social.respondFriendRequest(requestId, 'aceptar');
            if (result.success) {
                social.showNotification('✓ Éxito', '¡Nuevo amigo agregado!', 'success');
                loadFriendsSection();
            } else {
                social.showNotification('✗ Error', result.message, 'error');
            }
        }

        async function rejectFriend(requestId) {
            const result = await social.respondFriendRequest(requestId, 'rechazar');
            if (result.success) {
                social.showNotification('✓ Solicitud rechazada', '', 'info');
                loadFriendsSection();
            } else {
                social.showNotification('✗ Error', result.message, 'error');
            }
        }

        async function removeFriend(friendId) {
            const confirmed = await showConfirmModal('¿Eliminar este amigo?');
            if (confirmed) {
                const result = await social.removeFriend(friendId);
                if (result.success) {
                    social.showNotification('✓ Amigo eliminado', '', 'success');
                    loadFriendsSection();
                } else {
                    social.showNotification('✗ Error', result.message, 'error');
                }
            }
        }

        // Cargar al mostrar
        document.addEventListener('DOMContentLoaded', loadFriendsSection);
    </script>
    <?php
}

// ============================================
// FUNCIÓN: Mostrar sección de grupos
// ============================================
function renderGroupsSection() {
    ?>
    <div class="social-section">
        <h3><i class="fas fa-crown"></i> Mis Grupos</h3>
        
        <button class="btn-add" onclick="showCreateGroupModal()">
            <i class="fas fa-plus"></i> Crear Grupo
        </button>

        <div id="groups-container" style="margin-top: 15px;">
            <div class="empty-state">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Cargando grupos...</p>
            </div>
        </div>
    </div>

    <script>
        async function loadMyGroups() {
            const result = await social.getGroups('mis');
            const container = document.getElementById('groups-container');

            if (result.success && result.data.groups.length > 0) {
                container.innerHTML = result.data.groups.map(group => `
                    <div class="group-card">
                        <h4>${group.name}</h4>
                        <div class="group-card-meta">
                            <strong>Líder:</strong> ${group.leader_name_html || group.leader_name} | 
                            <strong>Miembros:</strong> ${group.member_count}
                        </div>
                        <div class="group-card-desc">${group.description || 'Sin descripción'}</div>
                        <div class="group-card-actions">
                            <button class="btn-primary" onclick="viewGroupMembers(${group.id})">
                                <i class="fas fa-users"></i> Ver Miembros
                            </button>
                            <button class="btn-secondary" onclick="leaveGroupConfirm(${group.id})">
                                <i class="fas fa-sign-out-alt"></i> Salir
                            </button>
                        </div>
                    </div>
                `).join('');
            } else {
                container.innerHTML = '<div class="empty-state"><i class="fas fa-ban"></i><p>No perteneces a ningún grupo aún</p></div>';
            }
        }

        function showCreateGroupModal() {
            const content = `
                <div class="form-group">
                    <label>Nombre del Grupo</label>
                    <input type="text" id="group-name" placeholder="Ej: Guerreros del Reino" maxlength="100">
                </div>
                <div class="form-group">
                    <label>Descripción (opcional)</label>
                    <textarea id="group-desc" placeholder="Descripción del grupo" maxlength="500" rows="3"></textarea>
                </div>
            `;

            social.showModal('Crear Nuevo Grupo', content, async () => {
                const name = document.getElementById('group-name').value;
                const desc = document.getElementById('group-desc').value;

                if (!name.trim()) {
                    social.showNotification('✗ Error', 'El nombre del grupo es requerido', 'error');
                    return;
                }

                const result = await social.createGroup(name, desc);
                if (result.success) {
                    social.showNotification('✓ Grupo creado', 'Ahora puedes invitar miembros', 'success');
                    loadMyGroups();
                } else {
                    social.showNotification('✗ Error', result.message, 'error');
                }
            });
        }

        async function viewGroupMembers(groupId) {
            const result = await social.getGroupMembers(groupId);
            if (result.success) {
                const members = result.data.members;
                const content = `
                    <div>
                        <h4>${result.data.group.name}</h4>
                        <p><strong>Miembros:</strong></p>
                        <ul class="social-list">
                            ${members.map(member => `
                                <li class="social-item">
                                    <div class="social-item-info">
                                        <div class="social-item-name">${member.username_html || member.username}<small class="player-public-id">ID ${member.player_id}</small></div>
                                        <div class="social-item-meta">Nivel ${member.level}</div>
                                    </div>
                                    <div>
                                        ${member.role === 'líder' ? '<span class="badge badge-leader">Líder</span>' : '<span class="badge badge-accepted">Miembro</span>'}
                                    </div>
                                </li>
                            `).join('')}
                        </ul>
                    </div>
                `;
                social.showModal('Miembros del Grupo', content);
            }
        }

        async function leaveGroupConfirm(groupId) {
            const confirmed = await showConfirmModal('¿Salir de este grupo? Si eres el líder, se transferirá el liderazgo.');
            if (confirmed) {
                const result = await social.leaveGroup();
                if (result.success) {
                    social.showNotification('✓ Saliste del grupo', '', 'success');
                    loadMyGroups();
                } else {
                    social.showNotification('✗ Error', result.message, 'error');
                }
            }
        }

        document.addEventListener('DOMContentLoaded', loadMyGroups);
    </script>
    <?php
}

// ============================================
// FUNCIÓN: Mostrar sección de invitaciones
// ============================================
function renderInvitationsSection() {
    ?>
    <div class="social-section">
        <h3><i class="fas fa-inbox"></i> Invitaciones de Grupo</h3>
        
        <div id="invitations-container">
            <div class="empty-state">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Cargando invitaciones...</p>
            </div>
        </div>
    </div>

    <script>
        async function loadInvitations() {
            const result = await social.getGroupInvitations('pendiente');
            const container = document.getElementById('invitations-container');

            if (result.success && result.data.invitations.length > 0) {
                container.innerHTML = result.data.invitations.map(inv => `
                    <div class="invitation-card">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong>${inv.group_name}</strong>
                                <div style="font-size: 0.9em; color: #aaa; margin-top: 3px;">
                                    Invitado por: ${inv.inviter_name_html || inv.inviter_name}
                                </div>
                            </div>
                        </div>
                        <div class="invitation-actions">
                            <button class="social-btn btn-accept" onclick="acceptInvitation(${inv.id})">
                                <i class="fas fa-check"></i> Aceptar
                            </button>
                            <button class="social-btn btn-reject" onclick="rejectInvitation(${inv.id})">
                                <i class="fas fa-times"></i> Rechazar
                            </button>
                        </div>
                    </div>
                `).join('');
            } else {
                container.innerHTML = '<div class="empty-state"><i class="fas fa-inbox"></i><p>No tienes invitaciones pendientes</p></div>';
            }
        }

        async function acceptInvitation(invId) {
            const result = await social.respondGroupInvitation(invId, 'aceptar');
            if (result.success) {
                social.showNotification('✓ Éxito', '¡Te uniste al grupo!', 'success');
                loadInvitations();
            } else {
                social.showNotification('✗ Error', result.message, 'error');
            }
        }

        async function rejectInvitation(invId) {
            const result = await social.respondGroupInvitation(invId, 'rechazar');
            if (result.success) {
                social.showNotification('✓ Invitación rechazada', '', 'info');
                loadInvitations();
            } else {
                social.showNotification('✗ Error', result.message, 'error');
            }
        }

        document.addEventListener('DOMContentLoaded', loadInvitations);
    </script>
    <?php
}

// ============================================
// FUNCIÓN: Tab switching
// ============================================
function renderTabScript() {
    ?>
    <script>
        function switchTab(button, tabId) {
            // Remover activos
            document.querySelectorAll('.social-tab').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.social-tab-content').forEach(tab => tab.classList.remove('active'));

            // Agregar activo
            button.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }
    </script>
    <?php
}

?>

