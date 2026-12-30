<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import SetoranModal from '@/Components/Admin/BankSampah/SetoranModal.vue';
import KategoriModal from '@/Components/Admin/BankSampah/KategoriModal.vue';
import BagiHasilModal from '@/Components/Admin/BankSampah/BagiHasilModal.vue';
import TarikSaldoModal from '@/Components/Admin/BankSampah/TarikSaldoModal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    tab: {
        type: String,
        default: 'setoran',
    },
    filters: Object,
    setting: Object,
    stats: Object,
    kategoriList: Array,
    setoranList: Array,
    wargaBalances: Array,
    wargaOptions: Array,
    penarikanList: Array,
    kasList: Array,
});

const page = usePage();
const currentRt = computed(() => page.props.current_rt);
const rtDisplayName = computed(() => currentRt.value?.nama_rt || 'RT');

const activeTab = ref(props.filters?.tab || props.tab || 'setoran');
const search = ref(props.filters?.search || '');

// Modals
const showSetoranModal = ref(false);
const preselectedWargaId = ref(null);
const showKategoriModal = ref(false);
const showBagiHasilModal = ref(false);
const showTarikModal = ref(false);
const selectedWargaTarik = ref(null);
const showKasModal = ref(false);

// Struk WA Banner
const showKwitansiBanner = ref(true);
const flashKwitansi = computed(() => page.props.flash?.kwitansi || null);

watch(
    () => page.props.flash?.kwitansi,
    (val) => {
        if (val) showKwitansiBanner.value = true;
    }
);

