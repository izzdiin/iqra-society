<?php
require_once __DIR__ . '/UsernamePolicy.php';
require_once __DIR__ . '/ProviderInterface.php';
require_once __DIR__ . '/ProviderFactory.php';
require_once __DIR__ . '/TeacherEmailRepository.php';

/**
 * Aturan bisnis email resmi pengajar: pengajar mengajukan, admin
 * (super_administrator) menyetujui, pengajar menentukan password awal,
 * backend membuat mailbox lewat provider. Password tidak pernah disimpan.
 */
final class TeacherEmailService
{
    /** Transisi status yang diizinkan. */
    public const TRANSITIONS = [
        'pending' => ['rejected', 'cancelled', 'approved_waiting_password'],
        'approved_waiting_password' => ['provisioning', 'pending', 'rejected'],
        'provisioning' => ['active', 'provisioning_failed', 'approved_waiting_password'],
        'provisioning_failed' => ['provisioning', 'approved_waiting_password', 'rejected'],
        'active' => ['reset_approved_waiting_password', 'suspended', 'closed'],
        'reset_approved_waiting_password' => ['active'],
        'suspended' => ['active', 'closed'],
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
        if (function_exists('log_activity')) {
            log_activity($action, 'teacher_email', $desc, $targetId);
        }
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
        if (($user['role'] ?? '') !== 'pengajar') {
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
            // Alamat yang pernah ditolak/dibatalkan hanya boleh diajukan ulang
            // oleh pemilik yang sama; tidak didaur ulang ke orang lain.
            if ((int)$existing['user_id'] === $userId
                && in_array($existing['status'], ['rejected', 'cancelled'], true)) {
                $this->repo->transition((int)$existing['id'], ['rejected', 'cancelled'], 'pending', [
                    'provider' => TeacherEmailConfig::providerName(),
                    'requested_at' => 'NOW()',
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_note' => null,
                    'last_operation' => 'request',
                    'last_error_code' => null,
                    'last_error_message' => null,
                ]);
                $this->audit('CREATE', "Pengajuan ulang email resmi $email", (int)$existing['id']);
                return [$this->repo->findById((int)$existing['id']), null];
            }
            return [null, 'Username tersebut sudah dipakai atau dipesan. Pilih username lain.'];
        }
        try {
            $id = $this->repo->insert($userId, $localPart, $email, TeacherEmailConfig::providerName());
        } catch (mysqli_sql_exception $e) {
            // Balapan dua request username sama: unique index yang menang.
            return [null, 'Username tersebut sudah dipakai atau dipesan. Pilih username lain.'];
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
                'last_operation' => 'reject',
            ]
        )) {
            return 'Pengajuan tidak dapat ditolak pada status saat ini.';
        }
        $this->audit('REJECT', 'Pengajuan email resmi ditolak: ' . $record['email_address'], (int)$record['id']);
        return null;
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
        if (strlen($password) < 8) {
            return 'Password minimal 8 karakter.';
        }
        $id = (int)$record['id'];
        // Klaim status provisioning secara atomik: klik ganda kalah di sini.
        if (!$this->repo->transition(
            $id,
            ['approved_waiting_password', 'provisioning_failed'],
            'provisioning',
            ['last_operation' => 'create', 'last_error_code' => null, 'last_error_message' => null]
        )) {
            return 'Mailbox sedang diproses atau pengajuan belum disetujui.';
        }
        [$given, $family] = self::splitName((string)($user['fullname'] ?? ''));
        try {
            $mailbox = $this->provider()->createMailbox($record['email_address'], $given, $family, $password);
        } catch (ProviderException $e) {
            return $this->handleProvisionFailure($record, $e);
        }
        $this->repo->transition($id, ['provisioning'], 'active', [
            'provider_user_id' => $mailbox->providerUserId,
            'provisioned_at' => 'NOW()',
            'last_operation' => 'create',
        ]);
        $this->audit('CREATE', 'Mailbox email resmi aktif: ' . $record['email_address'], $id);
        return null;
    }

    private function handleProvisionFailure(array $record, ProviderException $e): string
    {
        $id = (int)$record['id'];
        if ($e->errorCode === 'password_policy') {
            $this->repo->transition($id, ['provisioning'], 'approved_waiting_password', [
                'last_operation' => 'create',
                'last_error_code' => $e->errorCode,
                'last_error_message' => substr($e->getMessage(), 0, 500),
            ]);
            return $e->getMessage();
        }
        if ($e->errorCode === 'already_exists') {
            // Hasil tidak jelas / mailbox mungkin sudah terbuat: rekonsiliasi.
            try {
                $found = $this->provider()->findMailboxByEmail($record['email_address']);
            } catch (ProviderException $ignored) {
                $found = null;
            }
            if ($found && $found->providerUserId !== '') {
                $this->repo->transition($id, ['provisioning'], 'provisioning_failed', [
                    'last_operation' => 'create',
                    'last_error_code' => 'provider_account_conflict',
                    'last_error_message' => 'Alamat sudah ada di provider; perlu pemeriksaan admin sebelum dihubungkan.',
                ]);
                $this->audit('UPDATE', 'Konflik akun provider email resmi: ' . $record['email_address'], $id);
                return 'Alamat ini sudah terdaftar di provider. Admin akan memeriksa dan menghubungkannya.';
            }
        }
        $this->repo->transition($id, ['provisioning'], 'provisioning_failed', [
            'last_operation' => 'create',
            'last_error_code' => $e->errorCode,
            'last_error_message' => substr($e->getMessage(), 0, 500),
        ]);
        $this->audit('UPDATE', 'Provisioning email resmi gagal (' . $e->errorCode . '): ' . $record['email_address'], $id);
        return 'Pembuatan mailbox gagal: ' . $e->getMessage() . ' Silakan coba lagi.';
    }

    /** Pengajar mengajukan reset; status tetap active, ditandai last_operation. */
    public function requestReset(array $record, int $userId): ?string
    {
        if ((int)$record['user_id'] !== $userId) {
            return 'Mailbox tidak ditemukan.';
        }
        if (!$this->repo->transition((int)$record['id'], ['active'], 'active', ['last_operation' => 'reset_requested'])) {
            return 'Reset hanya dapat diajukan untuk mailbox aktif.';
        }
        $this->audit('UPDATE', 'Pengajuan reset password email resmi: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    public function approveReset(array $record, int $adminId): ?string
    {
        if (!$this->repo->transition((int)$record['id'], ['active'], 'reset_approved_waiting_password', [
            'reviewed_by' => $adminId,
            'reviewed_at' => 'NOW()',
            'last_operation' => 'reset_approved',
        ])) {
            return 'Mailbox tidak aktif; reset tidak dapat disetujui.';
        }
        $this->audit('APPROVE', 'Reset password email resmi disetujui: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    public function resetPassword(array $record, int $userId, string $newPassword): ?string
    {
        if ((int)$record['user_id'] !== $userId) {
            return 'Mailbox tidak ditemukan.';
        }
        if (strlen($newPassword) < 8) {
            return 'Password minimal 8 karakter.';
        }
        if ($record['status'] !== 'reset_approved_waiting_password') {
            return 'Reset password belum disetujui admin.';
        }
        try {
            $this->provider()->resetPassword(
                (string)($record['provider_user_id'] ?? ''),
                $record['email_address'],
                $newPassword
            );
        } catch (ProviderException $e) {
            // Mailbox lama tetap ada; status tidak diubah menjadi gagal provisioning.
            $this->repo->transition((int)$record['id'], ['reset_approved_waiting_password'], 'reset_approved_waiting_password', [
                'last_operation' => 'reset',
                'last_error_code' => $e->errorCode,
                'last_error_message' => substr($e->getMessage(), 0, 500),
            ]);
            return 'Reset password gagal: ' . $e->getMessage();
        }
        $this->repo->transition((int)$record['id'], ['reset_approved_waiting_password'], 'active', [
            'last_operation' => 'reset',
            'last_error_code' => null,
            'last_error_message' => null,
        ]);
        $this->audit('UPDATE', 'Password email resmi direset pengajar: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    public function suspend(array $record, int $adminId): ?string
    {
        if ($record['status'] !== 'active') {
            return 'Hanya mailbox aktif yang dapat disuspend.';
        }
        try {
            $this->provider()->suspendMailbox((string)($record['provider_user_id'] ?? ''), $record['email_address']);
        } catch (ProviderException $e) {
            return 'Suspend gagal: ' . $e->getMessage();
        }
        $this->repo->transition((int)$record['id'], ['active'], 'suspended', [
            'suspended_at' => 'NOW()',
            'last_operation' => 'suspend',
            'reviewed_by' => $adminId,
        ]);
        $this->audit('UPDATE', 'Mailbox email resmi disuspend: ' . $record['email_address'], (int)$record['id']);
        return null;
    }

    public function reactivate(array $record, int $adminId): ?string
    {
        if ($record['status'] !== 'suspended') {
            return 'Mailbox tidak dalam keadaan suspended.';
        }
        try {
            $this->provider()->reactivateMailbox((string)($record['provider_user_id'] ?? ''), $record['email_address']);
        } catch (ProviderException $e) {
            return 'Pengaktifan kembali gagal: ' . $e->getMessage();
        }
        $this->repo->transition((int)$record['id'], ['suspended'], 'active', [
            'suspended_at' => null,
            'last_operation' => 'reactivate',
            'reviewed_by' => $adminId,
        ]);
        $this->audit('UPDATE', 'Mailbox email resmi diaktifkan kembali: ' . $record['email_address'], (int)$record['id']);
        return null;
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
