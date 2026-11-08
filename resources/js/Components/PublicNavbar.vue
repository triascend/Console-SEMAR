<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-lg shadow-sm">
                        RT
                    </div>
                    <div>
                        <Link :href="route('public.lapor.index')" class="text-lg font-bold text-gray-900 hover:text-blue-600 transition">
                            Sistem Warga RT 01
                        </Link>
                        <p class="text-xs text-gray-500">Portal Pengaduan & Layanan Warga</p>
                    </div>
                </div>

                <nav class="flex items-center gap-2 sm:gap-4">
                    <Link
                        :href="route('public.lapor.index')"
                        class="px-3 py-2 text-sm font-medium rounded-lg transition"
                        :class="$page.component === 'Public/Lapor' ? 'text-blue-600 bg-blue-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100'"
                    >
                        Lapor Aduan
                    </Link>
                    <Link
                        :href="route('public.tracking.index')"
                        class="px-3 py-2 text-sm font-medium rounded-lg transition"
                        :class="$page.component === 'Public/Tracking' ? 'text-blue-600 bg-blue-50' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100'"
                    >
                        Lacak Resi
                    </Link>
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="ml-2 px-3.5 py-1.5 text-sm font-semibold rounded-lg bg-gray-900 text-white hover:bg-gray-800 transition shadow-sm"
                    >
                        Dashboard Admin
                    </Link>
                    <Link
                        v-else
                        :href="route('login')"
                        class="ml-2 px-3 py-1.5 text-sm font-medium rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition"
                    >
                        Login Pengurus
                    </Link>
                </nav>
            </div>
        </div>
    </header>
</template>
