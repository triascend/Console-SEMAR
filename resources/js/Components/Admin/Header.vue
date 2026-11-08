<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    sidebarOpen: Boolean,
});

defineEmits(['toggle-sidebar']);
</script>

<template>
    <header class="h-16 bg-white border-b border-gray-200 sticky top-0 z-30 flex items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-4">
            <!-- Mobile Toggle -->
            <button
                @click="$emit('toggle-sidebar')"
                class="lg:hidden p-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100 transition"
                title="Buka Menu"
            >
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <div>
                <span class="text-xs text-gray-500 font-medium">Panel Administrasi RT 01 / RW 05</span>
                <div class="text-sm font-bold text-gray-900">Kelurahan Damai Sejahtera</div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Sistem Aktif
            </span>

            <Link
                :href="route('profile.edit')"
                class="text-xs font-semibold text-gray-600 hover:text-blue-600 px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-50 transition"
            >
                Profil Akun
            </Link>
        </div>
    </header>
</template>
