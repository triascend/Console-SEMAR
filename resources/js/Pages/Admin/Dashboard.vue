<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import SkeletonStatCard from '@/Components/UI/SkeletonStatCard.vue';

defineProps({
    metrics: Object,
    recent_pengaduan: Array,
    recent_keuangan: Array,
});

const page = usePage();
const currentRt = computed(() => page.props.current_rt);

const rtDisplayName = computed(() => {
    if (currentRt.value?.nama_rt) return currentRt.value.nama_rt;
    if (currentRt.value?.nomor_rt) return 'RT ' + currentRt.value.nomor_rt;
    return 'RT';
});

const rtShortName = computed(() => {
    return currentRt.value?.singkatan || currentRt.value?.nama_rt || ('RT ' + (currentRt.value?.nomor_rt || ''));
});

const rtInitialBadge = computed(() => {
    if (currentRt.value?.singkatan) return currentRt.value.singkatan.substring(0, 4).toUpperCase();
    if (currentRt.value?.nomor_rt) return 'RT' + currentRt.value.nomor_rt;
    if (currentRt.value?.nama_rt) return currentRt.value.nama_rt.substring(0, 3).toUpperCase();
    return 'RT';
});

const logoError = ref(false);

const getStatusBadge = (status) => {
    switch (status) {
        case 'Menunggu':
            return 'bg-amber-100 text-amber-800';
        case 'Diproses':
            return 'bg-sky-100 text-sky-800';
        case 'Selesai':
            return 'bg-emerald-100 text-emerald-800';
        case 'Ditolak':
            return 'bg-rose-100 text-rose-800';
        default:
            return 'bg-slate-100 text-slate-800';
    }
};
</script>

