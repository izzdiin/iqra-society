<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Daftar dokumen PDF resmi IQRA' Society (non-buku).
 * Backend handoff: kelak dapat dihubungkan ke tabel DB + upload admin.
 * Item tanpa `file_url` terpublikasi menampilkan status "Segera Tersedia" dan tautan permintaan resmi.
 */
$unduhan_items = [
    [
        'id'       => 'khutbah-jumat',
        'title'    => 'Naskah Khutbah Jumat Pilihan',
        'category' => 'Khutbah Jumat',
        'format'   => 'PDF',
        'scope'    => 'Kumpulan naskah khutbah bertema adab ilmu, keluarga, dan kemasyarakatan.',
        'icon'     => 'fa-mosque',
        'file_url' => '',
    ],
    [
        'id'       => 'jadwal-imsakiyah',
        'title'    => 'Jadwal Imsakiyah Ramadhan',
        'category' => 'Jadwal & Kalender',
        'format'   => 'PDF',
        'scope'    => 'Jadwal waktu imsak dan sholat edisi Ramadhan untuk Jakarta dan sekitarnya.',
        'icon'     => 'fa-moon',
        'file_url' => '',
    ],
    [
        'id'       => 'kalender-hijriah',
        'title'    => "Kalender Kegiatan & Hijriah IQRA'",
        'category' => 'Jadwal & Kalender',
        'format'   => 'PDF',
        'scope'    => 'Penanggalan Hijriah beserta agenda kajian rutin dan program tahunan IQRA\'.',
        'icon'     => 'fa-calendar-days',
        'file_url' => '',
    ],
    [
        'id'       => 'profil-iqra',
        'title'    => "Profil IQRA' Society",
        'category' => 'Profil & Proposal',
        'format'   => 'PDF',
        'scope'    => 'Ringkasan visi, program edukasi, dan capaian gerakan literasi IQRA\' Society.',
        'icon'     => 'fa-book-open',
        'file_url' => '',
    ],
    [
        'id'       => 'profil-yayasan',
        'title'    => 'Profil Yayasan Granada Madani Peduli',
        'category' => 'Profil & Proposal',
        'format'   => 'PDF',
        'scope'    => 'Dokumen pengenalan badan hukum nirlaba pengelola resmi program IQRA\' Society.',
        'icon'     => 'fa-building-columns',
        'file_url' => '',
    ],
    [
        'id'       => 'proposal-program',
        'title'    => 'Proposal Program & Kerja Sama',
        'category' => 'Profil & Proposal',
        'format'   => 'PDF',
        'scope'    => 'Penawaran kemitraan dakwah, sponsor kajian, dan kolaborasi edukasi masyarakat.',
        'icon'     => 'fa-handshake',
        'file_url' => '',
    ],
];

$unduhan_json = json_encode($unduhan_items, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$post_title       = "Pusat Unduhan Dokumen";
$post_description = "Unduh materi PDF non-buku IQRA' Society: naskah khutbah Jumat, jadwal imsakiyah, kalender kegiatan, profil lembaga, dan proposal program.";
$post_keywords    = "Unduhan IQRA Society, Khutbah Jumat PDF, Jadwal Imsakiyah, Kalender Hijriah, Profil Yayasan, Proposal Program";

$site_url    = iqra_site_url();
$current_url = iqra_current_url('/unduhan');

$schema_json = iqra_json_ld([
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'CollectionPage',
            'name'        => $post_title . " - IQRA' Society",
            'description' => $post_description,
            'url'         => $current_url,
        ],
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Unduhan', 'item' => $current_url],
            ],
        ],
    ],
]);

$layout_config = [
    'title'       => $post_title . ' - IQRA Society',
    'description' => $post_description,
    'keywords'    => $post_keywords,
    'canonical'   => $current_url,
    'og_url'      => $current_url,
    'schema_json' => $schema_json,
    'active_nav'  => 'pustaka',
    'body_class'  => 'bg-gray-50 text-gray-800 antialiased w-full flex flex-col min-h-screen',
];

require_once __DIR__ . '/../includes/layout/head.php';
require_once __DIR__ . '/../includes/layout/navbar.php';
?>

