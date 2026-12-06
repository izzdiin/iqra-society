<?php
require_once __DIR__ . '/../includes/auth_middleware.php';
require_once __DIR__ . '/../includes/seo_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$kelas_list = [];
$stmt = $conn->prepare("SELECT k.*, u.fullname AS instructor_name, u.avatar AS instructor_avatar
                        FROM section_kelas k
                        LEFT JOIN users u ON k.instructor_id = u.id
                        WHERE k.status = 'approved'
                        ORDER BY k.id DESC");

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $kelas_list[] = $row;
    }
    $stmt->close();
}

$kelas_json = json_encode($kelas_list, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

$post_title       = "Katalog Kelas Online";
$post_description = "Jelajahi berbagai program kelas online dan edukasi Islam terbaik bersama IQRA Society. Belajar langsung dari pengajar berkompeten di bidangnya.";
$post_keywords    = "Daftar Kelas, Kelas Online, Belajar Islam, IQRA Society, Edukasi Islam";

$current_url = iqra_current_url('/kelas');

$layout_config = [
    'title'       => $post_title . ' - IQRA Society',
    'description' => $post_description,
    'keywords'    => $post_keywords,
    'canonical'   => $current_url,
    'og_url'      => $current_url,
    'active_nav'  => 'kelas',
    'body_class'  => 'bg-gray-50 text-gray-800 antialiased w-full flex flex-col min-h-screen',
];

require_once __DIR__ . '/../includes/layout/head.php';
require_once __DIR__ . '/../includes/layout/navbar.php';
?>

<main id="main-content" x-data="kelasPagination()" class="flex-grow max-w-7xl mx-auto w-full py-8 md:py-16 px-4 sm:px-6 lg:px-8" x-cloak>

    <div class="text-center max-w-3xl mx-auto mb-12">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 mb-4 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-widest shadow-sm">
            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Program Edukasi
        </span>
        <h1 class="text-3xl md:text-5xl font-extrabold font-zilla text-gray-900 leading-tight mb-4">
            Jelajahi Kelas Online
        </h1>
        <p class="text-sm md:text-base text-gray-600 leading-relaxed">
            Tingkatkan pemahaman literasi dan ilmu keislaman Anda melalui program kelas intensif yang dibimbing langsung oleh tenaga pengajar profesional dan berpengalaman.
        </p>
    </div>

    <template x-if="allKelas.length === 0">
        <div class="text-center py-20 bg-white rounded-3xl border border-gray-100 shadow-sm">
            <div class="w-24 h-24 bg-gray-50 text-gray-400 rounded-full flex items-center justify-center mx-auto mb-6 text-4xl">
                <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-900 mb-2 font-zilla">Belum Ada Kelas Tersedia</h2>
            <p class="text-sm text-gray-600">Saat ini belum ada program kelas yang dibuka. Silakan kembali lagi nanti.</p>
        </div>
    </template>

    <template x-if="allKelas.length > 0">
        <div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 min-h-[400px] content-start">
                <template x-for="item in paginatedClasses" :key="item.id">
                    <a :href="getUrl(item)" class="bg-white rounded-3xl overflow-hidden border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col group relative min-w-0">
                        <div class="relative aspect-video bg-emerald-50 overflow-hidden shrink-0">
                            <template x-if="item.preview_image">
                                <img :src="item.preview_image"
                                     :alt="item.title || 'Kelas Online'"
                                     width="800"
                                     height="450"
                                     loading="lazy"
                                     decoding="async"
                                     class="w-full h-full object-cover object-center group-hover:scale-105 transition duration-500">
                            </template>
                            <template x-if="!item.preview_image">
                                <div class="w-full h-full flex items-center justify-center bg-emerald-900 text-white/30">
                                    <i class="fa-solid fa-book-open-reader text-6xl" aria-hidden="true"></i>
                                </div>
                            </template>
                        </div>

                        <div class="p-6 flex-1 flex flex-col justify-between relative min-w-0">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold mb-3">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full"
                                          :class="(item.price == 0 || item.price == null) ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-100 text-amber-800'">
                                        <i class="fa-solid fa-tag" aria-hidden="true"></i>
                                        <span x-text="formatRupiah(item.price)"></span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 px-2.5 py-1 rounded-full">
                                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                                        <span x-text="(item.session_count || 0) + ' Sesi'"></span>
                                    </span>
                                </div>
                                <h2 class="text-xl font-bold font-zilla text-gray-900 group-hover:text-emerald-700 transition line-clamp-2 leading-snug mb-4" x-text="item.title"></h2>
                            </div>

                            <div class="flex items-center justify-between pt-5 border-t border-gray-100 mt-auto min-w-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <template x-if="item.instructor_avatar">
                                        <img :src="'/uploads/avatars/' + item.instructor_avatar"
                                             :alt="item.instructor_name || 'Pengajar'"
                                             width="36"
                                             height="36"
                                             loading="lazy"
                                             decoding="async"
                                             class="w-9 h-9 aspect-square rounded-full object-cover object-top border border-emerald-100 shrink-0">
                                    </template>
                                    <template x-if="!item.instructor_avatar">
                                        <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center text-xs font-bold shrink-0" x-text="getInitial(item.instructor_name)"></div>
                                    </template>
                                    <div class="flex flex-col min-w-0">
                                        <span class="text-[10px] text-gray-600 font-bold uppercase tracking-wider">Pengajar</span>
                                        <span class="text-xs font-bold text-gray-800 truncate max-w-[120px] sm:max-w-[150px]" x-text="item.instructor_name || 'Tutor IQRA'"></span>
                                    </div>
                                </div>

                                <div class="w-9 h-9 rounded-xl bg-gray-100 group-hover:bg-emerald-700 text-gray-600 group-hover:text-white flex items-center justify-center transition-colors shrink-0">
                                    <i class="fa-solid fa-arrow-right text-sm" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </a>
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
function kelasPagination() {
    return {
        allKelas: <?= $kelas_json ?>,
        currentPage: 1,
        itemsPerPage: 9,

        get totalPages() {
            return Math.ceil(this.allKelas.length / this.itemsPerPage);
        },

        get paginatedClasses() {
            const start = (this.currentPage - 1) * this.itemsPerPage;
            return this.allKelas.slice(start, start + this.itemsPerPage);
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

        getInitial(name) {
            if (!name) return 'T';
            return name.charAt(0).toUpperCase();
        },

        getUrl(item) {
            if (item.slug && item.slug.trim() !== '') {
                return '/kelas/' + encodeURIComponent(item.slug);
            }
            return '/kelas/' + item.id;
        }
    };
}
</script>

<?php require_once __DIR__ . '/../includes/layout/footer.php'; ?>
