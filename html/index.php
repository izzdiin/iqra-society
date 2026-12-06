<?php
require_once __DIR__ . '/includes/auth_middleware.php';

$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;

$quote_text   = "Sebaik-baik manusia adalah yang paling bermanfaat bagi manusia lainnya.";
$quote_source = "HR. Ahmad";
$query_quote  = "SELECT quote_text, source FROM section_quotes WHERE is_active = 1 ORDER BY id DESC LIMIT 1";
$res_quote    = $conn->query($query_quote);
if ($res_quote && $res_quote->num_rows > 0) {
    $row_quote    = $res_quote->fetch_assoc();
    $quote_text   = $row_quote['quote_text'];
    $quote_source = $row_quote['source'];
}

$about_content = "IQRA' Society adalah komunitas pendidikan Islam yang berfokus pada pembelajaran, diskusi, literasi, dan pengembangan masyarakat melalui ilmu yang bermanfaat.";
$stmt_about = $conn->prepare("SELECT content FROM section_about LIMIT 1");
if ($stmt_about) {
    $stmt_about->execute();
    $res_about = $stmt_about->get_result();
    if ($row_about = $res_about->fetch_assoc()) {
        if (!empty(trim((string) $row_about['content']))) {
            $plain_text = strip_tags((string) preg_replace('/<\/(p|div|li|h[1-6])>|<br\s*\/?>/i', ' ', (string) $row_about['content']));
            $clean_text = trim((string) preg_replace('/\s+/', ' ', $plain_text));
            if (mb_strlen($clean_text, 'UTF-8') > 250) {
                $about_content = mb_substr($clean_text, 0, 250, 'UTF-8') . '...';
            } else {
                $about_content = $clean_text;
            }
        }
    }
    $stmt_about->close();
}

$query_buku  = "SELECT id, title, slug, cover, price FROM section_buku WHERE status = 'approved' ORDER BY id DESC LIMIT 8";
$result_buku = mysqli_query($conn, $query_buku);

$query_kelas  = "SELECT k.id, k.title, k.slug, k.session_count, k.price, u.fullname AS instructor_name
                 FROM section_kelas k
                 LEFT JOIN users u ON k.instructor_id = u.id
                 WHERE k.status = 'approved'
                 ORDER BY k.id DESC LIMIT 8";
$result_kelas = mysqli_query($conn, $query_kelas);

$query_pengurus  = "SELECT id, username, fullname, spesialisasi, avatar FROM users ORDER BY id ASC LIMIT 8";
$result_pengurus = mysqli_query($conn, $query_pengurus);

$query_kegiatan  = "SELECT id, title, slug, event_date, location, category, image, created_at
                    FROM section_kegiatan
                    WHERE status = 'approved'
                    ORDER BY event_date DESC
                    LIMIT 5";
$result_kegiatan = mysqli_query($conn, $query_kegiatan);

$query_program = $conn->query("SELECT id, title, description FROM section_program WHERE is_active = 1 ORDER BY id ASC");

if (!function_exists('get_program_icon')) {
    function get_program_icon(string $title): string {
        $t = strtolower($title);
        return match (true) {
            str_contains($t, 'pengajian') => 'fa-book-open-reader',
            str_contains($t, 'diskusi')   => 'fa-comments',
            str_contains($t, 'komunitas') => 'fa-people-group',
            str_contains($t, 'kelas')     => 'fa-display',
            str_contains($t, 'tematik')   => 'fa-file-pen',
            str_contains($t, 'digital')   => 'fa-globe',
            default                       => 'fa-layer-group',
        };
    }
}

$page_title       = "IQRA Society - Membangun Generasi Cinta Ilmu dan Al-Qur'an";
$page_description = "IQRA Society adalah wadah edukasi Islam, pembelajaran Al-Qur'an, kelas online keislaman, serta literasi buku-buku Islam bermutu untuk mencetak generasi Qur'ani.";
$page_keywords    = "IQRA Society, Belajar Al Quran, Kelas Islam Online, Buku Islam, Komunitas Muslim, Literasi Islam";

$layout_config = [
    'title'        => $page_title,
    'description'  => $page_description,
    'keywords'     => $page_keywords,
    'active_nav'   => 'beranda',
    'use_swiper'   => true,
    'use_midtrans' => true,
    'body_class'   => 'bg-white text-gray-800 antialiased w-full flex flex-col min-h-screen',
];

