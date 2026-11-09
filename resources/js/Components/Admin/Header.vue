<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    mobileOpen: Boolean,
    desktopOpen: {
        type: Boolean,
        default: true,
    },
});

defineEmits(['toggle-sidebar']);
</script>

<template>
    <header class="h-16 bg-white border-b border-sky-100 sticky top-0 z-30 flex items-center justify-between px-3.5 sm:px-6 lg:px-8 shadow-xs">
        <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
            <!-- Sidebar Toggle Button (Muncul di mobile, dan di desktop HANYA muncul saat sidebar di-hide) -->
            <button
                type="button"
                @click="$emit('toggle-sidebar')"
                class="p-2 rounded-xl text-slate-600 hover:text-sky-600 hover:bg-sky-50 transition border border-sky-100 shadow-2xs items-center justify-center shrink-0"
                :class="desktopOpen ? 'flex lg:hidden' : 'flex'"
                title="Tampilkan Sidebar (Ctrl+B)"
                aria-label="Tampilkan Sidebar"
            >
                <!-- Ikon Garis Tiga (Hamburger) -->
                <svg class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <div class="min-w-0">
                <span class="text-[11px] sm:text-xs text-sky-600 font-bold tracking-wide block truncate">RUKUNIN ADMIN</span>
                <div class="text-xs sm:text-sm font-extrabold text-slate-900 truncate">Lingkungan RT 02 / RW 03</div>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Sistem Aktif
            </span>

            <Link
                :href="route('profile.edit')"
                class="text-xs font-semibold text-sky-700 hover:text-sky-800 px-2.5 py-1.5 sm:px-3 sm:py-1.5 rounded-lg border border-sky-200 hover:bg-sky-50 transition flex items-center gap-1.5"
            >
                <svg class="w-3.5 h-3.5 sm:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span>Profil Akun</span>
            </Link>
        </div>
    </header>
</template>
