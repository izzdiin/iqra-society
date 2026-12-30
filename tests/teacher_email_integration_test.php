<?php
// Tes integrasi disposable fitur email pengajar (provider mock).
// DESTRUKTIF pada DB tes: DROP users/activity_logs/teacher_email_accounts.
// Perlindungan: TestDbGuard mewajibkan opt-in eksplisit + nama DB
// iqra_te_test[_suffix] + host lokal/disposable. DB bersama/produksi ditolak.
// Contoh:
//   TE_TEST_ALLOW_DESTRUCTIVE=1 TE_TEST_DB_HOST=127.0.0.1 TE_TEST_DB_USER=root \
//   TE_TEST_DB_PASS=... TE_TEST_DB_NAME=iqra_te_test \
//   php tests/teacher_email_integration_test.php

require_once __DIR__ . '/TestDbGuard.php';

$host = getenv('TE_TEST_DB_HOST') ?: '127.0.0.1';
$user = getenv('TE_TEST_DB_USER') ?: '';
$pass = getenv('TE_TEST_DB_PASS') ?: '';
$name = getenv('TE_TEST_DB_NAME') ?: '';
$port = (int)(getenv('TE_TEST_DB_PORT') ?: 3306);
if ($user === '') {
    fwrite(STDERR, "Set TE_TEST_DB_USER.\n");
    exit(2);
}
if ($reason = TestDbGuard::rejectionReason($host, $name, getenv('TE_TEST_ALLOW_DESTRUCTIVE') ?: null)) {
    fwrite(STDERR, "DB tes ditolak guard: $reason\n");
    exit(2);
}

