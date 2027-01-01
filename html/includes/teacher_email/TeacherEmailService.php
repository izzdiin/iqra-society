<?php
require_once __DIR__ . '/UsernamePolicy.php';
require_once __DIR__ . '/ProviderInterface.php';
require_once __DIR__ . '/ProviderFactory.php';
require_once __DIR__ . '/TeacherEmailRepository.php';

/**
 * Aturan bisnis email resmi pengajar: pengajar mengajukan, admin
 * (super_administrator) menyetujui, pengajar menentukan password awal,
 * backend membuat mailbox lewat provider. Password tidak pernah disimpan.
 *
 * Konsistensi provider-database:
 * - Setiap operasi provider (create/reset/suspend/reactivate) diklaim
 *   atomik dengan operation_id UUID + status perantara SEBELUM API
 *   dipanggil; operasi kedua ditolak selama klaim berjalan.
 * - Hasil API sukses dicatat (operation_status=api_succeeded) sebelum
 *   finalisasi lokal; finalisasi hanya oleh operation_id yang sama.
 * - Bila API sukses tetapi simpan lokal gagal, record masuk
 *   needs_reconciliation dan admin merekonsiliasi lewat
 *   findMailboxByEmail tanpa membuat mailbox kedua.
 * - Klaim kedaluwarsa hanya diambil alih lewat rekonsiliasi admin.
 * - Timeout/koneksi putus sesudah request mutasi terkirim = hasil tidak
 *   pasti (outcome_unknown): masuk needs_reconciliation, tidak difinalisasi
 *   gagal dan tidak diulang sebelum rekonsiliasi.
 * - Hasil markApiSucceeded() wajib diperiksa: bila pencatatan hasil API
 *   gagal, finalisasi tidak dilanjutkan.
 * - Kegagalan pencatatan/finalisasi berbentuk mysqli_sql_exception
 *   (mysqli STRICT) diperlakukan sama seperti hasil false: ditangkap di
 *   recordApiSuccess()/finalize()/unknownOutcome(), record dimasukkan
 *   needs_reconciliation sebisa mungkin beserta bukti API sukses, dan
 *   bila DB benar-benar tidak bisa ditulis dikembalikan error aman
 *   (hasil provider mungkin sukses, jangan ulangi, operation_id disebut)
 *   alih-alih exception bocor dan status tertinggal operasi berjalan
 *   tanpa penjelasan.
 * - Rekonsiliasi diklaim atomik satu admin (lease operation_id baru,
 *   operation_status=reconciling); admin kedua ditolak.
 * - Reset hanya dapat disetujui admin bila pengajar benar-benar meminta
 *   (reset_requested_at/by terisi oleh pemilik mailbox).
 */
final class TeacherEmailService
{
    /** Transisi status yang diizinkan. */
    public const TRANSITIONS = [
        'pending' => ['rejected', 'cancelled', 'approved_waiting_password'],
        'approved_waiting_password' => ['provisioning', 'pending', 'rejected'],
        'provisioning' => ['active', 'provisioning_failed', 'approved_waiting_password', 'needs_reconciliation'],
        'provisioning_failed' => ['provisioning', 'approved_waiting_password', 'rejected'],
        'active' => ['reset_approved_waiting_password', 'resetting', 'suspending', 'suspended', 'closed'],
        'reset_approved_waiting_password' => ['resetting', 'active'],
        'resetting' => ['active', 'reset_approved_waiting_password', 'needs_reconciliation'],
        'suspending' => ['suspended', 'active', 'needs_reconciliation'],
        'reactivating' => ['active', 'suspended', 'needs_reconciliation'],
        'needs_reconciliation' => ['active', 'suspended', 'provisioning_failed',
            'reset_approved_waiting_password', 'approved_waiting_password'],
        'suspended' => ['reactivating', 'active', 'closed'],
        'rejected' => ['pending'],
        'cancelled' => ['pending'],
        'closed' => [],
    ];

    public function __construct(
        private TeacherEmailRepository $repo,
        private ?MailProviderInterface $provider = null
    ) {}

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    private function provider(): MailProviderInterface
    {
        return $this->provider ??= ProviderFactory::create();
    }

    private function audit(string $action, string $desc, ?int $targetId): void
    {
        if (!function_exists('log_activity')) {
            return;
        }
        try {
            log_activity($action, 'teacher_email', $desc, $targetId);
        } catch (mysqli_sql_exception $e) {
            // Audit gagal (mis. DB bermasalah sesudah API sukses) tidak boleh
            // menggagalkan jalur pemulihan operasi provider.
        }
    }

    public static function newOperationId(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }

