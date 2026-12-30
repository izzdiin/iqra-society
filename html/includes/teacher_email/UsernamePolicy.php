<?php
// Kebijakan username email resmi pengajar. Lihat docs/email-pengajar.md.

final class UsernamePolicy
{
    public const MIN_LENGTH = 3;
    public const MAX_LENGTH = 40;

    /** Nama yang tidak boleh dipakai pengajar (akun resmi/divisi/jabatan). */
    private const RESERVED = [
        'admin', 'administrator', 'support', 'notifikasi', 'notification',
        'info', 'kontak', 'contact', 'hello', 'halo', 'billing', 'finance',
        'keuangan', 'donasi', 'donation', 'noreply', 'no.reply', 'postmaster',
        'abuse', 'security', 'webmaster', 'iqra', 'iqrasociety', 'granada',
        'yayasan', 'pengajar', 'guru', 'kelas', 'official', 'resmi',
    ];

    public static function normalize(string $localPart): string
    {
        return strtolower(trim($localPart));
    }

    /** @return string|null pesan error, atau null bila valid */
    public static function validate(string $localPart): ?string
    {
        $u = self::normalize($localPart);
        $len = strlen($u);
        if ($len < self::MIN_LENGTH || $len > self::MAX_LENGTH) {
            return 'Username harus ' . self::MIN_LENGTH . '–' . self::MAX_LENGTH . ' karakter.';
        }
        if (!preg_match('/^[a-z][a-z0-9]*(?:\.[a-z][a-z0-9]*)*$/', $u)) {
            return 'Username hanya boleh huruf kecil, angka, dan titik di antara kata (mis. nama.depan.nama.belakang).';
        }
        if (in_array($u, self::RESERVED, true)) {
            return 'Username tersebut dicadangkan untuk akun resmi IQRA Society.';
        }
        foreach (explode('.', $u) as $segment) {
            if (in_array($segment, self::RESERVED, true)) {
                return 'Username tidak boleh memuat nama resmi/divisi seperti "' . $segment . '".';
            }
        }
        return null;
    }

    /** Saran username dari nama lengkap, mis. "Ahmad Fauzi" -> "ahmad.fauzi". */
    public static function suggest(string $fullname): string
    {
        $name = strtolower(trim($fullname));
        // Buang gelar sesudah koma dan karakter non-alfanumerik.
        $name = preg_replace('/,.*$/', '', $name);
        $name = preg_replace('/[^a-z0-9 ]+/', ' ', $name);
        $parts = array_values(array_filter(explode(' ', preg_replace('/\s+/', ' ', $name))));
        // Buang kata satu huruf (inisial) kecuali bila itu satu-satunya kata.
        $long = array_values(array_filter($parts, static fn($p) => strlen($p) > 1));
        if ($long) {
            $parts = $long;
        }
        $parts = array_slice($parts, 0, 3);
        $suggestion = implode('.', $parts);
        if (strlen($suggestion) > self::MAX_LENGTH) {
            $suggestion = rtrim(substr($suggestion, 0, self::MAX_LENGTH), '.');
        }
        return $suggestion;
    }
}
