<?php
function iqra_reset_allow(mysqli $conn, string $key, int $limit): bool {
    $bucket = hash('sha256', $key);
    $window = intdiv(time(), 900);
    $conn->begin_transaction();
    try {
        $st = $conn->prepare('INSERT INTO password_reset_limits (bucket, window_id, attempts) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE attempts = IF(window_id = VALUES(window_id), attempts, 0), window_id = VALUES(window_id)');
        $st->bind_param('si', $bucket, $window);
        $st->execute();
        $st->close();
        $st = $conn->prepare('UPDATE password_reset_limits SET attempts = attempts + 1 WHERE bucket = ? AND attempts < ?');
        $st->bind_param('si', $bucket, $limit);
        $st->execute();
        $allowed = $st->affected_rows === 1;
        $st->close();
        $conn->commit();
        return $allowed;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}
