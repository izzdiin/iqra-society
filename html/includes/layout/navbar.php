<?php
/**
 * Shared sticky Header & Mobile Drawer untuk halaman publik IQRA' Society.
 * Konsolidasi 6 menu utama: Beranda, Kelas, Pustaka (dropdown ringkas), Kegiatan, Donasi, Tentang (dropdown ringkas).
 */
require_once __DIR__ . '/../avatar_helper.php';
$cfg = (isset($layout_config) && is_array($layout_config)) ? $layout_config : [];

$is_logged_in = isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true;
$username     = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? 'User');
$role         = strtolower((string) ($_SESSION['role'] ?? ''));

$dashboardLink = '/';
if (in_array($role, ['super_administrator', 'administrator', 'admin'], true)) {
    $dashboardLink = '/admin';
} elseif ($role === 'pengajar') {
    $dashboardLink = '/pengajar';
} elseif ($role === 'pembelajar') {
    $dashboardLink = '/pembelajar';
} elseif ($role === 'donatur') {
    $dashboardLink = '/donatur';
}

$resolved_active_nav = trim((string) ($cfg['active_nav'] ?? $active_nav ?? ''));
if ($resolved_active_nav === 'buku') {
    $resolved_active_nav = 'pustaka';
}
if ($resolved_active_nav === '') {
    $req_path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $req_path = $req_path !== '/' ? rtrim($req_path, '/') : '/';
    if ($req_path === '/') {
        $resolved_active_nav = 'beranda';
    } elseif ($req_path === '/kelas' || str_starts_with($req_path, '/kelas/')) {
        $resolved_active_nav = 'kelas';
    } elseif (
        $req_path === '/buku'
        || str_starts_with($req_path, '/buku/')
        || $req_path === '/artikel'
        || str_starts_with($req_path, '/post/')
        || $req_path === '/unduhan'
        || $req_path === '/kitab-rujukan'
    ) {
        $resolved_active_nav = 'pustaka';
    } elseif ($req_path === '/kegiatan' || str_starts_with($req_path, '/kegiatan/')) {
        $resolved_active_nav = 'kegiatan';
    } elseif (in_array($req_path, ['/tentang-kami', '/legalitas', '/kebijakan-privasi', '/syarat-ketentuan'], true)) {
        $resolved_active_nav = 'tentang';
    }
}

$desktop_nav_cls = static function (string $key, string $active): string {
    $base = 'nav-link relative inline-flex items-center gap-1 text-sm font-bold transition py-1 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 ';
    return $base . ($key === $active ? 'text-emerald-700 active' : 'text-gray-700 hover:text-emerald-700');
};

$mobile_nav_cls = static function (string $key, string $active): string {
    $base = 'mobile-link min-h-[44px] flex items-center px-4 py-2.5 rounded-xl font-bold text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 ';
    return $base . ($key === $active ? 'text-emerald-800 bg-emerald-50' : 'text-gray-700 hover:text-emerald-800 hover:bg-emerald-50/60');
};

$pustaka_subitems = [
    ['label' => 'Buku',          'href' => '/buku',          'icon' => 'fa-book'],
    ['label' => 'Artikel',       'href' => '/artikel',       'icon' => 'fa-newspaper'],
    ['label' => 'Unduhan',       'href' => '/unduhan',       'icon' => 'fa-file-arrow-down'],
    ['label' => 'Kitab Rujukan', 'href' => '/kitab-rujukan', 'icon' => 'fa-book-quran'],
];

$tentang_subitems = [
    ['label' => 'Profil',    'href' => '/tentang-kami', 'icon' => 'fa-building-columns'],
    ['label' => 'Legalitas', 'href' => '/legalitas',    'icon' => 'fa-scale-balanced'],
    ['label' => 'Program',   'href' => '/#program',     'icon' => 'fa-layer-group'],
    ['label' => 'Pengurus',  'href' => '/#pengurus',    'icon' => 'fa-users'],
    ['label' => 'Kontak',    'href' => '/#kontak',      'icon' => 'fa-envelope'],
];

$session_avatar_url = iqra_avatar_url($_SESSION['avatar'] ?? null, '/uploads/avatars/');
$has_session_avatar = $session_avatar_url !== null;
?>
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[1100] focus:bg-emerald-800 focus:text-white focus:px-4 focus:py-2.5 focus:rounded-xl focus:text-xs focus:font-bold focus:shadow-lg">
    Langsung ke konten utama
</a>

