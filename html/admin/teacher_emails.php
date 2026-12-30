<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/teacher_email/TeacherEmailService.php';

// Persetujuan email pengajar hanya super administrator (tahap pertama).
check_access(['super_administrator', 'super_admin']);

$admin_id = (int)($_SESSION['user_id'] ?? 0);
$success = '';
$error = '';

// Role dibaca ulang dari DB.
$stmt = $conn->prepare('SELECT id, fullname, role FROM users WHERE id = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();
if (!in_array($me['role'] ?? '', ['super_administrator', 'super_admin'], true)) {
    http_response_code(403);
    die('Akses ditolak.');
}

$repo = new TeacherEmailRepository($conn);
$service = new TeacherEmailService($repo);
$table_ready = $repo->tableExists();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan CSRF tidak valid.';
    } elseif (!$table_ready) {
        $error = 'Tabel teacher_email_accounts belum dibuat.';
    } else {
        $record = $repo->findById((int)($_POST['id'] ?? 0));
        if (!$record) {
            $error = 'Record tidak ditemukan.';
        } else {
            $error = match ($_POST['action'] ?? '') {
                'approve' => $service->approve($record, $admin_id),
                'reject' => $service->reject($record, $admin_id, (string)($_POST['review_note'] ?? '')),
                'approve_reset' => $service->approveReset($record, $admin_id),
                'reject_reset' => $service->rejectReset($record, $admin_id, (string)($_POST['review_note'] ?? '')),
                'reconcile' => $service->reconcile($record, $admin_id, !empty($_POST['confirm_adopt'])),
                'suspend' => $service->suspend($record, $admin_id),
                'reactivate' => $service->reactivate($record, $admin_id),
                default => 'Tindakan tidak dikenal.',
            } ?? '';
            if (!$error) {
                $success = 'Berhasil: ' . $record['email_address'];
            }
        }
    }
}

$filter = $_GET['status'] ?? '';
$valid_status = ['pending', 'approved_waiting_password', 'provisioning', 'provisioning_failed',
    'active', 'reset_approved_waiting_password', 'resetting', 'suspending', 'reactivating',
    'needs_reconciliation', 'suspended', 'rejected', 'cancelled', 'closed'];
