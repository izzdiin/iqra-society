<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/teacher_email/TeacherEmailService.php';

check_access(['super_administrator', 'administrator', 'pengajar']);

$user_id = (int)($_SESSION['user_id'] ?? 0);
$success = '';
$error = '';

// Role dibaca ulang dari DB untuk tindakan sensitif.
$stmt = $conn->prepare('SELECT id, fullname, username, email, role FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();

$repo = new TeacherEmailRepository($conn);
$service = new TeacherEmailService($repo);
$table_ready = $repo->tableExists();
$enabled = TeacherEmailConfig::enabled();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid.';
    } elseif (!$table_ready) {
        $error = 'Fitur email resmi belum siap (tabel belum dibuat).';
    } else {
        $action = $_POST['action'] ?? '';
        $record = $repo->findNonFinalForUser($user_id) ?? $repo->latestForUser($user_id);
        if ($action === 'request') {
            if (empty($_POST['agree'])) {
                $error = 'Anda harus menyetujui ketentuan penggunaan email resmi.';
            } else {
                [, $error] = $service->request($me, (string)($_POST['local_part'] ?? ''));
                if (!$error) {
                    $success = 'Pengajuan terkirim. Menunggu persetujuan admin.';
                }
            }
        } elseif ($action === 'cancel' && $record) {
            $error = $service->cancel($record, $user_id) ?? '';
            if (!$error) $success = 'Pengajuan dibatalkan.';
        } elseif (($action === 'set_password' || $action === 'set_new_password') && $record) {
            // Rate limit sederhana per sesi: maks 5 percobaan password / 10 menit.
            $now = time();
            $_SESSION['teacher_email_pw_attempts'] = array_values(array_filter(
                $_SESSION['teacher_email_pw_attempts'] ?? [],
                static fn($t) => $t > $now - 600
            ));
            if (count($_SESSION['teacher_email_pw_attempts']) >= 5) {
                $error = 'Terlalu banyak percobaan. Coba lagi dalam 10 menit.';
            } elseif (($_POST['password'] ?? '') !== ($_POST['password_confirm'] ?? '')) {
                $error = 'Konfirmasi password tidak sama.';
            } else {
                $_SESSION['teacher_email_pw_attempts'][] = $now;
                $password = (string)$_POST['password'];
                $error = ($action === 'set_password'
                    ? $service->provision($record, $me, $password)
                    : $service->resetPassword($record, $user_id, $password)) ?? '';
                $password = '';
                if (!$error) {
                    $success = $action === 'set_password'
                        ? 'Mailbox email resmi Anda aktif. Silakan login ke webmail dan aktifkan verifikasi dua langkah.'
                        : 'Password email resmi berhasil diganti. Silakan login ke webmail.';
                }
            }
        } elseif ($action === 'cancel_reset_request' && $record) {
            $error = $service->cancelResetRequest($record, $user_id) ?? '';
            if (!$error) $success = 'Pengajuan reset dibatalkan.';
        } elseif ($action === 'request_reset' && $record) {
            $error = $service->requestReset($record, $user_id) ?? '';
            if (!$error) $success = 'Pengajuan reset terkirim. Menunggu persetujuan admin.';
        } else {
            $error = 'Tindakan tidak dikenal.';
        }
    }
}

