<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$username = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User';

$kegiatan = null;
if (!empty($_GET['slug'])) {
    $slug = trim($_GET['slug']);
    $stmt = $conn->prepare("SELECT * FROM section_kegiatan WHERE slug = ? AND status = 'approved' LIMIT 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $kegiatan = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
if (!$kegiatan) {
    header("HTTP/1.0 404 Not Found");
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex, nofollow">
        <title>Kegiatan Tidak Ditemukan - IQRA' Society</title>
        <link rel="icon" type="image/png" href="/asset/img/favicon.png">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
        <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    </head>
    <body class="bg-gray-50 flex items-center justify-center min-h-screen p-4 text-gray-800">
        <main class="max-w-md w-full bg-white rounded-3xl p-8 text-center shadow-xl border border-gray-100">
            <div class="w-20 h-20 bg-red-50 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6 text-3xl">
                <i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i>
            </div>
            <h1 class="text-xl font-bold text-gray-900 mb-2">Kegiatan Tidak Ditemukan</h1>
            <p class="text-sm text-gray-600 mb-8 leading-relaxed">Agenda atau kegiatan yang Anda cari tidak tersedia atau tautan tidak valid.</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="/kegiatan" class="min-h-11 inline-flex items-center justify-center px-5 py-3 border border-emerald-800 text-emerald-800 hover:bg-emerald-50 rounded-xl text-sm font-bold transition">
                    Lihat Semua Kegiatan
                </a>
                <a href="/" class="min-h-11 inline-flex items-center justify-center px-6 py-3 bg-emerald-800 hover:bg-emerald-900 text-white rounded-xl text-sm font-bold transition shadow-md">
                    <i class="fa-solid fa-house mr-2" aria-hidden="true"></i> Beranda
                </a>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}
$img_url = !empty($kegiatan['image']) ? '/uploads/kegiatan/' . rawurlencode(basename((string) $kegiatan['image'])) : '';
$rekomendasi = [];
$rs = $conn->prepare("SELECT id, title, slug, image, category FROM section_kegiatan WHERE status='approved' AND id != ? ORDER BY id DESC LIMIT 3");
$rs->bind_param("i", $kegiatan['id']); $rs->execute(); $rekomendasi = $rs->get_result()->fetch_all(MYSQLI_ASSOC); $rs->close();

$post_title = trim((string) ($kegiatan['title'] ?? 'Detail Kegiatan'));
$post_description = iqra_excerpt($kegiatan['rencana_kegiatan'] ?? '', 155, 'Ikuti kegiatan ' . $post_title . ' bersama IQRA Society.');
$post_keywords = 'Kegiatan Islam, Kajian, ' . $post_title . ', IQRA Society';
$site_url = iqra_site_url();
$current_url = iqra_current_url('/kegiatan/' . rawurlencode((string) ($kegiatan['slug'] ?? '')));
$og_image_url = $img_url !== '' ? iqra_abs_url($img_url) : iqra_default_og_image();
$event_schema = [
    '@type' => 'Event',
    'name' => $post_title,
    'description' => $post_description,
    'url' => $current_url,
    'image' => $og_image_url,
    'organizer' => [
        '@type' => 'Organization',
        'name' => 'IQRA Society',
        'url' => $site_url,
    ],
];
if (!empty($kegiatan['event_date'])) {
    $event_schema['startDate'] = (string) $kegiatan['event_date'];
}
if (!empty($kegiatan['location'])) {
    $event_schema['location'] = [
        '@type' => 'Place',
        'name' => (string) $kegiatan['location'],
    ];
}
$event_schema_json = iqra_json_ld([
    '@context' => 'https://schema.org',
    '@graph' => [
        $event_schema,
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kegiatan', 'item' => $site_url . '/kegiatan'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $post_title, 'item' => $current_url],
            ],
        ],
    ],
]);
$extra_head = <<<'HTML'
<style>
    .ql-editor { font-size: 1rem; line-height: 1.75; }
    .ql-editor h2, .ql-editor h3 { font-family: 'Zilla Slab', serif; color: #111827; margin-top: 1.5em; margin-bottom: 0.75em; font-weight: 700; }
    .ql-editor p { margin-bottom: 1.25em; }
</style>
HTML;

$layout_config = [
    'title'       => $post_title . ' - IQRA Society',
    'description' => $post_description,
    'keywords'    => $post_keywords,
    'canonical'   => $current_url,
    'og_type'     => 'article',
    'og_url'      => $current_url,
    'og_image'    => $og_image_url,
    'schema_json' => $event_schema_json,
    'typography'  => true,
    'active_nav'  => 'kegiatan',
    'extra_head'  => $extra_head,
    'body_class'  => 'bg-gray-50 text-gray-800 antialiased w-full flex flex-col min-h-screen',
];

require_once __DIR__ . '/../includes/layout/head.php';
require_once __DIR__ . '/../includes/layout/navbar.php';
?>

<main id="main-content" class="flex-grow max-w-6xl mx-auto w-full py-8 md:py-12 px-4 md:px-6 flex flex-col lg:flex-row gap-8">
    <div class="w-full lg:w-2/3 space-y-8">
        <div class="space-y-4">
            <nav class="flex text-xs text-emerald-700 font-semibold mb-2" aria-label="Breadcrumb">
                <a href="/" class="hover:text-emerald-900">Beranda</a><span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <a href="/kegiatan" class="hover:text-emerald-900">Kegiatan</a><span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <span class="text-gray-600 truncate max-w-[200px] inline-block"><?= htmlspecialchars($kegiatan['title']) ?></span>
            </nav>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800 uppercase tracking-widest shadow-sm">
                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> <?= htmlspecialchars($kegiatan['category'] ?? 'Kegiatan') ?>
            </span>
            <h1 class="text-3xl md:text-4xl font-extrabold font-zilla text-gray-900 leading-tight"><?= htmlspecialchars($kegiatan['title']) ?></h1>
        </div>
        <?php if ($img_url): ?>
        <div class="relative rounded-3xl overflow-hidden border border-gray-200 shadow-md bg-emerald-950/90 aspect-[4/3] sm:aspect-[16/10] w-full flex items-center justify-center">
            <img src="<?= htmlspecialchars($img_url, ENT_QUOTES, 'UTF-8') ?>"
                 alt=""
                 aria-hidden="true"
                 class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-45 pointer-events-none select-none">
            <img src="<?= htmlspecialchars($img_url, ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= htmlspecialchars($post_title, ENT_QUOTES, 'UTF-8') ?>"
                 width="800"
                 height="600"
                 decoding="async"
                 class="relative z-10 max-w-full max-h-full w-auto h-auto object-contain p-2 sm:p-4">
        </div>
        <?php endif; ?>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <?php if (!empty($kegiatan['event_date'])): ?>
            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></div>
                <div><p class="text-[10px] text-gray-600 font-bold uppercase">Tanggal</p><p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($kegiatan['event_date']) ?></p></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($kegiatan['event_time'])): ?>
            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0"><i class="fa-solid fa-clock" aria-hidden="true"></i></div>
                <div><p class="text-[10px] text-gray-600 font-bold uppercase">Waktu</p><p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($kegiatan['event_time']) ?></p></div>
            </div>
            <?php endif; ?>
            <?php if (!empty($kegiatan['location'])): ?>
            <div class="bg-white p-4 rounded-2xl border border-gray-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></div>
                <div><p class="text-[10px] text-gray-600 font-bold uppercase">Lokasi</p><p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($kegiatan['location']) ?></p></div>
            </div>
            <?php endif; ?>
        </div>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-8">
            <h2 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2"><i class="fa-solid fa-align-left text-emerald-600" aria-hidden="true"></i> Tentang Kegiatan</h2>
            <article class="prose prose-emerald max-w-none text-gray-700 leading-relaxed">
                <?= !empty($kegiatan['rencana_kegiatan']) ? nl2br(htmlspecialchars($kegiatan['rencana_kegiatan'])) : '<p class="text-gray-600 italic">Detail belum tersedia.</p>' ?>
            </article>
        </div>
    </div>
    <div class="w-full lg:w-1/3 space-y-6"><div class="sticky top-28 space-y-6">
        <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-xl shadow-gray-100/50">
            <p class="text-xs font-bold text-gray-600 uppercase tracking-wider mb-4">Info Kegiatan</p>
            <div class="space-y-3 text-sm text-gray-700">
                <div class="flex items-center gap-3"><i class="fa-solid fa-tag w-5 text-center text-blue-600" aria-hidden="true"></i><span><?= htmlspecialchars($kegiatan['category'] ?? '-') ?></span></div>
                <div class="flex items-center gap-3"><i class="fa-solid fa-calendar-days w-5 text-center text-emerald-700" aria-hidden="true"></i><span><?= htmlspecialchars($kegiatan['event_date'] ?? '-') ?></span></div>
                <div class="flex items-center gap-3"><i class="fa-solid fa-location-dot w-5 text-center text-red-600" aria-hidden="true"></i><span><?= htmlspecialchars($kegiatan['location'] ?? '-') ?></span></div>
            </div>
        </div>
    </div></div>
