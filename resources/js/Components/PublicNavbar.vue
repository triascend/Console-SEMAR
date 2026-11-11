<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const logoError = ref(false);
</script>

<template>
    <header class="bg-white border-b border-sky-100 sticky top-0 z-30 shadow-xs">
        <div class="max-w-4xl mx-auto px-4 sm:px-6">
            <div class="flex justify-between h-16 items-center">
                <!-- Brand RT -->
                <Link :href="route('public.lapor.index')" class="flex items-center gap-2.5 min-w-0">
                    <img
                        v-if="!logoError"
                        src="/images/logo-dashboard.png"
                        alt="Logo Gria RT 14"
                        class="h-9 w-auto max-w-[100px] object-contain shrink-0"
                        @error="logoError = true"
                    />
                    <div
                        v-else
                        class="w-9 h-9 rounded-xl bg-sky-500 flex items-center justify-center text-white font-black text-sm shadow-xs shrink-0 tracking-wider"
                    >
                        G14
                    </div>
                    <div class="min-w-0">
                        <span class="text-base font-black text-slate-900 leading-tight block truncate">
                            Gria RT 14
                        </span>
                        <span class="text-[11px] text-sky-600 font-bold block truncate">Lingkungan RT 14</span>
                    </div>
                </Link>

                <!-- Navigation Action Buttons -->
                <nav class="flex items-center gap-1.5 sm:gap-2">
                    <Link
                        :href="route('public.lapor.index')"
                        class="px-3 py-2 text-xs sm:text-sm font-bold rounded-xl transition flex items-center gap-1.5"
                        :class="$page.component === 'Public/Lapor' ? 'text-sky-700 bg-sky-50 ring-1 ring-sky-200' : 'text-slate-600 hover:text-sky-600 hover:bg-sky-50'"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Lapor</span>
                    </Link>

                    <Link
                        :href="route('public.tracking.index')"
                        class="px-3 py-2 text-xs sm:text-sm font-bold rounded-xl transition flex items-center gap-1.5"
                        :class="$page.component === 'Public/Tracking' ? 'text-sky-700 bg-sky-50 ring-1 ring-sky-200' : 'text-slate-600 hover:text-sky-600 hover:bg-sky-50'"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Lacak Resi</span>
                    </Link>

                    <Link
                        v-if="$page.props.active_modules?.iuran !== false"
                        :href="route('public.iuran.index')"
                        class="px-3 py-2 text-xs sm:text-sm font-bold rounded-xl transition flex items-center gap-1.5"
                        :class="$page.component === 'Public/CekIuran' ? 'text-sky-700 bg-sky-50 ring-1 ring-sky-200' : 'text-slate-600 hover:text-sky-600 hover:bg-sky-50'"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        <span>Cek Iuran</span>
                    </Link>

                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="ml-1 p-2 sm:px-3 sm:py-2 text-xs font-bold rounded-xl bg-sky-500 text-white hover:bg-sky-600 transition shadow-xs flex items-center gap-1"
                        title="Dashboard Admin"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                        </svg>
                        <span class="hidden sm:inline">Admin</span>
                    </Link>
                    <Link
                        v-else
                        :href="route('login')"
                        class="ml-1 p-2 sm:px-3 sm:py-2 text-xs font-semibold rounded-xl text-sky-700 hover:text-sky-800 hover:bg-sky-50 border border-sky-200 transition"
                        title="Login Pengurus"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        <span class="hidden sm:inline">Login</span>
                    </Link>
                </nav>
            </div>
        </div>
    </header>
</template>