require_once __DIR__ . '/includes/layout/head.php';
require_once __DIR__ . '/includes/layout/navbar.php';
?>

<main id="main-content" class="flex-grow">

<!-- 1. HERO SECTION WITH STATS OVERLAP -->
<section id="beranda" class="relative bg-white pt-6 pb-12 overflow-hidden">
    <div class="absolute top-0 right-0 h-64 sm:h-80 lg:h-auto lg:bottom-16 w-full lg:w-3/5 z-0 pointer-events-none">
        <img src="/asset/img/liko.jpg"
             alt="Komunitas IQRA' Society"
             width="1672"
             height="941"
             loading="eager"
             fetchpriority="high"
             decoding="sync"
             class="w-full h-full object-cover object-center">
        <div class="absolute inset-0 bg-gradient-to-b from-white/95 via-white/85 to-white lg:bg-gradient-to-r lg:from-white lg:via-white/65 lg:to-transparent"></div>
        <div class="absolute top-0 inset-x-0 h-20 bg-gradient-to-b from-white to-transparent"></div>
        <div class="absolute bottom-0 inset-x-0 h-24 bg-gradient-to-t from-white via-white/70 to-transparent"></div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-8 min-h-[360px] lg:min-h-[440px]">
            <div class="lg:col-span-7 pt-8 sm:pt-12 lg:pt-8">
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-gray-900 leading-[1.15] tracking-tight">
                    Membangun Generasi yang Cinta Ilmu dan <span class="text-emerald-700">Al-Qur'an</span>
                </h1>

                <p class="mt-5 text-sm sm:text-base text-gray-600 max-w-xl leading-relaxed">
                    <?= htmlspecialchars($about_content, ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3 sm:gap-4">
                    <a href="/register" class="min-h-11 bg-emerald-800 hover:bg-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 text-white font-bold text-xs sm:text-sm px-5 sm:px-6 py-3.5 rounded-xl shadow-md transition inline-flex items-center gap-2.5">
                        <i class="fa-solid fa-user-plus text-xs" aria-hidden="true"></i>
                        <span>Gabung Komunitas</span>
                    </a>
                    <a href="#donasi" class="min-h-11 bg-white hover:bg-emerald-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 text-emerald-800 font-bold text-xs sm:text-sm px-5 sm:px-6 py-3.5 rounded-xl border border-emerald-800/40 shadow-sm transition inline-flex items-center gap-2.5">
                        <span>Donasi Sekarang</span>
                        <i class="fa-regular fa-heart text-xs" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- STATS STRIP -->
        <div class="mt-10 lg:mt-12 relative z-20">
            <div class="bg-white rounded-2xl sm:rounded-3xl shadow-xl border border-gray-100 p-6 sm:p-8 grid grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8 divide-y sm:divide-y-0 sm:divide-x divide-gray-100">
                <div class="flex items-center gap-4 pt-4 sm:pt-0 sm:pl-4 first:pl-0 first:pt-0">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl shrink-0">
                        <i class="fa-solid fa-users" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-none">450+</p>
                        <p class="text-xs text-gray-600 font-medium mt-1">Anggota Komunitas</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-4 sm:pt-0 sm:pl-6">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl shrink-0">
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-none">35+</p>
                        <p class="text-xs text-gray-600 font-medium mt-1">Buku Diterbitkan</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-4 sm:pt-0 sm:pl-6">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl shrink-0">
                        <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-none">120+</p>
                        <p class="text-xs text-gray-600 font-medium mt-1">Kegiatan Terlaksana</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 pt-4 sm:pt-0 sm:pl-6">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-2xl shrink-0">
                        <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                    </div>
                    <div>
                        <p class="text-xl sm:text-2xl font-extrabold text-gray-900 leading-none">18+</p>
                        <p class="text-xs text-gray-600 font-medium mt-1">Kelas Online</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. SECTION PROGRAM KAMI -->
<section id="program" class="pt-6 pb-8 bg-gray-50 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="text-xs font-extrabold text-primary tracking-widest uppercase">PROGRAM KAMI</span>
        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 mt-2 mb-8 leading-tight">
            Wadah untuk Belajar, Berbagi,<br class="hidden sm:inline"> dan Berdampak untuk Umat
        </h2>

        <div class="swiper programSwiper !overflow-visible pb-6 lg:!pb-0">
            <div class="swiper-wrapper lg:!transform-none lg:!grid lg:grid-cols-3 xl:grid-cols-6 lg:gap-4">
                <?php if ($query_program && $query_program->num_rows > 0): ?>
                    <?php while ($row = $query_program->fetch_assoc()): ?>
                        <div class="swiper-slide h-auto lg:!w-auto lg:!mr-0">
                            <div class="bg-white p-6 rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition text-center h-full flex flex-col items-center justify-start">
                                <div class="w-14 h-14 rounded-xl bg-emerald-50 text-primary flex items-center justify-center text-2xl mb-4">
                                    <i class="fa-solid <?= get_program_icon((string) $row['title']) ?>" aria-hidden="true"></i>
                                </div>
                                <h3 class="text-sm font-bold text-primary mb-2"><?= htmlspecialchars((string) $row['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="text-xs text-gray-600 leading-relaxed"><?= htmlspecialchars((string) $row['description'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="w-full py-8 text-center text-gray-500 text-xs">
                        Belum ada data program yang aktif.
                    </div>
                <?php endif; ?>
            </div>
            <div class="swiper-pagination program-pagination lg:!hidden"></div>
        </div>
    </div>
</section>

<!-- 3. BANNER QUOTE -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6">
    <div class="bg-[#053c2e] rounded-3xl overflow-hidden shadow-xl grid grid-cols-1 md:grid-cols-12 items-center min-h-[200px]">
        <div class="md:col-span-4 aspect-[16/10] md:aspect-auto md:h-full relative overflow-hidden">
            <img src="https://images.unsplash.com/photo-1609599006353-e629aaabfeae?auto=format&fit=crop&w=800&q=80"
                 alt="Al-Qur'an dan Lentera"
                 width="800"
                 height="500"
                 loading="lazy"
                 decoding="async"
                 class="w-full h-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-[#053c2e]/40 to-[#053c2e] hidden md:block"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#053c2e] via-transparent to-transparent md:hidden"></div>
        </div>

        <div class="md:col-span-8 p-6 sm:p-8 md:p-10 text-white relative flex flex-col justify-between h-full">
            <div class="text-emerald-300 font-serif text-5xl leading-none mb-1 select-none opacity-80" aria-hidden="true">&ldquo;</div>
            <div class="pl-2 sm:pl-4">
                <p class="text-lg sm:text-xl md:text-2xl font-serif tracking-wide leading-relaxed text-gray-100">
                    <?= htmlspecialchars($quote_text, ENT_QUOTES, 'UTF-8') ?>
                </p>
                <p class="text-emerald-200 text-xs sm:text-sm font-sans mt-3 font-medium">
                    &mdash; <?= htmlspecialchars($quote_source, ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="text-emerald-300 font-serif text-5xl leading-none text-right select-none opacity-80 mt-1" aria-hidden="true">&rdquo;</div>
        </div>
    </div>
</section>

<!-- 4. SECTION KEGIATAN TERBARU -->
<section id="kegiatan" class="pt-6 pb-8 bg-white overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-6 gap-4">
            <div>
                <span class="text-xs font-extrabold text-primary tracking-widest uppercase bg-emerald-100/70 px-3 py-1 rounded-full">KEGIATAN TERBARU</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2">Aktivitas dan Kegiatan Kami</h2>
            </div>
            <a href="/kegiatan" class="text-primary hover:text-primary-dark font-bold text-sm inline-flex items-center gap-2 min-h-10">
                <span>Lihat Semua Kegiatan</span>
                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
            </a>
        </div>

        <div class="swiper kegiatanSwiper overflow-hidden pb-8 lg:!pb-0">
            <div class="swiper-wrapper lg:!transform-none lg:!grid lg:grid-cols-3 xl:grid-cols-5 lg:gap-6">
                <?php if ($result_kegiatan && mysqli_num_rows($result_kegiatan) > 0): ?>
                    <?php while ($kegiatan = mysqli_fetch_assoc($result_kegiatan)): ?>
                        <?php
                            $timestamp   = strtotime((string) ($kegiatan['event_date'] ?? $kegiatan['created_at']));
                            $day         = date('d', $timestamp);
                            $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                            $month       = $month_names[(int) date('n', $timestamp) - 1];

                            $keg_img = basename(trim((string) ($kegiatan['image'] ?? '')));
                            if ($keg_img !== '') {
                                $src_image = '/uploads/kegiatan/' . rawurlencode($keg_img);
                            } else {
                                $src_image = 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=800&q=80';
                            }

                            $loc        = strtolower((string) ($kegiatan['location'] ?? ''));
                            $icon_class = 'fa-solid fa-location-dot text-primary';
                            if (str_contains($loc, 'zoom') || str_contains($loc, 'online')) {
                                $icon_class = 'fa-solid fa-video text-primary';
                            } elseif (str_contains($loc, 'youtube') || str_contains($loc, 'live')) {
                                $icon_class = 'fa-brands fa-youtube text-red-600';
                            }

                            $keg_href = '/kegiatan/' . rawurlencode((string) ($kegiatan['slug'] ?? $kegiatan['id']));
                        ?>
                        <a href="<?= htmlspecialchars($keg_href, ENT_QUOTES, 'UTF-8') ?>" class="swiper-slide h-auto block min-w-0">
                            <article class="bg-white rounded-2xl border border-gray-100 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col h-full min-w-0">
                                <div class="relative aspect-[4/3] bg-emerald-50 overflow-hidden shrink-0">
                                    <img src="<?= htmlspecialchars($src_image, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars((string) $kegiatan['title'], ENT_QUOTES, 'UTF-8') ?>"
                                         width="800"
                                         height="600"
                                         loading="lazy"
                                         decoding="async"
                                         class="w-full h-full object-cover object-center">

                                    <div class="absolute top-3 right-3 bg-white/95 backdrop-blur px-2.5 py-1 rounded-lg text-center shadow-md">
                                        <span class="block text-xs font-extrabold text-gray-900"><?= $day ?></span>
                                        <span class="block text-[11px] font-bold text-primary uppercase"><?= $month ?></span>
                                    </div>
                                </div>
                                <div class="p-4 flex-1 flex flex-col justify-between min-w-0">
                                    <div class="min-w-0">
                                        <h3 class="font-bold text-gray-900 text-sm mb-2 line-clamp-2 leading-snug" title="<?= htmlspecialchars((string) $kegiatan['title'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars((string) $kegiatan['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </h3>
                                        <p class="text-xs text-gray-600 flex items-center gap-1.5 mb-3 min-w-0">
                                            <i class="<?= $icon_class ?> text-xs shrink-0" aria-hidden="true"></i>
                                            <span class="truncate"><?= htmlspecialchars((string) ($kegiatan['location'] ?? 'Online'), ENT_QUOTES, 'UTF-8') ?></span>
                                        </p>
                                    </div>
                                    <div>
                                        <span class="inline-block bg-emerald-50 text-primary text-xs font-bold px-2.5 py-1 rounded-md">
                                            <?= htmlspecialchars((string) ($kegiatan['category'] ?? 'Umum'), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                </div>
                            </article>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full py-8 text-center">
                        <p class="text-xs text-gray-500 italic">Belum ada kegiatan terbaru yang tersedia.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="swiper-pagination kegiatan-pagination lg:!hidden"></div>
        </div>
    </div>
</section>

<!-- 5. SECTION BUKU & KELAS -->
<section id="buku" class="pt-6 pb-6 bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8 items-stretch">

            <!-- Panel Buku -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 lg:p-7 shadow-sm border border-gray-100 relative flex flex-col min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 mb-5 sm:mb-6">
                    <div class="min-w-0">
                        <span class="text-xs font-extrabold text-primary tracking-wider uppercase">
                            ILMU UNTUK KEBAIKAN
                        </span>
                        <h2 class="text-xl font-extrabold text-gray-900 mt-1 leading-tight">
                            Ilmu yang Ditulis dan Diajarkan
                        </h2>
                    </div>

                    <a href="/buku"
                       class="text-xs font-bold text-primary hover:underline inline-flex items-center gap-1 shrink-0 self-start sm:self-auto mt-1 min-h-9"
                       aria-label="Lihat semua buku">
                        <span>Lihat Semua Buku</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="relative min-w-0">
                    <div class="swiper bukuSwiper !px-1">
                        <div class="swiper-wrapper">
                            <?php if ($result_buku && mysqli_num_rows($result_buku) > 0): ?>
                                <?php while ($buku = mysqli_fetch_assoc($result_buku)): ?>
                                    <?php
                                        $bukuTitle = htmlspecialchars(trim((string) ($buku['title'] ?? 'Buku')), ENT_QUOTES, 'UTF-8');
                                        $coverRaw = basename(trim((string) ($buku['cover'] ?? '')));
                                        $allowedCoverExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                                        $coverExtension = strtolower(pathinfo($coverRaw, PATHINFO_EXTENSION));
                                        $bukuCover = ($coverRaw !== '' && in_array($coverExtension, $allowedCoverExtensions, true)) ? $coverRaw : '';
                                        $bukuHref = '/buku/' . rawurlencode((string) ($buku['slug'] ?? $buku['id']));
                                    ?>
                                    <a href="<?= htmlspecialchars($bukuHref, ENT_QUOTES, 'UTF-8') ?>" class="swiper-slide min-w-0 block">
                                        <article class="flex flex-col h-full min-w-0">
                                            <div class="aspect-[3/4] rounded-2xl shadow-sm relative overflow-hidden border border-gray-100 bg-emerald-50/40 p-2 flex items-center justify-center">
                                                <?php if ($bukuCover !== ''): ?>
                                                    <img src="/uploads/buku/<?= htmlspecialchars(rawurlencode($bukuCover), ENT_QUOTES, 'UTF-8') ?>"
                                                         alt="Cover <?= $bukuTitle ?>"
                                                         width="600"
                                                         height="800"
                                                         loading="lazy"
                                                         decoding="async"
                                                         class="w-full h-full object-contain">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex items-center justify-center text-gray-500 text-xs text-center px-2">
                                                        Cover tidak tersedia
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <div class="mt-3 min-w-0">
                                                <h3 class="text-xs font-bold text-gray-900 leading-tight truncate" title="<?= $bukuTitle ?>">
                                                    <?= $bukuTitle ?>
                                                </h3>
                                            </div>
                                        </article>
                                    </a>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="swiper-slide">
                                    <div class="py-8 text-center">
                                        <p class="text-xs text-gray-500 italic">Belum ada data buku.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="button"
                            class="buku-prev-btn absolute left-0 sm:-left-2 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white shadow-lg border border-gray-100 flex items-center justify-center text-gray-700 hover:text-primary transition-all duration-200 disabled:opacity-30 disabled:cursor-not-allowed"
                            aria-label="Buku sebelumnya">
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </button>

                    <button type="button"
                            class="buku-next-btn absolute right-0 sm:-right-2 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white shadow-lg border border-gray-100 flex items-center justify-center text-gray-700 hover:text-primary transition-all duration-200 disabled:opacity-30 disabled:cursor-not-allowed"
                            aria-label="Buku berikutnya">
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Panel Kelas -->
            <div id="kelas" class="bg-white rounded-3xl p-5 sm:p-6 lg:p-7 shadow-sm border border-gray-100 relative flex flex-col min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2 mb-5 sm:mb-6">
                    <div class="min-w-0">
                        <span class="text-xs font-extrabold text-primary tracking-wider uppercase">
                            BELAJAR BERSAMA
                        </span>
                        <h2 class="text-xl font-extrabold text-gray-900 mt-1 leading-tight">
                            Kelas Online Terpopuler
                        </h2>
                    </div>

                    <a href="/kelas"
                       class="text-xs font-bold text-primary hover:underline inline-flex items-center gap-1 shrink-0 self-start sm:self-auto mt-1 min-h-9"
                       aria-label="Lihat semua kelas">
                        <span>Lihat Semua Kelas</span>
                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                    </a>
                </div>

                <div class="relative min-w-0">
                    <div class="swiper kelasSwiper !px-1">
                        <div class="swiper-wrapper">
                            <?php if ($result_kelas && mysqli_num_rows($result_kelas) > 0): ?>
                                <?php while ($kelas = mysqli_fetch_assoc($result_kelas)): ?>
                                    <?php
                                        $kelasTitle     = htmlspecialchars(trim((string) ($kelas['title'] ?? 'Kelas Online')), ENT_QUOTES, 'UTF-8');
                                        $instructorName = htmlspecialchars(trim((string) ($kelas['instructor_name'] ?? 'Pengajar')), ENT_QUOTES, 'UTF-8');
                                        $sessionCount   = (int) ($kelas['session_count'] ?? 0);

                                        $slug = trim((string) ($kelas['slug'] ?? ''));
                                        $id   = trim((string) ($kelas['id'] ?? ''));
                                        if ($slug !== '') {
                                            $targetLink = '/kelas/' . rawurlencode($slug);
                                        } elseif ($id !== '') {
                                            $targetLink = '/kelas/' . rawurlencode($id);
                                        } else {
                                            $targetLink = '#';
                                        }
                                        $targetLinkHtml = htmlspecialchars($targetLink, ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <div class="swiper-slide min-w-0">
                                        <article class="bg-white rounded-2xl p-3 border border-gray-100 shadow-sm flex flex-col justify-between min-h-[250px] h-full text-center min-w-0">
                                            <div class="min-w-0">
                                                <div class="w-9 h-9 rounded-full bg-emerald-50 text-primary flex items-center justify-center text-sm mx-auto mb-2">
                                                    <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                                                </div>
                                                <h3 class="font-extrabold text-gray-900 text-xs mb-1 leading-tight line-clamp-2 break-words" title="<?= $kelasTitle ?>">
                                                    <?= $kelasTitle ?>
                                                </h3>
                                                <p class="text-xs text-gray-600 mb-2 truncate" title="<?= $instructorName ?>">
                                                    <?= $instructorName ?>
                                                </p>
                                                <div class="space-y-1 text-xs text-gray-600 font-medium mb-2">
                                                    <p class="flex items-center justify-center gap-1 min-w-0">
                                                        <i class="fa-solid fa-clock text-[10px] shrink-0" aria-hidden="true"></i>
                                                        <span><?= $sessionCount > 0 ? number_format($sessionCount, 0, ',', '.') . ' Pertemuan' : 'Jadwal menyusul' ?></span>
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="min-w-0">
                                                <?php if ($targetLink !== '#'): ?>
                                                    <a href="<?= $targetLinkHtml ?>"
                                                       class="min-h-10 flex items-center justify-center w-full bg-primary hover:bg-primary-dark text-white text-xs font-bold py-2 px-2 rounded-xl transition-all duration-200 shadow-sm leading-tight break-words"
                                                       aria-label="Lihat kelas <?= $kelasTitle ?>">
                                                        Lihat Kelas
                                                    </a>
                                                <?php else: ?>
                                                    <span class="min-h-10 flex items-center justify-center w-full bg-gray-200 text-gray-600 text-xs font-bold py-2 px-2 rounded-xl leading-tight cursor-not-allowed" aria-disabled="true">
                                                        Belum tersedia
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </article>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="swiper-slide">
                                    <div class="py-8 text-center">
                                        <p class="text-xs text-gray-500 italic">Belum ada kelas yang tersedia.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="button"
                            class="kelas-prev-btn absolute left-0 sm:-left-2 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white shadow-lg border border-gray-100 flex items-center justify-center text-gray-700 hover:text-primary transition-all duration-200 disabled:opacity-30 disabled:cursor-not-allowed"
                            aria-label="Kelas sebelumnya">
                        <i class="fa-solid fa-chevron-left text-xs" aria-hidden="true"></i>
                    </button>
                    <button type="button"
                            class="kelas-next-btn absolute right-0 sm:-right-2 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-white shadow-lg border border-gray-100 flex items-center justify-center text-gray-700 hover:text-primary transition-all duration-200 disabled:opacity-30 disabled:cursor-not-allowed"
                            aria-label="Kelas berikutnya">
                        <i class="fa-solid fa-chevron-right text-xs" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- 6. BANNER DONASI & MODAL -->
<div x-data="donasiHandler()" @keydown.escape.window="openModal = false">
    <section id="donasi" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-12">
        <div class="bg-stone-100 rounded-3xl overflow-hidden border border-stone-200 grid grid-cols-1 md:grid-cols-12 items-center">
            <div class="md:col-span-5 aspect-[16/10] md:aspect-auto md:h-full relative min-h-[240px]">
                <img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=800&q=80"
                     alt="Dukungan Dakwah IQRA' Society"
                     width="800"
                     height="600"
                     loading="lazy"
                     decoding="async"
                     class="w-full h-full object-cover object-center">
            </div>
            <div class="md:col-span-7 p-8 sm:p-12 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div>
                    <span class="text-xs font-extrabold text-emerald-800 tracking-widest uppercase bg-emerald-100 px-2.5 py-0.5 rounded-full">DONASI &amp; DUKUNGAN</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2">Mari Jadi Bagian dari Dakwah Ilmu</h2>
                    <p class="text-sm text-gray-600 mt-2 max-w-md">Dukungan Anda akan membantu kami menghadirkan lebih banyak kegiatan, kelas, dan konten bermanfaat untuk umat.</p>
                </div>
                <div class="shrink-0 flex flex-col items-start md:items-end gap-2">
                    <button @click="openModal = true"
                            type="button"
                            class="min-h-11 bg-emerald-800 hover:bg-emerald-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 text-white font-bold text-sm px-6 py-3 rounded-xl shadow-md transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-heart text-xs text-red-200" aria-hidden="true"></i>
                        <span>Donasi Sekarang</span>
                    </button>
                    <span class="text-xs text-gray-600 font-medium italic">Setiap kebaikan, adalah investasi akhirat.</span>
                </div>
            </div>
        </div>
    </section>

    <div x-show="openModal"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         role="dialog"
         aria-modal="true"
         aria-labelledby="donasi-modal-title"
         class="fixed inset-0 z-[1050] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm overflow-y-auto">

        <div @click.outside="openModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-xl border border-gray-100 space-y-5 relative">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-heart" aria-hidden="true"></i>
                    </div>
                    <h3 id="donasi-modal-title" class="text-sm font-bold text-gray-900">Formulir Donasi Dakwah</h3>
                </div>
                <button @click="openModal = false"
                        type="button"
                        aria-label="Tutup formulir donasi"
                        class="w-10 h-10 rounded-xl text-gray-500 hover:text-gray-800 hover:bg-gray-100 transition inline-flex items-center justify-center">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <form @submit.prevent="processDonation()" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <div>
                    <span class="block text-xs font-bold text-gray-700 mb-1.5">Pilih Nominal Donasi</span>
                    <div class="grid grid-cols-3 gap-2">
                        <template x-for="nominal in presetNominals" :key="nominal">
                            <button type="button"
                                    @click="amount = nominal"
                                    :class="amount == nominal ? 'bg-emerald-50 border-emerald-700 text-emerald-900 font-bold' : 'bg-gray-50 border-gray-200 text-gray-700 font-medium'"
                                    class="min-h-10 py-2 px-2 text-xs border rounded-xl transition text-center hover:border-emerald-500">
                                <span x-text="'Rp ' + Number(nominal).toLocaleString('id-ID')"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div>
                    <label for="donasi-nominal" class="block text-xs font-bold text-gray-700 mb-1">Nominal Lain (Rp)</label>
                    <input id="donasi-nominal" type="number" x-model="amount" min="10000" placeholder="Minimal Rp 10.000" required
                           class="w-full min-h-11 text-xs px-3 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:border-emerald-700 font-semibold">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="donasi-nama" class="block text-xs font-bold text-gray-700">Nama Lengkap</label>
                        <?php if ($is_logged_in): ?>
                            <span class="text-[11px] bg-emerald-50 text-emerald-800 px-2 py-0.5 rounded-md font-semibold">
                                <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i> Terisi Otomatis
                            </span>
                        <?php endif; ?>
                    </div>
                    <input id="donasi-nama" type="text" x-model="donorName" autocomplete="name" placeholder="Hamba Allah / Nama Anda" required
                           class="w-full min-h-11 text-xs px-3 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:border-emerald-700 <?= $is_logged_in ? 'bg-gray-50' : '' ?>">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="donasi-email" class="block text-xs font-bold text-gray-700">Email</label>
                        <?php if ($is_logged_in): ?>
                            <span class="text-[11px] bg-emerald-50 text-emerald-800 px-2 py-0.5 rounded-md font-semibold">
                                <i class="fa-solid fa-circle-check text-[10px]" aria-hidden="true"></i> Terisi Otomatis
                            </span>
                        <?php endif; ?>
                    </div>
                    <input id="donasi-email" type="email" x-model="donorEmail" autocomplete="email" placeholder="email@contoh.com" required
                           class="w-full min-h-11 text-xs px-3 py-2.5 rounded-xl border border-gray-300 focus:outline-none focus:border-emerald-700 <?= $is_logged_in ? 'bg-gray-50' : '' ?>">
                </div>

                <button type="submit" :disabled="loading"
                        class="w-full min-h-11 bg-emerald-800 hover:bg-emerald-900 active:bg-emerald-950 disabled:opacity-50 text-white font-bold text-xs py-3 rounded-xl transition shadow-md flex items-center justify-center gap-2">
                    <template x-if="!loading">
                        <span><i class="fa-solid fa-shield-halved mr-1" aria-hidden="true"></i> Lanjut ke Pembayaran</span>
                    </template>
                    <template x-if="loading">
                        <span><i class="fa-solid fa-spinner fa-spin mr-1" aria-hidden="true"></i> Memproses...</span>
                    </template>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function donasiHandler() {
    return {
        openModal: false,
        loading: false,
        amount: 50000,
        donorName: <?= json_encode($_SESSION['fullname'] ?? $_SESSION['username'] ?? '') ?>,
        donorEmail: <?= json_encode($_SESSION['email'] ?? '') ?>,
        presetNominals: [25000, 50000, 100000, 250000, 500000, 1000000],

        async processDonation() {
            if (this.amount < 10000) {
                alert('Nominal donasi minimal Rp 10.000');
                return;
            }

            this.loading = true;

            try {
                const response = await fetch('/process_donasi.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        amount: this.amount,
                        name: this.donorName,
                        email: this.donorEmail
                    })
                });

                const result = await response.json();

                if (result.success && result.gateway === 'tripay' && result.bayar_url) {
                    window.location.href = result.bayar_url;
                } else if (result.success && result.snap_token) {
                    this.openModal = false;
                    window.snap.pay(result.snap_token, {
                        onSuccess: function() { alert('Terima kasih! Donasi Anda berhasil diterima.'); location.reload(); },
                        onPending: function() { alert('Menunggu pembayaran Anda.'); location.reload(); },
                        onError: function() { alert('Pembayaran gagal atau dibatalkan.'); },
                        onClose: function() {}
                    });
                } else {
                    alert(result.message || 'Gagal memproses transaksi donasi.');
                }
            } catch (err) {
                alert('Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>

<!-- 7. SECTION PENGURUS -->
<section id="pengurus" class="pt-6 pb-12 bg-gray-50 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <span class="text-xs font-extrabold text-primary tracking-widest uppercase bg-emerald-100/70 px-2.5 py-0.5 rounded-full">PENGURUS IQRA' SOCIETY</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-2 mb-6">Bersinergi dalam Kebaikan</h2>

        <div class="swiper pengurusSwiper overflow-hidden pb-8 lg:!pb-0">
            <div class="swiper-wrapper lg:!transform-none lg:!grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 lg:gap-6 lg:justify-center">
                <?php if ($result_pengurus && mysqli_num_rows($result_pengurus) > 0): ?>
                    <?php while ($pengurus = mysqli_fetch_assoc($result_pengurus)): ?>
                        <?php
                            $avatar_raw = basename(trim((string) ($pengurus['avatar'] ?? '')));
                            if ($avatar_raw !== '') {
                                $src_avatar = '/uploads/avatars/' . rawurlencode($avatar_raw);
                            } else {
                                $src_avatar = 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=300&q=80';
                            }
                            $profil_url = '/' . rawurlencode((string) ($pengurus['username'] ?? ''));
                        ?>
                        <div class="swiper-slide h-auto min-w-0">
                            <a href="<?= htmlspecialchars($profil_url, ENT_QUOTES, 'UTF-8') ?>" class="flex flex-col items-center p-3 bg-white lg:bg-transparent rounded-2xl border lg:border-none border-gray-100 shadow-sm lg:shadow-none h-full hover:shadow-md transition cursor-pointer">
                                <img src="<?= htmlspecialchars($src_avatar, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars((string) $pengurus['fullname'], ENT_QUOTES, 'UTF-8') ?>"
                                     width="80"
                                     height="80"
                                     loading="lazy"
                                     decoding="async"
                                     class="w-20 h-20 aspect-square rounded-full object-cover object-top shadow-md mb-3 border-2 border-emerald-500 p-0.5">
                                <h3 class="font-bold text-gray-900 text-xs">
                                    <?= htmlspecialchars((string) $pengurus['fullname'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <p class="text-xs text-gray-600 mt-0.5">
                                    <?= htmlspecialchars(html_entity_decode((string) ($pengurus['spesialisasi'] ?? 'Pengurus'), ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-span-full py-6">
                        <p class="text-xs text-gray-500 italic">Belum ada data pengurus yang ditampilkan.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="swiper-pagination pengurus-pagination lg:!hidden"></div>
        </div>
    </div>
</section>

</main>

<?php require_once __DIR__ . '/includes/layout/footer.php'; ?>
