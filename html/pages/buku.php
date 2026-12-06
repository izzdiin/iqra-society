<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$buku_list = [];
$stmt = $conn->prepare("SELECT id, title, slug, cover, price, link_description, created_at
                        FROM section_buku
                        WHERE status = 'approved'
                        ORDER BY id DESC");

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $cover_file = trim((string) ($row['cover'] ?? ''));
        if ($cover_file !== '') {
            if (str_starts_with($cover_file, 'http') || str_starts_with($cover_file, '/')) {
                $row['cover_url'] = $cover_file;
            } else {
                $row['cover_url'] = '/uploads/buku/' . rawurlencode(basename($cover_file));
            }
        } else {
            $row['cover_url'] = '';
        }

        $buku_list[] = $row;
    }
    $stmt->close();
}

$buku_json = json_encode($buku_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$post_title       = "Katalog Buku & Ebook";
$post_description = "Temukan berbagai koleksi buku dan ebook Islam berkualitas terbitan pengajar, ustadz, dan tim IQRA Society untuk memperluas wawasan keilmuan.";
$post_keywords    = "Buku Islam, Ebook Islam, Terbitan IQRA Society, Literasi Islam, Buku Ustadz";

$current_url = iqra_current_url('/buku');

$layout_config = [
    'title'       => $post_title . ' - IQRA Society',
    'description' => $post_description,
    'keywords'    => $post_keywords,
    'canonical'   => $current_url,
    'og_url'      => $current_url,
    'active_nav'  => 'pustaka',
    'body_class'  => 'bg-gray-50 text-gray-800 antialiased w-full flex flex-col min-h-screen',
];

require_once __DIR__ . '/../includes/layout/head.php';
require_once __DIR__ . '/../includes/layout/navbar.php';
?>

<main id="main-content" x-data="bukuPagination()" class="flex-grow max-w-7xl mx-auto w-full py-8 md:py-16 px-4 sm:px-6 lg:px-8" x-cloak>

    <div class="text-center max-w-3xl mx-auto mb-12">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 mb-4 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-widest shadow-sm">
            <i class="fa-solid fa-book" aria-hidden="true"></i> Pustaka &amp; Literatur
        </span>
        <h1 class="text-3xl md:text-5xl font-extrabold font-zilla text-gray-900 leading-tight mb-4">
            Katalog Buku &amp; Ebook
        </h1>
        <p class="text-sm md:text-base text-gray-600 leading-relaxed">
            Jelajahi koleksi literasi dan karya tulis ilmiah pilihan dari para pengajar dan tim IQRA Society untuk memperkaya khazanah keilmuan Anda.
        </p>
    </div>

    <template x-if="allBuku.length === 0">
        <div class="text-center py-20 bg-white rounded-3xl border border-gray-100 shadow-sm">
            <div class="w-24 h-24 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-6 text-4xl">
                <i class="fa-solid fa-book-bookmark" aria-hidden="true"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-900 mb-2 font-zilla">Belum Ada Buku Terdaftar</h2>
            <p class="text-sm text-gray-600">Koleksi buku dan ebook akan segera ditambahkan oleh tim pengelola.</p>
        </div>
    </template>

    <template x-if="allBuku.length > 0">
        <div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 min-h-[400px] content-start">
                <template x-for="item in paginatedBuku" :key="item.id">
                    <article class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col group min-w-0">
                        <a :href="getUrl(item)" class="relative aspect-[3/4] bg-emerald-50/40 overflow-hidden flex items-center justify-center p-4 shrink-0">
                            <template x-if="item.cover_url">
                                <img :src="item.cover_url"
                                     :alt="'Cover ' + (item.title || 'Buku')"
                                     width="600"
                                     height="800"
                                     loading="lazy"
                                     decoding="async"
                                     class="w-full h-full object-contain drop-shadow-md group-hover:scale-105 transition duration-500">
                            </template>
                            <template x-if="!item.cover_url">
                                <div class="w-full h-full rounded-2xl flex flex-col items-center justify-center bg-emerald-900 text-white/40">
                                    <i class="fa-solid fa-book text-5xl mb-2" aria-hidden="true"></i>
                                    <span class="text-xs font-semibold">Tanpa Cover</span>
                                </div>
                            </template>
                        </a>

                        <div class="p-5 flex-1 flex flex-col justify-between min-w-0">
                            <div class="min-w-0">
                                <div class="mb-2.5">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                                          :class="(item.price == 0 || item.price == null) ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-100 text-amber-800'">
                                        <i class="fa-solid fa-tag" aria-hidden="true"></i>
                                        <span x-text="formatRupiah(item.price)"></span>
                                    </span>
                                </div>
                                <h2 class="text-lg font-bold font-zilla text-gray-900 group-hover:text-emerald-700 transition line-clamp-2 leading-snug mb-2">
                                    <a :href="getUrl(item)" class="hover:underline" x-text="item.title"></a>
                                </h2>
                                <p class="text-xs text-gray-600 line-clamp-3 leading-relaxed mb-4" x-text="getSummary(item)"></p>
                            </div>

                            <div class="pt-4 border-t border-gray-100 mt-auto flex items-center justify-end">
                                <a :href="getUrl(item)"
                                   class="min-h-10 inline-flex items-center gap-2 bg-emerald-50 hover:bg-emerald-800 text-emerald-800 hover:text-white font-bold text-xs px-4 py-2.5 rounded-xl transition shadow-sm">
                                    <span x-text="(item.price == 0 || item.price == null) ? 'Baca Detail' : 'Lihat Detail / Beli'"></span>
                                    <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                </a>
                            </div>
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
function bukuPagination() {
    return {
        allBuku: <?= $buku_json ?>,
        currentPage: 1,
        itemsPerPage: 8,

        get totalPages() {
            return Math.ceil(this.allBuku.length / this.itemsPerPage);
        },

        get paginatedBuku() {
            const start = (this.currentPage - 1) * this.itemsPerPage;
            return this.allBuku.slice(start, start + this.itemsPerPage);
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

        formatRupiah(price) {
            if (price == 0 || price == null) return 'GRATIS';
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(price);
        },

        getSummary(item) {
            const text = (item.link_description || '').trim();
            if (!text || /^https?:\/\//i.test(text)) {
                return 'Informasi isi buku dan akses baca tersedia di halaman detail.';
            }
            return text;
        },

        getUrl(item) {
            if (item.slug && item.slug.trim() !== '') {
                return '/buku/' + encodeURIComponent(item.slug);
            }
            return '/buku/' + item.id;
        }
    };
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
