<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$artikel_list = [];
$stmt = $conn->prepare("SELECT p.id, p.title, p.slug, p.content, p.created_at, u.fullname AS author_name
                        FROM posts p
                        LEFT JOIN users u ON p.author_id = u.id
                        WHERE p.status = 'published'
                        ORDER BY p.created_at DESC, p.id DESC");

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    $bulan  = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    while ($row = $result->fetch_assoc()) {
        $plain = html_entity_decode(strip_tags((string) ($row['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = str_word_count(trim($plain));
        $ts    = strtotime((string) ($row['created_at'] ?? 'now')) ?: time();
        $date_id = date('d', $ts) . ' ' . $bulan[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);

        $artikel_list[] = [
            'id'           => (int) $row['id'],
            'title'        => (string) ($row['title'] ?? 'Artikel'),
            'slug'         => (string) ($row['slug'] ?? ''),
            'excerpt'      => iqra_excerpt($row['content'] ?? '', 160, 'Baca tulisan lengkap di halaman artikel IQRA Society.'),
            'author_name'  => trim((string) ($row['author_name'] ?? '')) ?: "Tim Redaksi IQRA'",
            'created_at'   => (string) ($row['created_at'] ?? ''),
            'date_label'   => $date_id,
            'read_minutes' => max(1, (int) ceil($words / 200)),
        ];
    }
    $stmt->close();
}

$artikel_json = json_encode($artikel_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$post_title       = "Artikel & Tulisan";
$post_description = "Kumpulan artikel keislaman, tadabbur Al-Qur'an, adab menuntut ilmu, dan kajian literasi ilmiah oleh pengajar serta tim IQRA' Society.";
$post_keywords    = "Artikel Islam, Tulisan Keislaman, Tadabbur Al-Quran, Literasi Islam, IQRA Society";

$site_url    = iqra_site_url();
$current_url = iqra_current_url('/artikel');

$schema_json = iqra_json_ld([
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'CollectionPage',
            'name'        => $post_title . " - IQRA' Society",
            'description' => $post_description,
            'url'         => $current_url,
            'isPartOf'    => [
                '@type' => 'WebSite',
                'name'  => "IQRA' Society",
                'url'   => $site_url,
            ],
        ],
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $site_url . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Artikel', 'item' => $current_url],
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

<main id="main-content" x-data="artikelCatalog()" class="flex-grow max-w-7xl mx-auto w-full py-8 md:py-16 px-4 sm:px-6 lg:px-8" x-cloak>

    <div class="text-center max-w-3xl mx-auto mb-10">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 mb-4 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-widest shadow-sm">
            <i class="fa-solid fa-newspaper" aria-hidden="true"></i> Pustaka IQRA'
        </span>
        <h1 class="text-3xl md:text-5xl font-extrabold font-zilla text-gray-900 leading-tight mb-4">
            Artikel &amp; Tulisan
        </h1>
        <p class="text-sm md:text-base text-gray-600 leading-relaxed mb-6">
            Baca tulisan reflektif, ringkasan kajian, dan catatan keilmuan dari para pengajar serta kontributor IQRA' Society.
        </p>

        <div class="max-w-md mx-auto">
            <label for="artikel-search" class="sr-only">Cari artikel</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass text-gray-500 text-xs absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                <input id="artikel-search"
                       type="search"
                       x-model.trim="search"
                       placeholder="Cari judul atau topik artikel..."
                       class="w-full min-h-11 bg-white border border-gray-200 rounded-xl pl-10 pr-4 py-2.5 text-sm text-gray-800 placeholder-gray-500 shadow-sm focus:outline-none focus:border-emerald-700 focus:ring-2 focus:ring-emerald-200">
            </div>
        </div>
    </div>

    <template x-if="filteredArtikel.length === 0">
        <div class="text-center py-16 bg-white rounded-3xl border border-gray-100 shadow-sm max-w-2xl mx-auto">
            <div class="w-20 h-20 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-5 text-3xl">
                <i class="fa-regular fa-newspaper" aria-hidden="true"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-900 mb-2 font-zilla">Artikel Tidak Ditemukan</h2>
            <p class="text-sm text-gray-600 mb-4" x-text="allArtikel.length === 0 ? 'Belum ada artikel yang diterbitkan saat ini.' : 'Tidak ada artikel yang cocok dengan kata kunci pencarian Anda.'"></p>
            <template x-if="search !== ''">
                <button type="button"
                        @click="search = ''"
                        class="min-h-11 inline-flex items-center justify-center px-5 py-2.5 bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-bold rounded-xl transition">
                    Reset Pencarian
                </button>
            </template>
        </div>
    </template>

    <template x-if="filteredArtikel.length > 0">
        <div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 content-start">
                <template x-for="item in paginatedArtikel" :key="item.id">
                    <article class="bg-white rounded-3xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col p-6 group min-w-0">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-bold mb-4">
                            <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 px-2.5 py-1 rounded-full">
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                <span x-text="item.date_label"></span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 bg-gray-100 text-gray-700 px-2.5 py-1 rounded-full">
                                <i class="fa-regular fa-clock" aria-hidden="true"></i>
                                <span x-text="item.read_minutes + ' menit baca'"></span>
                            </span>
                        </div>

                        <h2 class="text-xl font-bold font-zilla text-gray-900 group-hover:text-emerald-800 transition leading-snug mb-3">
                            <a :href="getUrl(item)" class="hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 rounded" x-text="item.title"></a>
                        </h2>

                        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed line-clamp-3 mb-6" x-text="item.excerpt"></p>

                        <div class="flex items-center justify-between gap-3 pt-4 border-t border-gray-100 mt-auto">
                            <span class="text-xs font-semibold text-gray-700 truncate flex items-center gap-1.5">
                                <i class="fa-solid fa-pen-nib text-emerald-700 text-[11px]" aria-hidden="true"></i>
                                <span x-text="item.author_name"></span>
                            </span>
                            <a :href="getUrl(item)"
                               class="min-h-10 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-800 hover:text-emerald-950 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 transition shrink-0">
                                <span>Baca Artikel</span>
                                <i class="fa-solid fa-arrow-right text-[11px]" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                </template>
            </div>

            <template x-if="totalPages > 1">
                <div class="flex justify-center items-center gap-2 mt-12 pt-6 border-t border-gray-100">
                    <button type="button"
                            @click="prevPage()"
                            :disabled="currentPage === 1"
                            aria-label="Halaman sebelumnya"
                            class="w-11 h-11 rounded-xl flex items-center justify-center border border-gray-200 text-gray-600 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200 disabled:opacity-40 disabled:cursor-not-allowed transition">
                        <i class="fa-solid fa-chevron-left text-sm" aria-hidden="true"></i>
                    </button>

                    <div class="flex items-center gap-1.5 overflow-x-auto px-2 max-w-[200px] sm:max-w-none">
                        <template x-for="page in totalPages" :key="page">
                            <button type="button"
                                    @click="goToPage(page)"
                                    :aria-label="'Halaman ' + page"
                                    :class="{'bg-emerald-800 text-white shadow-md border-emerald-800': currentPage === page, 'bg-white text-gray-700 border-gray-200 hover:bg-emerald-50 hover:text-emerald-700': currentPage !== page}"
                                    class="w-11 h-11 shrink-0 rounded-xl flex items-center justify-center border font-bold text-sm transition"
                                    x-text="page">
                            </button>
                        </template>
                    </div>

                    <button type="button"
                            @click="nextPage()"
                            :disabled="currentPage === totalPages"
                            aria-label="Halaman berikutnya"
                            class="w-11 h-11 rounded-xl flex items-center justify-center border border-gray-200 text-gray-600 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-200 disabled:opacity-40 disabled:cursor-not-allowed transition">
                        <i class="fa-solid fa-chevron-right text-sm" aria-hidden="true"></i>
                    </button>
                </div>
            </template>
        </div>
    </template>

</main>

<script>
function artikelCatalog() {
    return {
        allArtikel: <?= $artikel_json ?>,
        search: '',
        currentPage: 1,
        itemsPerPage: 9,

        init() {
            this.$watch('search', () => {
                this.currentPage = 1;
            });
        },

        get filteredArtikel() {
            if (!this.search) return this.allArtikel;
            const q = this.search.toLowerCase();
            return this.allArtikel.filter(item =>
                (item.title || '').toLowerCase().includes(q)
                || (item.excerpt || '').toLowerCase().includes(q)
                || (item.author_name || '').toLowerCase().includes(q)
            );
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredArtikel.length / this.itemsPerPage));
        },

        get paginatedArtikel() {
            const start = (this.currentPage - 1) * this.itemsPerPage;
            return this.filteredArtikel.slice(start, start + this.itemsPerPage);
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        goToPage(page) {
            this.currentPage = page;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        getUrl(item) {
            if (item.slug && item.slug.trim() !== '') {
                return '/post/' + encodeURIComponent(item.slug);
            }
            return '#';
        }
    };
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
