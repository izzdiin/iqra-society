<?php
// Antarmuka driver provider mailbox (Google Workspace / mock).

final class ProviderMailbox
{
    public function __construct(
        public string $providerUserId,
        public string $emailAddress,
        public string $status = 'active'
    ) {}
}

final class ProviderException extends RuntimeException
{
    /**
     * Kode internal: already_exists|password_policy|not_found|unavailable|
     * provider_error|not_configured|outcome_unknown.
     *
     * $outcomeUnknown = true berarti request mutasi mungkin sudah
     * diproses provider tetapi responsnya tidak diterima (timeout sesudah
     * terhubung, koneksi putus di tengah, HTTP 5xx pada mutasi). Hasilnya
     * TIDAK boleh diperlakukan sebagai kegagalan pasti: operasi wajib
     * masuk needs_reconciliation, bukan diulang membabi buta.
     */
    public function __construct(
        public string $errorCode,
        string $message,
        public bool $outcomeUnknown = false
    ) {
        parent::__construct($message);
    }

    public static function outcomeUnknown(string $action): self
    {
        return new self(
            'outcome_unknown',
            'Hasil ' . $action . ' di provider tidak diketahui (timeout/koneksi '
            . 'terputus sesudah request terkirim). Operasi mungkin sudah '
            . 'berhasil; jangan ulangi, admin wajib merekonsiliasi.',
            true
        );
    }
}

interface MailProviderInterface
{
    public function name(): string;

    /** @throws ProviderException */
    public function createMailbox(string $emailAddress, string $givenName, string $familyName, string $initialPassword): ProviderMailbox;

    /** @throws ProviderException */
    public function resetPassword(string $providerUserId, string $emailAddress, string $newPassword): void;

    /** @throws ProviderException */
    public function suspendMailbox(string $providerUserId, string $emailAddress): void;

    /** @throws ProviderException */
    public function reactivateMailbox(string $providerUserId, string $emailAddress): void;

    /** @throws ProviderException */
    public function findMailboxByEmail(string $emailAddress): ?ProviderMailbox;
}