let searchTimer = null;
const syncQuery = () => {
    router.get(
        route('admin.bank-sampah.index'),
        {
            tab: activeTab.value,
            search: search.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

watch(search, () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(syncQuery, 300);
});

onUnmounted(() => {
    if (searchTimer) clearTimeout(searchTimer);
});

const switchTab = (tabName) => {
    activeTab.value = tabName;
    syncQuery();
};

const openSetoranForWarga = (wargaId = null) => {
    preselectedWargaId.value = wargaId;
    showSetoranModal.value = true;
};

const openTarikSaldo = (warga) => {
    selectedWargaTarik.value = warga;
    showTarikModal.value = true;
};

const hapusSetoran = (item) => {
    if (confirm(`Batalkan setoran #${item.kode_struk} (${item.nama_warga})? Saldo warga & Kas Bank Sampah akan disesuaikan otomatis.`)) {
        router.delete(route('admin.bank-sampah.setoran.destroy', item.id), {
            preserveScroll: true,
        });
    }
};

const hapusPenarikan = (item) => {
    if (confirm(`Batalkan pencairan #${item.kode_penarikan} (${item.nama_warga})? Saldo warga akan dikembalikan.`)) {
        router.delete(route('admin.bank-sampah.penarikan.destroy', item.id), {
            preserveScroll: true,
        });
    }
};

// Form Kas Manual Bank Sampah
const todayStr = () => new Date().toISOString().slice(0, 10);
const kasForm = useForm({
    jenis_transaksi: 'Keluar',
    kategori: 'Operasional',
    nominal: '',
    tanggal_transaksi: todayStr(),
    keterangan: '',
});

const openKasModal = () => {
    kasForm.reset();
    kasForm.clearErrors();
    kasForm.jenis_transaksi = 'Keluar';
    kasForm.kategori = 'Operasional';
    kasForm.tanggal_transaksi = todayStr();
    showKasModal.value = true;
};

const submitKas = () => {
    kasForm.post(route('admin.bank-sampah.kas.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showKasModal.value = false;
            kasForm.reset();
        },
    });
};

const hapusKas = (item) => {
    if (confirm(`Hapus transaksi kas "${item.kategori}" Rp ${Number(item.nominal).toLocaleString('id-ID')}?`)) {
        router.delete(route('admin.bank-sampah.kas.destroy', item.id), {
            preserveScroll: true,
        });
    }
};

const getWaUrl = (phone, text) => {
    if (!phone) return '#';
    const clean = phone.replace(/^0/, '62').replace(/[^0-9]/g, '');
    return `https://wa.me/${clean}?text=${encodeURIComponent(text)}`;
};
</script>

<template>
    <Head title="Bank Sampah - Admin" />

    <div class="space-y-5">
        <!-- Header & Quick Actions -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wider">
                    Ekonomi Sirkular Warga
                </span>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Bank Sampah {{ rtDisplayName }}</h1>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="showKategoriModal = true"
                    class="px-3.5 py-2.5 bg-white hover:bg-sky-50 text-slate-700 border border-sky-200 text-xs font-bold rounded-xl shadow-2xs transition cursor-pointer"
                >
                    Jenis Sampah ({{ kategoriList?.length || 0 }})
                </button>

                <button
                    type="button"
                    @click="showBagiHasilModal = true"
                    class="px-3.5 py-2.5 bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 text-xs font-bold rounded-xl shadow-2xs transition cursor-pointer"
                >
                    Bagi Hasil ({{ setting?.persen_warga }}% : {{ setting?.persen_pengurus }}%)
                </button>

                <button
                    type="button"
                    @click="openSetoranForWarga(null)"
                    class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-1.5 cursor-pointer"
                >
                    <span>+ Timbang Sampah</span>
                </button>
            </div>
        </div>

        <!-- Struk WhatsApp Banner -->
        <div
            v-if="flashKwitansi && showKwitansiBanner"
            class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 shadow-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3"
        >
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 font-bold">
                    ✓
                </div>
                <div>
                    <h4 class="text-xs font-bold text-emerald-900">
                        Transaksi #{{ flashKwitansi.no_kwitansi }} Berhasil!
                    </h4>
                    <p class="text-xs text-emerald-700">{{ flashKwitansi.nama_warga }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2 self-end sm:self-center">
                <a
                    v-if="flashKwitansi.no_hp"
                    :href="getWaUrl(flashKwitansi.no_hp, flashKwitansi.wa_text)"
                    target="_blank"
                    class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-2xs transition"
                >
                    Kirim Struk WA
                </a>
                <button
                    type="button"
                    @click="showKwitansiBanner = false"
                    class="p-1.5 text-emerald-600 hover:text-emerald-800 rounded-lg"
                >
                    ✕
                </button>
            </div>
        </div>

        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 block mb-1">Total Timbangan</span>
                <div class="text-xl sm:text-2xl font-black text-slate-900">
                    {{ Number(stats?.total_berat || 0).toLocaleString('id-ID') }}
                    <span class="text-xs font-normal text-slate-400">kg/unit</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">{{ stats?.total_setoran_count || 0 }} transaksi setoran</div>
            </div>

            <div
                @click="switchTab('tabungan')"
                class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs cursor-pointer hover:border-emerald-300 transition"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 block mb-1">Saldo Tabungan Warga</span>
                <div class="text-xl sm:text-2xl font-black text-emerald-600">
                    Rp {{ Number(stats?.total_saldo_warga || 0).toLocaleString('id-ID') }}
                </div>
                <div class="mt-1 text-xs text-slate-400">Hak masing-masing warga</div>
            </div>

            <div
                @click="switchTab('kas')"
                class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs cursor-pointer hover:border-sky-300 transition"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-sky-700 block mb-1">Kas Bank Sampah</span>
                <div class="text-xl sm:text-2xl font-black text-sky-700">
                    Rp {{ Number(stats?.saldo_kas_pengurus || 0).toLocaleString('id-ID') }}
                </div>
                <div class="mt-1 text-xs text-slate-400">Saldo kas pengurus</div>
            </div>

            <div
                @click="showBagiHasilModal = true"
                class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs cursor-pointer hover:border-purple-300 transition"
                title="Klik untuk ubah persentase bagi hasil"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-purple-700 block mb-1">Rasio Bagi Hasil</span>
                <div class="text-xl sm:text-2xl font-black text-purple-700">
                    {{ setting?.persen_warga }}% : {{ setting?.persen_pengurus }}%
                </div>
                <div class="mt-1 text-xs text-slate-400">Warga : Pengurus (Klik ubah)</div>
            </div>
        </div>

        <!-- Tabs & Search Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="inline-flex p-1.5 rounded-2xl bg-white border border-sky-100 shadow-xs gap-1 self-start">
                <button
                    type="button"
                    @click="switchTab('setoran')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                    :class="activeTab === 'setoran' ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-sky-50'"
                >
                    Setoran Sampah
                </button>
                <button
                    type="button"
                    @click="switchTab('tabungan')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                    :class="activeTab === 'tabungan' ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-sky-50'"
                >
                    Saldo Warga
                </button>
                <button
                    type="button"
                    @click="switchTab('kas')"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition cursor-pointer"
                    :class="activeTab === 'kas' ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-sky-50'"
                >
                    Kas Bank Sampah
                </button>
            </div>

            <div v-if="activeTab !== 'kas'" class="relative w-full sm:w-72">
                <input
                    type="text"
                    v-model="search"
                    placeholder="Cari nama warga atau kode struk..."
                    class="w-full pl-9 pr-8 py-2 rounded-xl border border-sky-200 bg-white text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <button
                    v-if="search"
                    type="button"
                    @click="search = ''"
                    class="absolute right-2.5 top-2 text-slate-400 hover:text-slate-600 text-xs"
                >
                    ✕
                </button>
            </div>
        </div>

        <!-- ==================== TAB 1: RIWAYAT SETORAN & TIMBANGAN ==================== -->
        <div v-if="activeTab === 'setoran'" class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-sky-50/70 border-b border-sky-100 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Tanggal & Struk</th>
                            <th class="py-3 px-4">Warga</th>
                            <th class="py-3 px-4">Rincian Sampah</th>
                            <th class="py-3 px-4 text-right">Nilai Total</th>
                            <th class="py-3 px-4 text-right">Hak Warga</th>
                            <th class="py-3 px-4 text-right">Kas Pengurus</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50 text-slate-700">
                        <tr v-if="!setoranList || setoranList.length === 0">
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                Belum ada setoran sampah tercatat.
                            </td>
                        </tr>

                        <tr v-for="s in setoranList" :key="s.id" class="hover:bg-sky-50/40 transition">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ s.tanggal_label }}</div>
                                <div class="font-mono text-[10px] text-slate-400">{{ s.kode_struk }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ s.nama_warga }}</div>
                                <div class="text-[11px] text-slate-400 truncate max-w-[180px]">{{ s.alamat_warga }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex flex-wrap gap-1 max-w-xs whitespace-normal">
                                    <span
                                        v-for="it in s.items"
                                        :key="it.id"
                                        class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-medium"
                                    >
                                        {{ it.nama_jenis }}: <b>{{ it.berat }} {{ it.satuan }}</b>
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-right font-semibold text-slate-700">
                                Rp {{ Number(s.total_nilai).toLocaleString('id-ID') }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="font-extrabold text-emerald-600">
                                    +Rp {{ Number(s.nominal_warga).toLocaleString('id-ID') }}
                                </div>
                                <div class="text-[10px] text-slate-400">{{ s.persen_warga }}%</div>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="font-extrabold text-sky-700">
                                    +Rp {{ Number(s.nominal_pengurus).toLocaleString('id-ID') }}
                                </div>
                                <div class="text-[10px] text-slate-400">{{ s.persen_pengurus }}%</div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <button
                                    type="button"
                                    @click="hapusSetoran(s)"
                                    class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                    title="Batalkan Setoran"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==================== TAB 2: SALDO & TABUNGAN MASING-MASING WARGA ==================== -->
        <div v-else-if="activeTab === 'tabungan'" class="space-y-4">
            <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="bg-sky-50/70 border-b border-sky-100 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                            <tr>
                                <th class="py-3 px-4">Warga</th>
                                <th class="py-3 px-4 text-center">Setoran</th>
                                <th class="py-3 px-4 text-right">Total Perolehan</th>
                                <th class="py-3 px-4 text-right">Sudah Dicairkan</th>
                                <th class="py-3 px-4 text-right">Saldo Aktif</th>
                                <th class="py-3 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-50 text-slate-700">
                            <tr v-if="!wargaBalances || wargaBalances.length === 0">
                                <td colspan="6" class="py-12 text-center text-slate-400">
                                    Tidak ada data warga yang cocok.
                                </td>
                            </tr>

                            <tr v-for="w in wargaBalances" :key="w.id" class="hover:bg-sky-50/40 transition">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ w.nama_lengkap }}</div>
                                    <div class="text-[11px] text-slate-400 truncate max-w-[210px]">
                                        {{ w.alamat_rumah || w.status_warga }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px]">
                                        {{ w.jumlah_setor }}x ({{ w.total_berat }} kg)
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right text-slate-600 font-medium">
                                    Rp {{ Number(w.total_masuk).toLocaleString('id-ID') }}
                                </td>
                                <td class="py-3 px-4 text-right text-slate-500">
                                    Rp {{ Number(w.total_ditarik).toLocaleString('id-ID') }}
                                </td>
                                <td class="py-3 px-4 text-right font-black text-emerald-600 text-sm">
                                    Rp {{ Number(w.saldo).toLocaleString('id-ID') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button
                                            type="button"
                                            @click="openSetoranForWarga(w.id)"
                                            class="px-2.5 py-1.5 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-[11px] transition"
                                        >
                                            + Setor
                                        </button>
                                        <button
                                            type="button"
                                            :disabled="w.saldo <= 0"
                                            @click="openTarikSaldo(w)"
                                            class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed text-white font-bold text-[11px] transition"
                                        >
                                            Cairkan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Riwayat Pencairan Terbaru -->
            <div v-if="penarikanList && penarikanList.length > 0" class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b border-sky-100 font-bold text-xs text-slate-800">
                    Riwayat Pencairan Saldo Warga
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <tbody class="divide-y divide-sky-50 text-slate-700">
                            <tr v-for="t in penarikanList" :key="t.id" class="hover:bg-sky-50/40">
                                <td class="py-2.5 px-4 font-mono text-[11px] text-slate-400">{{ t.kode_penarikan }}</td>
                                <td class="py-2.5 px-4">{{ t.tanggal_label }}</td>
                                <td class="py-2.5 px-4 font-bold text-slate-900">{{ t.nama_warga }}</td>
                                <td class="py-2.5 px-4 text-slate-500">{{ t.metode }} {{ t.catatan ? `• ${t.catatan}` : '' }}</td>
                                <td class="py-2.5 px-4 text-right font-extrabold text-amber-600">
                                    -Rp {{ Number(t.nominal).toLocaleString('id-ID') }}
                                </td>
                                <td class="py-2.5 px-4 text-center">
                                    <button
                                        type="button"
                                        @click="hapusPenarikan(t)"
                                        class="text-slate-400 hover:text-rose-600 text-[11px] font-semibold"
                                    >
                                        Batal
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ==================== TAB 3: BUKU KAS BANK SAMPAH (PENGURUS) ==================== -->
        <div v-else class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-sky-100 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-4 text-xs">
                    <span>Masuk: <b class="text-emerald-600">Rp {{ Number(stats?.total_kas_masuk || 0).toLocaleString('id-ID') }}</b></span>
                    <span>Keluar: <b class="text-rose-600">Rp {{ Number(stats?.total_kas_keluar || 0).toLocaleString('id-ID') }}</b></span>
                </div>
                <button
                    type="button"
                    @click="openKasModal"
                    class="px-3.5 py-1.5 bg-sky-500 hover:bg-sky-600 text-white text-xs font-bold rounded-xl shadow-2xs transition cursor-pointer"
                >
                    + Catat Kas Operasional
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-sky-50/70 border-b border-sky-100 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Kategori</th>
                            <th class="py-3 px-4">Keterangan</th>
                            <th class="py-3 px-4 text-right">Nominal</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50 text-slate-700">
                        <tr v-if="!kasList || kasList.length === 0">
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                Belum ada transaksi di Kas Bank Sampah.
                            </td>
                        </tr>

                        <tr v-for="k in kasList" :key="k.id" class="hover:bg-sky-50/40 transition">
                            <td class="py-3 px-4 font-medium">{{ k.tanggal_label }}</td>
                            <td class="py-3 px-4">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="k.jenis_transaksi === 'Masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                >
                                    {{ k.kategori }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-600 max-w-md truncate">{{ k.keterangan || '-' }}</td>
                            <td
                                class="py-3 px-4 text-right font-extrabold"
                                :class="k.jenis_transaksi === 'Masuk' ? 'text-emerald-600' : 'text-rose-600'"
                            >
                                {{ k.jenis_transaksi === 'Masuk' ? '+' : '-' }}Rp {{ Number(k.nominal).toLocaleString('id-ID') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span v-if="k.is_auto_split" class="text-[10px] text-slate-400 font-medium">Otomatis</span>
                                <button
                                    v-else
                                    type="button"
                                    @click="hapusKas(k)"
                                    class="p-1 text-slate-400 hover:text-rose-600 rounded-lg transition"
                                    title="Hapus"
                                >
                                    ✕
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Catat Kas Operasional Bank Sampah -->
        <Teleport to="body">
            <div
                v-if="showKasModal"
                class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
                @click.self="showKasModal = false"
            >
                <div class="relative bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-sky-100">
                    <div class="flex items-center justify-between pb-3 border-b border-sky-100">
                        <h3 class="text-base font-bold text-slate-900">Catat Kas Bank Sampah</h3>
                        <button type="button" @click="showKasModal = false" class="p-1 text-slate-400 hover:text-slate-600">✕</button>
                    </div>

                    <form @submit.prevent="submitKas" class="py-4 space-y-3.5 text-xs">
                        <div class="grid grid-cols-2 gap-2.5">
                            <label
                                class="flex items-center justify-center gap-2 p-2.5 rounded-xl border font-bold cursor-pointer"
                                :class="kasForm.jenis_transaksi === 'Keluar' ? 'bg-rose-50 border-rose-400 text-rose-800' : 'border-slate-200 text-slate-600'"
                            >
                                <input type="radio" value="Keluar" v-model="kasForm.jenis_transaksi" class="text-rose-600" />
                                <span>Pengeluaran</span>
                            </label>
                            <label
                                class="flex items-center justify-center gap-2 p-2.5 rounded-xl border font-bold cursor-pointer"
                                :class="kasForm.jenis_transaksi === 'Masuk' ? 'bg-emerald-50 border-emerald-400 text-emerald-800' : 'border-slate-200 text-slate-600'"
                            >
                                <input type="radio" value="Masuk" v-model="kasForm.jenis_transaksi" class="text-emerald-600" />
                                <span>Pemasukan</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Kategori</label>
                                <input
                                    type="text"
                                    v-model="kasForm.kategori"
                                    required
                                    placeholder="Operasional / Karung"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200"
                                />
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Tanggal</label>
                                <input
                                    type="date"
                                    v-model="kasForm.tanggal_transaksi"
                                    required
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nominal (Rp)</label>
                            <input
                                type="number"
                                min="1"
                                step="any"
                                v-model="kasForm.nominal"
                                required
                                placeholder="25000"
                                class="w-full px-3 py-2 rounded-xl border border-sky-200 font-bold"
                            />
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Keterangan</label>
                            <input
                                type="text"
                                v-model="kasForm.keterangan"
                                placeholder="Contoh: Beli karung pilah sampah"
                                class="w-full px-3 py-2 rounded-xl border border-sky-200"
                            />
                        </div>

                        <div class="pt-3 flex justify-end gap-2 border-t border-sky-100">
                            <button type="button" @click="showKasModal = false" class="px-4 py-2 font-semibold text-slate-600">Batal</button>
                            <PrimaryButton type="submit" :loading="kasForm.processing">Simpan</PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Modals -->
        <SetoranModal
            :show="showSetoranModal"
            :wargaOptions="wargaOptions"
            :kategoriList="kategoriList"
            :defaultPersenWarga="setting?.persen_warga ?? 80"
            :preselectedWargaId="preselectedWargaId"
            @close="showSetoranModal = false"
        />

        <KategoriModal
            :show="showKategoriModal"
            :kategoriList="kategoriList"
            @close="showKategoriModal = false"
        />

        <BagiHasilModal
            :show="showBagiHasilModal"
            :setting="setting"
            @close="showBagiHasilModal = false"
        />

        <TarikSaldoModal
            :show="showTarikModal"
            :resident="selectedWargaTarik"
            @close="showTarikModal = false"
        />
    </div>
</template>
