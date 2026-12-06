<?php
/**
 * Dropdown standar "Akses Cepat Web" untuk header seluruh halaman admin.
 */
?>
<div class="relative" x-data="{ linkDropdown: false }">
    <button type="button" @click="linkDropdown = !linkDropdown" class="relative p-2.5 rounded-xl text-gray-500 hover:text-gray-800 hover:bg-gray-100 transition focus:outline-none" title="Tautan Web" aria-label="Akses Cepat Web">
        <i class="fa-solid fa-link text-lg"></i>
    </button>

    <div x-show="linkDropdown"
         @click.outside="linkDropdown = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-gray-100 py-2 z-50"
         style="display: none;">

        <div class="px-4 py-1.5 border-b border-gray-100">
            <span class="text-xs font-bold text-gray-800">Akses Cepat Web</span>
        </div>

        <div class="py-1">
            <a href="../index.php" target="_blank" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 transition">
                <i class="fa-solid fa-globe w-4 text-center text-gray-400"></i>
                Web Iqra
            </a>
            <a href="../pengajar" target="_blank" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 transition">
                <i class="fa-solid fa-chalkboard-user w-4 text-center text-gray-400"></i>
                Panel Pengajar
            </a>
            <a href="../donatur" target="_blank" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 transition">
                <i class="fa-solid fa-hand-holding-heart w-4 text-center text-gray-400"></i>
                Panel Donatur
            </a>
            <a href="../pembelajar" target="_blank" class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-emerald-50 hover:text-emerald-600 transition">
                <i class="fa-solid fa-users w-4 text-center text-gray-400"></i>
                Panel Member
            </a>
        </div>
    </div>
</div>