</main>
<?php if (!empty($rekomendasi)): ?>
<section class="max-w-6xl mx-auto w-full px-4 md:px-6 mb-16"><div class="border-t border-gray-200 pt-12">
<h2 class="text-2xl font-bold font-zilla text-gray-900 mb-8 flex items-center gap-3"><i class="fa-solid fa-layer-group text-emerald-600" aria-hidden="true"></i> Kegiatan Lainnya</h2>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
<?php foreach ($rekomendasi as $item): ?>
<a href="/kegiatan/<?= htmlspecialchars(rawurlencode((string) $item['slug']), ENT_QUOTES, 'UTF-8') ?>" class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition duration-300 flex flex-col group">
<div class="relative aspect-[4/3] bg-emerald-50 overflow-hidden">
<?php if(!empty($item['image'])): ?><img src="/uploads/kegiatan/<?= htmlspecialchars(rawurlencode(basename((string) $item['image'])), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" width="800" height="600" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition duration-500"><?php else: ?><div class="w-full h-full flex items-center justify-center bg-emerald-900 text-white/30"><i class="fa-solid fa-calendar-days text-6xl" aria-hidden="true"></i></div><?php endif; ?>
</div><div class="p-6">
<span class="text-xs font-bold text-emerald-800 bg-emerald-50 px-2.5 py-1 rounded-full"><?= htmlspecialchars($item['category'] ?? 'Agenda') ?></span>
<h3 class="text-lg font-bold font-zilla text-gray-900 group-hover:text-emerald-700 transition line-clamp-2 mt-2.5"><?= htmlspecialchars($item['title']) ?></h3>
</div></a>
<?php endforeach; ?>
</div></div></section>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>