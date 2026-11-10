<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    keuanganLpj: Object,
    iuranRecap: Object,
    pendudukRecap: Object,
    filters: Object,
    availableYears: Array,
});

const activeTab = ref(props.filters?.tab || 'keuangan');
const selectedTahun = ref(props.filters?.tahun || new Date().getFullYear());
const selectedBulan = ref(props.filters?.bulan || '');
const selectedStatusWarga = ref(props.filters?.status_warga || '');

const namaBulan = [
    { id: '', nama: 'Semua Bulan (1 Tahun Penuh)' },
    { id: 1, nama: 'Januari' },
    { id: 2, nama: 'Februari' },
    { id: 3, nama: 'Maret' },
    { id: 4, nama: 'April' },
    { id: 5, nama: 'Mei' },
    { id: 6, nama: 'Juni' },
    { id: 7, nama: 'Juli' },
    { id: 8, nama: 'Agustus' },
    { id: 9, nama: 'September' },
    { id: 10, nama: 'Oktober' },
    { id: 11, nama: 'November' },
    { id: 12, nama: 'Desember' },
];

const changeTab = (tab) => {
    activeTab.value = tab;
    handleFilter();
};

const handleFilter = () => {
    router.get(
        route('admin.laporan.index'),
        {
            tab: activeTab.value,
            tahun: selectedTahun.value,
            bulan: selectedBulan.value || undefined,
            status_warga: selectedStatusWarga.value || undefined,
        },
        { preserveState: true, replace: true }
    );
};

const openPrintWindow = () => {
    const params = new URLSearchParams({
        type: activeTab.value,
        tahun: selectedTahun.value,
    });

    if (activeTab.value === 'keuangan' && selectedBulan.value) {
        params.append('bulan', selectedBulan.value);
    }

    if (activeTab.value === 'penduduk' && selectedStatusWarga.value) {
        params.append('status_warga', selectedStatusWarga.value);
    }

    window.open(`${route('admin.laporan.cetak')}?${params.toString()}`, '_blank');
};

const downloadCsv = () => {
    const params = new URLSearchParams({
        type: activeTab.value,
        tahun: selectedTahun.value,
    });

    if (activeTab.value === 'keuangan' && selectedBulan.value) {
        params.append('bulan', selectedBulan.value);
    }

    if (activeTab.value === 'penduduk' && selectedStatusWarga.value) {
        params.append('status_warga', selectedStatusWarga.value);
    }

    window.location.href = `${route('admin.laporan.export.csv')}?${params.toString()}`;
};
</script>

