<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$kitab_portals = [
    [
        'id'       => 'shamela',
        'name'     => 'Al-Maktabah Al-Shamela',
        'domain'   => 'shamela.ws',
        'url'      => 'https://shamela.ws',
        'category' => 'Maktabah Digital',
        'lang'     => 'Arab',
        'scope'    => 'Ribuan kitab turats berbahasa Arab dengan pencarian teks cepat lintas disiplin ilmu.',
        'icon'     => 'fa-book-open',
    ],
    [
        'id'       => 'waqfeya',
        'name'     => 'Al-Waqfeya (Maktabah Waqfiyah)',
        'domain'   => 'waqfeya.net',
        'url'      => 'https://waqfeya.net',
        'category' => 'Maktabah Digital',
        'lang'     => 'Arab',
        'scope'    => 'Perpustakaan PDF kitab klasik dan kontemporer berformat cetak lengkap beserta cetakan rujukan.',
        'icon'     => 'fa-file-pdf',
    ],
    [
        'id'       => 'quran-com',
        'name'     => 'Quran.com',
        'domain'   => 'quran.com',
        'url'      => 'https://quran.com/id',
        'category' => "Al-Qur'an & Tafsir",
        'lang'     => 'Indonesia / Arab',
        'scope'    => "Mushaf Al-Qur'an digital dengan audio qari, terjemahan Indonesia, tafsir ringkas, dan kata per kata.",
        'icon'     => 'fa-book-quran',
    ],
    [
        'id'       => 'kemenag',
        'name'     => "Qur'an Kemenag RI",
        'domain'   => 'quran.kemenag.go.id',
        'url'      => 'https://quran.kemenag.go.id',
        'category' => "Al-Qur'an & Tafsir",
        'lang'     => 'Indonesia / Arab',
        'scope'    => 'Mushaf standar Indonesia beserta terjemahan dan tafsir resmi Kementerian Agama RI.',
        'icon'     => 'fa-book-open-reader',
    ],
    [
        'id'       => 'tafsir-app',
        'name'     => 'Tafsir.app (Al-Bahits Al-Qur\'ani)',
        'domain'   => 'tafsir.app',
        'url'      => 'https://tafsir.app',
        'category' => "Al-Qur'an & Tafsir",
        'lang'     => 'Arab',
        'scope'    => 'Perbandingan kitab tafsir mu\'tabar, qira\'at, i\'rab, dan penelusuran kosakata ayat Al-Qur\'an.',
        'icon'     => 'fa-magnifying-glass',
    ],
    [
        'id'       => 'dorar',
        'name'     => 'Ad-Durar As-Saniyyah',
        'domain'   => 'dorar.net',
        'url'      => 'https://dorar.net',
        'category' => 'Hadits & Fiqih',
        'lang'     => 'Arab',
        'scope'    => 'Ensiklopedia hadits (takhrij & derajat sanad), fiqih empat mazhab, dan aqidah terstruktur.',
        'icon'     => 'fa-scroll',
    ],
    [
        'id'       => 'sunnah-com',
        'name'     => 'Sunnah.com',
        'domain'   => 'sunnah.com',
        'url'      => 'https://sunnah.com',
        'category' => 'Hadits & Fiqih',
        'lang'     => 'Inggris / Arab',
        'scope'    => 'Indeks hadits Kutubus Sittah lengkap dengan teks Arab dan rujukan nomor bab standar.',
        'icon'     => 'fa-list-check',
    ],
    [
        'id'       => 'islamweb-library',
        'name'     => 'IslamWeb Maktabah',
        'domain'   => 'islamweb.net',
        'url'      => 'https://www.islamweb.net/ar/library/',
        'category' => 'Hadits & Fiqih',
        'lang'     => 'Arab',
        'scope'    => 'Pustaka tematik kitab syarah hadits, ushul fiqih, dan rujukan bahasa Arab klasik.',
        'icon'     => 'fa-landmark',
    ],
];

