<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$username     = $_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User';
$user_email   = $_SESSION['email'] ?? '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function render_formatted_list($text, $type = 'bullet') {
    if (empty(trim($text))) {
        return '';
    }

    $lines = array_filter(explode("\n", str_replace("\r", "", $text)), 'trim');

    if (empty($lines)) {
        return '';
    }

    $output = '';

    if ($type === 'numbered') {
        $output .= '<ol class="space-y-2.5 list-none pl-0">';
        foreach ($lines as $idx => $line) {
            $clean_line = preg_replace('/^[\d\.\-\*\•\>\s]+/', '', trim($line));
            $output .= '<li class="flex items-start gap-3 p-4 bg-emerald-50/50 rounded-xl border border-emerald-100 hover:bg-emerald-50 transition text-sm">';
            $output .= '<span class="w-7 h-7 rounded-lg bg-emerald-600 text-white font-bold text-[13px] flex items-center justify-center shrink-0 mt-0.5 shadow-sm">' . ($idx + 1) . '</span>';
            $output .= '<span class="font-medium text-gray-800 leading-relaxed flex-1 pt-0.5">' . htmlspecialchars($clean_line) . '</span>';
            $output .= '</li>';
        }
        $output .= '</ol>';
    } else {
        $output .= '<ul class="space-y-3 list-none pl-0">';
        foreach ($lines as $line) {
            $clean_line = preg_replace('/^[\d\.\-\*\•\>\s]+/', '', trim($line));
            $output .= '<li class="flex items-start gap-3 text-sm text-gray-700 leading-relaxed bg-gray-50/50 p-3 rounded-xl border border-gray-100">';
            $output .= '<i class="fa-solid fa-circle-check text-emerald-600 text-base mt-0.5 shrink-0"></i>';
            $output .= '<span class="flex-1">' . htmlspecialchars($clean_line) . '</span>';
            $output .= '</li>';
        }
        $output .= '</ul>';
    }

    return $output;
}

function get_youtube_embed_url($url) {
    if (empty($url)) return false;
    
    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $matches)) {
        return 'https://www.youtube.com/embed/' . $matches[1];
    }
    
    return false;
}

$kelas = null;