<header id="site-header" class="site-header bg-white/95 backdrop-blur-md transition-all border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-[72px] gap-4">

            <!-- Brand Logo -->
            <a href="/" class="flex items-center gap-3 shrink-0 rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2" aria-label="Beranda IQRA' Society">
                <img src="/asset/img/logo_kitab.png" alt="Logo IQRA' Society" width="38" height="40" loading="eager" class="h-9 w-auto object-contain shrink-0">
                <div class="flex flex-col font-zilla leading-tight">
                    <span class="text-lg font-bold text-emerald-900 tracking-wide uppercase leading-none">IQRA'</span>
                    <span class="text-base font-semibold text-lime-700 tracking-normal leading-none mt-0.5">Society</span>
                </div>
            </a>

            <!-- Navigasi Utama Desktop (6 Item) -->
            <nav class="hidden lg:flex items-center gap-6 xl:gap-8" id="desktop-nav" aria-label="Navigasi Utama">
                <a href="/" class="<?= $desktop_nav_cls('beranda', $resolved_active_nav) ?>">Beranda</a>
                <a href="/kelas" class="<?= $desktop_nav_cls('kelas', $resolved_active_nav) ?>">Kelas</a>

                <div class="relative"
                     x-data="{ open: false }"
                     @mouseenter="open = true"
                     @mouseleave="open = false"
                     @click.outside="open = false"
                     @keydown.escape.window="open = false">
                    <button id="pustaka-menu-btn"
                            type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            aria-controls="pustaka-dropdown"
                            aria-haspopup="true"
                            class="<?= $desktop_nav_cls('pustaka', $resolved_active_nav) ?> gap-1.5">
                        <span>Pustaka</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-150" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
                    </button>

                    <div id="pustaka-dropdown"
                         x-show="open"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="absolute left-0 top-full pt-2 z-50">
                        <div class="w-48 bg-white rounded-2xl shadow-xl border border-gray-100 py-1.5" role="menu" aria-labelledby="pustaka-menu-btn">
                            <?php foreach ($pustaka_subitems as $sub): ?>
                            <a href="<?= htmlspecialchars($sub['href'], ENT_QUOTES, 'UTF-8') ?>"
                               @click="open = false"
                               role="menuitem"
                               class="flex items-center gap-2.5 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-emerald-50 hover:text-emerald-800 transition focus-visible:outline-none focus-visible:bg-emerald-50 focus-visible:text-emerald-800">
                                <i class="fa-solid <?= htmlspecialchars($sub['icon'], ENT_QUOTES, 'UTF-8') ?> w-4 text-center text-emerald-700 text-xs" aria-hidden="true"></i>
                                <span><?= htmlspecialchars($sub['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <a href="/kegiatan" class="<?= $desktop_nav_cls('kegiatan', $resolved_active_nav) ?>">Kegiatan</a>
                <a href="/#donasi" class="<?= $desktop_nav_cls('donasi', $resolved_active_nav) ?>">Donasi</a>

                <div class="relative"
                     x-data="{ open: false }"
                     @mouseenter="open = true"
                     @mouseleave="open = false"
                     @click.outside="open = false"
                     @keydown.escape.window="open = false">
                    <button id="tentang-menu-btn"
                            type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            aria-controls="tentang-dropdown"
                            aria-haspopup="true"
                            class="<?= $desktop_nav_cls('tentang', $resolved_active_nav) ?> gap-1.5">
                        <span>Tentang</span>
                        <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-150" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
                    </button>

                    <div id="tentang-dropdown"
                         x-show="open"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-1"
                         class="absolute right-0 top-full pt-2 z-50">
                        <div class="w-48 bg-white rounded-2xl shadow-xl border border-gray-100 py-1.5" role="menu" aria-labelledby="tentang-menu-btn">
                            <?php foreach ($tentang_subitems as $sub): ?>
                            <a href="<?= htmlspecialchars($sub['href'], ENT_QUOTES, 'UTF-8') ?>"
                               @click="open = false"
                               role="menuitem"
                               class="flex items-center gap-2.5 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-emerald-50 hover:text-emerald-800 transition focus-visible:outline-none focus-visible:bg-emerald-50 focus-visible:text-emerald-800">
                                <i class="fa-solid <?= htmlspecialchars($sub['icon'], ENT_QUOTES, 'UTF-8') ?> w-4 text-center text-emerald-700 text-xs" aria-hidden="true"></i>
                                <span><?= htmlspecialchars($sub['label'], ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Area Aksi Kanan Desktop -->
            <div class="hidden lg:flex items-center gap-3 shrink-0">
                <?php if ($is_logged_in): ?>
                    <div class="relative"
                         x-data="{ userDropdown: false }"
                         @click.outside="userDropdown = false"
                         @keydown.escape.window="userDropdown = false">
                        <button type="button"
                                @click="userDropdown = !userDropdown"
                                :aria-expanded="userDropdown.toString()"
                                aria-haspopup="true"
                                aria-label="Menu Akun"
                                class="flex items-center gap-2 rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2 transition-transform hover:scale-105">
                            <?php if ($has_session_avatar): ?>
                                <img src="<?= htmlspecialchars($session_avatar_url, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="Avatar <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                                     width="40"
                                     height="40"
                                     referrerpolicy="no-referrer"
                                     class="w-10 h-10 aspect-square rounded-full object-cover object-top border border-emerald-600 shrink-0">
                            <?php else: ?>
                                <div class="w-10 h-10 rounded-full bg-emerald-100 border border-emerald-600 flex items-center justify-center text-emerald-700 shrink-0">
                                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                                </div>
                            <?php endif; ?>
                        </button>

                        <div x-show="userDropdown"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50">
                            <div class="px-4 py-2 bg-emerald-800 mx-2 mt-1 mb-2 rounded-xl">
                                <div class="flex flex-col truncate">
                                    <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-[10px] text-lime-300 font-semibold uppercase tracking-wider truncate"><?= htmlspecialchars((string) ($_SESSION['role'] ?? 'Anggota'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                            <div class="py-1">
                                <a href="<?= htmlspecialchars($dashboardLink, ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-gray-700 hover:bg-emerald-50 hover:text-emerald-800 transition">
                                    <i class="fa-solid fa-gauge w-4 text-center text-emerald-700" aria-hidden="true"></i>
                                    <span>Dashboard Akun</span>
                                </a>
                                <a href="/logout" class="flex items-center gap-2.5 px-4 py-2.5 text-xs font-semibold text-red-700 hover:bg-red-50 transition">
                                    <i class="fa-solid fa-right-from-bracket w-4 text-center" aria-hidden="true"></i>
                                    <span>Keluar</span>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/login" class="min-h-10 inline-flex items-center justify-center border border-emerald-800 text-emerald-800 hover:bg-emerald-50 font-bold text-xs px-4 py-2.5 rounded-xl transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                        Masuk
                    </a>
                    <a href="/register" class="min-h-10 inline-flex items-center justify-center bg-emerald-800 hover:bg-emerald-900 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 focus-visible:ring-offset-2">
                        Daftar
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile Hamburger Button -->
            <button id="menu-btn"
                    type="button"
                    class="lg:hidden min-w-11 min-h-11 inline-flex items-center justify-center text-gray-700 text-xl rounded-xl hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700"
                    aria-label="Buka Menu Navigasi"
                    aria-expanded="false"
                    aria-controls="mobile-menu">
                <i id="menu-icon" class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <nav id="mobile-menu"
         class="hidden lg:hidden absolute left-0 w-full bg-white border-b border-gray-100 shadow-xl max-h-[calc(100vh-72px)] overflow-y-auto z-50"
         aria-label="Navigasi Seluler">
        <div class="px-4 pt-3 pb-6 space-y-1">
            <a href="/" class="<?= $mobile_nav_cls('beranda', $resolved_active_nav) ?>">Beranda</a>
            <a href="/kelas" class="<?= $mobile_nav_cls('kelas', $resolved_active_nav) ?>">Kelas</a>

            <!-- Accordion Pustaka -->
            <div x-data="{ pustakaOpen: <?= $resolved_active_nav === 'pustaka' ? 'true' : 'false' ?> }">
                <button type="button"
                        @click="pustakaOpen = !pustakaOpen"
                        :aria-expanded="pustakaOpen.toString()"
                        aria-controls="mobile-pustaka-sub"
                        class="min-h-[44px] w-full flex items-center justify-between px-4 py-2.5 rounded-xl font-bold text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 <?= $resolved_active_nav === 'pustaka' ? 'text-emerald-800 bg-emerald-50' : 'text-gray-700 hover:text-emerald-800 hover:bg-emerald-50/60' ?>">
                    <span>Pustaka</span>
                    <i class="fa-solid fa-chevron-down text-xs transition-transform duration-150" :class="pustakaOpen ? 'rotate-180' : ''" aria-hidden="true"></i>
                </button>
                <div id="mobile-pustaka-sub" x-show="pustakaOpen" x-cloak class="pl-4 mt-1 space-y-1">
                    <?php foreach ($pustaka_subitems as $sub): ?>
                    <a href="<?= htmlspecialchars($sub['href'], ENT_QUOTES, 'UTF-8') ?>"
                       class="mobile-link min-h-[44px] flex items-center gap-2.5 px-4 py-2 rounded-xl font-semibold text-sm text-gray-600 hover:bg-emerald-50 hover:text-emerald-800 transition">
                        <i class="fa-solid <?= htmlspecialchars($sub['icon'], ENT_QUOTES, 'UTF-8') ?> w-4 text-center text-emerald-700 text-xs" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($sub['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <a href="/kegiatan" class="<?= $mobile_nav_cls('kegiatan', $resolved_active_nav) ?>">Kegiatan</a>
            <a href="/#donasi" class="<?= $mobile_nav_cls('donasi', $resolved_active_nav) ?>">Donasi</a>

            <!-- Accordion Tentang -->
            <div x-data="{ tentangOpen: <?= $resolved_active_nav === 'tentang' ? 'true' : 'false' ?> }">
                <button type="button"
                        @click="tentangOpen = !tentangOpen"
                        :aria-expanded="tentangOpen.toString()"
                        aria-controls="mobile-tentang-sub"
                        class="min-h-[44px] w-full flex items-center justify-between px-4 py-2.5 rounded-xl font-bold text-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700 <?= $resolved_active_nav === 'tentang' ? 'text-emerald-800 bg-emerald-50' : 'text-gray-700 hover:text-emerald-800 hover:bg-emerald-50/60' ?>">
                    <span>Tentang</span>
                    <i class="fa-solid fa-chevron-down text-xs transition-transform duration-150" :class="tentangOpen ? 'rotate-180' : ''" aria-hidden="true"></i>
                </button>
                <div id="mobile-tentang-sub" x-show="tentangOpen" x-cloak class="pl-4 mt-1 space-y-1">
                    <?php foreach ($tentang_subitems as $sub): ?>
                    <a href="<?= htmlspecialchars($sub['href'], ENT_QUOTES, 'UTF-8') ?>"
                       class="mobile-link min-h-[44px] flex items-center gap-2.5 px-4 py-2 rounded-xl font-semibold text-sm text-gray-600 hover:bg-emerald-50 hover:text-emerald-800 transition">
                        <i class="fa-solid <?= htmlspecialchars($sub['icon'], ENT_QUOTES, 'UTF-8') ?> w-4 text-center text-emerald-700 text-xs" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($sub['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Auth Mobile -->
            <div class="pt-3 border-t border-gray-100 space-y-2 mt-2">
                <?php if ($is_logged_in): ?>
                    <div class="flex items-center gap-3 bg-emerald-800 px-4 py-3 rounded-xl mb-3 shrink-0">
                        <?php if ($has_session_avatar): ?>
                            <img src="<?= htmlspecialchars($session_avatar_url, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="Avatar <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                                 width="40"
                                 height="40"
                                 referrerpolicy="no-referrer"
                                 class="w-10 h-10 aspect-square rounded-full object-cover object-top border border-emerald-400 shrink-0">
                        <?php else: ?>
                            <div class="w-10 h-10 rounded-full bg-emerald-700 border border-emerald-400 flex items-center justify-center text-white shrink-0">
                                <i class="fa-solid fa-user" aria-hidden="true"></i>
                            </div>
                        <?php endif; ?>
                        <div class="flex flex-col truncate">
                            <span class="text-xs font-bold text-white truncate"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-[10px] text-lime-300 font-semibold uppercase tracking-wider truncate"><?= htmlspecialchars((string) ($_SESSION['role'] ?? 'Anggota'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="<?= htmlspecialchars($dashboardLink, ENT_QUOTES, 'UTF-8') ?>" class="mobile-link min-h-[44px] border border-emerald-200 bg-emerald-50 text-emerald-800 font-bold text-xs px-2 py-2.5 rounded-xl transition flex items-center justify-center gap-1.5 shrink-0">
                            <i class="fa-solid fa-gauge" aria-hidden="true"></i>
                            <span class="truncate">Dashboard</span>
                        </a>
                        <a href="/logout" class="mobile-link min-h-[44px] bg-red-600 hover:bg-red-700 text-white font-bold text-xs px-2 py-2.5 rounded-xl transition flex items-center justify-center gap-1.5 shrink-0">
                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                            <span>Keluar</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="/login" class="mobile-link min-h-[44px] flex items-center justify-center border border-emerald-800 text-emerald-800 hover:bg-emerald-50 font-bold text-xs px-4 py-2.5 rounded-xl transition">
                            Masuk
                        </a>
                        <a href="/register" class="mobile-link min-h-[44px] flex items-center justify-center bg-emerald-800 hover:bg-emerald-900 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition">
                            Daftar
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
