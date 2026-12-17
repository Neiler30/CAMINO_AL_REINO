/**
 * social.js
 * Sistema social - funciones de cliente para API
 */

class SocialSystem {
    constructor() {
        this.apiBase = '/juego/php/api';
        this.currentUserId = null;
    }

    // Método auxiliar para parsear JSON de forma segura
    async safeJsonParse(response) {
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Respuesta no-JSON:', text);
            return { success: false, message: 'Respuesta inválida del servidor', error: text };
        }
        
        try {
            const json = await response.json();
            return json;
        } catch (e) {
            console.error('Error parseando JSON:', e);
            return { success: false, message: 'Error parseando respuesta JSON', error: e.message };
        }
    }

    // ==========================================
    // MÉTODOS DE AMIGOS
    // ==========================================

    async sendFriendRequest(targetUserId) {
        try {
            const response = await fetch(`${this.apiBase}/send_friend_request.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_player_id: String(targetUserId) })
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    async respondFriendRequest(requestId, action) {
        try {
            const response = await fetch(`${this.apiBase}/respond_friend_request.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ request_id: requestId, action: action })
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    async getFriends(type = 'aceptada') {
        try {
            const response = await fetch(`${this.apiBase}/get_friends.php?type=${type}`);
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión', data: { friends: [] } };
        }
    }

    async removeFriend(targetUserId) {
        try {
            const response = await fetch(`${this.apiBase}/remove_friend.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_player_id: String(targetUserId) })
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    // ==========================================
    // MÉTODOS DE GRUPOS
    // ==========================================

    async createGroup(name, description = '') {
        try {
            const response = await fetch(`${this.apiBase}/create_group.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: name, description: description })
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    async getGroups(filter = 'todos') {
        try {
            const response = await fetch(`${this.apiBase}/get_groups.php?filter=${filter}`);
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión', data: { groups: [] } };
        }
    }

    async getGroupMembers(groupId) {
        try {
            const response = await fetch(`${this.apiBase}/get_group_members.php?group_id=${groupId}`);
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión', data: { members: [] } };
        }
    }

    async leaveGroup() {
        try {
            const response = await fetch(`${this.apiBase}/leave_group.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' }
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    async kickMember(targetUserId) {
        try {
            const response = await fetch(`${this.apiBase}/kick_member.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ target_player_id: String(targetUserId) })
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    // ==========================================
    // MÉTODOS DE INVITACIONES
    // ==========================================

    async inviteToGroup(targetUserId, groupId = null) {
        try {
            const body = { target_player_id: String(targetUserId) };
            if (groupId) body.group_id = groupId;

            const response = await fetch(`${this.apiBase}/invite_to_group.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    async respondGroupInvitation(invitationId, action) {
        try {
            const response = await fetch(`${this.apiBase}/respond_group_invitation.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ invitation_id: invitationId, action: action })
            });
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión' };
        }
    }

    async getGroupInvitations(status = 'pendiente') {
        try {
            const response = await fetch(`${this.apiBase}/get_group_invitations.php?status=${status}`);
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión', data: { invitations: [] } };
        }
    }

    // ==========================================
    // MÉTODOS DE NOTIFICACIONES
    // ==========================================

    async getNotifications() {
        try {
            const response = await fetch(`${this.apiBase}/get_notifications.php`);
            return await this.safeJsonParse(response);
        } catch (error) {
            console.error('Error:', error);
            return { success: false, message: 'Error de conexión', data: { notifications: [] } };
        }
    }

    async markNotificationRead(notificationId) {
        try {
            await fetch(`${this.apiBase}/mark_notification_read.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ notification_id: notificationId })
            });
        } catch (error) { console.error(error); }
    }

    // ==========================================
    // UTILIDADES
    // ==========================================

    showNotification(title, message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <strong>${title}</strong>
            <p>${message}</p>
            <button onclick="this.parentElement.remove()">×</button>
        `;
        document.body.appendChild(notification);

        setTimeout(() => notification.remove(), 5000);
    }

    showModal(title, content, onConfirm = null) {
        const modal = document.createElement('div');
        modal.className = 'modal-overlay';
        modal.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h3>${title}</h3>
                    <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">×</button>
                </div>
                <div class="modal-body">
                    ${content}
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" onclick="this.closest('.modal-overlay').remove()">Cancelar</button>
                    <button class="btn-primary" onclick="if(window.modalCallback) window.modalCallback(); this.closest('.modal-overlay').remove()">Confirmar</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        if (onConfirm) window.modalCallback = onConfirm;

        // Cerrar con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') modal.remove();
        });
    }
}

// Inicializar instancia global
const social = new SocialSystem();
