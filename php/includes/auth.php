<?php

function auth_ensure_user_admin_column(mysqli $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $hasIsAdmin = false;
    $res = $conn->query("SHOW COLUMNS FROM users LIKE 'is_admin'");
    if ($res instanceof mysqli_result && $res->num_rows > 0) {
        $hasIsAdmin = true;
    }
    if ($res instanceof mysqli_result) {
        $res->close();
    }

    if (!$hasIsAdmin) {
        $conn->query("ALTER TABLE users ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0");
    }
}

function auth_bootstrap_session_admin(mysqli $conn): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    auth_ensure_user_admin_column($conn);

    if (!isset($_SESSION['user_id'])) {
        $_SESSION['is_admin'] = false;
        return;
    }

    // Check the current database permission on every request. A session may
    // predate a promotion or revocation made while the player is signed in.
    $userId = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT is_admin FROM users WHERE id = ? LIMIT 1");
    if (!$stmt) {
        $_SESSION['is_admin'] = false;
        return;
    }

    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $_SESSION['is_admin'] = (int)($row['is_admin'] ?? 0) === 1;
}

function auth_is_admin(mysqli $conn): bool
{
    auth_bootstrap_session_admin($conn);
    return !empty($_SESSION['is_admin']);
}

function auth_require_admin(mysqli $conn, string $redirectTo = '../index.php'): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    header('Cache-Control: no-store, private');
    if (!isset($_SESSION['user_id'])) {
        // All callers provide their relative public index path. Keep the
        // login destination local and allow only the named admin return.
        $loginPath = dirname($redirectTo);
        header('Location: ' . ($loginPath === '.' ? '' : $loginPath . '/') . 'entrar?next=admin');
        exit;
    }
    if (!auth_is_admin($conn)) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

