<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import BayarModal from '@/Components/Admin/Iuran/BayarModal.vue';
import TarifModal from '@/Components/Admin/Iuran/TarifModal.vue';
import TarifWargaModal from '@/Components/Admin/Iuran/TarifWargaModal.vue';
import SkeletonTable from '@/Components/UI/SkeletonTable.vue';

const props = defineProps({
    matrix: Object,
    tarifList: Array,
    filters: Object,
    availableYears: Array,
});

const page = usePage();

const selectedTahun = ref(props.filters?.tahun || new Date().getFullYear());
const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const isFiltering = ref(false);

// Modals
const showBayarModal = ref(false);
const selectedResident = ref(null);
const showTarifModal = ref(false);
const showTarifWargaModal = ref(false);
const selectedTarifResident = ref(null);

// Flash Kwitansi Banner
const showKwitansiBanner = ref(true);

const flashKwitansi = computed(() => {
    return page.props.flash?.kwitansi || null;
});

let searchDebounceTimer = null;

const handleFilter = () => {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
    }
    isFiltering.value = true;
    router.get(
        route('admin.iuran.index'),
        {
            tahun: selectedTahun.value,
            search: search.value,
            status: statusFilter.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                isFiltering.value = false;
            },
        }
    );
};

watch(search, () => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
        handleFilter();
    }, 300);
});

onUnmounted(() => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
});

const handleYearChange = () => {
    handleFilter();
};

const openBayarModal = (resident) => {
    selectedResident.value = resident;
    showBayarModal.value = true;
};

const closeBayarModal = () => {
    showBayarModal.value = false;
    selectedResident.value = null;
};

const openTarifWargaModal = (resident) => {
    selectedTarifResident.value = resident;
    showTarifWargaModal.value = true;
};

const closeTarifWargaModal = () => {
    showTarifWargaModal.value = false;
    selectedTarifResident.value = null;
};

const batalBayar = (iuranItem, resident) => {
    if (confirm(`Batalkan status lunas bulan ${iuranItem.bulan_nama} untuk ${resident.nama_lengkap}? Saldo kas RT terkait akan disesuaikan otomatis.`)) {
        router.delete(route('admin.iuran.batal', iuranItem.id), {
            preserveScroll: true,
        });
    }
};

const formatWaPhone = (phone) => {
    if (!phone) return '';
    return phone.replace(/^0/, '62').replace(/[^0-9]/g, '');
};

const getWaUrl = (phone, text) => {
    const formatted = formatWaPhone(phone);
    if (!formatted) return '#';
    return `https://wa.me/${formatted}?text=${encodeURIComponent(text)}`;
};

const kirimPengingatWa = (resident) => {
    if (!resident.no_hp) {
        alert('Warga ini belum memiliki nomor HP/WhatsApp yang terdaftar.');
        return;
    }

    const unpaidCount = 12 - resident.total_bulan_lunas;
    const pesan = `Halo Bapak/Ibu ${resident.nama_lengkap},\n\nKami dari Pengurus RT 02 / RW 03 ingin menyampaikan informasi rekap iuran bulanan tahun ${props.matrix.tahun}:\n\n` +
        `• Status: ${resident.total_bulan_lunas} / 12 bulan lunas\n` +
        `• Sisa Tunggakan: ${unpaidCount} bulan\n\n` +
        `Pembayaran dapat disalurkan melalui pengurus RT atau transfer. Terima kasih atas partisipasi dan kepedulian Anda menjaga lingkungan RT kita bersama! 🙏\n\n_Pengurus RT 02 / RW 03_`;

    window.open(getWaUrl(resident.no_hp, pesan), '_blank');
};

const namaBulanSingkat = [
    '', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
];
</script>