$record = $table_ready ? ($repo->findNonFinalForUser($user_id) ?? $repo->latestForUser($user_id)) : null;
$status = $record['status'] ?? null;
$suggestion = UsernamePolicy::suggest((string)($me['fullname'] ?? ''));
$status_label = [
    'pending' => 'Menunggu persetujuan admin',
    'rejected' => 'Ditolak admin',
    'cancelled' => 'Dibatalkan',
    'approved_waiting_password' => 'Disetujui — buat password email',
    'provisioning' => 'Mailbox sedang dibuat',
    'active' => 'Aktif',
    'provisioning_failed' => 'Pembuatan mailbox gagal — coba lagi',
    'reset_approved_waiting_password' => 'Reset disetujui — buat password baru',
    'resetting' => 'Reset sedang diproses',
    'suspending' => 'Penonaktifan sedang diproses',
    'reactivating' => 'Pengaktifan sedang diproses',
    'needs_reconciliation' => 'Sedang diverifikasi admin',
    'suspended' => 'Dinonaktifkan sementara',
    'closed' => 'Ditutup',
];
$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Email Resmi - Panel Pengajar</title>
    <link rel="icon" type="image/x-icon" href="../asset/img/favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-50 font-sans antialiased" x-data="{ sidebarOpen: false }">
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 bg-gray-900/80 z-40 md:hidden" style="display: none;"></div>
    <aside x-show="sidebarOpen" class="fixed inset-y-0 left-0 w-64 bg-emerald-950 text-white z-50 flex flex-col md:hidden" style="display: none;">
        <div class="p-6">
            <div class="flex items-center justify-between pb-6 mb-6 border-b border-emerald-900">
                <span class="text-xs font-bold"><?= htmlspecialchars($me['fullname'] ?? 'Pengajar') ?></span>
                <button @click="sidebarOpen = false" class="text-emerald-400 hover:text-white p-1" aria-label="Tutup menu"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <?php include 'sidebar_menu.php'; ?>
        </div>
    </aside>

    <div class="flex min-h-screen">
        <aside class="hidden md:flex w-64 bg-emerald-950 text-white flex-col shrink-0">
            <div class="p-6">
                <div class="pb-6 mb-6 border-b border-emerald-900">
                    <span class="text-xs font-bold block truncate"><?= htmlspecialchars($me['fullname'] ?? 'Pengajar') ?></span>
                    <span class="text-[10px] text-lime-400 font-semibold uppercase tracking-wider">Pengajar</span>
                </div>
                <?php include 'sidebar_menu.php'; ?>
            </div>
        </aside>

        <main class="flex-1 p-4 md:p-8 max-w-3xl mx-auto w-full">
            <div class="flex items-center gap-3 mb-6">
                <button @click="sidebarOpen = true" class="md:hidden text-emerald-900 p-2" aria-label="Buka menu"><i class="fa-solid fa-bars text-lg"></i></button>
                <h1 class="text-xl md:text-2xl font-bold text-emerald-950"><i class="fa-solid fa-envelope mr-2"></i>Email Resmi Pengajar</h1>
            </div>

            <?php if ($success): ?>
                <div class="mb-4 rounded-xl bg-emerald-100 text-emerald-800 px-4 py-3 text-sm"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="mb-4 rounded-xl bg-red-100 text-red-800 px-4 py-3 text-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!$table_ready): ?>
                <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6 text-sm text-gray-600">
                    Fitur email resmi belum siap. Silakan hubungi admin.
                </div>
            <?php elseif ($record && $status === 'active'): ?>
                <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6">
                    <p class="text-xs uppercase tracking-wider text-gray-400 font-semibold">Alamat email resmi Anda</p>
                    <p class="text-lg font-bold text-emerald-900 break-all"><?= htmlspecialchars($record['email_address']) ?></p>
                    <p class="mt-1 text-sm text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i><?= htmlspecialchars($status_label[$status]) ?></p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="<?= htmlspecialchars(TeacherEmailConfig::webmailUrl($record['provider'])) ?>" target="_blank" rel="noopener"
                           class="px-4 py-2.5 rounded-xl bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                            <i class="fa-solid fa-inbox mr-2"></i>Buka Webmail
                        </a>
                        <?php if (!empty($record['reset_requested_at'])): ?>
                            <span class="px-4 py-2.5 rounded-xl bg-amber-100 text-amber-800 text-sm font-semibold">Reset password menunggu persetujuan admin</span>
                            <form method="post" onsubmit="return confirm('Batalkan pengajuan reset password?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                <input type="hidden" name="action" value="cancel_reset_request">
                                <button class="px-4 py-2.5 rounded-xl border border-red-300 text-sm font-semibold text-red-700 hover:bg-red-50">Batalkan Pengajuan Reset</button>
                            </form>
                        <?php else: ?>
                            <form method="post" onsubmit="return confirm('Ajukan reset password email resmi?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                <input type="hidden" name="action" value="request_reset">
                                <button class="px-4 py-2.5 rounded-xl border border-gray-300 text-sm font-semibold text-gray-700 hover:bg-gray-50">Ajukan Reset Password</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <p class="mt-5 text-xs text-gray-500">Email resmi adalah aset organisasi IQRA Society dan dapat dinonaktifkan bila Anda tidak lagi aktif sebagai pengajar. Aktifkan verifikasi dua langkah pada akun email Anda.</p>
                </div>
            <?php elseif ($record && in_array($status, ['approved_waiting_password', 'provisioning_failed', 'reset_approved_waiting_password'], true)): ?>
                <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6">
                    <p class="text-sm text-gray-600">Alamat: <strong class="text-emerald-900 break-all"><?= htmlspecialchars($record['email_address']) ?></strong></p>
                    <p class="mt-1 text-sm font-semibold text-amber-700"><?= htmlspecialchars($status_label[$status]) ?></p>
                    <?php if ($status === 'provisioning_failed' && !empty($record['last_error_message'])): ?>
                        <p class="mt-2 text-sm text-red-700"><?= htmlspecialchars($record['last_error_message']) ?></p>
                    <?php endif; ?>
                    <form method="post" class="mt-5 space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="action" value="<?= $status === 'reset_approved_waiting_password' ? 'set_new_password' : 'set_password' ?>">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1" for="password">Password <?= $status === 'reset_approved_waiting_password' ? 'baru' : 'awal' ?> email</label>
                            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                                   class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600">
                            <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter, disarankan 12 karakter campuran huruf besar, huruf kecil, angka, dan simbol, berbeda dari password lama dan tanpa nama/username Anda. Password ini tidak disimpan oleh IQRA dan tidak terlihat admin; password inilah yang dipakai login webmail.</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1" for="password_confirm">Ulangi password</label>
                            <input id="password_confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password"
                                   class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        </div>
                        <button class="px-5 py-2.5 rounded-xl bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">
                            <?= $status === 'reset_approved_waiting_password' ? 'Simpan Password Baru' : 'Buat Mailbox Email' ?>
                        </button>
                    </form>
                </div>
            <?php elseif ($record && $status === 'pending'): ?>
                <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6">
                    <p class="text-sm text-gray-600">Pengajuan Anda:</p>
                    <p class="text-lg font-bold text-emerald-900 break-all"><?= htmlspecialchars($record['email_address']) ?></p>
                    <p class="mt-1 text-sm font-semibold text-amber-700"><i class="fa-solid fa-hourglass-half mr-1"></i><?= htmlspecialchars($status_label[$status]) ?></p>
                    <p class="mt-2 text-xs text-gray-500">Diajukan <?= htmlspecialchars($record['requested_at']) ?> WIB. Mailbox dibuat setelah admin menyetujui dan Anda menentukan password awal.</p>
                    <form method="post" class="mt-5" onsubmit="return confirm('Batalkan pengajuan email resmi ini?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="action" value="cancel">
                        <button class="px-4 py-2.5 rounded-xl border border-red-300 text-sm font-semibold text-red-700 hover:bg-red-50">Batalkan Pengajuan</button>
                    </form>
                </div>
            <?php elseif ($record && in_array($status, ['needs_reconciliation', 'resetting', 'suspending', 'reactivating', 'provisioning'], true)): ?>
                <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6 text-sm text-gray-600">
                    <p class="font-bold text-emerald-900 break-all"><?= htmlspecialchars($record['email_address']) ?></p>
                    <p class="mt-2 font-semibold text-amber-700"><?= htmlspecialchars($status_label[$status]) ?></p>
                    <p class="mt-2">Operasi email resmi Anda sedang diproses/diverifikasi. Jangan ulangi operasi yang sama; hubungi admin bila status ini tidak berubah.</p>
                </div>
            <?php elseif ($record && $status === 'suspended'): ?>
                <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6 text-sm text-gray-600">
                    <p class="font-bold text-emerald-900 break-all"><?= htmlspecialchars($record['email_address']) ?></p>
                    <p class="mt-2">Mailbox Anda sedang dinonaktifkan sementara. Silakan hubungi admin IQRA Society.</p>
                </div>
            <?php else: ?>
                <?php if ($record && $status === 'rejected'): ?>
                    <div class="mb-4 rounded-xl bg-red-50 border border-red-100 px-4 py-3 text-sm text-red-800">
                        Pengajuan <strong><?= htmlspecialchars($record['email_address']) ?></strong> ditolak admin.
                        <?php if (!empty($record['review_note'])): ?>Alasan: <?= htmlspecialchars($record['review_note']) ?><?php endif; ?>
                        Anda dapat mengajukan username lain.
                    </div>
                <?php endif; ?>
                <?php if (!$enabled): ?>
                    <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6 text-sm text-gray-600">
                        Pengajuan email resmi pengajar belum dibuka. Nantikan pengumuman admin.
                    </div>
                <?php elseif (($me['role'] ?? '') !== 'pengajar'): ?>
                    <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6 text-sm text-gray-600">
                        Hanya pengajar aktif yang dapat mengajukan email resmi.
                    </div>
                <?php else: ?>
                    <div class="rounded-2xl bg-white shadow-sm border border-gray-100 p-6">
                        <p class="text-sm text-gray-600">Ajukan alamat email resmi <strong>@<?= htmlspecialchars(TeacherEmailConfig::domain()) ?></strong> untuk keperluan mengajar di IQRA Society. Pengajuan diperiksa admin terlebih dahulu; mailbox dibuat setelah disetujui dan Anda menentukan password awal.</p>
                        <form method="post" class="mt-5 space-y-4">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="request">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1" for="local_part">Username email</label>
                                <div class="flex items-center gap-2">
                                    <input id="local_part" name="local_part" type="text" required maxlength="40"
                                           value="<?= htmlspecialchars($suggestion) ?>"
                                           pattern="[a-z][a-z0-9]*(\.[a-z][a-z0-9]*)*"
                                           class="flex-1 min-w-0 rounded-xl border border-gray-300 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600">
                                    <span class="text-sm text-gray-500 shrink-0">@<?= htmlspecialchars(TeacherEmailConfig::domain()) ?></span>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Gunakan nama asli, huruf kecil dan titik, mis. nama.depan.nama.belakang. Nama jabatan/divisi tidak diperbolehkan.</p>
                            </div>
                            <label class="flex items-start gap-2 text-sm text-gray-600">
                                <input type="checkbox" name="agree" value="1" required class="mt-1">
                                <span>Saya memahami email resmi adalah aset organisasi IQRA Society, dipakai untuk keperluan mengajar, dan dapat dinonaktifkan bila saya tidak lagi aktif sebagai pengajar.</span>
                            </label>
                            <button class="px-5 py-2.5 rounded-xl bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800">Ajukan Email Resmi</button>
                        </form>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
