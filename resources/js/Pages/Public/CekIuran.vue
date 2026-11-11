<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';

const props = defineProps({
    matrix: Object,
    filters: Object,
    availableYears: Array,
});

const selectedTahun = ref(props.filters?.tahun || new Date().getFullYear());
const search = ref(props.filters?.search || '');

const handleFilter = () => {
    router.get(
        route('public.iuran.index'),
        {
            tahun: selectedTahun.value,
            search: search.value,
        },
        { preserveState: true, replace: true }
    );
};

const namaBulan = [
    '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

const formatWaUrl = (namaWarga, alamatRumah) => {
    const text = `Halo Pengurus RT 02 / RW 03,\n\nSaya ingin konfirmasi/membayar iuran warga atas nama:\n• Nama: ${namaWarga}\n• Alamat: ${alamatRumah || '-'}\n• Tahun: ${props.matrix.tahun}\n\nMohon info nomor rekening atau jadwal penagihan tunai. Terima kasih! 🙏`;
    return `https://wa.me/?text=${encodeURIComponent(text)}`;
};
</script>

<template>
    <Head title="Cek & Transparansi Iuran Warga - RT 02 / RW 03" />

    <div class="min-h-screen bg-sky-50/40 text-slate-800 flex flex-col">
        <!-- Top Navbar -->
        <PublicNavbar />

        <!-- Main Content -->
        <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8">
            <!-- Hero Header -->
            <div class="text-center space-y-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800">
                    <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Portal Transparansi Iuran Lingkungan
                </span>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Cek Iuran Warga RT 02 / RW 03
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 max-w-xl mx-auto">
                    Keterbukaan informasi tagihan dan catatan pembayaran iuran bulanan untuk kenyamanan, kebersihan, dan keamanan lingkungan kita bersama.
                </p>
            </div>

            <!-- Transparency Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 sm:gap-4">
                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs text-center sm:text-left">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 block mb-1">
                        Iuran Terkumpul
                    </span>
                    <div class="text-2xl font-black text-emerald-600">
                        Rp {{ Number(matrix.stats.total_terkumpul).toLocaleString('id-ID') }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">Tahun {{ matrix.tahun }}</div>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs text-center sm:text-left">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 block mb-1">
                        Tingkat Kepatuhan
                    </span>
                    <div class="text-2xl font-black text-slate-900">
                        {{ matrix.stats.persentase_lunas }}%
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">Rasio pembayaran lunas</div>
                </div>

                <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs text-center sm:text-left">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 block mb-1">
                        Estimasi Target Kas
                    </span>
                    <div class="text-2xl font-black text-slate-900">
                        Rp {{ Number(matrix.stats.total_estimasi).toLocaleString('id-ID') }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">Total potensi kas 1 tahun</div>
                </div>
            </div>

            <!-- Search and Filter Box -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <form @submit.prevent="handleFilter" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1 relative">
                        <input
                            type="text"
                            v-model="search"
                            placeholder="Ketik nama lengkap atau alamat rumah Anda..."
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                        />
                        <div class="absolute left-3.5 top-3.5 text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <select
                            v-model="selectedTahun"
                            class="px-3.5 py-3 rounded-xl border border-sky-200 text-sm font-bold text-slate-700 bg-white focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                        >
                            <option v-for="yr in availableYears" :key="yr" :value="yr">
                                Tahun {{ yr }}
                            </option>
                        </select>

                        <button
                            type="submit"
                            class="px-6 py-3 bg-sky-500 hover:bg-sky-600 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition shrink-0"
                        >
                            Cari Status
                        </button>
                    </div>
                </form>
            </div>

            <!-- Resident Contribution Cards -->
            <div class="space-y-4">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Daftar Status Iuran Warga ({{ matrix.residents.length }} Data)
                    </h3>
                    <span v-if="search" class="text-xs text-sky-600 font-semibold">
                        Menampilkan hasil pencarian: "{{ search }}"
                    </span>
                </div>

                <div v-if="matrix.residents.length === 0" class="bg-white rounded-2xl border border-sky-100 p-8 text-center space-y-2">
                    <div class="w-12 h-12 rounded-full bg-sky-50 text-sky-500 flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="text-sm font-bold text-slate-800">Data warga tidak ditemukan</div>
                    <div class="text-xs text-slate-500 max-w-sm mx-auto">
                        Coba gunakan kata kunci nama atau alamat rumah yang lain, atau hubungi pengurus RT jika Anda warga baru.
                    </div>
                </div>

                <div
                    v-for="res in matrix.residents"
                    :key="res.id"
                    class="bg-white rounded-2xl border border-sky-100 p-4 sm:p-5 shadow-xs space-y-4 hover:border-sky-300 transition"
                >
                    <!-- Header Info Warga -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-sky-50">
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="font-bold text-base text-slate-900">{{ res.nama_lengkap }}</h4>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="res.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                                >
                                    {{ res.status_warga }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                {{ res.alamat_rumah || 'Alamat belum diatur' }}
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <span
                                class="px-3 py-1 rounded-full text-xs font-bold"
                                :class="res.total_bulan_lunas === 12 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ res.total_bulan_lunas }} / 12 Bulan Lunas
                            </span>
                            <a
                                :href="formatWaUrl(res.nama_lengkap, res.alamat_rumah)"
                                target="_blank"
                                class="px-3 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 text-xs font-semibold rounded-full transition flex items-center gap-1"
                                title="Konfirmasi via WhatsApp"
                            >
                                <span>Konfirmasi</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                </svg>
                            </a>
                        </div>
                    </div>

                    <!-- 12 Months Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2">
                        <div
                            v-for="b in 12"
                            :key="b"
                            class="p-2.5 rounded-xl border text-center transition"
                            :class="[
                                res.iuran_bulanan[b]?.status === 'Lunas'
                                    ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900'
                                    : 'bg-slate-50 border-slate-100 text-slate-500'
                            ]"
                        >
                            <div class="text-[11px] font-bold">{{ namaBulan[b] }}</div>
                            <div class="mt-1 flex items-center justify-center gap-1">
                                <template v-if="res.iuran_bulanan[b]?.status === 'Lunas'">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    <span class="text-[10px] font-bold text-emerald-700">Lunas</span>
                                </template>
                                <template v-else>
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span class="text-[10px] text-slate-400 font-medium">Belum</span>
                                </template>
                            </div>
                            <div
                                v-if="res.iuran_bulanan[b]?.nomor_kwitansi"
                                class="text-[9px] text-emerald-600 truncate mt-0.5"
                                :title="`Kwitansi #${res.iuran_bulanan[b].nomor_kwitansi}`"
                            >
                                #{{ res.iuran_bulanan[b].nomor_kwitansi }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-sky-100 py-6 mt-12 text-center text-xs text-slate-400">
            <div class="max-w-4xl mx-auto px-4">
                <p class="font-semibold text-slate-600">Gria RT 14 • Sistem Informasi Warga</p>
                <p class="mt-1">Dikelola bersama oleh Pengurus dan Warga RT 14 untuk transparansi dan kenyamanan lingkungan.</p>
            </div>
        </footer>
    </div>
</template>