<template>
    <Head title="Matriks Iuran Warga - Admin" />

    <div class="space-y-6">
        <!-- Header & Action Button -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 uppercase tracking-wider">
                        Modul Keuangan & Iuran
                    </span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Tahun Buku {{ matrix.tahun }}</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-900">Iuran Warga RT 02 / RW 03</h1>
                <p class="text-sm text-slate-500">
                    Transparansi iuran bulanan warga, status lunas, penerbitan kwitansi WhatsApp, dan sinkronisasi otomatis ke kas RT.
                </p>
            </div>

            <div class="flex items-center gap-2.5">
                <!-- Dropdown Tahun -->
                <select
                    v-model="selectedTahun"
                    @change="handleYearChange"
                    class="px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs font-bold text-slate-700 bg-white shadow-2xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                >
                    <option v-for="yr in availableYears" :key="yr" :value="yr">
                        Tahun {{ yr }}
                    </option>
                </select>

                <!-- Tombol Kelola Tarif -->
                <button
                    type="button"
                    @click="showTarifModal = true"
                    class="px-4 py-2.5 bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold rounded-xl shadow-2xs transition flex items-center gap-2"
                >
                    <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Kelola Tarif</span>
                </button>
            </div>
        </div>

        <!-- Kwitansi WA Success Alert Banner -->
        <div
            v-if="flashKwitansi && showKwitansiBanner"
            class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 animate-fade-in"
        >
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-emerald-900">
                        Pembayaran Berhasil! (Kwitansi #{{ flashKwitansi.no_kwitansi }})
                    </h4>
                    <p class="text-xs text-emerald-700 mt-0.5">
                        Iuran atas nama <span class="font-bold">{{ flashKwitansi.nama_warga }}</span> telah tercatat & masuk kas RT.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-end sm:self-center">
                <a
                    v-if="flashKwitansi.no_hp"
                    :href="getWaUrl(flashKwitansi.no_hp, flashKwitansi.wa_text)"
                    target="_blank"
                    class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs transition flex items-center gap-1.5"
                >
                    <span>Kirim Kwitansi WA</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
                <button
                    type="button"
                    @click="showKwitansiBanner = false"
                    class="p-1.5 text-emerald-600 hover:text-emerald-800 rounded-lg"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- KPI Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <!-- Total Terkumpul -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Iuran Terkumpul</span>
                    <span class="p-1.5 bg-emerald-50 text-emerald-600 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-2xl font-black text-emerald-600">
                    Rp {{ Number(matrix.stats.total_terkumpul).toLocaleString('id-ID') }}
                </div>
                <div class="mt-1 text-xs text-slate-400">Total penerimaan lunas tahun {{ matrix.tahun }}</div>
            </div>

            <!-- Total Tunggakan -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-600">Total Tunggakan</span>
                    <span class="p-1.5 bg-amber-50 text-amber-600 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="text-2xl font-black text-amber-600">
                    Rp {{ Number(matrix.stats.total_tunggakan).toLocaleString('id-ID') }}
                </div>
                <div class="mt-1 text-xs text-slate-400">Belum dibayar oleh warga</div>
            </div>

            <!-- Estimasi Penerimaan -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sky-700">Target Tahunan</span>
                    <span class="p-1.5 bg-sky-50 text-sky-600 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </span>
                </div>
                <div class="text-2xl font-black text-slate-900">
                    Rp {{ Number(matrix.stats.total_estimasi).toLocaleString('id-ID') }}
                </div>
                <div class="mt-1 text-xs text-slate-400">Total potensi kas warga (12 bulan)</div>
            </div>

            <!-- Kepatuhan Pembayaran -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sky-700">Tingkat Kepatuhan</span>
                    <span class="text-xs font-black text-sky-600">{{ matrix.stats.persentase_lunas }}%</span>
                </div>
                <div class="text-2xl font-black text-slate-900">
                    {{ matrix.stats.persentase_lunas }}% Lunas
                </div>
                <!-- Progress bar -->
                <div class="w-full bg-sky-100 h-2 rounded-full mt-2.5 overflow-hidden">
                    <div
                        class="bg-emerald-500 h-full rounded-full transition-all duration-500"
                        :style="{ width: `${matrix.stats.persentase_lunas}%` }"
                    ></div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Controls -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    placeholder="Ketik nama warga atau alamat rumah..."
                    class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-sky-200 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                />
                <div class="absolute left-3.5 top-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <button
                    v-if="search"
                    type="button"
                    @click="search = ''"
                    class="absolute right-3 top-2.5 p-0.5 text-slate-400 hover:text-slate-600 rounded-md transition"
                    title="Bersihkan pencarian"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex gap-2">
                <select
                    v-model="statusFilter"
                    @change="handleFilter"
                    class="px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 bg-white"
                >
                    <option value="">Semua Status Warga</option>
                    <option value="semua_lunas">Sudah Lunas 12 Bulan</option>
                    <option value="ada_tunggakan">Masih Ada Tunggakan</option>
                </select>

                <button
                    type="button"
                    @click="handleFilter"
                    class="px-5 py-2.5 bg-sky-500 text-white text-xs font-semibold rounded-xl hover:bg-sky-600 transition shrink-0 shadow-xs"
                >
                    Filter
                </button>
            </div>
        </div>

        <!-- Matrix Table Container -->
        <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-sky-100 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Matriks Pembayaran Bulanan</h3>
                    <p class="text-xs text-slate-400">Klik ikon status untuk membatalkan, atau tombol bayar untuk mencatat pembayaran.</p>
                </div>
                <div class="flex items-center gap-3 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Lunas
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Belum Lunas
                    </span>
                </div>
            </div>

            <!-- Skeleton Table saat Search / Filter Tahun -->
            <SkeletonTable v-if="isFiltering" :rows="8" :cols="8" />

            <!-- Horizontally scrollable table -->
            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-sky-50/70 border-b border-sky-100 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3 px-4 sticky left-0 bg-sky-50/90 backdrop-blur-xs z-10 min-w-[220px]">
                                Warga & Alamat Rumah
                            </th>
                            <th
                                v-for="b in 12"
                                :key="b"
                                class="py-3 px-2 text-center w-14"
                            >
                                {{ namaBulanSingkat[b] }}
                            </th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Terkumpul</th>
                            <th class="py-3 px-4 text-center sticky right-0 bg-sky-50/90 backdrop-blur-xs z-10">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50 text-slate-700">
                        <tr v-if="matrix.residents.length === 0">
                            <td colspan="16" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada data warga yang cocok dengan pencarian / filter ini.
                            </td>
                        </tr>

                        <tr
                            v-for="res in matrix.residents"
                            :key="res.id"
                            class="hover:bg-sky-50/40 transition group"
                        >
                            <!-- Resident Details (Sticky Left) -->
                            <td class="py-3 px-4 sticky left-0 bg-white group-hover:bg-sky-50/70 transition z-10 border-r border-sky-100/60">
                                <div class="font-bold text-slate-900 truncate max-w-[200px]">
                                    {{ res.nama_lengkap }}
                                </div>
                                <div class="text-[11px] text-slate-500 truncate max-w-[200px] mt-0.5">
                                    {{ res.alamat_rumah || 'Alamat belum diatur' }}
                                </div>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span
                                        class="px-1.5 py-0.5 rounded-md text-[9px] font-bold"
                                        :class="res.status_warga === 'Lokal' || res.status_warga === 'Tetap' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ res.status_warga }}
                                    </span>
                                    <button
                                        type="button"
                                        @click="openTarifWargaModal(res)"
                                        class="px-1.5 py-0.5 rounded-md text-[9px] font-bold transition border"
                                        :class="res.tarif_mode === 'custom'
                                            ? 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'
                                            : res.tarif_mode === 'kategori'
                                            ? 'bg-purple-50 text-purple-800 border-purple-200 hover:bg-purple-100'
                                            : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                        :title="res.catatan_iuran_custom || 'Klik untuk atur tarif iuran warga ini'"
                                    >
                                        {{ res.tarif_label }} • Rp {{ Number(res.tarif_nominal || 0).toLocaleString('id-ID') }}
                                    </button>
                                </div>
                            </td>

                            <!-- 12 Months Cells -->
                            <td
                                v-for="b in 12"
                                :key="b"
                                class="py-3 px-1.5 text-center"
                            >
                                <template v-if="res.iuran_bulanan[b]">
                                    <!-- Lunas -->
                                    <button
                                        v-if="res.iuran_bulanan[b].status === 'Lunas'"
                                        type="button"
                                        @click="batalBayar(res.iuran_bulanan[b], res)"
                                        :title="`LUNAS (${res.iuran_bulanan[b].metode_pembayaran || 'Tunai'}) - Tgl: ${res.iuran_bulanan[b].tanggal_bayar || '-'}\nNo: ${res.iuran_bulanan[b].nomor_kwitansi || '-'}\n(Klik untuk batalkan)`"
                                        class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 hover:bg-rose-100 hover:text-rose-700 font-bold text-[10px] inline-flex items-center justify-center transition shadow-2xs group/btn"
                                    >
                                        <svg class="w-4 h-4 group-hover/btn:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <svg class="w-4 h-4 hidden group-hover/btn:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>

                                    <!-- Belum Lunas -->
                                    <button
                                        v-else
                                        type="button"
                                        @click="openBayarModal(res)"
                                        title="Belum Lunas - Klik untuk bayar"
                                        class="w-8 h-8 rounded-xl bg-slate-100 text-slate-400 hover:bg-sky-100 hover:text-sky-700 font-bold text-[10px] inline-flex items-center justify-center transition"
                                    >
                                        •
                                    </button>
                                </template>
                            </td>

                            <!-- Status Progress -->
                            <td class="py-3 px-4 text-center">
                                <span
                                    class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                                    :class="res.total_bulan_lunas === 12 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                >
                                    {{ res.total_bulan_lunas }}/12 Bulan
                                </span>
                            </td>

                            <!-- Terkumpul -->
                            <td class="py-3 px-4 text-right font-extrabold text-slate-900">
                                Rp {{ Number(res.total_nominal_lunas).toLocaleString('id-ID') }}
                            </td>

                            <!-- Action Buttons (Sticky Right) -->
                            <td class="py-3 px-4 text-center sticky right-0 bg-white group-hover:bg-sky-50/70 transition z-10 border-l border-sky-100/60">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="openBayarModal(res)"
                                        class="px-3 py-1.5 bg-sky-500 hover:bg-sky-600 text-white font-bold text-xs rounded-xl shadow-2xs transition flex items-center gap-1"
                                        title="Bayar Iuran"
                                    >
                                        <span>Bayar</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="openTarifWargaModal(res)"
                                        class="p-1.5 rounded-xl border text-purple-600 hover:bg-purple-50 hover:border-purple-300 transition"
                                        title="Atur Tarif Custom Warga"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        @click="kirimPengingatWa(res)"
                                        :disabled="!res.no_hp"
                                        class="p-1.5 rounded-xl border text-emerald-600 hover:bg-emerald-50 hover:border-emerald-300 disabled:opacity-30 disabled:cursor-not-allowed transition"
                                        :title="res.no_hp ? 'Kirim Rekap via WhatsApp' : 'Warga belum memiliki no HP'"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modals -->
        <BayarModal
            :show="showBayarModal"
            :resident="selectedResident"
            :tahun="matrix.tahun"
            @close="closeBayarModal"
        />

        <TarifModal
            :show="showTarifModal"
            :tarifList="tarifList"
            @close="showTarifModal = false"
        />

        <TarifWargaModal
            :show="showTarifWargaModal"
            :resident="selectedTarifResident"
            :tarifList="tarifList"
            :tahun="matrix.tahun"
            @close="closeTarifWargaModal"
        />
    </div>
</template>
