<?php
/**
 * Helper SEO, URL kanonis, dan JSON-LD aman untuk template publik iqrasociety.id.
 * Hanya berisi fungsi presentasi/markup (tidak menyentuh sesi, database, maupun autentikasi).
 */

if (!function_exists('iqra_is_https')) {
    function iqra_is_https(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
            if ($proto === 'https') {
                return true;
            }
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR'])) {
            $visitor = json_decode((string) $_SERVER['HTTP_CF_VISITOR'], true);
            if (is_array($visitor) && (($visitor['scheme'] ?? '') === 'https')) {
                return true;
            }
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        return str_ends_with($host, 'iqrasociety.id');
    }
}

if (!function_exists('iqra_site_url')) {
    function iqra_site_url(): string
    {
        $scheme = iqra_is_https() ? 'https' : 'http';
        $rawHost = trim((string) ($_SERVER['HTTP_HOST'] ?? 'iqrasociety.id'));
        $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', $rawHost) ?: 'iqrasociety.id';
        return rtrim($scheme . '://' . $host, '/');
    }
}

if (!function_exists('iqra_current_url')) {
    function iqra_current_url(string $fallback_path = '/'): string
    {
        $siteUrl = iqra_site_url();
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? $fallback_path);
        $path = parse_url($rawUri, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            $path = $fallback_path;
        }
        if ($path !== '/') {
            $path = '/' . ltrim($path, '/');
            $path = rtrim($path, '/');
            if ($path === '') {
                $path = '/';
            }
        }
        return $siteUrl . $path;
    }
}

if (!function_exists('iqra_abs_url')) {
    function iqra_abs_url(string $path_or_url): string
    {
        $val = trim($path_or_url);
        if ($val === '') {
            return iqra_default_og_image();
        }
        if (preg_match('~^https?://~i', $val)) {
            return preg_replace('~^http://(?=[^/]*iqrasociety\.id(?:/|$))~i', 'https://', $val);
        }
        $siteUrl = iqra_site_url();
        $cleanPath = '/' . ltrim(str_replace('../', '', $val), '/');
        return $siteUrl . $cleanPath;
    }
}

if (!function_exists('iqra_default_og_image')) {
    function iqra_default_og_image(): string
    {
        $siteUrl = iqra_site_url();
        $ogFile = __DIR__ . '/../asset/img/og-image.jpg';
        if (is_file($ogFile)) {
            return $siteUrl . '/asset/img/og-image.jpg';
        }
        return $siteUrl . '/asset/img/logo_kitab.png';
    }
}

if (!function_exists('iqra_excerpt')) {
    function iqra_excerpt(?string $html_or_text, int $max_len = 155, string $fallback = ''): string
    {
        $plain = html_entity_decode(strip_tags((string) $html_or_text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = trim((string) preg_replace('/\s+/u', ' ', $plain));
        if ($clean === '') {
            return $fallback;
        }
        if (mb_strlen($clean, 'UTF-8') <= $max_len) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, $max_len - 3, 'UTF-8')) . '...';
    }
}

if (!function_exists('iqra_json_ld')) {
    function iqra_json_ld(array $data): string
    {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT
        );
        return is_string($json) ? $json : '{}';
    }
}