$portals_json = json_encode($kitab_portals, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$post_title       = "Kitab Rujukan";
$post_description = "Direktori portal rujukan kitab turats, Al-Qur'an, tafsir, hadits, dan fiqih terkemuka seperti Shamela.ws, Waqfeya, Dorar, dan Kemenag RI.";
$post_keywords    = "Kitab Rujukan, Maktabah Shamela, Waqfeya, Kitab Kuning Digital, Referensi Islam, IQRA Society";

$site_url    = iqra_site_url();
$current_url = iqra_current_url('/kitab-rujukan');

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
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Kitab Rujukan', 'item' => $current_url],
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

<main id="main-content" x-data="kitabCatalog()" class="flex-grow max-w-7xl mx-auto w-full py-8 md:py-16 px-4 sm:px-6 lg:px-8" x-cloak>

    <div class="text-center max-w-3xl mx-auto mb-10">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 mb-4 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-widest shadow-sm">
            <i class="fa-solid fa-book-quran" aria-hidden="true"></i> Pustaka IQRA'
        </span>
        <h1 class="text-3xl md:text-5xl font-extrabold font-zilla text-gray-900 leading-tight mb-4">
            Kitab Rujukan
        </h1>
        <p class="text-sm md:text-base text-gray-600 leading-relaxed mb-6">
            Direktori portal maktabah digital, mushaf Al-Qur'an, kitab tafsir, hadits, dan referensi keilmuan Islam terkemuka.
        </p>

        <div class="max-w-md mx-auto mb-6">
            <label for="kitab-search" class="sr-only">Cari portal kitab rujukan</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass text-gray-500 text-xs absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                <input id="kitab-search"
                       type="search"
                       x-model.trim="search"
                       placeholder="Cari Shamela, Waqfeya, tafsir, hadits..."
                       class="w-full min-h-11 bg-white border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm text-gray-800 placeholder-gray-500 shadow-sm focus:outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-200">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-center gap-2" role="group" aria-label="Filter kategori kitab rujukan">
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

    <template x-if="filteredPortals.length === 0">
        <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm max-w-2xl mx-auto">
            <div class="w-20 h-20 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-5 text-3xl">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-900 mb-2 font-zilla">Portal Tidak Ditemukan</h2>
            <p class="text-sm text-gray-600 mb-4">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
            <button type="button"
                    @click="search = ''; selectedCategory = 'Semua'"
                    class="min-h-11 inline-flex items-center justify-center px-5 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold rounded-xl transition">
                Tampilkan Semua
            </button>
        </div>
    </template>

    <template x-if="filteredPortals.length > 0">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <template x-for="item in filteredPortals" :key="item.id">
                <article class="bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 p-6 flex flex-col justify-between min-w-0">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-4">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-800 flex items-center justify-center text-lg shrink-0">
                                <i class="fa-solid" :class="item.icon" aria-hidden="true"></i>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-gray-100 text-gray-700" x-text="item.lang"></span>
                        </div>

                        <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 mb-1" x-text="item.category"></p>
                        <h2 class="text-lg font-bold font-zilla text-gray-900 leading-snug mb-1" x-text="item.name"></h2>
                        <p class="text-xs font-semibold text-gray-500 mb-3 truncate" x-text="item.domain"></p>
                        <p class="text-xs text-gray-600 leading-relaxed mb-6" x-text="item.scope"></p>
                    </div>

                    <div class="pt-4 border-t border-gray-100 mt-auto">
                        <a :href="item.url"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="w-full min-h-11 inline-flex items-center justify-center gap-2 bg-emerald-50 hover:bg-emerald-800 text-emerald-800 hover:text-white font-bold text-xs px-4 py-2.5 rounded-xl transition">
                            <span>Buka Portal</span>
                            <i class="fa-solid fa-arrow-up-right-from-square text-[11px]" aria-hidden="true"></i>
                        </a>
                    </div>
                </article>
            </template>
        </div>
    </template>

    <div class="mt-12 rounded-2xl border border-emerald-100 bg-emerald-50/70 px-5 py-4 text-xs text-emerald-900 leading-relaxed max-w-4xl mx-auto flex items-start gap-3">
        <i class="fa-solid fa-circle-info text-emerald-700 mt-0.5 shrink-0" aria-hidden="true"></i>
        <p>Tautan di atas mengarah ke situs eksternal yang dikelola oleh pengembang dan lembaga masing-masing. Untuk telaah kitab mendasar, selalu rujuk bimbingan guru atau asatidz yang terpercaya.</p>
    </div>

</main>

<script>
function kitabCatalog() {
    return {
        portals: <?= $portals_json ?>,
        categories: ['Semua', 'Maktabah Digital', "Al-Qur'an & Tafsir", 'Hadits & Fiqih'],
        selectedCategory: 'Semua',
        search: '',

        get filteredPortals() {
            const q = this.search.toLowerCase();
            return this.portals.filter(item => {
                const matchCat = this.selectedCategory === 'Semua' || item.category === this.selectedCategory;
                const matchQuery = !q
                    || item.name.toLowerCase().includes(q)
                    || item.domain.toLowerCase().includes(q)
                    || item.scope.toLowerCase().includes(q)
                    || item.category.toLowerCase().includes(q);
                return matchCat && matchQuery;
            });
        }
    };
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