if (isset($_GET['slug']) && !empty($_GET['slug'])) {
    $slug = trim($_GET['slug']);
    $stmt = $conn->prepare("SELECT k.*, u.fullname AS instructor_name, u.pendidikan, u.spesialisasi, u.aboutme, u.avatar AS instructor_avatar 
                            FROM section_kelas k 
                            LEFT JOIN users u ON k.instructor_id = u.id 
                            WHERE k.slug = ? AND k.status = 'approved' 
                            LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $slug);
        $stmt->execute();
        $kelas = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
} elseif (isset($_GET['id']) && filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT k.*, u.fullname AS instructor_name, u.pendidikan, u.spesialisasi, u.aboutme, u.avatar AS instructor_avatar 
                            FROM section_kelas k 
                            LEFT JOIN users u ON k.instructor_id = u.id 
                            WHERE k.id = ? AND k.status = 'approved' 
                            LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $kelas = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

if (!$kelas) {
    header("HTTP/1.0 404 Not Found");
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="robots" content="noindex, nofollow">
        <title>Kelas Tidak Ditemukan - IQRA' Society</title>
        <link rel="icon" type="image/png" href="/asset/img/favicon.png">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
        <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
    </head>
    <body class="bg-gray-50 flex items-center justify-center min-h-screen p-4 text-gray-800">
        <main class="max-w-md w-full bg-white rounded-3xl p-8 text-center shadow-xl border border-gray-100">
            <div class="w-20 h-20 bg-red-50 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6 text-3xl">
                <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
            </div>
            <h1 class="text-xl font-bold text-gray-900 mb-2">Kelas Tidak Ditemukan</h1>
            <p class="text-sm text-gray-600 mb-8 leading-relaxed">Kelas yang Anda cari mungkin belum disetujui, sudah ditutup, atau tautan tidak valid.</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                <a href="/kelas" class="min-h-11 inline-flex items-center justify-center px-5 py-3 border border-emerald-800 text-emerald-800 hover:bg-emerald-50 rounded-xl text-sm font-bold transition">
                    Lihat Katalog Kelas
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

// ===== Hak akses kelas untuk user yang login =====
require_once __DIR__ . '/../includes/fulfillment_helper.php';
require_once __DIR__ . '/../includes/avatar_helper.php';
$current_user_id = ($is_logged_in && !empty($_SESSION['user_id'])) ? (int)$_SESSION['user_id'] : 0;
$is_admin_preview = $is_logged_in && iqra_is_admin_role();
$sudah_terdaftar = $current_user_id ? iqra_kelas_enrolled($conn, $current_user_id, (int)$kelas['id']) : false;
$adalah_pengajar  = $current_user_id && (int)$kelas['instructor_id'] === $current_user_id;
$punya_akses = $adalah_pengajar || $is_admin_preview || $sudah_terdaftar
    || ($current_user_id && (float)$kelas['price'] > 0 && iqra_user_paid_item($conn, $current_user_id, 'kelas', (int)$kelas['id']));

// Sesi/materi kelas — dirender di panel akses sesuai hak akses user
$sessions_kelas = [];
$stmt_sesi = $conn->prepare("SELECT * FROM kelas_sessions WHERE kelas_id = ? ORDER BY urutan ASC, id ASC");
if ($stmt_sesi) {
    $kid = (int)$kelas['id'];
    $stmt_sesi->bind_param("i", $kid);
    $stmt_sesi->execute();
    $sessions_kelas = $stmt_sesi->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_sesi->close();
}
$sesi_gratis = array_values(array_filter($sessions_kelas, function ($s) { return (int)$s['is_free'] === 1; }));

$rekomendasi_kelas = [];
$current_id = (int)$kelas['id'];
$stmt_rek = $conn->prepare("SELECT k.*, u.fullname AS instructor_name, u.avatar AS instructor_avatar 
                            FROM section_kelas k 
                            LEFT JOIN users u ON k.instructor_id = u.id 
                            WHERE k.status = 'approved' AND k.id != ? 
                            ORDER BY k.id DESC LIMIT 3");
if ($stmt_rek) {
    $stmt_rek->bind_param("i", $current_id);
    $stmt_rek->execute();
    $res_rek = $stmt_rek->get_result();
    while ($row = $res_rek->fetch_assoc()) {
        $rekomendasi_kelas[] = $row;
    }
    $stmt_rek->close();
}

$raw_title = trim((string) ($kelas['title'] ?? 'Kelas Online'));
$raw_description = iqra_excerpt($kelas['content'] ?? '', 150, 'Ikuti kelas ' . $raw_title . ' bersama IQRA Society.');
$post_title = htmlspecialchars($raw_title, ENT_QUOTES, 'UTF-8');
$post_description = htmlspecialchars($raw_description, ENT_QUOTES, 'UTF-8');
$post_keywords = "Kelas Online, " . $post_title . ", IQRA Society, Edukasi Islam";

$site_url = iqra_site_url();
$current_url = iqra_current_url('/kelas/' . rawurlencode((string) ($kelas['slug'] ?? (int) ($kelas['id'] ?? 0))));
$og_image_url = !empty($kelas['preview_image']) ? iqra_abs_url((string) $kelas['preview_image']) : iqra_default_og_image();
$course_schema_json = iqra_json_ld([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Course',
            'name' => $raw_title,
            'description' => $raw_description,
            'url' => $current_url,
            'image' => $og_image_url,
            'provider' => [
                '@type' => 'Organization',
                'name' => 'IQRA Society',
                'url' => $site_url,
            ],
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kelas Online', 'item' => $site_url . '/kelas'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $raw_title, 'item' => $current_url],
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
    'title'           => $raw_title . ' - IQRA Society',
    'description'     => $raw_description,
    'keywords'        => 'Kelas Online, ' . $raw_title . ', IQRA Society, Edukasi Islam',
    'canonical'       => $current_url,
    'og_type'         => 'article',
    'og_url'          => $current_url,
    'og_image'        => $og_image_url,
    'schema_json'     => $course_schema_json,
    'typography'      => true,
    'use_midtrans'    => true,
    'active_nav'      => 'kelas',
    'footer_extra_pb' => true,
    'extra_head'      => $extra_head,
    'body_class'      => 'bg-gray-50 text-gray-800 antialiased w-full flex flex-col min-h-screen pb-24 lg:pb-0',
];

require_once __DIR__ . '/../includes/layout/head.php';
require_once __DIR__ . '/../includes/layout/navbar.php';
?>

<!-- ================= START MAIN CONTENT ================= -->
<!-- Banner Status Pendaftaran -->
    <?php if (!empty($_GET['status'])): ?>
    <div class="max-w-6xl mx-auto w-full px-4 md:px-6 pt-6">
        <?php if ($_GET['status'] === 'terdaftar'): ?>
        <div class="flex items-start gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-sm">
            <i class="fa-solid fa-circle-check mt-0.5"></i>
            <p><strong>Pendaftaran berhasil!</strong> Anda sudah terdaftar di kelas ini. Selamat belajar!</p>
        </div>
        <?php elseif ($_GET['status'] === 'sudah-terdaftar'): ?>
        <div class="flex items-start gap-3 bg-sky-50 border border-sky-200 text-sky-800 rounded-xl p-4 text-sm">
            <i class="fa-solid fa-circle-info mt-0.5"></i>
            <p>Anda sudah terdaftar di kelas ini sebelumnya.</p>
        </div>
        <?php elseif ($_GET['status'] === 'bayar'): ?>
        <div class="flex items-start gap-3 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 text-sm">
            <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
            <p>Kelas ini berbayar. Silakan selesaikan pembayaran melalui tombol <strong>Bayar</strong> untuk mendapatkan akses kelas.</p>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

<main id="main-content" class="flex-grow max-w-6xl mx-auto w-full py-8 md:py-12 px-4 md:px-6 flex flex-col lg:flex-row gap-8">
    
    <!-- LEFT SIDE / MAIN CONTENT BAR -->
    <div class="w-full lg:w-2/3 space-y-8">
        
        <!-- Breadcrumb & Judul -->
        <div class="space-y-4">
            <nav class="flex text-xs text-emerald-700 font-semibold mb-2" aria-label="Breadcrumb">
                <a href="/" class="hover:text-emerald-900">Beranda</a>
                <span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <a href="/kelas" class="hover:text-emerald-900">Kelas</a>
                <span class="mx-2 text-gray-300" aria-hidden="true">/</span>
                <span class="text-gray-600 truncate max-w-[200px] inline-block"><?= htmlspecialchars($kelas['title']) ?></span>
            </nav>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-widest shadow-sm">
                <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Program Kelas
            </span>
            
            <h1 class="text-3xl md:text-4xl font-extrabold font-zilla text-gray-900 leading-tight">
                <?= htmlspecialchars($kelas['title']) ?>
            </h1>
        </div>

        <!-- Thumbnail / Video Preview -->
        <?php if (!empty($kelas['preview_video']) || !empty($kelas['preview_image'])): ?>
            <div class="rounded-3xl overflow-hidden border border-gray-200 shadow-md bg-black w-full relative aspect-video">
                <?php if (!empty($kelas['preview_video'])): ?>
                    <?php $yt_embed = get_youtube_embed_url($kelas['preview_video']); ?>
                    <?php if ($yt_embed): ?>
                        <iframe src="<?= htmlspecialchars($yt_embed) ?>" class="w-full h-full border-0 absolute inset-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                    <?php else: ?>
                        <video controls class="w-full h-full absolute inset-0 bg-black">
                            <source src="<?= htmlspecialchars($kelas['preview_video']) ?>">
                            Browser Anda tidak mendukung pemutaran video.
                        </video>
                    <?php endif; ?>
                <?php else: ?>
                    <img src="<?= htmlspecialchars($kelas['preview_image']) ?>" alt="Pratinjau Materi" class="w-full h-full object-cover absolute inset-0">
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Ringkasan Mobile (Hidden di LG, Pindah ke Sidebar) -->
        <div class="lg:hidden grid grid-cols-2 gap-3 bg-white p-4 rounded-2xl border border-gray-100 shadow-sm">
            <div class="bg-gray-50 p-3 rounded-xl border border-gray-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
                <div>
                    <p class="text-[10px] text-gray-400 font-bold uppercase">Pertemuan</p>
                    <p class="text-sm font-bold text-gray-800"><?= (int)$kelas['session_count'] ?> Sesi</p>
                </div>
            </div>
            <div class="bg-emerald-50 p-3 rounded-xl border border-emerald-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-tag"></i>
                </div>
                <div>
                    <p class="text-[10px] text-emerald-800 font-bold uppercase">Biaya</p>
                    <p class="text-sm font-black text-emerald-900">
                        <?= $kelas['price'] == 0 ? 'GRATIS' : 'Rp ' . number_format($kelas['price'], 0, ',', '.') ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- Tab Navigasi Konten -->
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden" x-data="{ tab: 'deskripsi' }">
            <div class="flex border-b border-gray-100 overflow-x-auto no-scrollbar">
                <button @click="tab = 'deskripsi'" :class="{'border-emerald-600 text-emerald-800': tab === 'deskripsi', 'border-transparent text-gray-500 hover:text-gray-700': tab !== 'deskripsi'}" class="px-6 py-4 text-sm font-bold border-b-2 whitespace-nowrap transition">
                    <i class="fa-solid fa-book-open mr-2"></i> Deskripsi Kelas
                </button>
                <button @click="tab = 'silabus'" :class="{'border-emerald-600 text-emerald-800': tab === 'silabus', 'border-transparent text-gray-500 hover:text-gray-700': tab !== 'silabus'}" class="px-6 py-4 text-sm font-bold border-b-2 whitespace-nowrap transition">
                    <i class="fa-solid fa-list-ol mr-2"></i> Materi Silabus
                </button>
            </div>

            <!-- Tab Deskripsi -->
            <div x-show="tab === 'deskripsi'" x-transition class="p-6 md:p-8">
                <!-- Teks Preview (Benefit/Tujuan) jika ada -->
                <?php if (!empty($kelas['preview_content'])): ?>
                    <div class="mb-8 p-6 bg-emerald-50/50 rounded-2xl border border-emerald-100">
                        <h2 class="text-sm font-bold text-emerald-900 mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-bullseye text-emerald-600" aria-hidden="true"></i> Tujuan &amp; Manfaat Kelas
                        </h2>
                        <?= render_formatted_list($kelas['preview_content'], 'bullet') ?>
                    </div>
                <?php endif; ?>

                <!-- Konten Utama (Dari TinyMCE/Quill) -->
                <article class="prose prose-emerald max-w-none text-gray-700 leading-relaxed ql-editor">
                    <?php if (!empty($kelas['content'])): ?>
                        <?= $kelas['content'] ?>
                    <?php else: ?>
                        <p class="text-gray-500 italic">Deskripsi kelas belum diunggah.</p>
                    <?php endif; ?>
                </article>
            </div>

            <!-- Tab Silabus -->
            <div x-show="tab === 'silabus'" x-cloak x-transition class="p-6 md:p-8">
                <?php if (!empty($kelas['syllabus_breakdown'])): ?>
                    <h2 class="text-sm font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <i class="fa-solid fa-list-ol text-emerald-600" aria-hidden="true"></i> Rincian Pertemuan
                    </h2>
                    <?= render_formatted_list($kelas['syllabus_breakdown'], 'numbered') ?>
                <?php else: ?>
                    <div class="text-center py-10 bg-gray-50 rounded-xl border border-gray-100">
                        <i class="fa-regular fa-clipboard text-3xl text-gray-300 mb-3 block"></i>
                        <p class="text-sm text-gray-500">Rincian pertemuan silabus belum disusun oleh pengajar.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Panel Akses Kelas -->
        <?php if ($punya_akses || !empty($sesi_gratis)): ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 md:p-8" id="akses-kelas">
            <?php if ($is_admin_preview && !$adalah_pengajar && !$sudah_terdaftar): ?>
                <?= iqra_render_admin_preview_banner('Akses Materi Kelas') ?>
            <?php endif; ?>
            <h2 class="text-sm font-bold text-gray-900 mb-6 flex items-center gap-2">
                <i class="fa-solid <?= $punya_akses ? 'fa-lock-open' : 'fa-eye' ?> text-emerald-600" aria-hidden="true"></i> <?= $punya_akses ? 'Akses Kelas Anda' : 'Pratinjau Materi' ?>
            </h2>
            <?php if ($punya_akses && !empty($kelas['link_url']) && in_array($kelas['delivery_mode'], ['live', 'hybrid'], true)): ?>
            <a href="<?= htmlspecialchars($kelas['link_url']) ?>" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm py-3.5 px-4 rounded-xl transition shadow-md mb-6">
                <i class="fa-solid fa-video"></i> Gabung Kelas Live
            </a>
            <?php endif; ?>
            <?php $tampil_sesi = $punya_akses ? $sessions_kelas : $sesi_gratis; ?>
            <?php if (!empty($tampil_sesi)): ?>
            <div class="space-y-4">
                <?php foreach ($tampil_sesi as $s): ?>
                <div class="p-4 bg-gray-50/60 rounded-xl border border-gray-100">
                    <div class="flex items-center gap-2 mb-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full <?= $s['tipe'] === 'meeting' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700' ?>"><?= $s['tipe'] === 'meeting' ? 'Meeting' : 'Video' ?></span>
                        <?php if ((int)$s['is_free'] === 1): ?><span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">Pratinjau</span><?php endif; ?>
                        <?php if (!empty($s['durasi_menit'])): ?><span class="text-[11px] text-gray-400"><?= (int)$s['durasi_menit'] ?> menit</span><?php endif; ?>
                        <?php if ($s['tipe'] === 'meeting' && !empty($s['jadwal_mulai'])): ?><span class="text-[11px] text-gray-400"><?= htmlspecialchars(date('d M Y H:i', strtotime($s['jadwal_mulai']))) ?> WIB</span><?php endif; ?>
                    </div>
                    <p class="font-bold text-sm text-gray-900"><?= htmlspecialchars($s['judul']) ?></p>
                    <?php if (!empty($s['deskripsi'])): ?><p class="text-xs text-gray-500 mt-1 leading-relaxed"><?= nl2br(htmlspecialchars($s['deskripsi'])) ?></p><?php endif; ?>
                    <?php if ($s['tipe'] === 'video'): ?>
                        <?php $vurl = trim($s['video_url'] ?? ''); $yt = $vurl ? get_youtube_embed_url($vurl) : false; ?>
                        <?php if ($yt): ?>
                        <div class="aspect-video mt-3 rounded-xl overflow-hidden bg-black"><iframe src="<?= htmlspecialchars($yt) ?>" class="w-full h-full border-0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
                        <?php elseif ($vurl): ?>
                        <a href="<?= htmlspecialchars($vurl) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 mt-3 text-sm font-bold text-emerald-700 hover:text-emerald-900"><i class="fa-solid fa-circle-play"></i> Tonton Video</a>
                        <?php elseif (!empty($s['video_file'])): ?>
                        <video controls class="w-full mt-3 rounded-xl bg-black"><source src="/uploads/kelas/<?= htmlspecialchars($s['video_file']) ?>"></video>
                        <?php endif; ?>
                    <?php elseif ($punya_akses && !empty($s['meeting_url'])): ?>
                        <a href="<?= htmlspecialchars($s['meeting_url']) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 mt-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2.5 rounded-lg transition"><i class="fa-solid fa-video"></i> Gabung Meeting<?= !empty($s['meeting_platform']) ? ' (' . htmlspecialchars(ucfirst($s['meeting_platform'])) . ')' : '' ?></a>
                        <?php if (!empty($s['meeting_id']) || !empty($s['meeting_pass'])): ?>
                        <p class="text-xs text-gray-500 mt-2"><?php if (!empty($s['meeting_id'])): ?>Meeting ID: <strong><?= htmlspecialchars($s['meeting_id']) ?></strong><?php endif; ?><?php if (!empty($s['meeting_pass'])): ?> &bull; Passcode: <strong><?= htmlspecialchars($s['meeting_pass']) ?></strong><?php endif; ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php elseif ($punya_akses): ?>
            <p class="text-sm text-gray-500 leading-relaxed">Akses Anda sudah aktif. Materi kelas belum ditambahkan oleh pengajar &mdash; sesi akan tampil di sini begitu tersedia.</p>
            <?php endif; ?>
            <?php if (!$punya_akses): ?>
            <p class="text-xs text-gray-400 mt-5">Ini pratinjau gratis. Daftar atau selesaikan pembayaran untuk membuka semua materi kelas.</p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </div>

    <!-- RIGHT SIDE / SIDEBAR WIDGET -->
    <div class="w-full lg:w-1/3 space-y-6">
        
        <!-- Sticky Wrapper untuk Sidebar -->
        <div class="sticky top-28 space-y-6">
            
            <!-- Widget Pembelian Kelas (Desktop) -->
            <div class="hidden lg:block bg-white rounded-3xl p-6 border border-gray-100 shadow-xl shadow-gray-100/50">
                <div class="text-center mb-6">
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Biaya Pendaftaran</p>
                    <p class="text-3xl font-black text-emerald-900 font-zilla">
                        <?= $kelas['price'] == 0 ? '<span class="text-emerald-600">GRATIS</span>' : 'Rp ' . number_format($kelas['price'], 0, ',', '.') ?>
                    </p>
                </div>

                <div class="space-y-4 mb-6">
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fa-solid fa-calendar-days w-5 text-center text-blue-500"></i>
                        <span>Total <strong><?= (int)$kelas['session_count'] ?></strong> Sesi Pembelajaran</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fa-solid fa-video w-5 text-center text-red-500"></i>
                        <span>Akses Zoom/Meet Eksternal</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fa-solid fa-certificate w-5 text-center text-amber-500"></i>
                        <span>E-Sertifikat Kelulusan</span>
                    </div>
                </div>

                <?php if ($punya_akses): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 text-sm text-center">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                    <p class="font-bold mt-1"><?= ($is_admin_preview && !$adalah_pengajar && !$sudah_terdaftar) ? 'Mode Preview Admin (Akses Baca Materi)' : ($adalah_pengajar ? 'Anda pengajar kelas ini' : 'Anda sudah memiliki akses kelas ini') ?></p>
                    <a href="#akses-kelas" class="inline-flex items-center gap-2 mt-3 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs px-4 py-2.5 rounded-lg transition"><i class="fa-solid fa-play"></i> Lihat Materi Kelas</a>
                </div>
                <?php else: ?>
                <?php if ($kelas['price'] > 0): ?>
                    <?php if ($is_logged_in): ?>
                    <button onclick="beliItem('kelas', <?= (int)$kelas['id'] ?>)" class="flex w-full items-center justify-center gap-2 bg-amber-700 hover:bg-amber-800 text-white font-bold text-sm py-4 rounded-xl transition shadow-md hover:shadow-lg mb-3">
                        <i class="fa-solid fa-credit-card"></i> Bayar Rp <?= number_format($kelas['price'], 0, ',', '.') ?>
                    </button>
                    <?php else: ?>
                    <a href="/login" class="flex w-full items-center justify-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-sm py-4 rounded-xl transition mb-3">
                        <i class="fa-solid fa-right-to-bracket"></i> Login untuk Membayar
                    </a>
                    <?php endif; ?>
                <?php endif; ?>
                <form action="/daftar_kelas.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="kelas_id" value="<?= (int)$kelas['id'] ?>">
                    <button type="submit" class="flex w-full items-center justify-center gap-2 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm py-4 rounded-xl transition shadow-md hover:shadow-lg">
                        Daftar Kelas Sekarang <i class="fa-solid fa-arrow-right ml-1"></i>
                    </button>
                </form>
                <?php endif; ?>
            </div>

            <!-- Widget Profil Pengajar -->
            <div class="bg-white rounded-3xl p-6 border border-gray-100 shadow-sm text-center">
                <p class="text-xs font-bold text-gray-600 uppercase tracking-wider mb-4 text-left">Tentang Pengajar</p>
                
                <div class="relative w-24 h-24 mx-auto mb-4">
                    <?php if (!empty($kelas['instructor_avatar'])): ?>
                        <img src="/uploads/avatars/<?= htmlspecialchars($kelas['instructor_avatar']) ?>" alt="<?= htmlspecialchars($kelas['instructor_name']) ?>" width="96" height="96" class="w-full h-full aspect-square rounded-full object-cover object-top border-4 border-emerald-50 shadow-md">
                    <?php else: ?>
                        <div class="w-full h-full rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-black text-3xl border-4 border-emerald-50 shadow-md">
                            <?= strtoupper(substr($kelas['instructor_name'] ?? 'P', 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="absolute bottom-0 right-0 bg-blue-600 w-6 h-6 rounded-full flex items-center justify-center text-white text-[10px] border-2 border-white shadow-sm" title="Verified Instructor">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </div>
                </div>

                <h2 class="text-base font-bold text-gray-900 font-zilla"><?= htmlspecialchars($kelas['instructor_name'] ?? 'Pengajar Umum') ?></h2>
                
                <?php if (!empty($kelas['spesialisasi']) || !empty($kelas['pendidikan'])): ?>
                    <div class="flex flex-col items-center gap-1 mt-2 mb-3">
                        <?php if (!empty($kelas['spesialisasi'])): ?>
                            <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full"><?= htmlspecialchars($kelas['spesialisasi']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($kelas['pendidikan'])): ?>
                            <span class="text-xs font-semibold text-blue-700"><?= htmlspecialchars($kelas['pendidikan']) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <p class="text-xs text-gray-500 leading-relaxed pt-2 border-t border-gray-100">
                    <?= !empty($kelas['aboutme']) ? nl2br(htmlspecialchars($kelas['aboutme'])) : 'Pengajar profesional dan tersertifikasi yang aktif membimbing proses pembelajaran di IQRA Society.' ?>
                </p>
            </div>
            
        </div>
    </div>
</main>
<!-- ================= END MAIN CONTENT ================= -->

<!-- ================= REKOMENDASI SECTION ================= -->
<?php if (!empty($rekomendasi_kelas)): ?>
<section class="max-w-6xl mx-auto w-full px-4 md:px-6 mb-16">
    <div class="border-t border-gray-200 pt-12">
        <h2 class="text-2xl font-bold font-zilla text-gray-900 mb-8 flex items-center gap-3">
            <i class="fa-solid fa-layer-group text-emerald-600"></i> Rekomendasi Kelas Lainnya
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($rekomendasi_kelas as $item): ?>
                <?php $url_link = !empty($item['slug']) ? "/kelas/" . rawurlencode($item['slug']) : "/kelas/" . (int)$item['id']; ?>
                
                <a href="<?= $url_link ?>" class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition duration-300 flex flex-col group">
                    <div class="relative aspect-video bg-emerald-50 overflow-hidden">
                        <?php if(!empty($item['preview_image'])): ?>
                            <img src="<?= htmlspecialchars($item['preview_image']) ?>" alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" width="800" height="450" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-emerald-900 text-white/30">
                                <i class="fa-solid fa-book-open-reader text-6xl" aria-hidden="true"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold mb-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full <?= $item['price'] == 0 ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                    <i class="fa-solid fa-tag" aria-hidden="true"></i> <?= $item['price'] == 0 ? 'GRATIS' : 'Rp ' . number_format($item['price'], 0, ',', '.') ?>
                                </span>
                                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 px-2.5 py-1 rounded-full">
                                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> <?= (int)$item['session_count'] ?> Pertemuan
                                </span>
                            </div>
                            <h3 class="text-lg font-bold font-zilla text-gray-900 group-hover:text-emerald-700 transition line-clamp-2 leading-snug mb-4">
                                <?= htmlspecialchars($item['title']) ?>
                            </h3>
                        </div>
                        
                        <div class="flex items-center gap-3 pt-4 border-t border-gray-100 mt-auto">
                            <?php if (!empty($item['instructor_avatar'])): ?>
                                <img src="/uploads/avatars/<?= htmlspecialchars($item['instructor_avatar']) ?>" alt="<?= htmlspecialchars($item['instructor_name'] ?? 'Tutor', ENT_QUOTES, 'UTF-8') ?>" width="32" height="32" loading="lazy" decoding="async" class="w-8 h-8 aspect-square rounded-full object-cover object-top">
                            <?php else: ?>
                                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs font-bold">
                                    <?= strtoupper(substr($item['instructor_name'] ?? 'T', 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <span class="text-xs font-medium text-gray-700 truncate"><?= htmlspecialchars($item['instructor_name'] ?? 'Tutor IQRA') ?></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ================= MOBILE STICKY BOTTOM ACTION BAR ================= -->
<div class="lg:hidden fixed bottom-0 left-0 right-0 bg-white/95 backdrop-blur-md border-t border-gray-200 p-4 z-50 shadow-[0_-4px_10px_rgba(0,0,0,0.05)]">
    <div class="flex items-center justify-between gap-4 max-w-4xl mx-auto">
        <div class="hidden sm:block">
            <p class="text-[10px] text-gray-500 font-bold uppercase tracking-wide">Biaya Pendaftaran</p>
            <p class="text-base font-black text-emerald-900 font-zilla">
                <?= $kelas['price'] == 0 ? 'GRATIS' : 'Rp ' . number_format($kelas['price'], 0, ',', '.') ?>
            </p>
        </div>

        <?php if ($punya_akses): ?>
            <a href="#akses-kelas" class="flex-1 w-full inline-flex items-center justify-center gap-2 bg-emerald-700 active:bg-emerald-800 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-md transition">
                <i class="fa-solid fa-play"></i> Lihat Materi Kelas
            </a>
        <?php elseif ($kelas['price'] > 0): ?>
            <?php if ($is_logged_in): ?>
            <button onclick="beliItem('kelas', <?= (int)$kelas['id'] ?>)" class="flex-1 w-full inline-flex items-center justify-center gap-2 bg-amber-700 hover:bg-amber-800 active:bg-amber-800 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-md transition">
                <i class="fa-solid fa-credit-card"></i> Bayar Rp <?= number_format($kelas['price'], 0, ',', '.') ?>
            </button>
            <?php else: ?>
            <a href="/login" class="flex-1 w-full inline-flex items-center justify-center gap-2 bg-gray-100 active:bg-gray-200 text-gray-700 font-bold text-sm py-3.5 px-4 rounded-xl transition">
                <i class="fa-solid fa-right-to-bracket"></i> Login untuk Membayar
            </a>
            <?php endif; ?>
        <?php else: ?>
        <form action="/daftar_kelas.php" method="POST" class="flex-1 w-full">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="kelas_id" value="<?= (int)$kelas['id'] ?>">
            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-emerald-700 active:bg-emerald-800 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-md transition">
                Daftar Kelas Sekarang <i class="fa-solid fa-arrow-right-to-bracket"></i>
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
async function beliItem(type, id) {
    if (!confirm('Lanjutkan ke pembayaran?')) return;
    try {
        const res = await fetch('/payment/checkout.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/json'},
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