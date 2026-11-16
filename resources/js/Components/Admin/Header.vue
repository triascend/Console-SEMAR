<script setup>
import { usePage } from '@inertiajs/vue3';

defineProps({
    mobileOpen: Boolean,
    desktopOpen: {
        type: Boolean,
        default: true,
    },
});

defineEmits(['toggle-sidebar']);

const page = usePage();
</script>

<template>
    <header class="h-[72px] bg-white border-b border-sky-100 sticky top-0 z-30 flex items-center justify-between px-3.5 sm:px-6 lg:px-8 shrink-0">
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
                <span
                    class="text-[11px] sm:text-xs font-bold tracking-wider uppercase block leading-none mb-1"
                    :class="$page.props.auth?.user?.is_super_admin ? 'text-purple-600' : 'text-sky-600'"
                >
                    {{ $page.props.auth?.user?.is_super_admin ? 'GRIA PLATFORM' : ($page.props.current_rt?.nama_rt ? 'GRIA ' + $page.props.current_rt.nama_rt.toUpperCase() + ' ADMIN' : 'GRIA RT ADMIN') }}
                </span>
                <div class="text-sm sm:text-base font-extrabold text-slate-900 truncate leading-tight">
                    {{ $page.props.auth?.user?.is_super_admin ? 'Manajemen Multi-RT' : ([$page.props.current_rt?.nama_rt, $page.props.current_rt?.nama_rw, $page.props.current_rt?.kelurahan].filter(Boolean).join(' ') || 'Portal RT') }}
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            <!-- User Role / Jabatan Badge -->
            <div v-if="$page.props.auth?.user" class="hidden sm:flex items-center gap-2">
                <span
                    v-if="$page.props.auth.user.is_super_admin"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200 shadow-2xs"
                >
                    <svg class="w-3.5 h-3.5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Super Admin Platform</span>
                </span>
                <span
                    v-else
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200 shadow-2xs"
                >
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <span>{{ $page.props.auth.user.jabatan || 'Pengurus RT' }}</span>
                </span>
            </div>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span class="hidden sm:inline">Sistem Aktif</span>
            </span>
        </div>
    </header>
</template>
