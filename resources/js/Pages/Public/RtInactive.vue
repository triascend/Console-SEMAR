<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';

defineProps({
    rt: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <Head :title="`Portal Nonaktif - ${rt?.nama_rt || 'Gria'}`" />

    <div class="min-h-screen bg-sky-50/40 text-slate-800 flex flex-col pb-16">
        <!-- Top Navbar -->
        <PublicNavbar :rt="rt" />

        <main class="flex-1 max-w-xl w-full mx-auto px-4 sm:px-6 py-12 sm:py-20 flex items-center justify-center">
            <div class="bg-white rounded-3xl p-6 sm:p-10 border border-amber-200 text-center shadow-sm w-full space-y-4">
                <div class="w-14 h-14 rounded-2xl bg-amber-100 text-amber-700 font-black text-xl mx-auto flex items-center justify-center">
                    !
                </div>

                <div class="space-y-2">
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                        Status Nonaktif
                    </span>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        Portal {{ rt?.nama_rt || 'RT' }} Sedang Dinonaktifkan
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed max-w-md mx-auto">
                        Layanan publik digital untuk unit {{ rt?.nama_rt || 'RT ini' }} ({{ rt?.nama_lingkungan || 'Lingkungan Warga' }}) sedang ditangguhkan sementara oleh pengelola platform.
                    </p>
                </div>

                <div class="pt-4 border-t border-sky-100 flex flex-col sm:flex-row gap-2.5 justify-center">
                    <Link
                        :href="route('public.directory')"
                        class="px-5 py-3 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs shadow-xs transition"
                    >
                        Kembali ke Direktori RT
                    </Link>
                    <Link
                        :href="route('login')"
                        class="px-5 py-3 rounded-xl border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-xs transition"
                    >
                        Login Pengurus
                    </Link>
                </div>
            </div>
        </main>
    </div>
</template>