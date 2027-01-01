<?php
// Perlindungan database pengujian: tes integrasi bersifat destruktif
// (DROP TABLE users/activity_logs/teacher_email_accounts), jadi hanya boleh
// jalan pada database disposable yang dinyatakan eksplisit.
//
// Syarat SEMUA harus terpenuhi:
// - TE_TEST_ALLOW_DESTRUCTIVE=1 (opt-in eksplisit)
// - nama DB persis pola iqra_te_test atau iqra_te_test_<suffix alfanumerik>
// - host lokal/disposable: localhost, 127.0.0.1, ::1, IP privat
//   (10/8, 172.16/12, 192.168/16), atau nama container tanpa titik
//   yang memuat 'test'/'iso'/'disposable'
// Host publik / nama DB produksi selalu ditolak.

final class TestDbGuard
{
    /** @return string|null pesan penolakan, null bila aman */
    public static function rejectionReason(string $host, string $dbName, ?string $allowDestructive): ?string
    {
        if ($allowDestructive !== '1') {
            return 'TE_TEST_ALLOW_DESTRUCTIVE=1 wajib diset eksplisit untuk tes destruktif.';
        }
        if (!preg_match('/^iqra_te_test(_[a-z0-9]+)?$/', $dbName)) {
            return "Nama DB tes harus persis iqra_te_test atau iqra_te_test_<suffix>; diterima: $dbName";
        }
        $host = trim($host);
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return null;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::isPrivateIpv4($host) ? null : "Host IP publik ditolak untuk DB tes: $host";
        }
        if (!str_contains($host, '.')
            && preg_match('/(test|iso|disposable)/i', $host)) {
            return null;
        }
        return "Host DB tes tidak dikenal sebagai disposable/lokal: $host";
    }

    private static function isPrivateIpv4(string $host): bool
    {
        $long = ip2long($host);
        if ($long === false) {
            return false;
        }
        foreach ([['10.0.0.0', 8], ['172.16.0.0', 12], ['192.168.0.0', 16]] as [$net, $bits]) {
            $mask = $bits === 0 ? 0 : (-1 << (32 - $bits));
            if (($long & $mask) === (ip2long($net) & $mask)) {
                return true;
            }
        }
        return false;
    }
}
