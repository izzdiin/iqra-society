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
        return new MockMailProvider();
    }
}
