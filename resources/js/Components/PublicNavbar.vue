<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-4xl mx-auto px-4 sm:px-6">
            <div class="flex justify-between h-16 items-center">
                <!-- Brand RT -->
                <Link :href="route('public.lapor.index')" class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-700 to-blue-500 flex items-center justify-center text-white font-black text-sm shadow-xs shrink-0">
                        RT
                    </div>
                    <div class="min-w-0">
                        <span class="text-base font-extrabold text-gray-900 leading-tight block truncate">
                            Warga RT 01
                        </span>
                        <span class="text-[11px] text-gray-500 font-medium block truncate">Portal Layanan & Aduan</span>
                    </div>
                </Link>

                <!-- Navigation Action Buttons -->
                <nav class="flex items-center gap-1.5 sm:gap-2">
                    <Link
                        :href="route('public.lapor.index')"
                        class="px-3 py-2 text-xs sm:text-sm font-bold rounded-xl transition flex items-center gap-1.5"
                        :class="$page.component === 'Public/Lapor' ? 'text-blue-700 bg-blue-50 ring-1 ring-blue-200' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100'"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Lapor</span>
                    </Link>

                    <Link
                        :href="route('public.tracking.index')"
                        class="px-3 py-2 text-xs sm:text-sm font-bold rounded-xl transition flex items-center gap-1.5"
                        :class="$page.component === 'Public/Tracking' ? 'text-blue-700 bg-blue-50 ring-1 ring-blue-200' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100'"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Lacak Resi</span>
                    </Link>

                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="ml-1 p-2 sm:px-3 sm:py-2 text-xs font-bold rounded-xl bg-gray-900 text-white hover:bg-gray-800 transition shadow-xs flex items-center gap-1"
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
                        class="ml-1 p-2 sm:px-3 sm:py-2 text-xs font-semibold rounded-xl text-gray-600 hover:text-gray-900 hover:bg-gray-100 border border-gray-200 transition"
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
