<?php
require_once __DIR__ . '/ProviderInterface.php';
require_once __DIR__ . '/MockMailProvider.php';
require_once __DIR__ . '/GoogleWorkspaceProvider.php';

/** Konfigurasi fitur dari konstanta config.php, dengan bawaan aman (mati + mock). */
final class TeacherEmailConfig
{
    public static function enabled(): bool
    {
        return defined('TEACHER_EMAIL_ENABLED') && TEACHER_EMAIL_ENABLED === true;
    }

    public static function providerName(): string
    {
        $name = defined('TEACHER_EMAIL_PROVIDER') ? strtolower((string)TEACHER_EMAIL_PROVIDER) : 'mock';
        return in_array($name, ['google', 'mock'], true) ? $name : 'mock';
    }

    /** Lingkungan: production (bawaan) | staging | development | test | local */
    public static function environment(): string
    {
        $env = defined('TEACHER_EMAIL_ENV') ? strtolower((string)TEACHER_EMAIL_ENV) : 'production';
        return in_array($env, ['production', 'staging', 'development', 'test', 'local'], true)
            ? $env : 'production';
    }

    /**
     * Mock hanya boleh aktif di lingkungan uji eksplisit. Di produksi/staging
     * mock GAGAL TERTUTUP: fitur tidak boleh mencatat mailbox aktif palsu.
     */
    public static function mockAllowed(): bool
    {
        return in_array(self::environment(), ['development', 'test', 'local'], true);
    }

    /** null bila konfigurasi aman dipakai; pesan error bila harus gagal tertutup. */
    public static function configurationError(): ?string
    {
        if (self::enabled() && self::providerName() === 'mock' && !self::mockAllowed()) {
            return 'Provider mock tidak boleh aktif di lingkungan ' . self::environment()
                . '. Set TEACHER_EMAIL_PROVIDER=google atau TEACHER_EMAIL_ENABLED=false.';
        }
        return null;
    }

    public static function domain(): string
    {
        return defined('TEACHER_EMAIL_DOMAIN') ? (string)TEACHER_EMAIL_DOMAIN : 'iqrasociety.id';
    }

    public static function webmailUrl(string $provider): string
    {
        return $provider === 'google' ? 'https://mail.google.com/' : '#';
    }
}

final class ProviderFactory
{
    public static function create(?string $name = null): MailProviderInterface
    {
        $name = $name ?? TeacherEmailConfig::providerName();
        if ($name === 'google') {
            return new GoogleWorkspaceProvider(
                defined('GOOGLE_WORKSPACE_SERVICE_ACCOUNT_KEY_PATH') ? (string)GOOGLE_WORKSPACE_SERVICE_ACCOUNT_KEY_PATH : '',
                defined('GOOGLE_WORKSPACE_ADMIN_EMAIL') ? (string)GOOGLE_WORKSPACE_ADMIN_EMAIL : '',
                defined('GOOGLE_WORKSPACE_ORG_UNIT') ? (string)GOOGLE_WORKSPACE_ORG_UNIT : ''
            );
        }
        if (!TeacherEmailConfig::mockAllowed()) {
            throw new ProviderException(
                'not_configured',
                'Provider mock ditolak di lingkungan ' . TeacherEmailConfig::environment() . '.'
            );
        }
        return new MockMailProvider();
    }
}
