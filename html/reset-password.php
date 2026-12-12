<?php
require_once __DIR__ . '/includes/auth_middleware.php';
ini_set('display_errors', '0');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Robots-Tag: noindex, nofollow');
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $token = $_GET['token'];
    unset($_SESSION['password_reset_token']);
    if (is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token)) {
        $_SESSION['password_reset_token'] = $token;
    }
    header('Location: /reset-password.php', true, 303);
    exit;
}
$message = '';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_SESSION['password_reset_token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    if (!is_string($_POST['csrf_token'] ?? null) || !verify_csrf_token($_POST['csrf_token']) ||
        !is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token) ||
        !is_string($password) || strlen($password) < 12 || strlen($password) > 72 ||
        str_contains($password, "\0") || $password !== $confirm) {
        $message = 'Permintaan tidak valid atau kata sandi tidak cocok (12–72 byte).';
    } else {
        try {
            $hash = hash('sha256', $token);
            $new = password_hash($password, PASSWORD_BCRYPT);
            $conn->begin_transaction();
            $st = $conn->prepare('SELECT user_id, password_snapshot FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE');
            $st->bind_param('s', $hash);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$row) throw new RuntimeException('Invalid token');
            $st = $conn->prepare('UPDATE users SET password = ? WHERE id = ? AND SHA2(password, 256) = ?');
            $st->bind_param('sis', $new, $row['user_id'], $row['password_snapshot']);
            $st->execute();
            if ($st->affected_rows !== 1) throw new RuntimeException('Stale token');
            $st->close();
            $st = $conn->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE token_hash = ? AND used_at IS NULL');
            $st->bind_param('s', $hash);
            $st->execute();
            if ($st->affected_rows !== 1) throw new RuntimeException('Consumed token');
            $st->close();
            $conn->commit();
            unset($_SESSION['password_reset_token']);
            $done = true;
            $message = 'Kata sandi berhasil diperbarui. Silakan login.';
        } catch (Throwable $e) {
            $conn->rollback();
            $message = 'Tautan tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.';
            error_log('[password_reset] redemption failed: ' . get_class($e));
        }
    }
}
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pemulihan kata sandi IQRA</title></head>
<body><main><h1>Pemulihan kata sandi</h1>
<p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php if (!$done && !empty($_SESSION['password_reset_token'])): ?>
<form method="post" action="/reset-password.php">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
<p><label>Kata sandi baru <input type="password" name="password" autocomplete="new-password" minlength="12" required></label></p>
<p><label>Ulangi kata sandi <input type="password" name="confirm" autocomplete="new-password" minlength="12" required></label></p>
<button type="submit">Simpan kata sandi</button>
</form>
<?php endif; ?>
<p><a href="/forgot-password.php">Minta tautan baru</a> | <a href="/login">Login</a></p>
</main></body></html>
