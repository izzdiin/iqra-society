<?php
// Harness unit CLI fitur email pengajar. Jalankan: php tests/teacher_email_test.php
// Tanpa DB/jaringan: UsernamePolicy, transisi status, MockMailProvider, JWT Google.

$base = __DIR__ . '/../html/includes/teacher_email';
require_once $base . '/UsernamePolicy.php';
require_once $base . '/MockMailProvider.php';
require_once $base . '/GoogleWorkspaceProvider.php';
require_once $base . '/TeacherEmailService.php';
require_once __DIR__ . '/TestDbGuard.php';

$pass = 0;
$fail = 0;
function check(string $name, bool $cond): void
{
    global $pass, $fail;
    if ($cond) {
        $pass++;
        echo "PASS $name\n";
    } else {
        $fail++;
        echo "FAIL $name\n";
    }
}

// UsernamePolicy
check('username valid nama.depan', UsernamePolicy::validate('ahmad.fauzi') === null);
check('username valid satu kata', UsernamePolicy::validate('ahmad') === null);
check('username huruf besar dinormalisasi', UsernamePolicy::normalize('Ahmad.Fauzi') === 'ahmad.fauzi'
    && UsernamePolicy::validate('Ahmad.Fauzi') === null);
check('username terlalu pendek ditolak', UsernamePolicy::validate('ab') !== null);
check('username terlalu panjang ditolak', UsernamePolicy::validate(str_repeat('a', 41)) !== null);
check('username diawali angka ditolak', UsernamePolicy::validate('1ahmad') !== null);
check('username titik ganda ditolak', UsernamePolicy::validate('ahmad..fauzi') !== null);
check('username tanda hubung ditolak', UsernamePolicy::validate('ahmad-fauzi') !== null);
check('username garis bawah ditolak', UsernamePolicy::validate('ahmad_fauzi') !== null);
check('username admin terlarang', UsernamePolicy::validate('admin') !== null);
check('username support terlarang', UsernamePolicy::validate('support') !== null);
check('username segmen resmi terlarang', UsernamePolicy::validate('ahmad.admin') !== null);
check('username no.reply terlarang', UsernamePolicy::validate('no.reply') !== null);
check('saran dari nama lengkap', UsernamePolicy::suggest('Ahmad Fauzi, S.Pd.') === 'ahmad.fauzi');
check('saran nama tiga kata', UsernamePolicy::suggest('Muhammad Zia Albana') === 'muhammad.zia.albana');
check('saran buang inisial', UsernamePolicy::suggest('A. Fauzi Rahman') === 'fauzi.rahman');

