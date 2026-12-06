<?php
/**
 * Shared Footer & UI interactions untuk halaman publik dan dashboard IQRA' Society.
 * Aman dipanggil langsung tanpa head.php (misal dari pembelajar/index.php).
 */
$cfg = (isset($layout_config) && is_array($layout_config)) ? $layout_config : [];
$footer_extra_pb = !empty($cfg['footer_extra_pb']);
$use_swiper = !empty($cfg['use_swiper']);
?>
<footer id="kontak" class="bg-[#053c2e] text-white pt-12 pb-6 border-t border-emerald-900/50 relative overflow-hidden mt-auto">
    <div class="absolute right-0 bottom-0 opacity-10 pointer-events-none translate-x-10 translate-y-10" aria-hidden="true">
        <i class="fa-solid fa-mosque text-[280px]"></i>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10<?= $footer_extra_pb ? ' pb-16 lg:pb-0' : '' ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 pb-10 border-b border-emerald-800/60">

            <div class="lg:col-span-4 pr-0 lg:pr-4">
                <a href="/" class="inline-flex items-center gap-3 mb-4 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300" aria-label="Beranda IQRA' Society">
                    <img src="/asset/img/logo_kitab_white.png"
                         alt="Logo IQRA' Society"
                         width="34"
                         height="36"
                         loading="lazy"
                         onerror="this.onerror=null;this.src='/asset/img/logo_kitab.png';this.classList.add('brightness-0','invert');"
                         class="h-9 w-auto object-contain shrink-0">
                    <div class="flex flex-col font-zilla leading-tight">
                        <span class="text-xl font-bold text-white tracking-wide uppercase leading-none">IQRA'</span>
                        <span class="text-base font-semibold text-lime-400 tracking-normal leading-none mt-0.5">Society</span>
                    </div>
                </a>
                <p class="text-xs text-emerald-100 leading-relaxed max-w-sm mb-6">
                    Komunitas pendidikan Islam yang berfokus pada pembelajaran, diskusi, literasi, dan pengembangan masyarakat melalui ilmu yang bermanfaat. Dikelola oleh Yayasan Granada Madani Peduli.
                </p>
                <div class="flex items-center gap-3">
                    <a href="https://youtube.com/@iqrasociety-r5l"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="YouTube resmi IQRA' Society"
                       class="w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 flex items-center justify-center text-white text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                        <i class="fa-brands fa-youtube" aria-hidden="true"></i>
                    </a>
                    <a href="https://instagram.com/iqrasociety.official/"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="Instagram resmi IQRA' Society"
                       class="w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 flex items-center justify-center text-white text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                        <i class="fa-brands fa-instagram" aria-hidden="true"></i>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-3">
                <h2 class="text-sm font-bold text-white mb-4">Navigasi</h2>
                <div class="grid grid-cols-2 gap-x-2 gap-y-2.5 text-xs text-emerald-100 font-medium">
                    <a href="/" class="hover:text-emerald-200 transition py-0.5">Beranda</a>
                    <a href="/kelas" class="hover:text-emerald-200 transition py-0.5">Kelas</a>
                    <a href="/buku" class="hover:text-emerald-200 transition py-0.5">Buku</a>
                    <a href="/artikel" class="hover:text-emerald-200 transition py-0.5">Artikel</a>
                    <a href="/unduhan" class="hover:text-emerald-200 transition py-0.5">Unduhan</a>
                    <a href="/kitab-rujukan" class="hover:text-emerald-200 transition py-0.5">Kitab Rujukan</a>
                    <a href="/kegiatan" class="hover:text-emerald-200 transition py-0.5">Kegiatan</a>
                    <a href="/#donasi" class="hover:text-emerald-200 transition py-0.5">Donasi</a>
                    <a href="/tentang-kami" class="hover:text-emerald-200 transition py-0.5">Profil</a>
                    <a href="/#program" class="hover:text-emerald-200 transition py-0.5">Program</a>
                    <a href="/#pengurus" class="hover:text-emerald-200 transition py-0.5">Pengurus</a>
                    <a href="/legalitas" class="hover:text-emerald-200 transition py-0.5">Legalitas</a>
                </div>
            </div>

            <div class="lg:col-span-2">
                <h2 class="text-sm font-bold text-white mb-4">Kontak Resmi</h2>
                <ul class="space-y-3 text-xs text-emerald-100">
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-location-dot text-emerald-300 mt-0.5 text-xs shrink-0" aria-hidden="true"></i>
                        <span>Jakarta Selatan, Indonesia</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <i class="fa-solid fa-envelope text-emerald-300 text-xs shrink-0" aria-hidden="true"></i>
                        <a href="mailto:support@iqrasociety.id" class="hover:text-white transition break-all">support@iqrasociety.id</a>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <i class="fa-solid fa-phone text-emerald-300 text-xs shrink-0" aria-hidden="true"></i>
                        <a href="tel:+6289646961458" class="hover:text-white transition">+62 896-4696-1458</a>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <i class="fa-brands fa-whatsapp text-emerald-300 text-sm shrink-0" aria-hidden="true"></i>
                        <a href="https://wa.me/6289646961458" target="_blank" rel="noopener noreferrer" class="hover:text-white transition">WhatsApp Resmi</a>
                    </li>
                </ul>
            </div>

            <div class="lg:col-span-3">
                <h2 class="text-sm font-bold text-white mb-4">Newsletter</h2>
                <p class="text-xs text-emerald-100 mb-4 leading-relaxed">
                    Dapatkan pembaruan jadwal kajian dan konten edukasi terbaru.
                </p>
                <form id="footer-newsletter-form" class="relative">
                    <label for="footer-newsletter-email" class="sr-only">Alamat email untuk newsletter</label>
                    <input id="footer-newsletter-email"
                           type="email"
                           autocomplete="email"
                           placeholder="Masukkan email Anda"
                           required
                           class="w-full min-h-[44px] bg-white text-gray-900 text-xs placeholder-gray-500 pl-4 pr-12 py-3 rounded-xl focus:outline-none focus:ring-2 focus:ring-emerald-300 font-medium shadow-sm">
                    <button type="submit"
                            aria-label="Daftar newsletter"
                            class="absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 bg-transparent hover:bg-emerald-50 rounded-lg text-emerald-800 flex items-center justify-center transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
                        <i class="fa-solid fa-paper-plane text-emerald-800 text-xs" aria-hidden="true"></i>
                    </button>
                </form>
                <p id="footer-newsletter-status" class="hidden text-[11px] text-lime-300 mt-2 leading-relaxed" role="status" aria-live="polite"></p>
            </div>

        </div>

        <div class="pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-emerald-100/90 gap-3 text-center sm:text-left">
            <p>&copy; <?= date('Y') ?> IQRA' Society &mdash; Yayasan Granada Madani Peduli.</p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="/legalitas" class="hover:text-white transition">Legalitas</a>
                <span aria-hidden="true">|</span>
                <a href="/kebijakan-privasi" class="hover:text-white transition">Kebijakan Privasi</a>
                <span aria-hidden="true">|</span>
                <a href="/syarat-ketentuan" class="hover:text-white transition">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </div>
