<?php
/**
 * Helper terpadu resolusi URL avatar (URL Google/eksternal vs file lokal uploads/avatars)
 * dan pemformatan harga kelas/buku.
 */

if (!function_exists('iqra_avatar_url')) {
    /**
     * Mengembalikan URL aman untuk menampilkan avatar user, atau null jika kosong / tidak ditemukan.
     */
    function iqra_avatar_url(?string $avatar, string $local_prefix = '../uploads/avatars/'): ?string
    {
        $raw = trim((string) $avatar);
        if ($raw === '' || preg_match('/[\x00-\x20\x7f]/', $raw)) {
            return null;
        }

        if (preg_match('#^https?://#i', $raw)) {
            if (filter_var($raw, FILTER_VALIDATE_URL) === false) {
                return null;
            }
            $scheme = strtolower((string) parse_url($raw, PHP_URL_SCHEME));
            $host   = (string) parse_url($raw, PHP_URL_HOST);
            if (($scheme !== 'https' && $scheme !== 'http') || $host === '') {
                return null;
            }
            return $raw;
        }

        $file = basename($raw);
        if ($file === '' || $file === '.' || $file === '..') {
            return null;
        }

        if (is_file(__DIR__ . '/../uploads/avatars/' . $file)) {
            return rtrim($local_prefix, '/') . '/' . rawurlencode($file);
        }

        return null;
    }
}

if (!function_exists('iqra_format_price')) {
    /**
     * Memformat harga numerik menjadi 'Gratis' bila <= 0 atau 'Rp X.XXX'.
     */
    function iqra_format_price($price, string $free_label = 'Gratis'): string
    {
        $amount = (float) $price;
        if ($amount <= 0) {
            return $free_label;
        }
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}

if (!function_exists('iqra_is_admin_role')) {
    /**
     * Mengecek apakah role aktif merupakan pengelola admin/super admin.
     */
    function iqra_is_admin_role(?string $role = null): bool
    {
        $resolved = $role ?? (string) ($_SESSION['role'] ?? '');
        return in_array($resolved, ['super_administrator', 'administrator'], true);
    }
}

if (!function_exists('iqra_render_admin_preview_banner')) {
    /**
     * Banner penanda mode preview read-only untuk admin saat meninjau panel role lain.
     */
    function iqra_render_admin_preview_banner(string $context_label = 'Halaman Ini'): string
    {
        $safe_ctx = htmlspecialchars($context_label, ENT_QUOTES, 'UTF-8');
        return '<div role="status" class="mb-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-xl px-4 py-2.5 text-xs flex flex-wrap items-center justify-between gap-2 shadow-sm">'
            . '<span class="inline-flex items-center gap-2"><i class="fa-solid fa-eye text-amber-700" aria-hidden="true"></i><span><strong>Mode Preview Admin</strong> — sedang meninjau ' . $safe_ctx . ' (hanya-baca)</span></span>'
            . '<a href="/admin/" class="font-bold text-emerald-800 hover:underline whitespace-nowrap">&larr; Kembali ke Admin</a>'
            . '</div>';
    }
}