// Transisi status
check('pending->approved boleh', TeacherEmailService::canTransition('pending', 'approved_waiting_password'));
check('pending->active dilarang', !TeacherEmailService::canTransition('pending', 'active'));
check('approved->provisioning boleh', TeacherEmailService::canTransition('approved_waiting_password', 'provisioning'));
check('provisioning->active boleh', TeacherEmailService::canTransition('provisioning', 'active'));
check('active->suspended boleh', TeacherEmailService::canTransition('active', 'suspended'));
check('suspended->active boleh', TeacherEmailService::canTransition('suspended', 'active'));
check('closed tidak bisa ke mana-mana', !TeacherEmailService::canTransition('closed', 'active'));
check('active->resetting boleh', TeacherEmailService::canTransition('active', 'resetting'));
check('resetting->needs_reconciliation boleh', TeacherEmailService::canTransition('resetting', 'needs_reconciliation'));
check('needs_reconciliation->active boleh', TeacherEmailService::canTransition('needs_reconciliation', 'active'));
check('pending->resetting dilarang', !TeacherEmailService::canTransition('pending', 'resetting'));
check('operation id uuid v4', (bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', TeacherEmailService::newOperationId()));
check('splitName dua kata', TeacherEmailService::splitName('Ahmad Fauzi') === ['Ahmad', 'Fauzi']);
check('splitName satu kata', TeacherEmailService::splitName('Ahmad') === ['Ahmad', '-']);

// MockMailProvider
$mock = new MockMailProvider();
$box = $mock->createMailbox('ahmad.fauzi@iqrasociety.id', 'Ahmad', 'Fauzi', 'password-awal-123');
check('mock create id berawalan mock-', str_starts_with($box->providerUserId, 'mock-'));
check('mock find menemukan mailbox', $mock->findMailboxByEmail('ahmad.fauzi@iqrasociety.id') !== null);
check('mock find tidak menemukan yang lain', $mock->findMailboxByEmail('lain@iqrasociety.id') === null);
try {
    $mock->createMailbox('ahmad.fauzi@iqrasociety.id', 'Ahmad', 'Fauzi', 'password-awal-123');
    check('mock create duplikat ditolak', false);
} catch (ProviderException $e) {
    check('mock create duplikat ditolak', $e->errorCode === 'already_exists');
}
$mock->failNextCreateWith = 'password_policy';
try {
    $mock->createMailbox('baru@iqrasociety.id', 'Baru', '-', 'x');
    check('mock simulasi password_policy', false);
} catch (ProviderException $e) {
    check('mock simulasi password_policy', $e->errorCode === 'password_policy');
}
$mock->suspendMailbox($box->providerUserId, $box->emailAddress);
check('mock suspend', $mock->findMailboxByEmail($box->emailAddress)->status === 'suspended');
$mock->reactivateMailbox($box->providerUserId, $box->emailAddress);
check('mock reactivate', $mock->findMailboxByEmail($box->emailAddress)->status === 'active');
$mock->resetPassword($box->providerUserId, $box->emailAddress, 'password-baru-123');
check('mock reset tidak error', true);

// JWT RS256 Google (kunci dibuat sesaat, tanpa jaringan)
$key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
openssl_pkey_export($key, $pem);
$details = openssl_pkey_get_details($key);
$jwt = GoogleWorkspaceProvider::buildJwt(
    ['alg' => 'RS256', 'typ' => 'JWT'],
    ['iss' => 'sa@example.iam.gserviceaccount.com', 'sub' => 'admin@iqrasociety.id',
     'scope' => 'https://www.googleapis.com/auth/admin.directory.user',
     'aud' => 'https://oauth2.googleapis.com/token', 'iat' => 1, 'exp' => 3601],
    $pem
);
$parts = explode('.', $jwt);
check('jwt tiga bagian', count($parts) === 3);
$decode = static fn(string $s): array => json_decode(base64_decode(strtr($s, '-_', '+/')), true);
check('jwt header RS256', ($decode($parts[0])['alg'] ?? '') === 'RS256');
check('jwt claims sub admin', ($decode($parts[1])['sub'] ?? '') === 'admin@iqrasociety.id');
$sig = base64_decode(strtr($parts[2], '-_', '+/'));
check('jwt signature valid', openssl_verify($parts[0] . '.' . $parts[1], $sig, $details['key'], OPENSSL_ALGO_SHA256) === 1);

// Payload Google: tanpa paksaan ganti password dobel (temuan pilot 1 Jan 2027)
$createPayload = GoogleWorkspaceProvider::createPayload('ahmad.fauzi@iqrasociety.id', 'Ahmad', 'Fauzi', 'x');
check('create changePasswordAtNextLogin false', $createPayload['changePasswordAtNextLogin'] === false);
$resetPayload = GoogleWorkspaceProvider::resetPayload('x');
check('reset changePasswordAtNextLogin false', $resetPayload['changePasswordAtNextLogin'] === false);
// Pesan password_policy spesifik dan bisa ditindaklanjuti
$policyMsg = GoogleWorkspaceProvider::passwordPolicyMessage('Invalid Password');
check('pesan policy menyebut Invalid Password', str_contains($policyMsg, 'Invalid Password'));
check('pesan policy jujur penyebab tidak disebut Google', str_contains($policyMsg, 'tidak menyebut penyebab persis'));
check('pesan policy kemungkinan sama dengan lama', str_contains($policyMsg, 'sama dengan password lama'));
check('pesan policy kemungkinan terlalu umum', str_contains($policyMsg, 'terlalu umum'));
check('pesan policy kemungkinan mengandung nama/username', str_contains($policyMsg, 'mengandung nama, username'));
check('pesan policy saran minimal 12 karakter', str_contains($policyMsg, 'minimal 12 karakter'));
check('pesan policy saran campuran karakter', str_contains($policyMsg, 'huruf besar, huruf kecil, angka, dan simbol'));

// Klasifikasi timeout/hasil tak pasti (temuan audit 1 Jan 2027)
check('curl connect gagal = belum terkirim', GoogleWorkspaceProvider::curlTransport(7, 0.0) === 'not_sent');
check('curl DNS gagal = belum terkirim', GoogleWorkspaceProvider::curlTransport(6, 0.0) === 'not_sent');
check('curl timeout sebelum connect = belum terkirim', GoogleWorkspaceProvider::curlTransport(28, 0.0) === 'not_sent');
check('curl timeout sesudah connect = tidak pasti', GoogleWorkspaceProvider::curlTransport(28, 0.12) === 'unknown');
check('curl recv error = tidak pasti', GoogleWorkspaceProvider::curlTransport(56, 0.12) === 'unknown');
check('mutasi transport unknown = outcome unknown', GoogleWorkspaceProvider::isOutcomeUnknown(0, 'unknown') === true);
check('mutasi belum terkirim = kegagalan pasti', GoogleWorkspaceProvider::isOutcomeUnknown(0, 'not_sent') === false);
check('mutasi HTTP 500 = outcome unknown', GoogleWorkspaceProvider::isOutcomeUnknown(500, null) === true);
check('mutasi HTTP 400 = kegagalan pasti', GoogleWorkspaceProvider::isOutcomeUnknown(400, null) === false);
$unknownEx = ProviderException::outcomeUnknown('operasi uji');
check('exception outcome_unknown berflag', $unknownEx->errorCode === 'outcome_unknown' && $unknownEx->outcomeUnknown === true);
check('exception biasa tidak berflag unknown', (new ProviderException('unavailable', 'x'))->outcomeUnknown === false);
$mockTimeout = new MockMailProvider();
$mockTimeout->timeoutNextAfterApply = true;
try {
    $mockTimeout->createMailbox('timeout@iqrasociety.id', 'Timeout', '-', 'password-12345');
    check('mock timeout melempar outcome_unknown', false);
} catch (ProviderException $e) {
    check('mock timeout melempar outcome_unknown', $e->outcomeUnknown === true);
}
check('mock timeout: mailbox terlanjur terbuat di provider',
    $mockTimeout->findMailboxByEmail('timeout@iqrasociety.id') !== null);

// ProviderFactory bawaan aman
check('config bawaan fitur mati', TeacherEmailConfig::enabled() === false);
check('config bawaan provider mock', TeacherEmailConfig::providerName() === 'mock');
check('mock langsung untuk unit', new MockMailProvider() instanceof MockMailProvider);
check('factory google', ProviderFactory::create('google') instanceof GoogleWorkspaceProvider);
check('lingkungan bawaan production', TeacherEmailConfig::environment() === 'production');
check('mock tidak diizinkan di production', TeacherEmailConfig::mockAllowed() === false);
try {
    ProviderFactory::create('mock');
    check('factory mock gagal tertutup di production', false);
} catch (ProviderException $e) {
    check('factory mock gagal tertutup di production', $e->errorCode === 'not_configured');
}

// Perlindungan database pengujian
check('guard DB: tanpa opt-in ditolak', TestDbGuard::rejectionReason('127.0.0.1', 'iqra_te_test', null) !== null);
check('guard DB: nama produksi ditolak', TestDbGuard::rejectionReason('127.0.0.1', 'iqrd4514_v2', '1') !== null);
check('guard DB: nama mirip test ditolak', TestDbGuard::rejectionReason('127.0.0.1', 'production_test_backup', '1') !== null);
check('guard DB: host publik ditolak', TestDbGuard::rejectionReason('203.0.113.10', 'iqra_te_test', '1') !== null);
check('guard DB: hostname publik ditolak', TestDbGuard::rejectionReason('db.iqrasociety.id', 'iqra_te_test', '1') !== null);
check('guard DB: lokal disposable diizinkan', TestDbGuard::rejectionReason('127.0.0.1', 'iqra_te_test', '1') === null);
check('guard DB: suffix disposable diizinkan', TestDbGuard::rejectionReason('172.20.0.2', 'iqra_te_test_race', '1') === null);
check('guard DB: container iso diizinkan', TestDbGuard::rejectionReason('te-db-iso', 'iqra_te_test', '1') === null);

echo "\nHasil: $pass PASS, $fail FAIL\n";
exit($fail === 0 ? 0 : 1);
