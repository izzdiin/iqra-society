<?php
/**
 * Shared <head> partial untuk halaman publik IQRA' Society.
 * Mengkonsolidasikan SEO meta, JSON-LD, Tailwind, Font Awesome 6.5.1, dan Alpine.js tanpa AOS blocker.
 */
require_once __DIR__ . '/../seo_helper.php';

$cfg = (isset($layout_config) && is_array($layout_config)) ? $layout_config : [];

$site_url = iqra_site_url();
$default_current_url = iqra_current_url();

$resolved_title = trim((string) ($cfg['title'] ?? $page_title ?? "IQRA' Society"));
$resolved_description = trim((string) (
    $cfg['description']
    ?? $meta_description
    ?? $page_description
    ?? "IQRA Society adalah wadah edukasi Islam, pembelajaran Al-Qur'an, kelas online keislaman, serta literasi buku-buku Islam bermutu."
));
$resolved_keywords = trim((string) ($cfg['keywords'] ?? $meta_keywords ?? $page_keywords ?? ''));
$resolved_robots = trim((string) ($cfg['robots'] ?? 'index, follow'));
$resolved_canonical = trim((string) ($cfg['canonical'] ?? $default_current_url));
$resolved_og_type = trim((string) ($cfg['og_type'] ?? $og_type ?? 'website'));
$resolved_og_url = !empty($cfg['og_url'])
    ? iqra_abs_url((string) $cfg['og_url'])
    : (!empty($og_url) ? iqra_abs_url((string) $og_url) : $resolved_canonical);
$resolved_og_image = !empty($cfg['og_image'])
    ? iqra_abs_url((string) $cfg['og_image'])
    : (!empty($og_image) ? iqra_abs_url((string) $og_image) : iqra_default_og_image());

$resolved_schema_json = (string) ($cfg['schema_json'] ?? iqra_json_ld([
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => 'IQRA Society',
    'url' => $site_url,
    'logo' => $site_url . '/asset/img/logo_kitab.png',
    'description' => $resolved_description,
]));

$use_typography = !empty($cfg['typography']);
$use_swiper = !empty($cfg['use_swiper']);
$use_quill_css = !empty($cfg['use_quill_css']);
$use_midtrans = !empty($cfg['use_midtrans']);
$extra_head = (string) ($cfg['extra_head'] ?? $layout_extra_head ?? '');
$body_class = trim((string) ($cfg['body_class'] ?? 'bg-gray-50 text-gray-800 antialiased w-full flex flex-col min-h-screen'));

$midtrans_client_key = '';
$snap_url = 'https://app.midtrans.com/snap/snap.js';
if ($use_midtrans && isset($conn) && $conn instanceof mysqli) {
    $stmt_gt = $conn->prepare("SELECT key_value FROM gateway_settings WHERE key_name = 'midtrans_client_key' LIMIT 1");
    if ($stmt_gt) {
        $stmt_gt->execute();
        $res_gt = $stmt_gt->get_result();
        if ($row_gt = $res_gt->fetch_assoc()) {
            $midtrans_client_key = trim((string) ($row_gt['key_value'] ?? ''));
        }
        $stmt_gt->close();
    }
    if ($midtrans_client_key !== '' && str_starts_with($midtrans_client_key, 'SB-Mid-client')) {
        $snap_url = 'https://app.sandbox.midtrans.com/snap/snap.js';
    }
}

$layout_config = array_merge($cfg, [
    'use_swiper' => $use_swiper,
]);

$tailwind_src = 'https://cdn.tailwindcss.com' . ($use_typography ? '?plugins=typography' : '');
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Primary Meta Tags -->
    <title><?= htmlspecialchars($resolved_title, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="title" content="<?= htmlspecialchars($resolved_title, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="description" content="<?= htmlspecialchars($resolved_description, ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($resolved_keywords !== ''): ?>
    <meta name="keywords" content="<?= htmlspecialchars($resolved_keywords, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta name="robots" content="<?= htmlspecialchars($resolved_robots, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($resolved_canonical, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:type" content="<?= htmlspecialchars($resolved_og_type, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($resolved_og_url, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($resolved_title, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($resolved_description, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars($resolved_og_image, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?= htmlspecialchars($resolved_og_url, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:title" content="<?= htmlspecialchars($resolved_title, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($resolved_description, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($resolved_og_image, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/asset/img/favicon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/asset/img/favicon.png">

    <!-- Fonts & Icons (Unified) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Zilla+Slab:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <?php if ($use_swiper): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <?php endif; ?>
    <?php if ($use_quill_css): ?>
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet" />
    <?php endif; ?>

    <!-- CSS & JS Framework -->
    <script src="<?= htmlspecialchars($tailwind_src, ENT_QUOTES, 'UTF-8') ?>"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Schema.org JSON-LD -->
    <script type="application/ld+json">
<?= $resolved_schema_json ?>
    </script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            DEFAULT: '#065f46',
                            dark: '#044e39',
                            light: '#047857',
                            soft: '#ecfdf5',
                            accent: '#10b981'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        zilla: ['Zilla Slab', 'serif'],
                    }
                }
            }
        }
    </script>
    <?php if ($use_midtrans && $midtrans_client_key !== ''): ?>
    <script src="<?= htmlspecialchars($snap_url, ENT_QUOTES, 'UTF-8') ?>" data-client-key="<?= htmlspecialchars($midtrans_client_key, ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
    <style>
        [x-cloak] {
            display: none !important;
        }
        html,
        body {
            width: 100%;
            max-width: 100%;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: clip;
        }
        .site-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            width: 100%;
        }
        .swiper,
        .swiper-wrapper,
        .swiper-slide {
            min-width: 0;
            box-sizing: border-box;
        }
        .swiper {
            width: 100%;
            max-width: 100%;
        }
        .swiper-slide > * {
            min-width: 0;
            max-width: 100%;
        }
        img,
        svg,
        video,
        canvas {
            max-width: 100%;
        }
        .swiper-pagination-bullet-active {
            background-color: #065f46 !important;
            width: 24px !important;
            border-radius: 999px !important;
        }
        .nav-link.active {
            color: #047857 !important;
            font-weight: 800 !important;
        }
        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: #047857;
            border-radius: 9999px;
            display: block;
        }
        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto !important;
            }
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    <?= $extra_head !== '' ? $extra_head . "\n" : '' ?>
</head>
<body class="<?= htmlspecialchars($body_class, ENT_QUOTES, 'UTF-8') ?>">
