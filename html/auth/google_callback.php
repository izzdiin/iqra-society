<?php
/**
 * Google OAuth Callback
 * Terima code dari Google, tukar dengan access token, ambil profil user
 * Login atau buat akun baru otomatis
 */
require_once __DIR__ . '/../includes/auth_middleware.php';

// Verifikasi state (CSRF protection)
if (
    empty($_GET['state']) ||
    empty($_SESSION['oauth_state']) ||
    !is_string($_GET['state']) ||
    !hash_equals((string) $_SESSION['oauth_state'], $_GET['state'])
) {
    die('Invalid state parameter. Kemungkinan serangan CSRF.');
}
unset($_SESSION['oauth_state']);

if (!isset($_GET['code'])) {
    die('Otorisasi gagal. Tidak ada code dari Google.');
}

// Ambil kredensial
$keys = [];
$kq = $conn->query("SELECT key_name, key_value FROM gateway_settings WHERE key_name IN ('google_client_id','google_client_secret')");
while ($r = $kq->fetch_assoc()) $keys[$r['key_name']] = $r['key_value'];

$client_id = $keys['google_client_id'] ?? '';
$client_secret = $keys['google_client_secret'] ?? '';
$redirect_uri = 'https://iqrasociety.id/auth/google_callback.php';

// Tukar code dengan access token
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $_GET['code'],
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'redirect_uri' => $redirect_uri,
        'grant_type' => 'authorization_code',
    ]),
    CURLOPT_TIMEOUT => 15,
]);
$token_resp = curl_exec($ch);
$curl_err = curl_error($ch);
$curl_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$token_data = json_decode($token_resp, true);

if (!isset($token_data['access_token'])) {
    $err = $token_data['error_description'] ?? $token_data['error'] ?? 'Unknown error';
    $debug = 'HTTP:' . $curl_http . ' | CurlErr:' . ($curl_err ?: 'none') . ' | Err:' . $err;
    error_log('[google_oauth] Token exchange failed: ' . $debug);
    die('Gagal menyelesaikan otorisasi Google. Silakan coba lagi.');
}

// Ambil profil user dari Google
$ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token_data['access_token']],
    CURLOPT_TIMEOUT => 15,
]);
$user_resp = curl_exec($ch);
curl_close($ch);
$google_user = json_decode($user_resp, true);

if (!is_array($google_user) || empty($google_user['email']) || empty($google_user['sub'])) {
    die('Gagal mendapatkan data user dari Google.');
}

$google_id = (string) ($google_user['sub'] ?? '');
$email = (string) ($google_user['email'] ?? '');
$email_verified = (($google_user['email_verified'] ?? false) === true || ($google_user['email_verified'] ?? '') === 'true');
$name = (string) ($google_user['name'] ?? '');
$picture = (string) ($google_user['picture'] ?? '');

// Cek apakah user sudah ada: utamakan lookup google_id, baru email terverifikasi
$user = null;
$stmt = $conn->prepare("SELECT id, username, fullname, role, google_id, avatar FROM users WHERE google_id = ? LIMIT 1");
$stmt->bind_param("s", $google_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    if (!$email_verified) {
        die('Email akun Google Anda belum terverifikasi.');
    }
    $stmt = $conn->prepare("SELECT id, username, fullname, role, google_id, avatar FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$is_new_user = false;
$session_avatar = $picture;
if ($user) {
    if (!empty($user['google_id']) && !hash_equals((string)$user['google_id'], $google_id)) {
        http_response_code(403);
        exit('Pengaitan akun Google tidak dapat dilakukan.');
    }
    // User sudah ada - update google_id jika belum terhubung
    if (empty($user['google_id'])) {
        if (in_array($user['role'], ['admin', 'administrator', 'super_admin', 'super_administrator'], true)) {
            http_response_code(403);
            exit('Hubungi administrator untuk pengaitan akun.');
        }
        $stmt = $conn->prepare("UPDATE users SET google_id = ?, auth_provider = 'google', avatar_url = ? WHERE id = ? AND (google_id IS NULL OR google_id = '')");
        $stmt->bind_param("ssi", $google_id, $picture, $user['id']);
        $stmt->execute();
        $linked = $stmt->affected_rows === 1;
        $stmt->close();
        if (!$linked) {
            http_response_code(409);
            exit('Pengaitan akun berubah. Silakan coba lagi.');
        }
    }
    $user_id = (int) $user['id'];
    $username = $user['username'];
    $fullname = $user['fullname'];
    $role = $user['role'];
    if (!empty($user['avatar'])) {
        $session_avatar = $user['avatar'];
    }
} else {
    // Buat akun baru otomatis (email terverifikasi di atas)
    $username = strtolower(preg_replace('/[^a-z0-9]/i', '', explode('@', $email)[0]));
    if ($username === '') {
        $username = 'user';
    }
    $base_username = $username;
    $i = 1;
    while (true) {
        $chk = $conn->prepare("SELECT 1 FROM users WHERE username = ? LIMIT 1");
        $chk->bind_param("s", $username);
        $chk->execute();
        $in_users = $chk->get_result()->num_rows > 0;
        $chk->close();

        $in_reserved = false;
        $chk_res = $conn->prepare("SELECT 1 FROM reserved_usernames WHERE username = ? LIMIT 1");
        if ($chk_res) {
            $chk_res->bind_param("s", $username);
            $chk_res->execute();
            $in_reserved = $chk_res->get_result()->num_rows > 0;
            $chk_res->close();
        }

        if (!$in_users && !$in_reserved) {
            break;
        }
        $username = $base_username . $i++;
    }

    $random_pass = bin2hex(random_bytes(16));
    $hashed = password_hash($random_pass, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (username, email, password, fullname, no_hp, role, google_id, auth_provider, avatar_url, created_at) VALUES (?, ?, ?, ?, '', 'pembelajar', ?, 'google', ?, NOW())");
    $stmt->bind_param("ssssss", $username, $email, $hashed, $name, $google_id, $picture);
    $stmt->execute();
    $user_id = $stmt->insert_id;
    $stmt->close();

    $fullname = $name;
    $role = 'pembelajar';
    $is_new_user = true;
}

// Mitigasi session fixation & binding konteks login
session_regenerate_id(true);
$_SESSION['user_id'] = $user_id;
$_SESSION['username'] = $username;
$_SESSION['fullname'] = $fullname;
$_SESSION['role'] = $role;
$_SESSION['is_logged_in'] = true;
$_SESSION['email'] = $email;
$_SESSION['avatar'] = $session_avatar;
$_SESSION['user_agent'] = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255);
$_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Log aktivitas
if (function_exists('log_activity')) {
    log_activity('login', 'auth', "Login via Google: $email", $user_id);
}

// User baru via Google -> lengkapi profil dulu
if ($is_new_user && $role === 'pembelajar') {
    header('Location: /pembelajar/lengkapi-profil.php');
    exit;
}

// Redirect ke dashboard sesuai role
$redirect = '/';
if ($role === 'pembelajar') $redirect = '/pembelajar/';
elseif ($role === 'pengajar') $redirect = '/pengajar/';
elseif ($role === 'donatur') $redirect = '/donatur/';
elseif (in_array($role, ['admin', 'administrator', 'super_admin', 'super_administrator'], true)) $redirect = '/admin/';

header('Location: ' . $redirect);
exit;
