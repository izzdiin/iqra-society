<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$username = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User';

$buku = null;
if (!empty($_GET['slug'])) {
    $slug = trim($_GET['slug']);
    $stmt = $conn->prepare("SELECT * FROM section_buku WHERE slug = ? AND status = 'approved' LIMIT 1");
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $buku = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
if (!$buku) {
    header("HTTP/1.0 404 Not Found");
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex, nofollow">
        <title>Buku Tidak Ditemukan - IQRA' Society</title>
        <link rel="icon" type="image/png" href="/asset/img/favicon.png">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
        <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    </head>
    <body class="bg-gray-50 flex items-center justify-center min-h-screen p-4 text-gray-800">
        <main class="max-w-md w-full bg-white rounded-3xl p-8 text-center shadow-xl border border-gray-100">
            <div class="w-20 h-20 bg-red-50 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6 text-3xl">
                <i class="fa-solid fa-book-bookmark" aria-hidden="true"></i>
            </div>
            <h1 class="text-xl font-bold text-gray-900 mb-2">Buku Tidak Ditemukan</h1>
            <p class="text-sm text-gray-600 mb-8 leading-relaxed">Buku atau e-book yang Anda cari mungkin tidak tersedia atau tautan tidak valid.</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="/buku" class="min-h-11 inline-flex items-center justify-center px-5 py-3 border border-emerald-800 text-emerald-800 hover:bg-emerald-50 rounded-xl text-sm font-bold transition">
                    Lihat Katalog Buku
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
$cover_url = !empty($buku['cover']) ? ((strpos($buku['cover'], 'http') === 0) ? $buku['cover'] : '/uploads/buku/' . rawurlencode(basename($buku['cover']))) : '';

// ===== Kepemilikan & tautan baca buku =====
// link_description berisi tautan baca (URL) untuk sebagian buku; tautan itu
// hanya boleh tampil ke pembeli, tidak sebagai teks deskripsi publik.
require_once __DIR__ . '/../includes/fulfillment_helper.php';
$buku_link = trim($buku['link_description'] ?? '');
$buku_url = filter_var($buku_link, FILTER_VALIDATE_URL) ? $buku_link : '';
$sudah_beli = false;
if ($is_logged_in && !empty($_SESSION['user_id'])) {
    $sudah_beli = ((float)$buku['price'] <= 0) || iqra_user_paid_item($conn, (int)$_SESSION['user_id'], 'buku', (int)$buku['id']);
}
$rekomendasi = [];
$rs = $conn->prepare("SELECT id, title, slug, cover, price FROM section_buku WHERE status='approved' AND id != ? ORDER BY id DESC LIMIT 3");
$rs->bind_param("i", $buku['id']); $rs->execute(); $rekomendasi = $rs->get_result()->fetch_all(MYSQLI_ASSOC); $rs->close();

$post_title = trim((string) ($buku['title'] ?? 'Detail Buku'));
$raw_desc = (!$buku_url && !empty($buku['link_description'])) ? (string) $buku['link_description'] : '';
$post_description = iqra_excerpt($raw_desc, 155, 'Koleksi buku ' . $post_title . ' di IQRA Society.');
$post_keywords = 'Buku Islam, Ebook Islam, ' . $post_title . ', IQRA Society';
$site_url = iqra_site_url();
$current_url = iqra_current_url('/buku/' . rawurlencode((string) ($buku['slug'] ?? '')));
$og_image_url = $cover_url !== '' ? iqra_abs_url($cover_url) : iqra_default_og_image();
$book_schema_json = iqra_json_ld([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Book',
            'name' => $post_title,
            'description' => $post_description,
            'url' => $current_url,
            'image' => $og_image_url,
            'bookFormat' => 'https://schema.org/EBook',
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) (float) ($buku['price'] ?? 0),
                'priceCurrency' => 'IDR',
                'availability' => 'https://schema.org/InStock',
                'url' => $current_url,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'IQRA Society',
                'url' => $site_url,
            ],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Buku', 'item' => $site_url . '/buku'],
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
    'title'        => $post_title . ' - IQRA Society',
    'description'  => $post_description,
    'keywords'     => $post_keywords,
    'canonical'    => $current_url,
    'og_type'      => 'book',
    'og_url'       => $current_url,
    'og_image'     => $og_image_url,
    'schema_json'  => $book_schema_json,
    'typography'   => true,
    'use_midtrans' => true,
    'active_nav'   => 'pustaka',
    'extra_head'   => $extra_head,
    'body_class'   => 'bg-gray-50 text-gray-800 antialiased w-full flex flex-col min-h-screen',
];

require_once __DIR__ . '/../includes/layout/head.php';
require_once __DIR__ . '/../includes/layout/navbar.php';
?>

<main id="main-content" class="flex-grow max-w-6xl mx-auto w-full py-8 md:py-12 px-4 md:px-6 flex flex-col lg:flex-row gap-8">
    <div class="w-full lg:w-2/3 space-y-8">
        <div class="space-y-4">
            <nav class="flex text-xs text-emerald-700 font-semibold mb-2" aria-label="Breadcrumb">
                <a href="/" class="hover:text-emerald-900">Beranda</a><span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <a href="/buku" class="hover:text-emerald-900">Buku</a><span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <span class="text-gray-600 truncate max-w-[200px] inline-block"><?= htmlspecialchars($buku['title']) ?></span>
            </nav>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 uppercase tracking-widest shadow-sm">
                <i class="fa-solid fa-book" aria-hidden="true"></i> Katalog Buku
            </span>
            <h1 class="text-3xl md:text-4xl font-extrabold font-zilla text-gray-900 leading-tight"><?= htmlspecialchars($buku['title']) ?></h1>
        </div>
        <?php if ($cover_url): ?>
        <div class="rounded-3xl overflow-hidden border border-gray-200 shadow-sm bg-emerald-50/40 w-full flex items-center justify-center p-6 sm:p-8">
            <div class="aspect-[3/4] w-full max-w-xs overflow-hidden rounded-2xl shadow-md bg-white flex items-center justify-center">
                <img src="<?= htmlspecialchars($cover_url, ENT_QUOTES, 'UTF-8') ?>"
                     alt="Cover <?= htmlspecialchars($post_title, ENT_QUOTES, 'UTF-8') ?>"
                     width="600"
                     height="800"
                     decoding="async"
                     class="w-full h-full object-contain">
            </div>
        </div>
        <?php endif; ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-8">
            <h2 class="text-sm font-bold text-gray-900 mb-4 flex items-center gap-2"><i class="fa-solid fa-align-left text-emerald-600" aria-hidden="true"></i> Deskripsi Buku</h2>
            <article class="prose prose-emerald max-w-none text-gray-700 leading-relaxed">
                <?php if ($buku_url): ?>
                <p class="text-gray-500 italic">Buku ini dibaca secara online. Tautan baca tersedia untuk pembeli melalui tombol <strong>Baca Buku</strong> setelah pembelian.</p>
                <?php elseif (!empty($buku['link_description'])): ?>
                <?= nl2br(htmlspecialchars($buku['link_description'])) ?>
                <?php else: ?>
                <p class="text-gray-500 italic">Deskripsi belum tersedia.</p>
                <?php endif; ?>
            </article>
        </div>
    </div>
    <div class="w-full lg:w-1/3 space-y-6"><div class="sticky top-28 space-y-6">
        <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-xl shadow-gray-100/50">
            <div class="text-center mb-6">
                <p class="text-xs font-bold text-gray-600 uppercase tracking-wider mb-2">Harga Buku</p>
                <p class="text-3xl font-black text-emerald-900 font-zilla"><?= $buku['price'] == 0 ? '<span class="text-emerald-700">GRATIS</span>' : 'Rp ' . number_format($buku['price'], 0, ',', '.') ?></p>
            </div>
            <?php if ($sudah_beli): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-sm text-center">
                <i class="fa-solid fa-circle-check text-emerald-600 text-lg" aria-hidden="true"></i>
                <p class="font-bold mt-1">Anda sudah memiliki buku ini</p>
            </div>
            <?php if ($buku_url): ?>
            <a href="<?= htmlspecialchars($buku_url) ?>" target="_blank" rel="noopener noreferrer" class="w-full min-h-11 flex items-center justify-center gap-2 bg-emerald-800 hover:bg-emerald-900 text-white font-bold text-sm py-3.5 rounded-xl transition shadow-md hover:shadow-lg mt-3">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i> Baca Buku
            </a>
            <?php else: ?>
            <p class="text-xs text-gray-600 text-center mt-3 leading-relaxed">Tautan baca buku ini belum disediakan oleh penerbit. Silakan hubungi admin agar akses Anda disiapkan.</p>
            <?php endif; ?>
            <?php elseif ($buku['price'] > 0): ?>
            <?php if ($is_logged_in): ?>
            <button type="button" onclick="beliItem('buku', <?= (int)$buku['id'] ?>)" class="w-full min-h-11 flex items-center justify-center gap-2 bg-amber-700 hover:bg-amber-800 text-white font-bold text-sm py-3.5 rounded-xl transition shadow-md hover:shadow-lg">
                <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> Beli Sekarang
            </button>
            <?php else: ?>
            <a href="/login" class="w-full min-h-11 flex items-center justify-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold text-sm py-3.5 rounded-xl transition">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Login untuk Membeli
            </a>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div></div>
</main>
<?php if (!empty($rekomendasi)): ?>
<section class="max-w-6xl mx-auto w-full px-4 md:px-6 mb-16"><div class="border-t border-gray-200 pt-12">
<h2 class="text-2xl font-bold font-zilla text-gray-900 mb-8 flex items-center gap-3"><i class="fa-solid fa-layer-group text-emerald-600" aria-hidden="true"></i> Rekomendasi Buku Lainnya</h2>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
<?php foreach ($rekomendasi as $item): ?>
<a href="/buku/<?= htmlspecialchars(rawurlencode((string) $item['slug']), ENT_QUOTES, 'UTF-8') ?>" class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition duration-300 flex flex-col group">
<div class="relative aspect-[3/4] bg-emerald-50/40 overflow-hidden flex items-center justify-center p-4">
<?php if(!empty($item['cover'])): ?><img src="/uploads/buku/<?= htmlspecialchars(rawurlencode(basename((string) $item['cover'])), ENT_QUOTES, 'UTF-8') ?>" alt="Cover <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" width="600" height="800" loading="lazy" decoding="async" class="w-full h-full object-contain drop-shadow group-hover:scale-105 transition duration-500"><?php else: ?><i class="fa-solid fa-book text-5xl text-gray-400" aria-hidden="true"></i><?php endif; ?>
</div><div class="p-6 flex-1 flex flex-col justify-between"><div><span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold mb-2.5 <?= $item['price'] == 0 ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>"><i class="fa-solid fa-tag" aria-hidden="true"></i> <?= $item['price'] == 0 ? 'GRATIS' : 'Rp ' . number_format($item['price'], 0, ',', '.') ?></span><h3 class="text-lg font-bold font-zilla text-gray-900 group-hover:text-emerald-700 transition line-clamp-2"><?= htmlspecialchars($item['title']) ?></h3></div></div>
</a>
<?php endforeach; ?>
</div></div></section>
<?php endif; ?>

<script>
const IQRA_CSRF_TOKEN = <?= json_encode(generate_csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
async function beliItem(type, id) {
    if (!confirm('Lanjutkan ke pembayaran?')) return;
    try {
        const res = await fetch('/payment/checkout.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': IQRA_CSRF_TOKEN
            },
            body: JSON.stringify({item_type: type, item_id: id})
        });
        const data = await res.json();
        if (data.success) {
            if (data.gateway === 'midtrans' && data.snap_token) {
                window.snap.pay(data.snap_token, {
                    onSuccess: () => { alert('Pembayaran berhasil!'); location.reload(); },
                    onPending: () => { alert('Menunggu pembayaran.'); },
                    onError: () => { alert('Pembayaran gagal.'); },
                    onClose: () => {}
                });
            } else if (data.gateway === 'tripay' && data.bayar_url) {
                window.location.href = data.bayar_url;
            }
        } else {
            alert(data.message || 'Gagal memproses pembayaran.');
        }
    } catch(e) { alert('Terjadi kesalahan jaringan.'); }
}
</script>
<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>