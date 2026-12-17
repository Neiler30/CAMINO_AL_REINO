<?php

require_once __DIR__ . '/auth.php';

function user_badge_render_styles(): string
{
    return <<<'CSS'
.admin-name-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    max-width: 100%;
    padding: 4px 10px;
    border-radius: 999px;
    background: linear-gradient(135deg, rgba(255, 248, 219, 0.96), rgba(234, 189, 76, 0.96));
    border: 1px solid rgba(153, 107, 22, 0.32);
    box-shadow: 0 8px 18px rgba(167, 119, 30, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.55);
    color: #5a3508;
    font-weight: 800;
    line-height: 1;
    text-shadow: none;
    vertical-align: middle;
}

.admin-name-badge__icon {
    width: 16px;
    height: 16px;
    object-fit: contain;
    flex-shrink: 0;
    filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.28));
}

.admin-name-badge__text {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-name-badge--compact {
    padding: 3px 8px;
    gap: 5px;
    font-size: 0.95em;
}

.admin-name-badge--compact .admin-name-badge__icon {
    width: 14px;
    height: 14px;
}

.admin-name-badge--glow {
    box-shadow: 0 0 0 1px rgba(255, 226, 150, 0.2) inset, 0 0 18px rgba(255, 212, 79, 0.22), 0 8px 18px rgba(18, 50, 110, 0.22);
}
CSS;
}

function user_badge_is_admin(mysqli $conn, int $userId): bool
{
    auth_ensure_user_admin_column($conn);
    $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return !empty($row['is_admin']);
}

function user_badge_render_name(string $username, bool $isAdmin, array $options = []): string
{
    $safeName = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
    if (!$isAdmin) {
        return $safeName;
    }

    $classes = ['admin-name-badge'];
    if (!empty($options['compact'])) {
        $classes[] = 'admin-name-badge--compact';
    }
    if (!empty($options['glow'])) {
        $classes[] = 'admin-name-badge--glow';
    }

    $iconPath = htmlspecialchars((string)($options['icon_path'] ?? 'imgs/icono.png'), ENT_QUOTES, 'UTF-8');
    $classAttr = htmlspecialchars(implode(' ', $classes), ENT_QUOTES, 'UTF-8');

    return '<span class="' . $classAttr . '"><img src="' . $iconPath . '" alt="Admin" class="admin-name-badge__icon" width="16" height="16"><span class="admin-name-badge__text">' . $safeName . '</span></span>';
}

function user_badge_build_payload(string $username, bool $isAdmin, array $options = []): array
{
    return [
        'is_admin' => $isAdmin,
        'username' => $username,
        'username_html' => user_badge_render_name($username, $isAdmin, $options),
        'admin_badge_icon' => $options['icon_path'] ?? 'imgs/icono.png',
    ];
}