<main id="main-content" x-data="unduhanCatalog()" class="flex-grow max-w-7xl mx-auto w-full py-8 md:py-16 px-4 sm:px-6 lg:px-8" x-cloak>

    <div class="text-center max-w-3xl mx-auto mb-10">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 mb-4 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-widest shadow-sm">
            <i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i> Pustaka IQRA'
        </span>
        <h1 class="text-3xl md:text-5xl font-extrabold font-zilla text-gray-900 leading-tight mb-4">
            Pusat Unduhan
        </h1>
        <p class="text-sm md:text-base text-gray-600 leading-relaxed mb-6">
            Arsip dokumen PDF resmi untuk kebutuhan ibadah, informasi kelembagaan, dan program kemitraan IQRA' Society.
        </p>

        <div class="max-w-md mx-auto mb-6">
            <label for="unduhan-search" class="sr-only">Cari dokumen unduhan</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass text-gray-500 text-xs absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                <input id="unduhan-search"
                       type="search"
                       x-model.trim="search"
                       placeholder="Cari naskah khutbah, jadwal, profil..."
                       class="w-full min-h-11 bg-white border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm text-gray-800 placeholder-gray-500 shadow-sm focus:outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-200">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-2" role="group" aria-label="Filter kategori unduhan">
            <template x-for="cat in categories" :key="cat">
                <button type="button"
                        @click="selectedCategory = cat"
                        :aria-pressed="(selectedCategory === cat).toString()"
                        :class="selectedCategory === cat ? 'bg-emerald-800 text-white border-emerald-800 shadow-sm' : 'bg-white text-gray-700 border-gray-200 hover:bg-emerald-50 hover:text-emerald-800'"
                        class="min-h-11 px-4 py-2 rounded-xl border text-xs font-bold transition"
                        x-text="cat">
                </button>
            </template>
        </div>
    </div>

    <template x-if="filteredItems.length === 0">
        <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm max-w-2xl mx-auto">
            <div class="w-20 h-20 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-5 text-3xl">
                <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-900 mb-2 font-zilla">Dokumen Tidak Ditemukan</h2>
            <p class="text-sm text-gray-600 mb-4">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
            <button type="button"
                    @click="search = ''; selectedCategory = 'Semua'"
                    class="min-h-11 inline-flex items-center justify-center px-5 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold rounded-xl transition">
                Tampilkan Semua
            </button>
        </div>
    </template>

    <template x-if="filteredItems.length > 0">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <template x-for="item in filteredItems" :key="item.id">
                <article class="bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 p-6 flex flex-col justify-between min-w-0">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-4">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-800 flex items-center justify-center text-xl shrink-0">
                                <i class="fa-solid" :class="item.icon" aria-hidden="true"></i>
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-gray-100 text-gray-700" x-text="item.format"></span>
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                                      :class="item.file_url ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                      x-text="item.file_url ? 'Tersedia' : 'Segera Tersedia'">
                                </span>
                            </div>
                        </div>

                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 mb-1" x-text="item.category"></p>
                        <h2 class="text-xl font-bold font-zilla text-gray-900 leading-snug mb-2" x-text="item.title"></h2>
                        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed mb-6" x-text="item.scope"></p>
                    </div>

                    <div class="pt-4 border-t border-gray-100 mt-auto">
                        <template x-if="item.file_url">
                            <a :href="item.file_url"
                               download
                               class="w-full min-h-11 inline-flex items-center justify-center gap-2 bg-emerald-800 hover:bg-emerald-900 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                                <i class="fa-solid fa-download" aria-hidden="true"></i>
                                <span>Unduh PDF</span>
                            </a>
                        </template>
                        <template x-if="!item.file_url">
                            <a :href="'mailto:support@iqrasociety.id?subject=' + encodeURIComponent('Permintaan Dokumen: ' + item.title)"
                               class="w-full min-h-11 inline-flex items-center justify-center gap-2 border border-emerald-800 text-emerald-800 hover:bg-emerald-50 font-bold text-xs px-4 py-2.5 rounded-xl transition">
                                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                                <span>Minta Dokumen via Email</span>
                            </a>
                        </template>
                    </div>
                </article>
            </template>
        </div>
    </template>

</main>

<script>
function unduhanCatalog() {
    return {
        items: <?= $unduhan_json ?>,
        categories: ['Semua', 'Khutbah Jumat', 'Jadwal & Kalender', 'Profil & Proposal'],
        selectedCategory: 'Semua',
        search: '',

        get filteredItems() {
            const q = this.search.toLowerCase();
            return this.items.filter(item => {
                const matchCat = this.selectedCategory === 'Semua' || item.category === this.selectedCategory;
                const matchQuery = !q
                    || item.title.toLowerCase().includes(q)
                    || item.scope.toLowerCase().includes(q)
                    || item.category.toLowerCase().includes(q);
                return matchCat && matchQuery;
            });
        }
    };
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
