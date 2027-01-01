<?php
require_once __DIR__ . '/ProviderInterface.php';

/**
 * Driver mock untuk pengembangan/pengujian: tidak memanggil jaringan,
 * tidak membuat mailbox sungguhan. TIDAK boleh dipakai untuk pengajuan
 * sungguhan di produksi.
 */
final class MockMailProvider implements MailProviderInterface
{
    /** @var array<string, ProviderMailbox> */
    private array $mailboxes = [];

    /** Simulasi kegagalan untuk tes: null|already_exists|password_policy|unavailable */
    public ?string $failNextCreateWith = null;

    /**
     * Simulasi timeout hasil tak pasti untuk tes: operasi berikutnya
     * (create/reset/suspend/reactivate) menerapkan perubahan di provider
     * LALU melempar outcome_unknown, meniru respons yang hilang.
     */
    public bool $timeoutNextAfterApply = false;

    private function maybeTimeout(): void
    {
        if ($this->timeoutNextAfterApply) {
            $this->timeoutNextAfterApply = false;
            throw ProviderException::outcomeUnknown('operasi mock');
        }
    }

    public function name(): string
    {
        return 'mock';
    }

    public function createMailbox(string $emailAddress, string $givenName, string $familyName, string $initialPassword): ProviderMailbox
    {
        if ($this->failNextCreateWith !== null) {
            $code = $this->failNextCreateWith;
            $this->failNextCreateWith = null;
            throw new ProviderException($code, 'Simulasi kegagalan mock: ' . $code);
        }
        if (isset($this->mailboxes[$emailAddress])) {
            throw new ProviderException('already_exists', 'Mailbox sudah ada (mock).');
        }
        $mailbox = new ProviderMailbox('mock-' . substr(hash('sha256', $emailAddress), 0, 16), $emailAddress);
        $this->mailboxes[$emailAddress] = $mailbox;
        $this->maybeTimeout();
        return $mailbox;
    }

    public function resetPassword(string $providerUserId, string $emailAddress, string $newPassword): void
    {
        if (!isset($this->mailboxes[$emailAddress])) {
            // Di proses web nyata mock tidak menyimpan state antar-request;
            // reset dianggap berhasil selama ID mock cocok pola.
            if (!str_starts_with($providerUserId, 'mock-')) {
                throw new ProviderException('not_found', 'Mailbox mock tidak ditemukan.');
            }
            $this->maybeTimeout();
            return;
        }
        $this->maybeTimeout();
    }

    public function suspendMailbox(string $providerUserId, string $emailAddress): void
    {
        if (isset($this->mailboxes[$emailAddress])) {
            $this->mailboxes[$emailAddress]->status = 'suspended';
        }
        $this->maybeTimeout();
    }

    public function reactivateMailbox(string $providerUserId, string $emailAddress): void
    {
        if (isset($this->mailboxes[$emailAddress])) {
            $this->mailboxes[$emailAddress]->status = 'active';
        }
        $this->maybeTimeout();
    }

    public function findMailboxByEmail(string $emailAddress): ?ProviderMailbox
    {
        return $this->mailboxes[$emailAddress] ?? null;
    }
}
