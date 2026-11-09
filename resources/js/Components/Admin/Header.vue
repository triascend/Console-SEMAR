<script setup>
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
    <header class="h-[72px] bg-white border-b border-sky-100 sticky top-0 z-30 flex items-center justify-between px-3.5 sm:px-6 lg:px-8 shadow-xs">
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <!-- Sidebar Toggle Button (Muncul di mobile, dan di desktop HANYA muncul saat sidebar di-hide) -->
            <button
                type="button"
                @click="$emit('toggle-sidebar')"
                class="p-2.5 rounded-xl text-slate-600 hover:text-sky-600 hover:bg-sky-50 transition border border-sky-100 shadow-2xs items-center justify-center shrink-0"
                :class="desktopOpen ? 'flex lg:hidden' : 'flex'"
                title="Tampilkan Sidebar (Ctrl+B)"
                aria-label="Tampilkan Sidebar"
            >
                <!-- Ikon Garis Tiga (Hamburger) -->
                <svg class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <div class="min-w-0 py-1">
                <span class="text-[11px] sm:text-xs text-sky-600 font-bold tracking-wider uppercase block leading-none mb-1">
                    RUKUNIN ADMIN
                </span>
                <div class="text-sm sm:text-base font-extrabold text-slate-900 truncate leading-tight">
                    Lingkungan RT 02 / RW 03
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Sistem Aktif
            </span>
        </div>
    </header>
</template>