    /** Pemilik record masih pengajar aktif saat ini (dibaca ulang dari DB)? */
    private function ownerIsTeacher(array $record): bool
    {
        return $this->repo->userRole((int)$record['user_id']) === 'pengajar';
    }

    /**
     * Pengajar mengajukan username. Mengembalikan [record|null, error|null].
     * $user: baris users (id, fullname, role) yang dibaca ulang dari DB.
     */
    public function request(array $user, string $localPart): array
    {
        if (!TeacherEmailConfig::enabled()) {
            return [null, 'Fitur email resmi pengajar belum dibuka.'];
        }
        if ($err = TeacherEmailConfig::configurationError()) {
            return [null, $err];
        }
        if (($user['role'] ?? '') !== 'pengajar'
            || $this->repo->userRole((int)$user['id']) !== 'pengajar') {
            return [null, 'Hanya pengajar aktif yang dapat mengajukan email resmi.'];
        }
        $localPart = UsernamePolicy::normalize($localPart);
        if ($err = UsernamePolicy::validate($localPart)) {
            return [null, $err];
        }
        $userId = (int)$user['id'];
        if ($this->repo->findNonFinalForUser($userId)) {
            return [null, 'Anda sudah mempunyai pengajuan atau mailbox email resmi yang berjalan.'];
        }
        $email = $localPart . '@' . TeacherEmailConfig::domain();
        $existing = $this->repo->findByEmail($email);
        if ($existing) {
            if ((int)$existing['user_id'] === $userId
                && in_array($existing['status'], ['rejected', 'cancelled'], true)) {
                try {
                    $ok = $this->repo->transition((int)$existing['id'], ['rejected', 'cancelled'], 'pending', [
                        'provider' => TeacherEmailConfig::providerName(),
                        'requested_at' => 'NOW()',
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                        'review_note' => null,
                        'reset_requested_at' => null,
                        'reset_requested_by' => null,
                        'last_operation' => 'request',
                        'last_error_code' => null,
                        'last_error_message' => null,
                    ]);
                } catch (mysqli_sql_exception $e) {
                    $ok = false;
                }
                if (!$ok) {
                    return [null, 'Anda sudah mempunyai pengajuan atau mailbox email resmi yang berjalan.'];
                }
                $this->audit('CREATE', "Pengajuan ulang email resmi $email", (int)$existing['id']);
                return [$this->repo->findById((int)$existing['id']), null];
            }
            return [null, 'Username tersebut sudah dipakai atau dipesan. Pilih username lain.'];
        }
        try {
            $id = $this->repo->insert($userId, $localPart, $email, TeacherEmailConfig::providerName());
        } catch (mysqli_sql_exception $e) {
            // Unique email_address ATAU unique active_slot yang menang balapan.
            return [null, 'Username sudah dipakai/dipesan atau Anda sudah mempunyai pengajuan yang berjalan.'];
        }
        $this->audit('CREATE', "Pengajuan email resmi $email", $id);
        return [$this->repo->findById($id), null];
    }