</footer>

<button id="backToTopBtn"
        type="button"
        aria-label="Kembali ke atas"
        class="fixed bottom-6 right-6 z-50 w-11 h-11 rounded-full bg-emerald-800 hover:bg-emerald-900 text-white shadow-lg border border-emerald-700/30 flex items-center justify-center transition-all duration-300 opacity-0 pointer-events-none translate-y-4 hover:scale-105 active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
    <i class="fa-solid fa-arrow-up text-sm" aria-hidden="true"></i>
</button>

<?php if ($use_swiper): ?>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    const menuBtn = document.getElementById('menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    const menuIcon = document.getElementById('menu-icon');
    const siteHeader = document.getElementById('site-header');
    const mobileLinks = document.querySelectorAll('.mobile-link');
    const backToTopBtn = document.getElementById('backToTopBtn');
    const navLinks = document.querySelectorAll('.nav-link');
    const newsletterForm = document.getElementById('footer-newsletter-form');
    const newsletterStatus = document.getElementById('footer-newsletter-status');
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (menuBtn && mobileMenu && menuIcon) {
        function setMobileMenu(open) {
            mobileMenu.classList.toggle('hidden', !open);
            menuIcon.classList.toggle('fa-bars', !open);
            menuIcon.classList.toggle('fa-xmark', open);
            menuBtn.setAttribute('aria-expanded', String(open));
            menuBtn.setAttribute('aria-label', open ? 'Tutup Menu Navigasi' : 'Buka Menu Navigasi');
        }

        setMobileMenu(false);

        menuBtn.addEventListener('click', function () {
            const isOpen = !mobileMenu.classList.contains('hidden');
            setMobileMenu(!isOpen);
        });

        mobileLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                setMobileMenu(false);
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !mobileMenu.classList.contains('hidden')) {
                setMobileMenu(false);
                menuBtn.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (!mobileMenu.classList.contains('hidden') && siteHeader && !siteHeader.contains(e.target)) {
                setMobileMenu(false);
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 1024) {
                setMobileMenu(false);
            }
        });
    }

    if (newsletterForm && newsletterStatus) {
        newsletterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            newsletterStatus.textContent = 'Layanan newsletter segera hadir. Pantau informasi terbaru melalui media sosial resmi kami.';
            newsletterStatus.classList.remove('hidden');
        });
    }

    if (backToTopBtn) {
        let backToTopTicking = false;

        function updateBackToTop() {
            const visible = window.scrollY > 300;
            backToTopBtn.classList.toggle('opacity-100', visible);
            backToTopBtn.classList.toggle('pointer-events-auto', visible);
            backToTopBtn.classList.toggle('translate-y-0', visible);
            backToTopBtn.classList.toggle('opacity-0', !visible);
            backToTopBtn.classList.toggle('pointer-events-none', !visible);
            backToTopBtn.classList.toggle('translate-y-4', !visible);
            backToTopTicking = false;
        }

        window.addEventListener('scroll', function () {
            if (!backToTopTicking) {
                backToTopTicking = true;
                window.requestAnimationFrame(updateBackToTop);
            }
        }, { passive: true });

        updateBackToTop();

        backToTopBtn.addEventListener('click', function () {
            window.scrollTo({
                top: 0,
                behavior: prefersReducedMotion ? 'auto' : 'smooth'
            });
        });
    }

    if (window.location.pathname === '/' && navLinks.length > 0 && 'IntersectionObserver' in window) {
        const homeSectionMap = {
            beranda: '/',
            donasi: '/#donasi'
        };

        const trackedSections = ['beranda', 'donasi']
            .map(function (id) { return document.getElementById(id); })
            .filter(Boolean);

        if (trackedSections.length > 0) {
            const linkByHref = new Map();
            navLinks.forEach(function (link) {
                const href = link.getAttribute('href');
                if (href) {
                    linkByHref.set(href, link);
                }
            });

            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    const targetHref = homeSectionMap[entry.target.id];
                    if (!targetHref) return;
                    const activeEl = linkByHref.get(targetHref);
                    if (!activeEl) return;
                    Object.values(homeSectionMap).forEach(function (hrefKey) {
                        const el = linkByHref.get(hrefKey);
                        if (el) el.classList.remove('active');
                    });
                    activeEl.classList.add('active');
                });
            }, {
                root: null,
                rootMargin: '-96px 0px -55% 0px',
                threshold: 0
            });

            trackedSections.forEach(function (sec) {
                observer.observe(sec);
            });
        }
    }

    if (typeof Swiper !== 'undefined') {
        const mobileSwiperConfigs = [
            {
                selector: '.pengurusSwiper',
                instance: null,
                options: {
                    slidesPerView: 2.2,
                    spaceBetween: 16,
                    centeredSlides: false,
                    watchOverflow: true,
                    pagination: { el: '.pengurus-pagination', clickable: true },
                    breakpoints: {
                        480: { slidesPerView: 2.8, spaceBetween: 16 },
                        640: { slidesPerView: 3.5, spaceBetween: 20 },
                        768: { slidesPerView: 4.5, spaceBetween: 20 }
                    }
                }
            },
            {
                selector: '.programSwiper',
                instance: null,
                options: {
                    slidesPerView: 1,
                    spaceBetween: 16,
                    watchOverflow: true,
                    pagination: { el: '.program-pagination', clickable: true },
                    breakpoints: {
                        640: { slidesPerView: 2, spaceBetween: 20 },
                        768: { slidesPerView: 3, spaceBetween: 20 }
                    }
                }
            },
            {
                selector: '.kegiatanSwiper',
                instance: null,
                options: {
                    slidesPerView: 1.2,
                    spaceBetween: 16,
                    watchOverflow: true,
                    pagination: { el: '.kegiatan-pagination', clickable: true },
                    breakpoints: {
                        480: { slidesPerView: 1.8, spaceBetween: 16 },
                        640: { slidesPerView: 2.2, spaceBetween: 20 },
                        768: { slidesPerView: 3.2, spaceBetween: 20 }
                    }
                }
            }
        ];

        function updateMobileSwipers() {
            const isMobile = window.innerWidth < 1024;
            mobileSwiperConfigs.forEach(function (item) {
                const element = document.querySelector(item.selector);
                if (!element) return;
                if (isMobile) {
                    if (!item.instance) {
                        item.instance = new Swiper(element, item.options);
                    }
                } else if (item.instance) {
                    item.instance.destroy(true, true);
                    item.instance = null;
                }
            });
        }

        const bukuElement = document.querySelector('.bukuSwiper');
        const bukuSwiper = bukuElement ? new Swiper(bukuElement, {
            slidesPerView: 2,
            spaceBetween: 12,
            watchOverflow: true,
            navigation: { nextEl: '.buku-next-btn', prevEl: '.buku-prev-btn' },
            breakpoints: {
                640: { slidesPerView: 3, spaceBetween: 12 },
                1024: { slidesPerView: 4, spaceBetween: 12 }
            }
        }) : null;

        const kelasElement = document.querySelector('.kelasSwiper');
        const kelasSwiper = kelasElement ? new Swiper(kelasElement, {
            slidesPerView: 2,
            spaceBetween: 12,
            watchOverflow: true,
            navigation: { nextEl: '.kelas-next-btn', prevEl: '.kelas-prev-btn' },
            breakpoints: {
                640: { slidesPerView: 3, spaceBetween: 12 },
                1024: { slidesPerView: 3, spaceBetween: 12 },
                1280: { slidesPerView: 4, spaceBetween: 12 }
            }
        }) : null;

        updateMobileSwipers();

        let resizeTimer = null;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                updateMobileSwipers();
                if (bukuSwiper) bukuSwiper.update();
                if (kelasSwiper) kelasSwiper.update();
            }, 150);
        });
    }
});
</script>
</body>
</html>