<template>
    <Head title="Pusat Laporan & Ekspor - Admin" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 uppercase tracking-wider">
                        Modul Pelaporan & Ekspor
                    </span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Kop Resmi RT 02 / RW 03</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-900">Pusat Laporan & Rekap Ekspor</h1>
                <p class="text-sm text-slate-500">
                    Cetak dokumen pertanggungjawaban (LPJ) resmi seukuran A4 atau unduh spreadsheet Excel/CSV untuk arsip RT.
                </p>
            </div>

            <!-- Export Buttons -->
            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    @click="downloadCsv"
                    class="px-4 py-2.5 bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold rounded-xl shadow-2xs transition flex items-center gap-2"
                    title="Unduh file format Excel/CSV"
                >
                    <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Unduh Excel / CSV</span>
                </button>

                <button
                    type="button"
                    @click="openPrintWindow"
                    class="px-5 py-2.5 bg-sky-500 hover:bg-sky-600 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-2"
                    title="Cetak dokumen resmi dengan kop surat RT"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Dokumen Resmi (PDF)</span>
                </button>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex border-b border-sky-100 gap-2 sm:gap-4 overflow-x-auto">
            <button
                type="button"
                @click="changeTab('keuangan')"
                class="pb-3 px-3 sm:px-4 text-xs sm:text-sm font-bold border-b-2 transition flex items-center gap-2 shrink-0"
                :class="activeTab === 'keuangan' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>1. Laporan Buku Kas RT (LPJ)</span>
            </button>

            <button
                type="button"
                @click="changeTab('iuran')"
                class="pb-3 px-3 sm:px-4 text-xs sm:text-sm font-bold border-b-2 transition flex items-center gap-2 shrink-0"
                :class="activeTab === 'iuran' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
                <span>2. Rekap Matriks Iuran Warga</span>
            </button>

            <button
                type="button"
                @click="changeTab('penduduk')"
                class="pb-3 px-3 sm:px-4 text-xs sm:text-sm font-bold border-b-2 transition flex items-center gap-2 shrink-0"
                :class="activeTab === 'penduduk' ? 'border-sky-500 text-sky-700' : 'border-transparent text-slate-500 hover:text-slate-800'"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span>3. Buku Induk Warga</span>
            </button>
        </div>

        <!-- Dynamic Filter Controls -->
        <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <!-- Tahun (Semua tab kecuali jika tidak butuh) -->
                <div v-if="activeTab !== 'penduduk'" class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-600">Tahun:</span>
                    <select
                        v-model="selectedTahun"
                        @change="handleFilter"
                        class="px-3 py-2 rounded-xl border border-sky-200 text-xs font-bold text-slate-700 bg-white focus:ring-2 focus:ring-sky-500"
                    >
                        <option v-for="yr in availableYears" :key="yr" :value="yr">
                            Tahun {{ yr }}
                        </option>
                    </select>
                </div>

                <!-- Bulan (Hanya tab Keuangan) -->
                <div v-if="activeTab === 'keuangan'" class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-600">Bulan:</span>
                    <select
                        v-model="selectedBulan"
                        @change="handleFilter"
                        class="px-3 py-2 rounded-xl border border-sky-200 text-xs font-bold text-slate-700 bg-white focus:ring-2 focus:ring-sky-500"
                    >
                        <option v-for="b in namaBulan" :key="b.id" :value="b.id">
                            {{ b.nama }}
                        </option>
                    </select>
                </div>

                <!-- Status Warga (Hanya tab Penduduk) -->
                <div v-if="activeTab === 'penduduk'" class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-600">Status Warga:</span>
                    <select
                        v-model="selectedStatusWarga"
                        @change="handleFilter"
                        class="px-3 py-2 rounded-xl border border-sky-200 text-xs font-bold text-slate-700 bg-white focus:ring-2 focus:ring-sky-500"
                    >
                        <option value="">Semua Warga</option>
                        <option value="Lokal">Warga Tetap (Lokal)</option>
                        <option value="Pendatang">Warga Pendatang</option>
                    </select>
                </div>
            </div>

            <div class="text-xs text-slate-500 font-medium">
                Pratinjau: <span class="font-bold text-sky-700 uppercase">{{ activeTab }}</span>
            </div>
        </div>

        <!-- ==================== TAB 1: KAS KE UANGAN PREVIEW ==================== -->
        <div v-if="activeTab === 'keuangan'" class="space-y-4">
            <!-- Highlights -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-emerald-600 block mb-1">Total Pemasukan</span>
                    <div class="text-xl font-black text-emerald-600">
                        Rp {{ Number(keuanganLpj.total_masuk).toLocaleString('id-ID') }}
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-rose-600 block mb-1">Total Pengeluaran</span>
                    <div class="text-xl font-black text-rose-600">
                        Rp {{ Number(keuanganLpj.total_keluar).toLocaleString('id-ID') }}
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-sky-700 block mb-1">Saldo Kas Bersih</span>
                    <div class="text-xl font-black text-slate-900">
                        Rp {{ Number(keuanganLpj.saldo_bersih).toLocaleString('id-ID') }}
                    </div>
                </div>
            </div>

            <!-- Table Preview -->
            <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="p-3.5 border-b border-sky-100 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800">
                        Pratinjau Data Transaksi ({{ keuanganLpj.transaksi.length }} Transaksi)
                    </span>
                    <span class="text-xs text-slate-400">{{ keuanganLpj.periode_label }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="bg-sky-50/70 text-[10px] uppercase font-bold text-slate-600">
                            <tr>
                                <th class="p-3">No</th>
                                <th class="p-3">Tanggal</th>
                                <th class="p-3">Kategori</th>
                                <th class="p-3">Uraian / Keterangan</th>
                                <th class="p-3 text-right">Pemasukan</th>
                                <th class="p-3 text-right">Pengeluaran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-50 text-slate-700">
                            <tr v-if="keuanganLpj.transaksi.length === 0">
                                <td colspan="6" class="p-8 text-center text-slate-400">
                                    Tidak ada data transaksi kas pada periode yang dipilih.
                                </td>
                            </tr>
                            <tr v-for="(tx, idx) in keuanganLpj.transaksi" :key="tx.id" class="hover:bg-sky-50/40">
                                <td class="p-3 text-center w-8">{{ idx + 1 }}</td>
                                <td class="p-3 font-medium">{{ tx.tanggal_transaksi ? new Date(tx.tanggal_transaksi).toLocaleDateString('id-ID') : '-' }}</td>
                                <td class="p-3 font-semibold">{{ tx.kategori }}</td>
                                <td class="p-3 text-slate-500">{{ tx.keterangan || '-' }}</td>
                                <td class="p-3 text-right font-mono font-bold text-emerald-600">
                                    {{ tx.jenis_transaksi === 'Masuk' ? `Rp ${Number(tx.nominal).toLocaleString('id-ID')}` : '-' }}
                                </td>
                                <td class="p-3 text-right font-mono font-bold text-rose-600">
                                    {{ tx.jenis_transaksi === 'Keluar' ? `Rp ${Number(tx.nominal).toLocaleString('id-ID')}` : '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 2: REKAP IURAN PREVIEW ==================== -->
        <div v-if="activeTab === 'iuran'" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-emerald-600 block mb-1">Total Terkumpul</span>
                    <div class="text-xl font-black text-emerald-600">
                        Rp {{ Number(iuranRecap.stats.total_terkumpul).toLocaleString('id-ID') }}
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-amber-600 block mb-1">Total Tunggakan</span>
                    <div class="text-xl font-black text-amber-600">
                        Rp {{ Number(iuranRecap.stats.total_tunggakan).toLocaleString('id-ID') }}
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-sky-700 block mb-1">Tingkat Lunas</span>
                    <div class="text-xl font-black text-slate-900">
                        {{ iuranRecap.stats.persentase_lunas }}% Lunas
                    </div>
                </div>
            </div>

            <!-- Table Preview -->
            <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="p-3.5 border-b border-sky-100 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800">
                        Rekap Matriks Iuran Warga ({{ iuranRecap.residents.length }} Warga Terdaftar)
                    </span>
                    <span class="text-xs text-slate-400">Tahun Buku {{ iuranRecap.tahun }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="bg-sky-50/70 text-[10px] uppercase font-bold text-slate-600">
                            <tr>
                                <th class="p-3">No</th>
                                <th class="p-3">Nama Warga</th>
                                <th class="p-3">Alamat Rumah</th>
                                <th class="p-3 text-center">Status</th>
                                <th class="p-3 text-center">Lunas</th>
                                <th class="p-3 text-right">Nominal Terkumpul</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-50 text-slate-700">
                            <tr v-for="(res, idx) in iuranRecap.residents" :key="res.id" class="hover:bg-sky-50/40">
                                <td class="p-3 text-center w-8">{{ idx + 1 }}</td>
                                <td class="p-3 font-bold">{{ res.nama_lengkap }}</td>
                                <td class="p-3 text-slate-500">{{ res.alamat_rumah || '-' }}</td>
                                <td class="p-3 text-center">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="res.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ res.status_warga }}
                                    </span>
                                </td>
                                <td class="p-3 text-center font-bold">
                                    {{ res.total_bulan_lunas }} / 12 Bulan
                                </td>
                                <td class="p-3 text-right font-mono font-bold text-slate-900">
                                    Rp {{ Number(res.total_nominal_lunas).toLocaleString('id-ID') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 3: PENDUDUK PREVIEW ==================== -->
        <div v-if="activeTab === 'penduduk'" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-sky-700 block mb-1">Total Penduduk</span>
                    <div class="text-xl font-black text-slate-900">
                        {{ pendudukRecap.total_penduduk }} Jiwa / KK
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-emerald-600 block mb-1">Warga Tetap (Lokal)</span>
                    <div class="text-xl font-black text-emerald-600">
                        {{ pendudukRecap.total_lokal }} Orang
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs">
                    <span class="text-[11px] font-bold uppercase text-amber-600 block mb-1">Warga Pendatang</span>
                    <div class="text-xl font-black text-amber-600">
                        {{ pendudukRecap.total_pendatang }} Orang
                    </div>
                </div>
            </div>

            <!-- Table Preview -->
            <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="p-3.5 border-b border-sky-100 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800">
                        Buku Induk Warga ({{ pendudukRecap.residents.length }} Data Ditampilkan)
                    </span>
                    <span class="text-xs text-slate-400">
                        {{ selectedStatusWarga ? `Kategori: ${selectedStatusWarga}` : 'Semua Kategori' }}
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="bg-sky-50/70 text-[10px] uppercase font-bold text-slate-600">
                            <tr>
                                <th class="p-3">No</th>
                                <th class="p-3">Nama Lengkap</th>
                                <th class="p-3">Status Warga</th>
                                <th class="p-3">Alamat Rumah</th>
                                <th class="p-3">No HP / WhatsApp</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-50 text-slate-700">
                            <tr v-for="(p, idx) in pendudukRecap.residents" :key="p.id" class="hover:bg-sky-50/40">
                                <td class="p-3 text-center w-8">{{ idx + 1 }}</td>
                                <td class="p-3 font-bold text-slate-900">{{ p.nama_lengkap }}</td>
                                <td class="p-3">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="p.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ p.status_warga }}
                                    </span>
                                </td>
                                <td class="p-3 text-slate-600">{{ p.alamat_rumah || '-' }}</td>
                                <td class="p-3 font-mono text-[11px] text-slate-500">{{ p.no_hp || '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