    public function cancel(array $record, int $userId): ?string
    {
        if ((int)$record['user_id'] !== $userId) {
            return 'Pengajuan tidak ditemukan.';
        }
        if (!$this->repo->transition((int)$record['id'], ['pending'], 'cancelled', ['last_operation' => 'cancel'])) {
            return 'Pengajuan tidak lagi dapat dibatalkan.';
        }
        $this->audit('UPDATE', 'Pengajuan email resmi dibatalkan pengajar: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    public function approve(array $record, int $adminId): ?string
    {
        if (!$this->ownerIsTeacher($record)) {
            return 'Pemilik pengajuan bukan pengajar aktif lagi; persetujuan ditolak. Tolak atau tinjau pengajuan ini.';
        }
        if (!$this->repo->transition((int)$record['id'], ['pending'], 'approved_waiting_password', [
            'reviewed_by' => $adminId,
            'reviewed_at' => 'NOW()',
            'review_note' => null,
            'last_operation' => 'approve',
        ])) {
            return 'Pengajuan tidak lagi menunggu persetujuan.';
        }
        $this->audit('APPROVE', 'Pengajuan email resmi disetujui: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    public function reject(array $record, int $adminId, string $note): ?string
    {
        $note = trim($note);
        if (!$this->repo->transition(
            (int)$record['id'],
            ['pending', 'approved_waiting_password', 'provisioning_failed'],
            'rejected',
            [
                'reviewed_by' => $adminId,
                'reviewed_at' => 'NOW()',
                'review_note' => $note !== '' ? substr($note, 0, 500) : null,
                'reset_requested_at' => null,
                'reset_requested_by' => null,
                'last_operation' => 'reject',
            ],
            'operation_id IS NULL'
        )) {
            return 'Pengajuan tidak dapat ditolak pada status saat ini.';
        }
        $this->audit('REJECT', 'Pengajuan email resmi ditolak: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    /**
     * Masukkan record ke needs_reconciliation sebisa mungkin.
     * Kegagalan berbentuk false MAUPUN mysqli_sql_exception sama-sama
     * ditangkap; false = DB benar-benar tidak bisa ditulis saat ini.
     */
    private function tryMarkNeedsReconciliation(
        array $record,
        array $from,
        string $operationId,
        string $errorCode,
        string $errorMessage,
        array $fields = []
    ): bool {
        try {
            return $this->repo->markNeedsReconciliation(
                (int)$record['id'], $from, $operationId, $errorCode, $errorMessage, $fields
            );
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /** completeOperation yang aman dari mysqli_sql_exception. */
    private function tryCompleteOperation(
        array $record,
        array $from,
        string $toStatus,
        string $operationId,
        array $fields = []
    ): bool {
        try {
            return $this->repo->completeOperation(
                (int)$record['id'], $from, $toStatus, $operationId, $fields
            );
        } catch (mysqli_sql_exception $e) {
            return false;
        }
    }

    /**
     * Pesan aman bila bahkan pencatatan needs_reconciliation gagal:
     * hasil provider mungkin/sudah sukses, status lokal bisa tertinggal
     * operasi berjalan, dan operasi TIDAK boleh diulang. operation_id
     * disebut agar admin dapat merekonsiliasi (sesudah klaim kedaluwarsa
     * atau pemeriksaan manual) tanpa menebak.
     */
    private function unrecordedOutcomeMessage(string $operationId): string
    {
        return 'Operasi di provider mungkin sudah berhasil, tetapi pencatatan lokal '
            . 'dan penandaan rekonsiliasi gagal (database bermasalah). Status lokal '
            . 'mungkin masih menunjukkan operasi berjalan. Jangan ulangi operasi ini; '
            . 'admin akan merekonsiliasi dengan operation_id ' . $operationId . '.';
    }

    /**
     * Finalisasi sesudah API sukses. Bila simpan lokal gagal (false atau
     * mysqli_sql_exception), record masuk needs_reconciliation
     * (operation_id dipertahankan) dan pesan error dikembalikan; mailbox
     * provider TIDAK dibuat ulang.
     */
    private function finalize(
        array $record,
        array $from,
        string $toStatus,
        string $operationId,
        array $fields,
        string $successAudit
    ): ?string {
        $id = (int)$record['id'];
        if ($this->tryCompleteOperation($record, $from, $toStatus, $operationId, $fields)) {
            $this->audit('UPDATE', $successAudit . ' [op ' . $operationId . ']', $id);
            return null;
        }
        $recovered = $this->tryMarkNeedsReconciliation(
            $record,
            $from,
            $operationId,
            'local_save_failed',
            'API provider berhasil tetapi penyimpanan lokal gagal; perlu rekonsiliasi admin.'
        );
        $this->audit('UPDATE', 'Operasi provider berhasil tetapi simpan lokal gagal, perlu rekonsiliasi: '
            . $record['email_address'] . ' [op ' . $operationId . ']', $id);
        if (!$recovered) {
            return $this->unrecordedOutcomeMessage($operationId);
        }
        return 'Operasi di provider berhasil tetapi pencatatan lokal gagal. Admin akan merekonsiliasi; jangan ulangi operasi ini.';
    }

    /**
     * Kegagalan API yang pasti: lepas klaim ke status pemulihan, hanya
     * oleh operation_id sendiri. Bila pelepasan gagal/melempar exception,
     * record dimasukkan needs_reconciliation sebisa mungkin agar tidak
     * tertinggal operasi berjalan tanpa jalur pemulihan.
     * Mengembalikan true bila klaim benar-benar terlepas ke $toStatus.
     */
    private function failOperation(
        array $record,
        array $from,
        string $toStatus,
        string $operationId,
        ProviderException $e,
        array $fields = []
    ): bool {
        if ($this->tryCompleteOperation($record, $from, $toStatus, $operationId, array_merge($fields, [
            'last_error_code' => $e->errorCode,
            'last_error_message' => substr($e->getMessage(), 0, 500),
        ]))) {
            return true;
        }
        $this->tryMarkNeedsReconciliation(
            $record, $from, $operationId, 'local_save_failed',
            'Operasi provider gagal (' . $e->errorCode . ') tetapi pelepasan klaim lokal gagal; '
            . 'perlu rekonsiliasi admin.'
        );
        $this->audit('UPDATE', 'Pelepasan klaim operasi gagal, perlu rekonsiliasi: '
            . $record['email_address'] . ' [op ' . $operationId . ']', (int)$record['id']);
        return false;
    }

    /**
     * Hasil operasi tidak pasti (timeout sesudah request terkirim):
     * record masuk needs_reconciliation dengan operation_id dipertahankan.
     * TIDAK difinalisasi ke status pemulihan, agar tidak ada retry yang
     * berpotensi menggandakan operasi yang mungkin sudah berhasil.
     * mysqli_sql_exception pada penandaan itu sendiri juga ditangkap.
     */
    private function unknownOutcome(
        array $record,
        array $from,
        string $operationId,
        ProviderException $e
    ): string {
        $id = (int)$record['id'];
        $recovered = $this->tryMarkNeedsReconciliation(
            $record, $from, $operationId, 'outcome_unknown',
            substr($e->getMessage(), 0, 500)
        );
        $this->audit('UPDATE', 'Hasil operasi provider tidak diketahui, perlu rekonsiliasi: '
            . $record['email_address'] . ' [op ' . $operationId . ']', $id);
        if (!$recovered) {
            return $this->unrecordedOutcomeMessage($operationId);
        }
        return 'Hasil operasi di provider tidak diketahui (timeout/koneksi terputus). '
            . 'Jangan ulangi operasi ini; admin akan merekonsiliasi status sebenarnya.';
    }

    /**
     * Catat hasil API sukses dan PERIKSA hasilnya, termasuk kegagalan
     * berbentuk mysqli_sql_exception. Bila pencatatan gagal, finalisasi
     * lokal tidak dilanjutkan seolah tercatat: record masuk
     * needs_reconciliation beserta bukti API sukses dari respons provider
     * (operation_api_succeeded + result id/status) dan pesan error
     * dikembalikan (null = tercatat).
     */
    private function recordApiSuccess(
        array $record,
        array $from,
        string $operationId,
        ?string $providerUserId,
        ?string $resultStatus
    ): ?string {
        $id = (int)$record['id'];
        try {
            $recorded = $this->repo->markApiSucceeded($id, $operationId, $providerUserId, $resultStatus);
        } catch (mysqli_sql_exception $e) {
            $recorded = false;
        }
        if ($recorded) {
            return null;
        }
        $recovered = $this->tryMarkNeedsReconciliation(
            $record, $from, $operationId, 'api_result_record_failed',
            'API provider berhasil tetapi hasil operasi gagal dicatat; perlu rekonsiliasi admin.',
            [
                'operation_api_succeeded' => 1,
                'operation_result_provider_user_id' => $providerUserId,
                'operation_result_status' => $resultStatus,
            ]
        );
        $this->audit('UPDATE', 'Hasil API sukses gagal dicatat, perlu rekonsiliasi: '
            . $record['email_address'] . ' [op ' . $operationId . ']', $id);
        if (!$recovered) {
            return $this->unrecordedOutcomeMessage($operationId);
        }
        return 'Operasi di provider berhasil tetapi pencatatan hasilnya gagal. '
            . 'Admin akan merekonsiliasi; jangan ulangi operasi ini.';
    }

    /**
     * Pengajar menentukan password awal -> buat mailbox di provider.
     * Password hanya hidup di request ini.
     */
    public function provision(array $record, array $user, string $password): ?string
    {
        if ((int)$record['user_id'] !== (int)$user['id']) {
            return 'Pengajuan tidak ditemukan.';
        }
        if ($err = TeacherEmailConfig::configurationError()) {
            return $err;
        }
        if (!$this->ownerIsTeacher($record)) {
            return 'Role pengajar Anda tidak aktif lagi; mailbox tidak dibuat. Hubungi admin.';
        }
        if (strlen($password) < 8) {
            return 'Password minimal 8 karakter.';
        }
        $id = (int)$record['id'];
        $operationId = self::newOperationId();
        if (!$this->repo->claimOperation(
            $id,
            ['approved_waiting_password', 'provisioning_failed'],
            'provisioning',
            $operationId,
            'create',
            (int)$user['id']
        )) {
            return 'Mailbox sedang diproses atau pengajuan belum disetujui.';
        }
        [$given, $family] = self::splitName((string)($user['fullname'] ?? ''));
        try {
            $mailbox = $this->provider()->createMailbox($record['email_address'], $given, $family, $password);
        } catch (ProviderException $e) {
            return $this->handleProvisionFailure($record, $operationId, $e);
        }
        if ($err = $this->recordApiSuccess($record, ['provisioning'], $operationId, $mailbox->providerUserId, $mailbox->status)) {
            return $err;
        }
        return $this->finalize($record, ['provisioning'], 'active', $operationId, [
            'provider_user_id' => $mailbox->providerUserId,
            'provisioned_at' => 'NOW()',
            'last_operation' => 'create',
        ], 'Mailbox email resmi aktif: ' . $record['email_address']);
    }

    private function handleProvisionFailure(array $record, string $operationId, ProviderException $e): string
    {
        $id = (int)$record['id'];
        if ($e->outcomeUnknown) {
            return $this->unknownOutcome($record, ['provisioning'], $operationId, $e);
        }
        if ($e->errorCode === 'password_policy') {
            if (!$this->failOperation($record, ['provisioning'], 'approved_waiting_password', $operationId, $e)) {
                return $this->unrecordedOutcomeMessage($operationId);
            }
            return $e->getMessage();
        }
        if ($e->errorCode === 'already_exists') {
            // Mailbox mungkin sudah terbuat (respons hilang) atau milik pihak
            // lain. Jangan adopsi otomatis: rekonsiliasi admin yang memutuskan.
            $recovered = $this->tryMarkNeedsReconciliation(
                $record,
                ['provisioning'],
                $operationId,
                'provider_account_conflict',
                'Alamat sudah ada di provider; admin wajib memverifikasi kepemilikan sebelum menghubungkan.'
            );
            $this->audit('UPDATE', 'Konflik akun provider email resmi: ' . $record['email_address']
                . ' [op ' . $operationId . ']', $id);
            if (!$recovered) {
                return $this->unrecordedOutcomeMessage($operationId);
            }
            return 'Alamat ini sudah terdaftar di provider. Admin akan memeriksa dan menghubungkannya.';
        }
        $released = $this->failOperation($record, ['provisioning'], 'provisioning_failed', $operationId, $e);
        $this->audit('UPDATE', 'Provisioning email resmi gagal (' . $e->errorCode . '): '
            . $record['email_address'] . ' [op ' . $operationId . ']', $id);
        if (!$released) {
            return $this->unrecordedOutcomeMessage($operationId);
        }
        return 'Pembuatan mailbox gagal: ' . $e->getMessage() . ' Silakan coba lagi.';
    }

    /** Pengajar mengajukan reset: flag eksplisit, hanya pemilik, sekali saja. */
    public function requestReset(array $record, int $userId): ?string
    {
        if ((int)$record['user_id'] !== $userId) {
            return 'Mailbox tidak ditemukan.';
        }
        if (!$this->ownerIsTeacher($record)) {
            return 'Role pengajar Anda tidak aktif lagi; reset tidak dapat diajukan. Hubungi admin.';
        }
        if (!$this->repo->updateWhere((int)$record['id'], [
            'reset_requested_at' => 'NOW()',
            'reset_requested_by' => $userId,
            'last_operation' => 'reset_requested',
        ], "status = 'active' AND reset_requested_at IS NULL AND operation_id IS NULL")) {
            return 'Reset hanya dapat diajukan sekali untuk mailbox aktif yang tidak sedang diproses.';
        }
        $this->audit('UPDATE', 'Pengajuan reset password email resmi oleh pengajar: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    /** Pengajar membatalkan permintaan resetnya sendiri. */
    public function cancelResetRequest(array $record, int $userId): ?string
    {
        if ((int)$record['user_id'] !== $userId) {
            return 'Mailbox tidak ditemukan.';
        }
        if (!$this->repo->updateWhere((int)$record['id'], [
            'reset_requested_at' => null,
            'reset_requested_by' => null,
            'last_operation' => 'reset_request_cancelled',
        ], "status = 'active' AND reset_requested_by = ?", 'i', [$userId])) {
            return 'Tidak ada pengajuan reset yang dapat dibatalkan.';
        }
        $this->audit('UPDATE', 'Pengajuan reset email resmi dibatalkan pengajar: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    /**
     * Admin menyetujui reset HANYA bila pengajar benar-benar meminta.
     * Predikat atomik di UPDATE: status active + reset_requested_by = pemilik.
     * POST palsu tanpa permintaan pengajar selalu kalah di sini.
     */
    public function approveReset(array $record, int $adminId): ?string
    {
        if (!$this->ownerIsTeacher($record)) {
            return 'Pemilik mailbox bukan pengajar aktif lagi; reset tidak disetujui.';
        }
        if (!$this->repo->transition((int)$record['id'], ['active'], 'reset_approved_waiting_password', [
            'reviewed_by' => $adminId,
            'reviewed_at' => 'NOW()',
            'reset_requested_at' => null,
            'reset_requested_by' => null,
            'last_operation' => 'reset_approved',
        ], 'reset_requested_at IS NOT NULL AND reset_requested_by = user_id AND operation_id IS NULL')) {
            return 'Tidak ada pengajuan reset dari pengajar untuk mailbox ini; persetujuan ditolak.';
        }
        $this->audit('APPROVE', 'Reset password email resmi disetujui (atas permintaan pengajar): '
            . $record['email_address'], (int)$record['id']);
        return null;
    }

    /** Admin menolak permintaan reset pengajar; flag dibersihkan. */
    public function rejectReset(array $record, int $adminId, string $note = ''): ?string
    {
        if (!$this->repo->updateWhere((int)$record['id'], [
            'reset_requested_at' => null,
            'reset_requested_by' => null,
            'reviewed_by' => $adminId,
            'reviewed_at' => 'NOW()',
            'review_note' => trim($note) !== '' ? substr(trim($note), 0, 500) : null,
            'last_operation' => 'reset_rejected',
        ], "status = 'active' AND reset_requested_at IS NOT NULL AND reset_requested_by = user_id")) {
            return 'Tidak ada pengajuan reset dari pengajar untuk ditolak.';
        }
        $this->audit('REJECT', 'Pengajuan reset email resmi ditolak admin: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    public function resetPassword(array $record, int $userId, string $newPassword): ?string
    {
        if ((int)$record['user_id'] !== $userId) {
            return 'Mailbox tidak ditemukan.';
        }
        if (!$this->ownerIsTeacher($record)) {
            return 'Role pengajar Anda tidak aktif lagi; reset tidak dijalankan. Hubungi admin.';
        }
        if (strlen($newPassword) < 8) {
            return 'Password minimal 8 karakter.';
        }
        $id = (int)$record['id'];
        $operationId = self::newOperationId();
        if (!$this->repo->claimOperation(
            $id,
            ['reset_approved_waiting_password'],
            'resetting',
            $operationId,
            'reset',
            $userId
        )) {
            return 'Reset password belum disetujui admin atau sedang diproses.';
        }
        try {
            $this->provider()->resetPassword(
                (string)($record['provider_user_id'] ?? ''),
                $record['email_address'],
                $newPassword
            );
        } catch (ProviderException $e) {
            if ($e->outcomeUnknown) {
                // Password mungkin sudah berubah: jangan langsung kembali
                // menunggu password baru; rekonsiliasi admin yang membuka
                // kembali jalur reset dengan aman.
                return $this->unknownOutcome($record, ['resetting'], $operationId, $e);
            }
            // Kegagalan pasti: mailbox lama tetap ada, kembali menunggu.
            if (!$this->failOperation($record, ['resetting'], 'reset_approved_waiting_password', $operationId, $e)) {
                return $this->unrecordedOutcomeMessage($operationId);
            }
            return 'Reset password gagal: ' . $e->getMessage();
        }
        if ($err = $this->recordApiSuccess($record, ['resetting'], $operationId, (string)($record['provider_user_id'] ?? ''), 'active')) {
            return $err;
        }
        return $this->finalize($record, ['resetting'], 'active', $operationId, [
            'last_operation' => 'reset',
            'last_error_code' => null,
            'last_error_message' => null,
        ], 'Password email resmi direset pengajar: ' . $record['email_address']);
    }

    public function suspend(array $record, int $adminId): ?string
    {
        $id = (int)$record['id'];
        $operationId = self::newOperationId();
        if (!$this->repo->claimOperation($id, ['active'], 'suspending', $operationId, 'suspend', $adminId)) {
            return 'Hanya mailbox aktif yang tidak sedang diproses yang dapat disuspend.';
        }
        try {
            $this->provider()->suspendMailbox((string)($record['provider_user_id'] ?? ''), $record['email_address']);
        } catch (ProviderException $e) {
            if ($e->outcomeUnknown) {
                return $this->unknownOutcome($record, ['suspending'], $operationId, $e);
            }
            if (!$this->failOperation($record, ['suspending'], 'active', $operationId, $e)) {
                return $this->unrecordedOutcomeMessage($operationId);
            }
            return 'Suspend gagal: ' . $e->getMessage();
        }
        if ($err = $this->recordApiSuccess($record, ['suspending'], $operationId, (string)($record['provider_user_id'] ?? ''), 'suspended')) {
            return $err;
        }
        return $this->finalize($record, ['suspending'], 'suspended', $operationId, [
            'suspended_at' => 'NOW()',
            'last_operation' => 'suspend',
            'reviewed_by' => $adminId,
        ], 'Mailbox email resmi disuspend: ' . $record['email_address']);
    }

    public function reactivate(array $record, int $adminId): ?string
    {
        if (!$this->ownerIsTeacher($record)) {
            return 'Pemilik mailbox bukan pengajar aktif lagi; pengaktifan kembali ditolak.';
        }
        $id = (int)$record['id'];
        $operationId = self::newOperationId();
        if (!$this->repo->claimOperation($id, ['suspended'], 'reactivating', $operationId, 'reactivate', $adminId)) {
            return 'Mailbox tidak dalam keadaan suspended atau sedang diproses.';
        }
        try {
            $this->provider()->reactivateMailbox((string)($record['provider_user_id'] ?? ''), $record['email_address']);
        } catch (ProviderException $e) {
            if ($e->outcomeUnknown) {
                return $this->unknownOutcome($record, ['reactivating'], $operationId, $e);
            }
            if (!$this->failOperation($record, ['reactivating'], 'suspended', $operationId, $e)) {
                return $this->unrecordedOutcomeMessage($operationId);
            }
            return 'Pengaktifan kembali gagal: ' . $e->getMessage();
        }
        if ($err = $this->recordApiSuccess($record, ['reactivating'], $operationId, (string)($record['provider_user_id'] ?? ''), 'active')) {
            return $err;
        }
        return $this->finalize($record, ['reactivating'], 'active', $operationId, [
            'suspended_at' => null,
            'last_operation' => 'reactivate',
            'reviewed_by' => $adminId,
        ], 'Mailbox email resmi diaktifkan kembali: ' . $record['email_address']);
    }

    /**
     * Rekonsiliasi admin untuk record needs_reconciliation atau klaim
     * kedaluwarsa. Memverifikasi keadaan provider lewat findMailboxByEmail
     * lalu memfinalisasi lokal TANPA membuat mailbox kedua.
     * $confirmAdopt: admin menyatakan sudah memverifikasi manual bahwa
     * mailbox provider yang ditemukan memang milik pengajar ini (hanya
     * untuk konflik already_exists tanpa operation result).
     */
    public function reconcile(array $record, int $adminId, bool $confirmAdopt = false): ?string
    {
        $id = (int)$record['id'];
        $fresh = $this->repo->findById($id);
        if (!$fresh) {
            return 'Record tidak ditemukan.';
        }
        $expired = !empty($fresh['operation_expires_at'])
            && strtotime((string)$fresh['operation_expires_at']) < time();
        $eligible = $fresh['status'] === 'needs_reconciliation'
            || (!empty($fresh['operation_id']) && $expired
                && in_array($fresh['status'], ['provisioning', 'resetting', 'suspending', 'reactivating'], true));
        if (!$eligible) {
            return 'Record tidak memerlukan rekonsiliasi atau klaim operasinya belum kedaluwarsa.';
        }
        $operationId = (string)$fresh['operation_id'];
        $type = (string)$fresh['operation_type'];
        if ($operationId === '' || $type === '') {
            return 'Record tidak mempunyai operation_id; pemeriksaan manual diperlukan.';
        }
        // Klaim rekonsiliasi atomik satu admin: operation_id dirotasi ke
        // lease baru. Admin kedua yang membaca record yang sama kalah di
        // predikat operation_id lama; admin yang membaca sesudah klaim
        // kalah di operation_status=reconciling yang belum kedaluwarsa.
        $leaseId = self::newOperationId();
        try {
            $claimed = $this->repo->claimReconciliation($id, $operationId, $leaseId, $adminId);
        } catch (mysqli_sql_exception $e) {
            return 'Klaim rekonsiliasi gagal disimpan (database bermasalah); coba lagi.';
        }
        if (!$claimed) {
            return 'Rekonsiliasi sedang dijalankan admin lain atau klaim operasi berubah; muat ulang halaman.';
        }
        $this->audit('UPDATE', 'Rekonsiliasi email resmi dimulai admin: ' . $fresh['email_address']
            . ' [op ' . $operationId . ' -> lease ' . $leaseId . ']', $id);
        $operationId = $leaseId;
        // Jalur keluar tanpa finalisasi wajib melepas lease agar admin
        // berikutnya (mis. dengan konfirmasi adopsi) dapat mengklaim.
        $release = function (string $message) use ($id, $leaseId): string {
            try {
                $this->repo->releaseReconciliationClaim($id, $leaseId);
            } catch (mysqli_sql_exception $e) {
                // Lease akan kedaluwarsa sendiri; pesan asal tetap disampaikan.
            }
            return $message;
        };

        $from = [$fresh['status']];
        $resultId = (string)($fresh['operation_result_provider_user_id'] ?? '');
        $knownId = $resultId !== '' ? $resultId : (string)($fresh['provider_user_id'] ?? '');

        if ($type === 'reset') {
            // Reset password tidak dapat diverifikasi dari provider.
            if (!empty($fresh['operation_api_succeeded'])
                || ($fresh['operation_status'] ?? '') === 'api_succeeded') {
                return $this->finalize($fresh, $from, 'active', $operationId, [
                    'last_operation' => 'reset_reconciled',
                    'last_error_code' => null,
                    'last_error_message' => null,
                ], 'Reset email resmi direkonsiliasi (API tercatat sukses): ' . $fresh['email_address']);
            }
            // Hasil tidak diketahui: password mungkin sudah berubah.
            // Kembalikan ke menunggu password baru agar pengajar mengulang
            // dengan password yang ia tentukan sendiri.
            if ($this->tryCompleteOperation($fresh, $from, 'reset_approved_waiting_password', $operationId, [
                'last_operation' => 'reset_reconciled_unknown',
                'last_error_code' => 'reset_outcome_unknown',
                'last_error_message' => 'Hasil reset sebelumnya tidak diketahui; pengajar diminta menentukan password baru lagi.',
            ])) {
                $this->audit('UPDATE', 'Rekonsiliasi reset tidak diketahui, kembali menunggu password: '
                    . $fresh['email_address'] . ' [op ' . $operationId . ']', $id);
                return null;
            }
            return $release('Rekonsiliasi gagal disimpan; coba lagi.');
        }

        try {
            $found = $this->provider()->findMailboxByEmail($fresh['email_address']);
        } catch (ProviderException $e) {
            return $release('Pemeriksaan provider gagal: ' . $e->getMessage() . ' Record tetap perlu rekonsiliasi.');
        }

        if ($type === 'create') {
            if ($found === null) {
                // Mailbox terbukti belum ada: aman dicoba lagi oleh pengajar.
                if ($this->tryCompleteOperation($fresh, $from, 'provisioning_failed', $operationId, [
                    'last_operation' => 'create_reconciled_not_found',
                    'last_error_code' => 'provider_not_found',
                    'last_error_message' => 'Mailbox belum ada di provider; pengajar dapat mencoba lagi.',
                ])) {
                    $this->audit('UPDATE', 'Rekonsiliasi create: mailbox belum ada, aman retry: '
                        . $fresh['email_address'] . ' [op ' . $operationId . ']', $id);
                    return null;
                }
                return $release('Rekonsiliasi gagal disimpan; coba lagi.');
            }
            if ($knownId !== '' && $found->providerUserId !== $knownId) {
                return $release('Konflik identitas: ID provider ditemukan berbeda dari hasil operasi. Tetap diblokir untuk pemeriksaan manual.');
            }
            if ($knownId === '' && !$confirmAdopt) {
                return $release('Mailbox ditemukan di provider tetapi kepemilikannya belum terverifikasi. '
                    . 'Periksa manual di Admin Console, lalu rekonsiliasi dengan konfirmasi adopsi bila memang milik pengajar ini.');
            }
            return $this->finalize($fresh, $from, 'active', $operationId, [
                'provider_user_id' => $found->providerUserId,
                'provisioned_at' => 'NOW()',
                'last_operation' => 'create_reconciled',
                'last_error_code' => null,
                'last_error_message' => null,
            ], 'Mailbox email resmi direkonsiliasi aktif: ' . $fresh['email_address']);
        }

        if ($found === null) {
            return $release('Mailbox tidak ditemukan di provider; tetap diblokir untuk pemeriksaan manual.');
        }
        if ($knownId !== '' && $found->providerUserId !== $knownId) {
            return $release('Konflik identitas: ID provider ditemukan berbeda dari record. Tetap diblokir untuk pemeriksaan manual.');
        }
        if ($type === 'suspend') {
            $target = $found->status === 'suspended' ? 'suspended' : 'active';
            return $this->finalize($fresh, $from, $target, $operationId, [
                'suspended_at' => $target === 'suspended' ? 'NOW()' : null,
                'last_operation' => 'suspend_reconciled',
                'last_error_code' => null,
                'last_error_message' => null,
            ], 'Suspend email resmi direkonsiliasi ke ' . $target . ': ' . $fresh['email_address']);
        }
        if ($type === 'reactivate') {
            $target = $found->status === 'active' ? 'active' : 'suspended';
            return $this->finalize($fresh, $from, $target, $operationId, [
                'suspended_at' => $target === 'suspended' ? 'NOW()' : null,
                'last_operation' => 'reactivate_reconciled',
                'last_error_code' => null,
                'last_error_message' => null,
            ], 'Reaktivasi email resmi direkonsiliasi ke ' . $target . ': ' . $fresh['email_address']);
        }
        return $release('Tipe operasi tidak dikenal; pemeriksaan manual diperlukan.');
    }

    /** @return array{0:string,1:string} givenName, familyName */
    public static function splitName(string $fullname): array
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/,.*$/', '', $fullname))) ?: [];
        $parts = array_values(array_filter($parts));
        if (!$parts) {
            return ['Pengajar', 'IQRA'];
        }
        if (count($parts) === 1) {
            return [$parts[0], '-'];
        }
        return [$parts[0], implode(' ', array_slice($parts, 1))];
    }
}