define('TEACHER_EMAIL_ENABLED', true);
define('TEACHER_EMAIL_PROVIDER', 'mock');
define('TEACHER_EMAIL_ENV', 'test');
define('TEACHER_EMAIL_DOMAIN', 'iqrasociety.id');
define('TEACHER_EMAIL_TEST_MODE', true);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $user, $pass, null, $port);
$conn->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
$conn->select_db($name);
$conn->set_charset('utf8mb4');
$conn->query('DROP TABLE IF EXISTS teacher_email_accounts');
$conn->query('DROP TABLE IF EXISTS activity_logs');
$conn->query('DROP TABLE IF EXISTS users');
$conn->query("CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(255), username VARCHAR(100), email VARCHAR(255),
    no_hp VARCHAR(30), role VARCHAR(50), created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("CREATE TABLE activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT, username VARCHAR(100), fullname VARCHAR(255), role VARCHAR(50),
    action VARCHAR(50), module VARCHAR(50), description TEXT, target_id BIGINT,
    ip_address VARCHAR(64), created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration = file_get_contents(__DIR__ . '/../migrations/2026_12_30_teacher_email_accounts.sql');
$migration = preg_replace('/^--.*$/m', '', $migration);
if (!$conn->multi_query($migration)) {
    fwrite(STDERR, 'Migration gagal: ' . $conn->error . "\n");
    exit(1);
}
while ($conn->more_results() && $conn->next_result()) {
}

$conn->query("INSERT INTO users (fullname, username, email, role) VALUES
    ('Ahmad Fauzi', 'ahmad', 'ahmad@example.com', 'pengajar'),
    ('Budi Santoso', 'budi', 'budi@example.com', 'pembelajar'),
    ('Admin IQRA', 'admin', 'admin@example.com', 'super_administrator'),
    ('Citra Lestari', 'citra', 'citra@example.com', 'pengajar'),
    ('Dedi Saputra', 'dedi', 'dedi@example.com', 'pengajar')");
$teacher = ['id' => 1, 'fullname' => 'Ahmad Fauzi', 'role' => 'pengajar'];
$student = ['id' => 2, 'fullname' => 'Budi Santoso', 'role' => 'pembelajar'];
$citra = ['id' => 4, 'fullname' => 'Citra Lestari', 'role' => 'pengajar'];
$dedi = ['id' => 5, 'fullname' => 'Dedi Saputra', 'role' => 'pengajar'];

session_start();
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'ahmad';
$_SESSION['fullname'] = 'Ahmad Fauzi';
$_SESSION['role'] = 'pengajar';
function log_activity(string $action, string $module, string $desc, $target_id = null): void
{
    global $conn;
    $stmt = $conn->prepare('INSERT INTO activity_logs (user_id, username, fullname, role, action, module, description, target_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $uid = (int)$_SESSION['user_id'];
    $stmt->bind_param('issssssi', $uid, $_SESSION['username'], $_SESSION['fullname'], $_SESSION['role'], $action, $module, $desc, $target_id);
    $stmt->execute();
    $stmt->close();
}

require_once __DIR__ . '/../html/includes/teacher_email/TeacherEmailService.php';

$passCount = 0;
$failCount = 0;
function check(string $name, bool $cond): void
{
    global $passCount, $failCount;
    echo ($cond ? 'PASS ' : 'FAIL ') . $name . "\n";
    $cond ? $passCount++ : $failCount++;
}

$repo = new TeacherEmailRepository($conn);
$mock = new MockMailProvider();
$service = new TeacherEmailService($repo, $mock);

check('tabel migration terbentuk', $repo->tableExists());

[, $err] = $service->request($student, 'budi.santoso');
check('bukan pengajar ditolak', $err !== null);

[$record, $err] = $service->request($teacher, 'Ahmad.Fauzi');
check('pengajar mengajukan pending', $err === null && $record['status'] === 'pending'
    && $record['email_address'] === 'ahmad.fauzi@iqrasociety.id');

[, $err] = $service->request($teacher, 'ahmad.lain');
check('pengajuan kedua saat pending ditolak', $err !== null);

// Balapan dua pengajuan username BERBEDA oleh user sama (dua koneksi):
// unique active_slot database yang menentukan satu pemenang.
$conn2 = new mysqli($host, $user, $pass, $name, $port);
$conn2->set_charset('utf8mb4');
$repo2 = new TeacherEmailRepository($conn2);
$raceWins = 0;
try {
    $repo2->insert(4, 'citra.satu', 'citra.satu@iqrasociety.id', 'mock');
    $raceWins++;
} catch (mysqli_sql_exception $e) {
}
try {
    $repo->insert(4, 'citra.dua', 'citra.dua@iqrasociety.id', 'mock');
    $raceWins++;
} catch (mysqli_sql_exception $e) {
}
check('race pengajuan ganda user sama: satu menang (active_slot)', $raceWins === 1);
$conn->query("DELETE FROM teacher_email_accounts WHERE user_id = 4");

$other = ['id' => 3, 'fullname' => 'Admin IQRA', 'role' => 'pengajar'];
[, $err] = $service->request($other, 'ahmad.fauzi');
check('username duplikat ditolak', $err !== null);

$err = $service->provision($record, $teacher, 'password-awal-123');
check('provision sebelum disetujui ditolak', $err !== null);

check('admin menyetujui', $service->approve($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('status approved_waiting_password', $record['status'] === 'approved_waiting_password');

// Role revocation sebelum provisioning.
$conn->query("UPDATE users SET role = 'pembelajar' WHERE id = 1");
$err = $service->provision($record, $teacher, 'password-awal-123');
check('role dicabut: provisioning ditolak', $err !== null);
$conn->query("UPDATE users SET role = 'pengajar' WHERE id = 1");

check('provision mock aktif', $service->provision($record, $teacher, 'password-awal-123') === null);
$record = $repo->findById((int)$record['id']);
check('status active + provider id mock + operasi bersih', $record['status'] === 'active'
    && str_starts_with((string)$record['provider_user_id'], 'mock-')
    && empty($record['operation_id']));

$err = $service->provision($record, $teacher, 'password-awal-123');
check('provision ulang (klik ganda) ditolak', $err !== null);

// Celah reset: approve tanpa permintaan pengajar (POST palsu) wajib ditolak.
$err = $service->approveReset($record, 3);
check('approve reset TANPA permintaan pengajar ditolak', $err !== null);
$record = $repo->findById((int)$record['id']);
check('status tetap active sesudah approve reset palsu', $record['status'] === 'active');

check('pengajar mengajukan reset', $service->requestReset($record, 1) === null);
$record = $repo->findById((int)$record['id']);
check('flag reset_requested terisi pemilik', !empty($record['reset_requested_at'])
    && (int)$record['reset_requested_by'] === 1);
$err = $service->requestReset($record, 1);
check('pengajuan reset kedua ditolak', $err !== null);
$err = $service->resetPassword($record, 1, 'password-baru-123');
check('reset sebelum disetujui admin ditolak', $err !== null);

// Admin menolak permintaan reset, lalu pengajar meminta lagi.
check('admin menolak reset', $service->rejectReset($record, 3, 'verifikasi dulu') === null);
$record = $repo->findById((int)$record['id']);
check('flag reset bersih sesudah ditolak', empty($record['reset_requested_at']));
$err = $service->approveReset($record, 3);
check('approve reset sesudah ditolak tetap ditolak', $err !== null);

check('pengajar mengajukan reset lagi', $service->requestReset($record, 1) === null);
$record = $repo->findById((int)$record['id']);
check('pengajar membatalkan pengajuan reset', $service->cancelResetRequest($record, 1) === null);
$record = $repo->findById((int)$record['id']);
check('flag reset bersih sesudah dibatalkan', empty($record['reset_requested_at']));

check('pengajar mengajukan reset ketiga', $service->requestReset($record, 1) === null);
$record = $repo->findById((int)$record['id']);
check('admin menyetujui reset yang diminta', $service->approveReset($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('status reset_approved + flag bersih', $record['status'] === 'reset_approved_waiting_password'
    && empty($record['reset_requested_at']));

// Race klaim operasi: dua koneksi mengklaim reset bersamaan, satu menang.
$opA = TeacherEmailService::newOperationId();
$opB = TeacherEmailService::newOperationId();
$claimA = $repo->claimOperation((int)$record['id'], ['reset_approved_waiting_password'], 'resetting', $opA, 'reset', 1);
$claimB = $repo2->claimOperation((int)$record['id'], ['reset_approved_waiting_password'], 'resetting', $opB, 'reset', 1);
check('race klaim operasi reset: satu menang', $claimA === true && $claimB === false);
// Operasi lain (suspend) tidak bisa menabrak klaim reset berjalan.
$err = $service->suspend($repo->findById((int)$record['id']), 3);
check('suspend menabrak klaim reset ditolak', $err !== null);
// Finalisasi oleh operation_id yang salah ditolak.
check('finalisasi operation_id salah ditolak',
    $repo->completeOperation((int)$record['id'], ['resetting'], 'active', $opB) === false);
// Selesaikan klaim manual A agar alur service bisa lanjut.
check('finalisasi operation_id pemilik berhasil',
    $repo->completeOperation((int)$record['id'], ['resetting'], 'reset_approved_waiting_password', $opA) === true);

$record = $repo->findById((int)$record['id']);
check('reset password berhasil', $service->resetPassword($record, 1, 'password-baru-123') === null);
$record = $repo->findById((int)$record['id']);
check('status kembali active sesudah reset', $record['status'] === 'active');

// Suspend/reactivate + role revocation reaktivasi.
check('admin suspend', $service->suspend($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('status suspended', $record['status'] === 'suspended');
$conn->query("UPDATE users SET role = 'pembelajar' WHERE id = 1");
$err = $service->reactivate($record, 3);
check('role dicabut: reaktivasi ditolak', $err !== null);
$conn->query("UPDATE users SET role = 'pengajar' WHERE id = 1");
check('admin aktifkan lagi', $service->reactivate($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('status active lagi', $record['status'] === 'active');

// API sukses tetapi simpan lokal gagal -> needs_reconciliation -> rekonsiliasi.
[$citraRecord, $err] = $service->request($citra, 'citra.lestari');
check('citra mengajukan', $err === null);
check('admin menyetujui citra', $service->approve($citraRecord, 3) === null);
$citraRecord = $repo->findById((int)$citraRecord['id']);
$repo->simulateCompleteFailureOnce = true;
$err = $service->provision($citraRecord, $citra, 'password-citra-123');
$citraRecord = $repo->findById((int)$citraRecord['id']);
check('API sukses + simpan lokal gagal -> needs_reconciliation',
    $err !== null && $citraRecord['status'] === 'needs_reconciliation'
    && !empty($citraRecord['operation_id'])
    && $citraRecord['operation_status'] === 'needs_reconciliation');
check('mailbox mock citra memang terbuat di provider',
    $mock->findMailboxByEmail('citra.lestari@iqrasociety.id') !== null);
check('rekonsiliasi admin memfinalisasi tanpa duplikat',
    $service->reconcile($citraRecord, 3) === null);
$citraRecord = $repo->findById((int)$citraRecord['id']);
check('citra active sesudah rekonsiliasi + operasi bersih',
    $citraRecord['status'] === 'active' && empty($citraRecord['operation_id'])
    && str_starts_with((string)$citraRecord['provider_user_id'], 'mock-'));

// Konflik already_exists: mailbox provider ada tapi kepemilikan belum
// terverifikasi -> rekonsiliasi tanpa konfirmasi tetap diblokir.
$mock->createMailbox('dedi.saputra@iqrasociety.id', 'Dedi', 'Saputra', 'password-lain-123');
[$dediRecord, $err] = $service->request($dedi, 'dedi.saputra');
check('dedi mengajukan', $err === null);
check('admin menyetujui dedi', $service->approve($dediRecord, 3) === null);
$dediRecord = $repo->findById((int)$dediRecord['id']);
$err = $service->provision($dediRecord, $dedi, 'password-dedi-123');
$dediRecord = $repo->findById((int)$dediRecord['id']);
check('already_exists -> needs_reconciliation konflik',
    $err !== null && $dediRecord['status'] === 'needs_reconciliation'
    && $dediRecord['last_error_code'] === 'provider_account_conflict');
$err = $service->reconcile($dediRecord, 3, false);
check('rekonsiliasi konflik tanpa konfirmasi adopsi diblokir', $err !== null);
$dediRecord = $repo->findById((int)$dediRecord['id']);
check('status tetap needs_reconciliation', $dediRecord['status'] === 'needs_reconciliation');
check('rekonsiliasi dengan konfirmasi adopsi manual berhasil',
    $service->reconcile($dediRecord, 3, true) === null);
$dediRecord = $repo->findById((int)$dediRecord['id']);
check('dedi active sesudah adopsi terkonfirmasi', $dediRecord['status'] === 'active');

// Klaim kedaluwarsa: operasi normal ditolak, rekonsiliasi admin mengambil alih.
$record = $repo->findById((int)$record['id']);
$opExpired = TeacherEmailService::newOperationId();
check('klaim suspend untuk uji kedaluwarsa',
    $repo->claimOperation((int)$record['id'], ['active'], 'suspending', $opExpired, 'suspend', 3) === true);
$conn->query("UPDATE teacher_email_accounts SET operation_expires_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = " . (int)$record['id']);
$record = $repo->findById((int)$record['id']);
$err = $service->suspend($record, 3);
check('operasi normal menabrak klaim kedaluwarsa tetap ditolak', $err !== null);
$err = $service->reactivate($record, 3);
check('reaktivasi menabrak klaim kedaluwarsa ditolak', $err !== null);
// Provider mock: mailbox ahmad masih active (suspend API tidak pernah jalan),
// rekonsiliasi memfinalisasi lokal kembali ke active.
check('rekonsiliasi klaim kedaluwarsa oleh admin', $service->reconcile($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('kembali active + operasi bersih sesudah rekonsiliasi kedaluwarsa',
    $record['status'] === 'active' && empty($record['operation_id']));

// Role revocation sebelum approve.
$conn->query("INSERT INTO users (fullname, username, email, role) VALUES ('Eka Putri', 'eka', 'eka@example.com', 'pengajar')");
$ekaId = (int)$conn->insert_id;
$eka = ['id' => $ekaId, 'fullname' => 'Eka Putri', 'role' => 'pengajar'];
[$ekaRecord, $err] = $service->request($eka, 'eka.putri');
check('eka mengajukan', $err === null);
$conn->query("UPDATE users SET role = 'pembelajar' WHERE id = $ekaId");
$err = $service->approve($ekaRecord, 3);
check('role dicabut: approve pengajuan ditolak', $err !== null);

$logs = (int)$conn->query("SELECT COUNT(*) FROM activity_logs WHERE module = 'teacher_email'")->fetch_row()[0];
check('audit log tercatat', $logs >= 10);

$rows = $repo->listAll();
check('list admin memuat record + nama pengajar', count($rows) >= 3);

echo "\nHasil integrasi: $passCount PASS, $failCount FAIL\n";
exit($failCount === 0 ? 0 : 1);
