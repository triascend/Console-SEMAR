<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: Number,
        default: 404,
    },
    message: {
        type: String,
        default: '',
    },
});

const page = usePage();
const isAuthenticated = computed(() => !!page.props.auth?.user);

const errorDetails = computed(() => {
    switch (props.status) {
        case 404:
            return {
                code: '404',
                badgeText: 'Halaman Tidak Ditemukan',
                badgeColor: 'bg-amber-100 text-amber-800 border-amber-200',
                title: 'Data atau Halaman Tidak Tersedia',
                desc: props.message || 'Halaman yang Anda tuju mungkin salah ketik, sudah dipindahkan, atau data warga/RT tersebut telah dihapus.',
                icon: 'search',
                primaryBtn: {
                    text: isAuthenticated.value ? 'Kembali ke Dashboard' : 'Kembali ke Beranda',
                    href: isAuthenticated.value ? route('admin.dashboard') : '/login',
                },
            };
        case 403:
            return {
                code: '403',
                badgeText: 'Akses Ditolak',
                badgeColor: 'bg-rose-100 text-rose-800 border-rose-200',
                title: 'Wewenang Akses Terbatas',
                desc: props.message || 'Anda tidak memiliki hak izin atau wewenang untuk melihat dan mengelola data di halaman ini.',
                icon: 'lock',
                primaryBtn: {
                    text: isAuthenticated.value ? 'Kembali ke Dashboard' : 'Masuk Akun Pengurus',
                    href: isAuthenticated.value ? route('admin.dashboard') : '/login',
                },
            };
        case 419:
            return {
                code: '419',
                badgeText: 'Sesi Kedaluwarsa',
                badgeColor: 'bg-sky-100 text-sky-800 border-sky-200',
                title: 'Sesi Masuk Telah Berakhir',
                desc: 'Demi keamanan data lingkungan RT, sesi otomatis ditutup karena tidak ada aktivitas dalam waktu lama. Silakan masuk kembali.',
                icon: 'clock',
                primaryBtn: {
                    text: 'Masuk Kembali (Login)',
                    href: '/login',
                },
            };
        case 503:
            return {
                code: '503',
                badgeText: 'Pemeliharaan Sistem',
                badgeColor: 'bg-purple-100 text-purple-800 border-purple-200',
                title: 'Sedang Peningkatan Layanan',
                desc: 'Aplikasi SEMAR sedang dalam pemeliharaan berkala untuk meningkatkan stabilitas sistem. Silakan coba kembali sesaat lagi.',
                icon: 'wrench',
                primaryBtn: {
                    text: 'Periksa Ulang Halaman',
                    href: '#reload',
                    isReload: true,
                },
            };
        case 500:
        default:
            return {
                code: props.status ? String(props.status) : '500',
                badgeText: 'Kendala Sistem',
                badgeColor: 'bg-rose-100 text-rose-800 border-rose-200',
                title: 'Terjadi Kendala Teknis Sementara',
                desc: props.message || 'Sistem kami sedang memproses data lain atau terjadi kendala sesaat. Data Anda tetap tersimpan dengan aman.',
                icon: 'server',
                primaryBtn: {
                    text: isAuthenticated.value ? 'Kembali ke Dashboard' : 'Kembali ke Beranda',
                    href: isAuthenticated.value ? route('admin.dashboard') : '/login',
                },
            };
    }
});

const goBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = isAuthenticated.value ? '/admin/dashboard' : '/login';
    }
};

const handleReload = () => {
    window.location.reload();
};
</script>

<template>
    <Head :title="`${errorDetails.code} - ${errorDetails.title} | SEMAR`" />

    <div class="min-h-screen bg-slate-50 flex flex-col items-center justify-center p-4 sm:p-6">
        <!-- Logo Branding Header -->
        <div class="mb-6 text-center">
            <Link href="/login" class="inline-flex flex-col items-center gap-2.5 group">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-sky-600 via-sky-500 to-indigo-600 text-white flex items-center justify-center shadow-lg shadow-sky-500/25 ring-4 ring-sky-100 group-hover:scale-105 transition-transform duration-200">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div>
                    <span class="text-2xl font-black text-slate-900 tracking-wider block font-sans">SEMAR</span>
                    <span class="text-xs font-semibold text-slate-500 tracking-normal block -mt-1">by Triascend</span>
                </div>
            </Link>
        </div>

        <!-- Main Error Card -->
        <div class="w-full max-w-lg bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xl shadow-slate-200/50 text-center relative overflow-hidden">
            <!-- Decorative Background Glow -->
            <div class="absolute -top-16 -right-16 w-36 h-36 bg-sky-100 rounded-full blur-2xl pointer-events-none opacity-60"></div>
            <div class="absolute -bottom-16 -left-16 w-36 h-36 bg-indigo-100 rounded-full blur-2xl pointer-events-none opacity-60"></div>

            <div class="relative z-10 space-y-5">
                <!-- Icon Badge -->
                <div class="mx-auto w-20 h-20 rounded-3xl bg-slate-50 border border-slate-100 flex items-center justify-center shadow-inner">
                    <!-- Search 404 -->
                    <svg v-if="errorDetails.icon === 'search'" class="w-10 h-10 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" />
                    </svg>
                    <!-- Lock 403 -->
                    <svg v-else-if="errorDetails.icon === 'lock'" class="w-10 h-10 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <!-- Clock 419 -->
                    <svg v-else-if="errorDetails.icon === 'clock'" class="w-10 h-10 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <!-- Wrench 503 -->
                    <svg v-else-if="errorDetails.icon === 'wrench'" class="w-10 h-10 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z" />
                    </svg>
                    <!-- Server 500 -->
                    <svg v-else class="w-10 h-10 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                    </svg>
                </div>

                <!-- Status Badge -->
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border tracking-wide" :class="errorDetails.badgeColor">
                    <span>{{ errorDetails.code }}</span>
                    <span>•</span>
                    <span>{{ errorDetails.badgeText }}</span>
                </div>

                <!-- Title & Description -->
                <div>
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        {{ errorDetails.title }}
                    </h1>
                    <p class="mt-2 text-xs sm:text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                        {{ errorDetails.desc }}
                    </p>
                </div>

                <!-- Action Buttons -->
                <div class="pt-3 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                    <!-- Primary Action -->
                    <button
                        v-if="errorDetails.primaryBtn.isReload"
                        type="button"
                        @click="handleReload"
                        class="w-full sm:w-auto px-6 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>{{ errorDetails.primaryBtn.text }}</span>
                    </button>
                    <Link
                        v-else
                        :href="errorDetails.primaryBtn.href"
                        class="w-full sm:w-auto px-6 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                        <span>{{ errorDetails.primaryBtn.text }}</span>
                    </Link>

                    <!-- Secondary Action (Back) -->
                    <button
                        type="button"
                        @click="goBack"
                        class="w-full sm:w-auto px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition flex items-center justify-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Halaman Sebelumnya</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-6 text-center text-xs text-slate-400">
            &copy; {{ new Date().getFullYear() }} SEMAR by Triascend. Sistem Informasi Rukun Tetangga & Warga.
        </div>
    </div>
</template>