$rows = $table_ready ? $repo->listAll(in_array($filter, $valid_status, true) ? $filter : null) : [];
$status_label = [
    'pending' => 'Menunggu persetujuan', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
    'approved_waiting_password' => 'Menunggu password pengajar', 'provisioning' => 'Sedang dibuat',
    'active' => 'Aktif', 'provisioning_failed' => 'Gagal provisioning',
    'reset_approved_waiting_password' => 'Reset menunggu password baru',
    'resetting' => 'Reset sedang diproses', 'suspending' => 'Suspend sedang diproses',
    'reactivating' => 'Pengaktifan sedang diproses',
    'needs_reconciliation' => 'Perlu rekonsiliasi',
    'suspended' => 'Suspended', 'closed' => 'Ditutup',
];
$status_badge = [
    'pending' => 'bg-amber-100 text-amber-800', 'active' => 'bg-emerald-100 text-emerald-800',
    'provisioning_failed' => 'bg-red-100 text-red-800', 'rejected' => 'bg-red-100 text-red-800',
    'needs_reconciliation' => 'bg-red-200 text-red-900',
    'suspended' => 'bg-gray-200 text-gray-700',
];
$csrf = generate_csrf_token();
$pending_notifications = $repo->countPending();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Email Pengajar - Admin IQRA Society</title>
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
                <span class="text-xs font-bold"><?= htmlspecialchars($me['fullname'] ?? 'Admin') ?></span>
                <button @click="sidebarOpen = false" class="text-emerald-400 hover:text-white p-1" aria-label="Tutup menu"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <?php include 'menu.php'; ?>
        </div>
    </aside>

    <div class="flex min-h-screen">
        <aside class="hidden md:flex w-64 bg-emerald-950 text-white flex-col shrink-0">
            <div class="p-6">
                <div class="pb-6 mb-6 border-b border-emerald-900">
                    <span class="text-xs font-bold block truncate"><?= htmlspecialchars($me['fullname'] ?? 'Admin') ?></span>
                    <span class="text-[10px] text-lime-400 font-semibold uppercase tracking-wider">Super Administrator</span>
                </div>
                <?php include 'menu.php'; ?>
            </div>
        </aside>

        <main class="flex-1 p-4 md:p-8 w-full min-w-0">
            <div class="flex items-center gap-3 mb-2">
                <button @click="sidebarOpen = true" class="md:hidden text-emerald-900 p-2" aria-label="Buka menu"><i class="fa-solid fa-bars text-lg"></i></button>
                <h1 class="text-xl md:text-2xl font-bold text-emerald-950"><i class="fa-solid fa-envelope mr-2"></i>Email Pengajar</h1>
            </div>
            <p class="text-sm text-gray-500 mb-6">
                Fitur: <strong><?= TeacherEmailConfig::enabled() ? 'AKTIF' : 'NONAKTIF (pengajuan baru ditutup)' ?></strong> ·
                Provider: <strong><?= htmlspecialchars(TeacherEmailConfig::providerName()) ?></strong> ·
                Domain: <strong><?= htmlspecialchars(TeacherEmailConfig::domain()) ?></strong>
            </p>

            <?php if ($success): ?>
                <div class="mb-4 rounded-xl bg-emerald-100 text-emerald-800 px-4 py-3 text-sm"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="mb-4 rounded-xl bg-red-100 text-red-800 px-4 py-3 text-sm"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!$table_ready): ?>
                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-6 text-sm text-amber-900">
                    Tabel <code>teacher_email_accounts</code> belum ada. Jalankan migration
                    <code>migrations/2026_12_30_teacher_email_accounts.sql</code> terlebih dahulu.
                </div>
            <?php else: ?>
                <form method="get" class="mb-4 flex flex-wrap items-center gap-2">
                    <label for="status" class="text-sm font-semibold text-gray-700">Filter status</label>
                    <select id="status" name="status" onchange="this.form.submit()" class="rounded-xl border border-gray-300 px-3 py-2 text-sm bg-white">
                        <option value="">Semua</option>
                        <?php foreach ($valid_status as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= $filter === $s ? 'selected' : '' ?>><?= htmlspecialchars($status_label[$s]) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="text-sm text-gray-500"><?= count($rows) ?> record</span>
                </form>

                <div class="rounded-2xl bg-white shadow-sm border border-gray-100 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wider text-gray-400 border-b border-gray-100">
                                <th class="px-4 py-3">Pengajar</th>
                                <th class="px-4 py-3">Email diajukan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Diajukan</th>
                                <th class="px-4 py-3">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!$rows): ?>
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">Belum ada pengajuan.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($rows as $r): ?>
                            <tr class="border-b border-gray-50 align-top">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($r['fullname'] ?? '-') ?></div>
                                    <div class="text-xs text-gray-500">@<?= htmlspecialchars($r['username'] ?? '-') ?> · <?= htmlspecialchars($r['login_email'] ?? '-') ?></div>
                                    <div class="text-xs <?= ($r['user_role'] ?? '') === 'pengajar' ? 'text-emerald-700' : 'text-red-700 font-semibold' ?>">
                                        Role saat ini: <?= htmlspecialchars($r['user_role'] ?? '-') ?>
                                        <?php if (($r['user_role'] ?? '') !== 'pengajar' && in_array($r['status'], ['active', 'suspended'], true)): ?>
                                            — perlu ditinjau (bukan pengajar lagi)
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-emerald-900 break-all"><?= htmlspecialchars($r['email_address']) ?></div>
                                    <div class="text-xs text-gray-500">Provider: <?= htmlspecialchars($r['provider']) ?></div>
                                    <?php if (!empty($r['last_error_message'])): ?>
                                        <div class="text-xs text-red-700 mt-1"><?= htmlspecialchars($r['last_error_code'] ?? '') ?>: <?= htmlspecialchars($r['last_error_message']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['review_note'])): ?>
                                        <div class="text-xs text-gray-500 mt-1">Catatan: <?= htmlspecialchars($r['review_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold <?= $status_badge[$r['status']] ?? 'bg-blue-100 text-blue-800' ?>">
                                        <?= htmlspecialchars($status_label[$r['status']] ?? $r['status']) ?>
                                    </span>
                                    <?php if ($r['status'] === 'active' && !empty($r['reset_requested_at'])): ?>
                                        <div class="text-xs text-amber-700 font-semibold mt-1">Reset password diajukan pengajar (<?= htmlspecialchars($r['reset_requested_at']) ?>)</div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['operation_id'])): ?>
                                        <div class="text-xs text-gray-500 mt-1 break-all">Operasi <?= htmlspecialchars($r['operation_type'] ?? '-') ?>/<?= htmlspecialchars($r['operation_status'] ?? '-') ?> · <?= htmlspecialchars($r['operation_id']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-gray-500 whitespace-nowrap"><?= htmlspecialchars($r['requested_at']) ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                    <?php if ($r['status'] === 'pending'): ?>
                                        <form method="post" onsubmit="return confirm('Setujui pengajuan <?= htmlspecialchars($r['email_address'], ENT_QUOTES) ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <button name="action" value="approve" class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800">Setujui</button>
                                        </form>
                                        <form method="post" class="flex gap-1" onsubmit="return confirm('Tolak pengajuan ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <input type="text" name="review_note" placeholder="Alasan penolakan" maxlength="500"
                                                   class="rounded-lg border border-gray-300 px-2 py-1.5 text-xs w-36">
                                            <button name="action" value="reject" class="px-3 py-1.5 rounded-lg border border-red-300 text-red-700 text-xs font-semibold hover:bg-red-50">Tolak</button>
                                        </form>
                                    <?php elseif ($r['status'] === 'needs_reconciliation' || in_array($r['status'], ['provisioning', 'resetting', 'suspending', 'reactivating'], true)): ?>
                                        <form method="post" class="flex flex-col gap-1" onsubmit="return confirm('Rekonsiliasi <?= htmlspecialchars($r['email_address'], ENT_QUOTES) ?>? Sistem memeriksa provider dan memfinalisasi lokal tanpa membuat mailbox kedua.');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <label class="flex items-start gap-1 text-xs text-gray-600">
                                                <input type="checkbox" name="confirm_adopt" value="1" class="mt-0.5">
                                                <span>Saya sudah verifikasi manual mailbox provider ini milik pengajar tersebut (khusus konflik already_exists)</span>
                                            </label>
                                            <button name="action" value="reconcile" class="px-3 py-1.5 rounded-lg bg-red-700 text-white text-xs font-semibold hover:bg-red-800">Rekonsiliasi</button>
                                        </form>
                                    <?php elseif ($r['status'] === 'active'): ?>
                                        <?php if (!empty($r['reset_requested_at'])): ?>
                                            <form method="post" onsubmit="return confirm('Setujui reset password <?= htmlspecialchars($r['email_address'], ENT_QUOTES) ?>? Pastikan identitas pengajar.');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                <button name="action" value="approve_reset" class="px-3 py-1.5 rounded-lg bg-blue-700 text-white text-xs font-semibold hover:bg-blue-800">Setujui Reset</button>
                                            </form>
                                            <form method="post" onsubmit="return confirm('Tolak pengajuan reset ini?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                <button name="action" value="reject_reset" class="px-3 py-1.5 rounded-lg border border-red-300 text-red-700 text-xs font-semibold hover:bg-red-50">Tolak Reset</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" onsubmit="return confirm('Suspend mailbox <?= htmlspecialchars($r['email_address'], ENT_QUOTES) ?>? Pengajar tidak dapat login sampai diaktifkan lagi.');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <button name="action" value="suspend" class="px-3 py-1.5 rounded-lg border border-gray-300 text-gray-700 text-xs font-semibold hover:bg-gray-50">Suspend</button>
                                        </form>
                                    <?php elseif ($r['status'] === 'suspended'): ?>
                                        <form method="post" onsubmit="return confirm('Aktifkan kembali mailbox <?= htmlspecialchars($r['email_address'], ENT_QUOTES) ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <button name="action" value="reactivate" class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800">Aktifkan Lagi</button>
                                        </form>
                                    <?php elseif (in_array($r['status'], ['approved_waiting_password', 'provisioning_failed'], true)): ?>
                                        <form method="post" class="flex gap-1" onsubmit="return confirm('Batalkan pengajuan ini secara permanen?');">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                            <input type="text" name="review_note" placeholder="Alasan" maxlength="500"
                                                   class="rounded-lg border border-gray-300 px-2 py-1.5 text-xs w-28">
                                            <button name="action" value="reject" class="px-3 py-1.5 rounded-lg border border-red-300 text-red-700 text-xs font-semibold hover:bg-red-50">Batalkan</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">—</span>
                                    <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
