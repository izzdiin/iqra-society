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
    /** Kode internal: already_exists|password_policy|not_found|unavailable|provider_error|not_configured */
    public function __construct(public string $errorCode, string $message)
    {
        parent::__construct($message);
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
