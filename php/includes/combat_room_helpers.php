<?php
require_once __DIR__.'/player_identity.php';
function room_public_config(array $config): array { unset($config['seen'],$config['resolved_by_user_id'], $config['arrivals'], $config['totals']);return $config; }


function decode_room_config($rawConfig): array
{
    $config = json_decode((string)($rawConfig ?? '{}'), true);
    return is_array($config) ? $config : [];
}

function room_table_column_exists(mysqli $conn, string $tableName, string $columnName): bool
{
    static $cache = [];

    $cacheKey = $tableName . '.' . $columnName;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $stmt = $conn->prepare("
        SELECT 1
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");

    if (!$stmt) {
        $cache[$cacheKey] = false;
        return false;
    }

    $stmt->bind_param('ss', $tableName, $columnName);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    $cache[$cacheKey] = $exists;
    return $exists;
}

function game_session_players_has_last_answer_text(mysqli $conn): bool
{
    return room_table_column_exists($conn, 'game_session_players', 'last_answer_text');
}

function get_resolved_question_index(array $config): int
{
    return isset($config['resolved_question_index']) ? (int)$config['resolved_question_index'] : -1;
}

function get_resolved_by_user_id(array $config, int $questionIndex): int
{
    if (get_resolved_question_index($config) !== $questionIndex) {
        return 0;
    }

    return isset($config['resolved_by_user_id']) ? (int)$config['resolved_by_user_id'] : 0;
}

function is_question_resolved_by_correct_answer(array $config, int $questionIndex): bool
{
    return get_resolved_by_user_id($config, $questionIndex) > 0;
}

function clear_question_resolution(array $config): array
{
    unset($config['round_end'], $config['award']);
    $config['resolved_question_index'] = -1;
    $config['resolved_by_user_id'] = 0;
    $config['resolved_at_ms'] = 0;
    return $config;
}

function mark_question_resolved(array $config, int $questionIndex, int $winnerUserId, int $resolvedAtMs): array
{
    $config['resolved_question_index'] = $questionIndex;
    $config['resolved_by_user_id'] = $winnerUserId;
    $config['resolved_at_ms'] = $resolvedAtMs;
    return $config;
}

function persist_room_config(mysqli $conn, int $sessionId, array $config): bool
{
    $encodedConfig = json_encode($config, JSON_UNESCAPED_UNICODE);
    if ($encodedConfig === false) {
        return false;
    }

    $stmt = $conn->prepare('UPDATE game_sessions SET config = ? WHERE id = ?');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('si', $encodedConfig, $sessionId);
    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

function fetch_room_status(mysqli $conn, int $sessionId): ?string
{
    $stmt = $conn->prepare('SELECT status FROM game_sessions WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $sessionId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!is_array($row) || !isset($row['status'])) {
        return null;
    }

    return (string)$row['status'];
}

function sync_room_loading_state(mysqli $conn, int $sessionId, string $roomStatus, array $config, int $serverNowMs): array
{
    $countdownStart = isset($config['countdown_started_at_ms']) ? (int)$config['countdown_started_at_ms'] : 0;
    $countdownDuration = isset($config['countdown_duration_ms']) ? (int)$config['countdown_duration_ms'] : 5000;
    if ($countdownDuration <= 0) {
        $countdownDuration = 5000;
    }

    $countdownEnd = isset($config['countdown_end_at_ms'])
        ? (int)$config['countdown_end_at_ms']
        : ($countdownStart > 0 ? ($countdownStart + $countdownDuration) : 0);

    if ($roomStatus === 'loading' && ($countdownStart <= 0 || $countdownEnd <= 0)) {
        $countdownStart = $serverNowMs;
        $countdownEnd = $countdownStart + $countdownDuration;
        $config['countdown_started_at_ms'] = $countdownStart;
        $config['countdown_duration_ms'] = $countdownDuration;
        $config['countdown_end_at_ms'] = $countdownEnd;
        persist_room_config($conn, $sessionId, $config);
    }

    if ($roomStatus === 'loading' && $countdownEnd > 0 && $serverNowMs >= $countdownEnd) {
        $stmt = $conn->prepare("UPDATE game_sessions SET status = 'in_game' WHERE id = ? AND status = 'loading'");
        if ($stmt) {
            $stmt->bind_param('i', $sessionId);
            $stmt->execute();
            $stmt->close();
        }

        $freshStatus = fetch_room_status($conn, $sessionId);
        if ($freshStatus !== null && $freshStatus !== '') {
            $roomStatus = $freshStatus;
        } else {
            $roomStatus = 'in_game';
        }
    }

    $remainingMs = max(0, $countdownEnd - $serverNowMs);
    $countdownActive = ($roomStatus === 'loading' && $countdownStart > 0 && $countdownEnd > 0);

    return [
        'status' => $roomStatus,
        'config' => $config,
        'countdown' => [
            'active' => $countdownActive,
            'started_at_ms' => $countdownStart,
            'duration_ms' => $countdownDuration,
            'end_at_ms' => $countdownEnd,
            'remaining_ms' => $remainingMs,
            'remaining_seconds' => (int)ceil($remainingMs / 1000),
        ],
    ];
}