<template>
    <Head :title="'Dashboard - ' + rtDisplayName" />

    <div class="space-y-6">
        <!-- Page Title & Brand Banner -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <!-- Custom Logo RT jika sudah di-upload -->
                <img
                    v-if="!logoError && currentRt?.logo"
                    :src="currentRt.logo"
                    :alt="'Logo ' + rtDisplayName"
                    class="w-12 h-12 object-contain rounded-2xl border border-sky-100 bg-white p-1 shadow-2xs shrink-0"
                    @error="logoError = true"
                />
                <!-- Khusus RT 14 jika belum upload, fallback ke logo default RT 14 -->
                <img
                    v-else-if="!logoError && (currentRt?.nomor_rt == '14' || currentRt?.id == 1)"
                    src="/images/logo-dashboard.png"
                    :alt="'Logo ' + rtDisplayName"
                    class="w-12 h-12 object-contain rounded-2xl border border-sky-100 bg-white p-1 shadow-2xs shrink-0"
                    @error="logoError = true"
                />
                <!-- Untuk RT lain (misal RT 15 SIMOJO): Tampilkan badge inisial/singkatan RT tersebut sendiri -->
                <div
                    v-else
                    class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-sky-600 to-indigo-600 text-white font-black text-sm flex items-center justify-center shadow-xs shrink-0 tracking-wider font-mono uppercase"
                >
                    {{ rtInitialBadge }}
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Dashboard {{ rtDisplayName }}</h1>
                    <p class="text-sm text-slate-500">Pantau statistik warga {{ rtShortName }}, arus kas keuangan, dan aduan lingkungan.</p>
                </div>
            </div>
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto">
                <Link
                    :href="route('admin.keuangan.index')"
                    class="flex-1 sm:flex-none text-center px-4 py-2.5 sm:py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition"
                >
                    + Catat Kas Baru
                </Link>
                <Link
                    :href="route('admin.penduduk.index')"
                    class="flex-1 sm:flex-none text-center px-4 py-2.5 sm:py-2 bg-sky-500 hover:bg-sky-600 text-white text-xs font-semibold rounded-xl shadow-xs transition"
                >
                    + Tambah Warga
                </Link>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <SkeletonStatCard v-if="!metrics" :count="4" />
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- 1. Total Penduduk -->
            <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between text-slate-500 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Total Penduduk</span>
                    <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-black text-slate-900">{{ metrics.total_penduduk }}</div>
                <div class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                    <span class="text-sky-600 font-semibold">{{ metrics.total_lokal }} Lokal</span>
                    <span>•</span>
                    <span class="text-indigo-600 font-semibold">{{ metrics.total_pendatang }} Pendatang</span>
                </div>
            </div>

            <!-- 2. Saldo Kas RT -->
            <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between text-slate-500 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Saldo Kas RT</span>
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-2xl font-black text-slate-900 tracking-tight">{{ metrics.saldo_kas_formatted }}</div>
                <div class="mt-2 text-xs text-slate-500">
                    Status kas aktif per hari ini
                </div>
            </div>

            <!-- 3. Aduan Menunggu -->
            <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between text-slate-500 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Aduan Menunggu</span>
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-black text-amber-600">{{ metrics.aduan_menunggu }}</div>
                <div class="mt-2 text-xs text-slate-500 flex items-center gap-1">
                    <span class="font-medium text-sky-600">{{ metrics.aduan_diproses }} sedang diproses</span>
                </div>
            </div>

            <!-- 4. Aduan Selesai -->
            <div class="bg-white p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between text-slate-500 mb-2">
                    <span class="text-xs font-semibold uppercase tracking-wider">Aduan Selesai</span>
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-3xl font-black text-emerald-600">{{ metrics.aduan_selesai }}</div>
                <div class="mt-2 text-xs text-slate-500">
                    Masalah warga tertangani
                </div>
            </div>
        </div>

        <!-- 2 Column Section: Recent Complaints & Cash Flows -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Recent Pengaduan -->
            <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-sky-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-900 text-base">Pengaduan Terbaru</h2>
                        <p class="text-xs text-slate-500">Laporan terakhir masuk dari warga</p>
                    </div>
                    <Link :href="route('admin.pengaduan.index')" class="text-xs font-semibold text-sky-600 hover:text-sky-700">
                        Lihat Semua &rarr;
                    </Link>
                </div>

                <div v-if="recent_pengaduan.length === 0" class="p-8 text-center text-xs text-slate-400">
                    Belum ada pengaduan warga.
                </div>

                <div v-else class="divide-y divide-sky-50">
                    <div v-for="item in recent_pengaduan" :key="item.id" class="p-4 hover:bg-sky-50/40 transition flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="font-mono text-xs font-bold text-slate-700 bg-sky-50 border border-sky-100 px-2 py-0.5 rounded">
                                    {{ item.tracking_id }}
                                </span>
                                <span class="text-xs px-2 py-0.5 rounded-full font-medium" :class="getStatusBadge(item.status)">
                                    {{ item.status }}
                                </span>
                            </div>
                            <div class="font-semibold text-sm text-slate-900 truncate">{{ item.judul_laporan }}</div>
                            <div class="text-xs text-slate-500">Oleh: {{ item.penduduk?.nama_lengkap }} ({{ item.penduduk?.alamat_rumah || item.penduduk?.blok_rumah }}) • {{ item.created_at_human }}</div>
                        </div>

                        <Link
                            :href="route('admin.pengaduan.index', { search: item.tracking_id })"
                            class="px-3 py-1.5 text-xs font-medium text-sky-700 hover:text-sky-800 border border-sky-200 rounded-lg hover:bg-sky-50 shrink-0 transition"
                        >
                            Tanggapi
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Recent Transaksi Keuangan -->
            <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="p-5 border-b border-sky-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-slate-900 text-base">Arus Kas Terkini</h2>
                        <p class="text-xs text-slate-500">Transaksi pemasukan & pengeluaran terakhir</p>
                    </div>
                    <Link :href="route('admin.keuangan.index')" class="text-xs font-semibold text-sky-600 hover:text-sky-700">
                        Buku Kas &rarr;
                    </Link>
                </div>

                <div v-if="recent_keuangan.length === 0" class="p-8 text-center text-xs text-slate-400">
                    Belum ada catatan kas.
                </div>

                <div v-else class="divide-y divide-sky-50">
                    <div v-for="item in recent_keuangan" :key="item.id" class="p-4 hover:bg-sky-50/40 transition flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span
                                    class="text-[11px] font-bold px-2 py-0.5 rounded"
                                    :class="item.jenis_transaksi === 'Masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                >
                                    {{ item.jenis_transaksi }}
                                </span>
                                <span class="text-xs text-slate-500">{{ item.tanggal_transaksi_formatted }}</span>
                            </div>
                            <div class="font-semibold text-sm text-slate-900">{{ item.kategori }}</div>
                            <div class="text-xs text-slate-400">{{ item.keterangan || '-' }}</div>
                        </div>

                        <div
                            class="font-mono text-sm font-bold text-right"
                            :class="item.jenis_transaksi === 'Masuk' ? 'text-emerald-600' : 'text-rose-600'"
                        >
                            {{ item.jenis_transaksi === 'Masuk' ? '+' : '-' }} {{ item.nominal_formatted }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
