<?php
// Tes integrasi disposable fitur email pengajar (provider mock).
// Membutuhkan DB MySQL/MariaDB kosong khusus tes; TIDAK untuk produksi.
// Contoh:
//   TE_TEST_DB_HOST=127.0.0.1 TE_TEST_DB_USER=root TE_TEST_DB_PASS=... \
//   TE_TEST_DB_NAME=iqra_te_test php tests/teacher_email_integration_test.php
// Script membuat tabel users/activity_logs minimal + menjalankan migration,
// lalu menguji alur pengajuan -> persetujuan -> provisioning -> reset ->
// suspend -> aktifkan lagi. Database tes dihapus isinya di awal.

$host = getenv('TE_TEST_DB_HOST') ?: '127.0.0.1';
$user = getenv('TE_TEST_DB_USER') ?: '';
$pass = getenv('TE_TEST_DB_PASS') ?: '';
$name = getenv('TE_TEST_DB_NAME') ?: '';
if ($user === '' || $name === '' || stripos($name, 'test') === false) {
    fwrite(STDERR, "Set TE_TEST_DB_USER dan TE_TEST_DB_NAME (nama harus memuat 'test').\n");
    exit(2);
}

define('TEACHER_EMAIL_ENABLED', true);
define('TEACHER_EMAIL_PROVIDER', 'mock');
define('TEACHER_EMAIL_DOMAIN', 'iqrasociety.id');

$conn = new mysqli($host, $user, $pass);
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
// Buang komentar rollback agar multi_query aman.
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
    ('Admin IQRA', 'admin', 'admin@example.com', 'super_administrator')");
$teacher = ['id' => 1, 'fullname' => 'Ahmad Fauzi', 'role' => 'pengajar'];
$student = ['id' => 2, 'fullname' => 'Budi Santoso', 'role' => 'pembelajar'];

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

$other = ['id' => 3, 'fullname' => 'Admin IQRA', 'role' => 'pengajar'];
[, $err] = $service->request($other, 'ahmad.fauzi');
check('username duplikat ditolak', $err !== null);

$err = $service->provision($record, $teacher, 'password-awal-123');
check('provision sebelum disetujui ditolak', $err !== null);

check('admin menyetujui', $service->approve($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('status approved_waiting_password', $record['status'] === 'approved_waiting_password');

check('provision mock aktif', $service->provision($record, $teacher, 'password-awal-123') === null);
$record = $repo->findById((int)$record['id']);
check('status active + provider id mock', $record['status'] === 'active'
    && str_starts_with((string)$record['provider_user_id'], 'mock-'));

$err = $service->provision($record, $teacher, 'password-awal-123');
check('provision ulang (klik ganda) ditolak', $err !== null);

check('pengajar mengajukan reset', $service->requestReset($record, 1) === null);
$record = $repo->findById((int)$record['id']);
$err = $service->resetPassword($record, 1, 'password-baru-123');
check('reset sebelum disetujui admin ditolak', $err !== null);
check('admin menyetujui reset', $service->approveReset($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('reset password berhasil', $service->resetPassword($record, 1, 'password-baru-123') === null);
$record = $repo->findById((int)$record['id']);
check('status kembali active sesudah reset', $record['status'] === 'active');

check('admin suspend', $service->suspend($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('status suspended', $record['status'] === 'suspended');
check('admin aktifkan lagi', $service->reactivate($record, 3) === null);
$record = $repo->findById((int)$record['id']);
check('status active lagi', $record['status'] === 'active');

$logs = (int)$conn->query("SELECT COUNT(*) FROM activity_logs WHERE module = 'teacher_email'")->fetch_row()[0];
check('audit log tercatat', $logs >= 5);

$rows = $repo->listAll();
check('list admin memuat record + nama pengajar', count($rows) === 1 && $rows[0]['fullname'] === 'Ahmad Fauzi');

echo "\nHasil integrasi: $passCount PASS, $failCount FAIL\n";
exit($failCount === 0 ? 0 : 1);
