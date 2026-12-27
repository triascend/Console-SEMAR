<script setup>
import { ref, watch, onUnmounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';

const props = defineProps({
    rt: {
        type: Object,
        default: null,
    },
    matrix: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    availableYears: {
        type: Array,
        default: () => [],
    },
});

const selectedTahun = ref(props.filters?.tahun || new Date().getFullYear());
const search = ref(props.filters?.search || '');

let searchDebounceTimer = null;

const handleFilter = () => {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
    }
    const targetRoute = props.rt?.slug
        ? route('tenant.iuran.index', props.rt.slug)
        : route('public.iuran.index');

    router.get(
        targetRoute,
        {
            tahun: selectedTahun.value,
            search: search.value,
        },
        { preserveState: true, preserveScroll: true, replace: true }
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

const namaBulanSingkat = [
    '', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
];

const formatWaUrl = (namaWarga, alamatRumah) => {
    const rtName = props.rt?.nama_rt || 'Pengurus RT';
    const text = `Halo ${rtName},\n\nSaya ingin konfirmasi/membayar iuran warga atas nama:\n• Nama: ${namaWarga}\n• Alamat: ${alamatRumah || '-'}\n• Tahun: ${props.matrix.tahun}\n\nMohon info nomor rekening atau jadwal pembayaran. Terima kasih.`;
    return `https://wa.me/?text=${encodeURIComponent(text)}`;
};
</script>

<template>
    <Head :title="`Cek & Transparansi Iuran - ${rt?.nama_rt || 'SEMAR'}`" />

    <div class="min-h-screen bg-sky-50/40 text-slate-800 flex flex-col">
        <!-- Top Navbar -->
        <PublicNavbar :rt="rt" />

        <!-- Main Content -->
        <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-6">
            <!-- Kop Identitas Wilayah RT -->
            <div v-if="rt" class="bg-white border border-sky-100 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold text-sky-600 uppercase tracking-wider">Unit RT Terpilih</div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight truncate">
                        {{ rt.nama_rt }} &bull; {{ rt.nama_rw }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        {{ [rt.kelurahan ? 'Kel. ' + rt.kelurahan : null, rt.kecamatan ? 'Kec. ' + rt.kecamatan : null, rt.kota || rt.kabupaten_kota].filter(Boolean).join(', ') }}
                    </p>
                </div>
                <Link
                    :href="route('public.directory')"
                    class="text-xs font-bold text-sky-700 hover:text-sky-900 bg-sky-50 hover:bg-sky-100 border border-sky-200 px-3 py-2 rounded-xl transition text-center shrink-0"
                >
                    Pilih RT Lain
                </Link>
            </div>

            <!-- Hero Header -->
            <div class="text-center space-y-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800">
                    Portal Transparansi Iuran
                </span>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Transparansi Iuran {{ rt?.nama_rt || 'Warga' }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 max-w-xl mx-auto leading-relaxed">
                    Keterbukaan informasi tagihan dan catatan pembayaran iuran bulanan untuk kenyamanan, kebersihan, dan keamanan lingkungan kita bersama.
                </p>
            </div>

            <!-- Statistics Cards -->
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
                    <div class="flex-1">
                        <input
                            type="text"
                            v-model="search"
                            placeholder="Cari nama warga atau alamat..."
                            class="w-full px-4 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 shadow-2xs"
                        />
                    </div>
                    <div class="sm:w-44">
                        <select
                            v-model="selectedTahun"
                            class="w-full px-4 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 shadow-2xs"
                        >
                            <option v-for="th in availableYears" :key="th" :value="th">
                                Tahun {{ th }}
                            </option>
                        </select>
                    </div>
                    <button
                        type="submit"
                        class="px-6 py-2.5 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-sm shadow-xs transition shrink-0"
                    >
                        Terapkan
                    </button>
                </form>
            </div>

            <!-- Matrix Table -->
            <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-sky-50/70 border-b border-sky-100 text-slate-700">
                                <th class="p-3.5 font-bold sticky left-0 bg-sky-50 z-10 min-w-[160px]">Nama Warga</th>
                                <th class="p-3.5 font-bold min-w-[120px]">Alamat</th>
                                <th
                                    v-for="b in 12"
                                    :key="b"
                                    class="p-2.5 text-center font-bold min-w-[50px]"
                                >
                                    {{ namaBulanSingkat[b] }}
                                </th>
                                <th class="p-3.5 text-center font-bold min-w-[100px]">Konfirmasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-50">
                            <tr
                                v-for="res in (matrix.residents || [])"
                                :key="res.id"
                                class="hover:bg-sky-50/40 transition"
                            >
                                <td class="p-3.5 font-bold text-slate-900 sticky left-0 bg-white z-10 truncate max-w-[200px]">
                                    {{ res.nama_lengkap }}
                                </td>
                                <td class="p-3.5 text-slate-600 truncate max-w-[150px]">
                                    {{ res.alamat_rumah || '-' }}
                                </td>
                                <td
                                    v-for="b in 12"
                                    :key="b"
                                    class="p-2 text-center"
                                >
                                    <span
                                        v-if="res.iuran_bulanan[b]?.status === 'Lunas'"
                                        class="inline-block px-1.5 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800"
                                        title="Lunas"
                                    >
                                        L
                                    </span>
                                    <span
                                        v-else
                                        class="inline-block px-1.5 py-0.5 rounded text-[11px] font-bold bg-slate-100 text-slate-400"
                                        title="Belum Bayar"
                                    >
                                        -
                                    </span>
                                </td>
                                <td class="p-3 text-center">
                                    <a
                                        :href="formatWaUrl(res.nama_lengkap, res.alamat_rumah)"
                                        target="_blank"
                                        class="inline-block px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-[11px] transition"
                                    >
                                        Konfirmasi
                                    </a>
                                </td>
                            </tr>
                            <tr v-if="!matrix.residents || matrix.residents.length === 0">
                                <td colspan="15" class="p-8 text-center text-slate-500">
                                    Tidak ada data warga ditemukan untuk kriteria pencarian ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</template>