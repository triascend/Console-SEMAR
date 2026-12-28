<script setup>
import { ref, watch, computed, onUnmounted } from 'vue';
import axios from 'axios';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import SkeletonTable from '@/Components/UI/SkeletonTable.vue';
import UploadProgressBar from '@/Components/UI/UploadProgressBar.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    penduduk: Object,
    filters: Object,
    stats: Object,
    is_ketua_rt: Boolean,
});

const page = usePage();
const isKetuaRt = computed(() => {
    return props.is_ketua_rt || page.props.auth?.user?.is_super_admin || false;
});

const isPending = (status) => status === 'Menunggu Validasi' || status === 'Menunggu Verifikasi';

const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const isFiltering = ref(false);
let searchDebounceTimer = null;

const handleFilter = () => {
    if (searchDebounceTimer) {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = null;
    }
    isFiltering.value = true;
    router.get(
        route('admin.penduduk.index'),
        { search: search.value, status: statusFilter.value },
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

// Modal Sensus Form State
const showModal = ref(false);
const editingPenduduk = ref(null);
const sameAddress = ref(true);

// File Upload Previews
const previewKtp = ref(null);
const fileInputKtp = ref(null);
const previewKk = ref(null);
const fileInputKk = ref(null);

// Detail & Document Lightbox Modal State
const showDetailModal = ref(false);
const activeDetail = ref(null);
const showDocModal = ref(false);
const activeDoc = ref(null);

// Modal Validasi (Ketua RT)
const showValidasiModal = ref(false);
const targetValidasi = ref(null);
const validasiAction = ref('setujui');
const validasiCatatan = ref('');
const validasiProcessing = ref(false);

// Modal Mutasi (Aktif / Pindah Keluar / Meninggal Dunia)
const showMutasiModal = ref(false);
const targetMutasi = ref(null);
const mutasiForm = useForm({
    status_aktif: 'Aktif',
    tanggal_pindah: '',
    alamat_pindah: '',
    tanggal_kematian: '',
    catatan_mutasi: '',
});

const calculateAge = (dateString) => {
    if (!dateString) return null;
    const birthDate = new Date(dateString);
    if (isNaN(birthDate.getTime())) return null;
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    return age >= 0 ? age : null;
};

// Data Masking State (Privasi NIK & No KK Sensus)
const unmaskedItems = ref(new Set());
const unmaskTimers = {};

const maskNumber = (value) => {
    if (!value) return '-';
    const str = String(value).trim();
    if (str.length < 10) return '******';
    return `${str.slice(0, 6)}******${str.slice(-4)}`;
};

const isUnmasked = (key) => unmaskedItems.value.has(key);

const toggleMask = (key) => {
    const next = new Set(unmaskedItems.value);
    if (next.has(key)) {
        next.delete(key);
        if (unmaskTimers[key]) {
            clearTimeout(unmaskTimers[key]);
            delete unmaskTimers[key];
        }
    } else {
        next.add(key);
        // Sensor otomatis ditutup kembali setelah 15 detik demi keamanan privasi
        if (unmaskTimers[key]) clearTimeout(unmaskTimers[key]);
        unmaskTimers[key] = setTimeout(() => {
            const current = new Set(unmaskedItems.value);
            current.delete(key);
            unmaskedItems.value = current;
            delete unmaskTimers[key];
        }, 15000);

        // Rekam log audit pembukaan sensor data sensitif (asynchronous & non-blocking)
        try {
            const parts = String(key).split('_');
            const type = parts.includes('kk') ? 'kk' : 'nik';
            const id = parts[parts.length - 1];
            if (id && !isNaN(Number(id))) {
                axios.post(route('admin.penduduk.log-unmask', id), { type }).catch(() => {});
            }
        } catch (e) {
            // Non-blocking catch
        }
    }
    unmaskedItems.value = next;
};

onUnmounted(() => {
    if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
    Object.values(unmaskTimers).forEach((timer) => clearTimeout(timer));
});

const form = useForm({
    _method: 'POST',
    nik: '',
    no_kk: '',
    nama_lengkap: '',
    tempat_lahir: '',
    tanggal_lahir: '',
    jenis_kelamin: 'Laki-laki',
    agama: 'Islam',
    status_perkawinan: 'Kawin',
    pekerjaan: '',
    pendidikan_terakhir: '',
    golongan_darah: '',
    hubungan_keluarga: 'Kepala Keluarga',
    status_warga: 'Tetap',
    alamat_domisili: '',
    alamat_ktp: '',
    no_hp: '',
    foto_ktp: null,
    foto_kk: null,

    // Data Pelengkap Khusus Pendatang
    alasan_menetap: 'Bekerja',
    nama_pemilik_hunian: '',
    no_hp_pemilik: '',
    kontak_darurat_nama: '',
    kontak_darurat_hubungan: '',
    kontak_darurat_hp: '',
    tanggal_mulai_menetap: '',
    catatan: '',
});

// Watch Alamat Domisili auto-sync to Alamat KTP if sameAddress is true
watch(
    () => [form.alamat_domisili, sameAddress.value],
    ([newDomisili, isSame]) => {
        if (isSame) {
            form.alamat_ktp = newDomisili;
        }
    }
);

// Watch Status Warga: default 'Tetap' = sameAddress true, 'Pendatang' = sameAddress false
watch(
    () => form.status_warga,
    (newStatus) => {
        if (newStatus === 'Tetap' && !editingPenduduk.value) {
            sameAddress.value = true;
            form.alamat_ktp = form.alamat_domisili;
        } else if (newStatus === 'Pendatang' && !editingPenduduk.value) {
            sameAddress.value = false;
        }
    }
);

const handleKtpUpload = (e) => {
    const file = e.target.files[0];
    if (!file) return;

    form.foto_ktp = file;
    const reader = new FileReader();
    reader.onload = (event) => {
        previewKtp.value = event.target.result;
    };
    reader.readAsDataURL(file);
};

const handleKkUpload = (e) => {
    const file = e.target.files[0];
    if (!file) return;

    form.foto_kk = file;
    const reader = new FileReader();
    reader.onload = (event) => {
        previewKk.value = event.target.result;
    };
    reader.readAsDataURL(file);
};

const openCreateModal = () => {
    editingPenduduk.value = null;
    form.reset();
    form._method = 'POST';
    form.status_warga = 'Tetap';
    form.jenis_kelamin = 'Laki-laki';
    form.agama = 'Islam';
    form.status_perkawinan = 'Kawin';
    form.hubungan_keluarga = 'Kepala Keluarga';
    form.alasan_menetap = 'Bekerja';
    form.nama_pemilik_hunian = '';
    form.no_hp_pemilik = '';
    form.kontak_darurat_nama = '';
    form.kontak_darurat_hubungan = '';
    form.kontak_darurat_hp = '';
    sameAddress.value = true;
    previewKtp.value = null;
    previewKk.value = null;
    if (fileInputKtp.value) fileInputKtp.value.value = '';
    if (fileInputKk.value) fileInputKk.value.value = '';
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (item) => {
    editingPenduduk.value = item;
    form.clearErrors();
    form._method = 'PUT';
    form.nik = item.nik || '';
    form.no_kk = item.no_kk || '';
    form.nama_lengkap = item.nama_lengkap;
    form.tempat_lahir = item.tempat_lahir || '';
    form.tanggal_lahir = item.tanggal_lahir ? item.tanggal_lahir.substring(0, 10) : '';
    form.jenis_kelamin = item.jenis_kelamin || 'Laki-laki';
    form.agama = item.agama || 'Islam';
    form.status_perkawinan = item.status_perkawinan || 'Kawin';
    form.pekerjaan = item.pekerjaan || '';
    form.pendidikan_terakhir = item.pendidikan_terakhir || '';
    form.golongan_darah = item.golongan_darah || '';
    form.hubungan_keluarga = item.hubungan_keluarga || 'Kepala Keluarga';
    form.status_warga = (item.status_warga === 'Lokal' ? 'Tetap' : item.status_warga) || 'Tetap';
    form.alamat_domisili = item.alamat_domisili || item.alamat_rumah || '';
    form.alamat_ktp = item.alamat_ktp || form.alamat_domisili;
    form.no_hp = item.no_hp || '';
    form.alasan_menetap = item.alasan_menetap || 'Bekerja';
    form.nama_pemilik_hunian = item.nama_pemilik_hunian || '';
    form.no_hp_pemilik = item.no_hp_pemilik || '';
    form.kontak_darurat_nama = item.kontak_darurat_nama || '';
    form.kontak_darurat_hubungan = item.kontak_darurat_hubungan || '';
    form.kontak_darurat_hp = item.kontak_darurat_hp || '';
    form.tanggal_mulai_menetap = item.tanggal_mulai_menetap ? item.tanggal_mulai_menetap.substring(0, 10) : '';
    form.catatan = item.catatan || '';
    form.foto_ktp = null;
    form.foto_kk = null;

    sameAddress.value = form.alamat_domisili === form.alamat_ktp;
    previewKtp.value = item.foto_ktp_url || null;
    previewKk.value = item.foto_kk_url || null;
    if (fileInputKtp.value) fileInputKtp.value.value = '';
    if (fileInputKk.value) fileInputKk.value.value = '';

    showModal.value = true;
};

const savePenduduk = () => {
    if (editingPenduduk.value) {
        form.post(route('admin.penduduk.update', editingPenduduk.value.id), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('admin.penduduk.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
            },
        });
    }
};

const deletePenduduk = (item) => {
    const alamat = item.alamat_domisili || item.alamat_rumah;
    if (confirm(`Yakin ingin menghapus data warga [${item.nama_lengkap} - ${alamat}]? Data iuran & aduan terkait akan terpengaruh.`)) {
        router.delete(route('admin.penduduk.destroy', item.id));
    }
};

const openDetail = (item) => {
    activeDetail.value = item;
    showDetailModal.value = true;
};

const openDocLightbox = (item, type) => {
    activeDoc.value = {
        type,
        nama: item.nama_lengkap,
        nik: item.nik,
        no_kk: item.no_kk,
        url: type === 'KTP' ? item.foto_ktp_url : item.foto_kk_url,
    };
    showDocModal.value = true;
};

const openValidasiModal = (item, action) => {
    targetValidasi.value = item;
    validasiAction.value = action;
    validasiCatatan.value = '';
    showValidasiModal.value = true;
};

const submitValidasi = () => {
    if (!targetValidasi.value) return;
    validasiProcessing.value = true;
    router.put(
        route('admin.penduduk.validasi', targetValidasi.value.id),
        {
            action: validasiAction.value,
            catatan: validasiCatatan.value,
        },
        {
            onSuccess: () => {
                showValidasiModal.value = false;
                if (showDetailModal.value && activeDetail.value?.id === targetValidasi.value.id) {
                    showDetailModal.value = false;
                }
            },
            onFinish: () => {
                validasiProcessing.value = false;
            },
        }
    );
};

const openMutasiModal = (item) => {
    targetMutasi.value = item;
    mutasiForm.clearErrors();
    mutasiForm.status_aktif = ['Aktif', 'Pindah Keluar', 'Meninggal Dunia'].includes(item.status_aktif)
        ? item.status_aktif
        : 'Aktif';
    mutasiForm.tanggal_pindah = item.tanggal_pindah ? item.tanggal_pindah.substring(0, 10) : '';
    mutasiForm.alamat_pindah = item.alamat_pindah || '';
    mutasiForm.tanggal_kematian = item.tanggal_kematian ? item.tanggal_kematian.substring(0, 10) : '';
    mutasiForm.catatan_mutasi = item.catatan_mutasi || '';
    showMutasiModal.value = true;
};

const submitMutasi = () => {
    if (!targetMutasi.value) return;
    mutasiForm.put(route('admin.penduduk.mutasi', targetMutasi.value.id), {
        onSuccess: () => {
            showMutasiModal.value = false;
            if (showDetailModal.value && activeDetail.value?.id === targetMutasi.value.id) {
                activeDetail.value.status_aktif = mutasiForm.status_aktif;
                activeDetail.value.tanggal_pindah = mutasiForm.tanggal_pindah;
                activeDetail.value.alamat_pindah = mutasiForm.alamat_pindah;
                activeDetail.value.tanggal_kematian = mutasiForm.tanggal_kematian;
                activeDetail.value.catatan_mutasi = mutasiForm.catatan_mutasi;
            }
        },
    });
};

const formatWaPhone = (phone) => {
    if (!phone) return '';
    return phone.replace(/^0/, '62').replace(/[^0-9]/g, '');
};
</script>

<template>
    <Head title="Data Warga - Admin RT" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 uppercase tracking-wider">
                        Buku Induk Kependudukan
                    </span>
                </div>
                <h1 class="text-2xl font-bold text-slate-900">Data Warga Lingkungan</h1>
            </div>
            <button
                @click="openCreateModal"
                class="w-full sm:w-auto px-5 py-3 sm:py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-bold text-sm sm:text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Warga Baru</span>
            </button>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 sm:gap-4">
            <div
                @click="statusFilter = ''; handleFilter()"
                class="bg-white p-4 sm:p-5 rounded-2xl border shadow-xs cursor-pointer hover:border-sky-300 transition"
                :class="statusFilter === '' ? 'border-sky-400 ring-2 ring-sky-100' : 'border-sky-100'"
                title="Klik untuk melihat semua warga aktif"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-sky-700 block mb-1">Total Penduduk</span>
                <div class="text-2xl font-black text-slate-900">
                    {{ stats?.total_penduduk || 0 }} <span class="text-xs font-normal text-slate-400">Jiwa</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">Warga aktif terdaftar</div>
            </div>

            <div
                @click="statusFilter = 'Tetap'; handleFilter()"
                class="bg-white p-4 sm:p-5 rounded-2xl border shadow-xs cursor-pointer hover:border-emerald-300 transition"
                :class="statusFilter === 'Tetap' ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-sky-100'"
                title="Klik untuk memfilter warga tetap"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 block mb-1">Warga Tetap</span>
                <div class="text-2xl font-black text-emerald-600">
                    {{ stats?.total_tetap || 0 }} <span class="text-xs font-normal text-slate-400">Orang</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">Domisili & KTP RT setempat</div>
            </div>

            <div
                @click="statusFilter = 'Pendatang'; handleFilter()"
                class="bg-white p-4 sm:p-5 rounded-2xl border shadow-xs cursor-pointer hover:border-amber-300 transition"
                :class="statusFilter === 'Pendatang' ? 'border-amber-400 ring-2 ring-amber-100' : 'border-sky-100'"
                title="Klik untuk memfilter warga pendatang"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-600 block mb-1">Warga Pendatang</span>
                <div class="text-2xl font-black text-amber-600">
                    {{ stats?.total_pendatang || 0 }} <span class="text-xs font-normal text-slate-400">Orang</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">Kost / Kontrak / Sementara</div>
            </div>

            <div
                @click="statusFilter = 'KK'; handleFilter()"
                class="bg-white p-4 sm:p-5 rounded-2xl border shadow-xs cursor-pointer hover:border-purple-300 transition"
                :class="['KK', 'KK Tetap', 'KK Pendatang'].includes(statusFilter) ? 'border-purple-400 ring-2 ring-purple-100' : 'border-sky-100'"
                title="Klik untuk melihat semua Kepala Keluarga aktif"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-purple-700 block mb-1">Kepala Keluarga</span>
                <div class="text-2xl font-black text-purple-700">
                    {{ stats?.total_kk || 0 }} <span class="text-xs font-normal text-slate-400">KK</span>
                </div>
                <div class="mt-1.5 text-xs flex items-center gap-1.5 flex-wrap">
                    <button
                        type="button"
                        @click.stop="statusFilter = 'KK Tetap'; handleFilter()"
                        class="px-2 py-0.5 rounded-lg font-semibold transition cursor-pointer"
                        :class="statusFilter === 'KK Tetap' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
                        title="Klik untuk melihat Kepala Keluarga Warga Tetap"
                    >
                        {{ stats?.total_kk_tetap || 0 }} Tetap
                    </button>
                    <button
                        type="button"
                        @click.stop="statusFilter = 'KK Pendatang'; handleFilter()"
                        class="px-2 py-0.5 rounded-lg font-semibold transition cursor-pointer"
                        :class="statusFilter === 'KK Pendatang' ? 'bg-amber-500 text-white shadow-2xs' : 'bg-amber-50 text-amber-700 hover:bg-amber-100'"
                        title="Klik untuk melihat Kepala Keluarga Warga Pendatang"
                    >
                        {{ stats?.total_kk_pendatang || 0 }} Pendatang
                    </button>
                </div>
            </div>

            <div
                @click="statusFilter = 'Arsip'; handleFilter()"
                class="bg-white p-4 sm:p-5 rounded-2xl border shadow-xs cursor-pointer hover:border-purple-300 transition col-span-2 sm:col-span-1"
                :class="['Arsip', 'Pindah Keluar', 'Meninggal Dunia'].includes(statusFilter) ? 'border-slate-400 ring-2 ring-slate-100' : 'border-sky-100'"
                title="Klik untuk melihat arsip warga pindah & meninggal"
            >
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-600 block mb-1">Pindah / Meninggal</span>
                <div class="text-2xl font-black text-slate-800">
                    {{ (stats?.total_pindah || 0) + (stats?.total_meninggal || 0) }} <span class="text-xs font-normal text-slate-400">Jiwa</span>
                </div>
                <div class="mt-1 text-xs text-slate-400 flex items-center gap-1.5 flex-wrap">
                    <span class="text-purple-700 font-semibold">{{ stats?.total_pindah || 0 }} Pindah</span>
                    <span>•</span>
                    <span class="text-slate-600 font-semibold">{{ stats?.total_meninggal || 0 }} Wafat</span>
                </div>
            </div>
        </div>

        <!-- Banner Alert Warga Menunggu Validasi -->
        <div
            v-if="stats?.total_menunggu_validasi > 0"
            class="p-4 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs"
        >
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold text-lg shrink-0 shadow-2xs">
                    ⏳
                </div>
                <div>
                    <h4 class="text-sm font-bold text-amber-950">
                        Ada {{ stats.total_menunggu_validasi }} Pendaftaran Warga Baru yang Perlu Divalidasi
                    </h4>
                    <p class="text-xs text-amber-800 mt-0.5">
                        {{ isKetuaRt ? 'Sebagai Ketua RT, Anda dapat meninjau kelengkapan berkas KTP/KK dan menyetujui pendaftaran ini.' : 'Data diinput oleh pengurus RT dan sedang menunggu validasi resmi dari Ketua RT.' }}
                    </p>
                </div>
            </div>
            <button
                type="button"
                @click="statusFilter = 'Menunggu Validasi'; handleFilter()"
                class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl transition shrink-0 shadow-2xs"
            >
                Lihat Warga Pending ({{ stats.total_menunggu_validasi }})
            </button>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    placeholder="Ketik nama warga, NIK, No KK, pemilik kost, atau alamat..."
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
                    <option value="">Semua Warga Aktif</option>
                    <option value="Tetap">Warga Tetap (Aktif)</option>
                    <option value="Pendatang">Warga Pendatang (Aktif)</option>
                    <option value="KK">Semua Kepala Keluarga ({{ stats?.total_kk || 0 }})</option>
                    <option value="KK Tetap">Kepala Keluarga - Tetap ({{ stats?.total_kk_tetap || 0 }})</option>
                    <option value="KK Pendatang">Kepala Keluarga - Pendatang ({{ stats?.total_kk_pendatang || 0 }})</option>
                    <option value="Menunggu Validasi">
                        Perlu Validasi {{ stats?.total_menunggu_validasi ? `(${stats.total_menunggu_validasi})` : '' }}
                    </option>
                    <option value="Pindah Keluar">
                        Arsip: Pindah Keluar {{ stats?.total_pindah ? `(${stats.total_pindah})` : '' }}
                    </option>
                    <option value="Meninggal Dunia">
                        Arsip: Meninggal Dunia {{ stats?.total_meninggal ? `(${stats.total_meninggal})` : '' }}
                    </option>
                    <option value="Arsip">
                        Semua Arsip (Pindah & Meninggal)
                    </option>
                    <option value="Semua">Semua Data (Termasuk Arsip)</option>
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

        <!-- Table View -->
        <div class="bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-sky-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm">
                    Daftar Warga ({{ penduduk.total }} Total Data)
                </h3>
                <span class="text-xs text-slate-400">Halaman {{ penduduk.current_page }} dari {{ penduduk.last_page }}</span>
            </div>

            <!-- Skeleton Table saat Search / Filter -->
            <SkeletonTable v-if="isFiltering" :rows="8" :cols="6" />

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-sky-50/70 border-b border-sky-100 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3 px-3 text-center w-10">No</th>
                            <th class="py-3 px-4">Warga & Identitas</th>
                            <th class="py-3 px-4">Keluarga (KK)</th>
                            <th class="py-3 px-4">Profil Sensus</th>
                            <th class="py-3 px-4 min-w-[200px]">Status & Alamat</th>
                            <th class="py-3 px-4">Kontak WA</th>
                            <th class="py-3 px-3 text-center">Dokumen (KTP / KK)</th>
                            <th class="py-3 px-4 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50 text-slate-700">
                        <tr v-if="penduduk.data.length === 0">
                            <td colspan="8" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada data warga yang cocok dengan pencarian / filter ini.
                            </td>
                        </tr>

                        <tr
                            v-for="(item, index) in penduduk.data"
                            :key="item.id"
                            class="hover:bg-sky-50/40 transition group"
                            :class="isPending(item.status_aktif) ? 'bg-amber-50/30' : ''"
                        >
                            <!-- No -->
                            <td class="py-3 px-3 text-center font-mono text-[11px] text-slate-400">
                                {{ ((penduduk.current_page - 1) * (penduduk.per_page || 10)) + index + 1 }}
                            </td>

                            <!-- Warga & Identitas -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openDetail(item)"
                                        class="text-left font-bold text-slate-900 text-xs hover:text-sky-600 transition block truncate max-w-[180px]"
                                        title="Klik untuk melihat biodata sensus lengkap"
                                    >
                                        {{ item.nama_lengkap }}
                                    </button>
                                    <span
                                        v-if="isPending(item.status_aktif)"
                                        class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-amber-100 text-amber-800 border border-amber-300 shrink-0"
                                    >
                                        Pending
                                    </span>
                                </div>
                                <div class="font-mono text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                                    <span>NIK: {{ !item.nik ? 'Belum diisi' : (isUnmasked('nik_' + item.id) ? item.nik : maskNumber(item.nik)) }}</span>
                                    <button
                                        v-if="item.nik"
                                        type="button"
                                        @click.stop="toggleMask('nik_' + item.id)"
                                        class="text-slate-400 hover:text-sky-600 transition p-0.5 rounded hover:bg-slate-100 inline-flex items-center"
                                        :title="isUnmasked('nik_' + item.id) ? 'Sembunyikan NIK' : 'Tampilkan NIK (15 detik)'"
                                    >
                                        <svg v-if="!isUnmasked('nik_' + item.id)" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg v-else class="w-3.5 h-3.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span
                                        v-if="item.jenis_kelamin"
                                        class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                        :class="item.jenis_kelamin === 'Laki-laki' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-rose-50 text-rose-700 border border-rose-200'"
                                    >
                                        {{ item.jenis_kelamin === 'Laki-laki' ? '🚹 L' : '🚺 P' }}
                                    </span>
                                    <span
                                        v-if="calculateAge(item.tanggal_lahir) !== null"
                                        class="text-[10px] text-slate-600 font-medium bg-slate-100 border border-slate-200 px-1.5 py-0.5 rounded"
                                    >
                                        {{ calculateAge(item.tanggal_lahir) }} Thn
                                    </span>
                                </div>
                            </td>

                            <!-- No. KK & Hubungan -->
                            <td class="py-3 px-4">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="item.hubungan_keluarga === 'Kepala Keluarga' ? 'bg-purple-100 text-purple-800 border border-purple-200' : 'bg-slate-100 text-slate-700 border border-slate-200'"
                                >
                                    {{ item.hubungan_keluarga || 'Kepala Keluarga' }}
                                </span>
                                <div class="font-mono text-[10px] text-slate-400 mt-1 flex items-center gap-1.5">
                                    <span>KK: {{ !item.no_kk ? '-' : (isUnmasked('kk_' + item.id) ? item.no_kk : maskNumber(item.no_kk)) }}</span>
                                    <button
                                        v-if="item.no_kk"
                                        type="button"
                                        @click.stop="toggleMask('kk_' + item.id)"
                                        class="text-slate-400 hover:text-purple-600 transition p-0.5 rounded hover:bg-slate-100 inline-flex items-center"
                                        :title="isUnmasked('kk_' + item.id) ? 'Sembunyikan No. KK' : 'Tampilkan No. KK (15 detik)'"
                                    >
                                        <svg v-if="!isUnmasked('kk_' + item.id)" class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg v-else class="w-3 h-3 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                            </td>

                            <!-- Profil Sensus -->
                            <td class="py-3 px-4">
                                <div class="text-xs font-semibold text-slate-800">
                                    {{ item.pekerjaan || '-' }}
                                </div>
                                <div class="text-[10px] text-slate-500 mt-0.5 flex items-center gap-1">
                                    <span>{{ item.agama || 'Islam' }}</span>
                                    <span class="text-slate-300">•</span>
                                    <span>{{ item.status_perkawinan || '-' }}</span>
                                </div>
                            </td>

                            <!-- Status Warga & Alamat -->
                            <td class="py-3 px-4">
                                <div v-if="item.status_aktif === 'Pindah Keluar'">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                            📦 Pindah Keluar
                                        </span>
                                        <span v-if="item.tanggal_pindah" class="text-[10px] text-purple-700 font-medium">
                                            {{ new Date(item.tanggal_pindah).toLocaleDateString('id-ID') }}
                                        </span>
                                    </div>
                                    <div class="text-xs font-semibold text-slate-800 truncate max-w-[220px]" :title="item.alamat_pindah">
                                        Tujuan: {{ item.alamat_pindah || '-' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 truncate max-w-[220px]">
                                        Asal: {{ item.alamat_domisili || item.alamat_rumah || '-' }}
                                    </div>
                                </div>
                                <div v-else-if="item.status_aktif === 'Meninggal Dunia'">
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-800 border border-slate-300">
                                            🕊️ Meninggal Dunia
                                        </span>
                                        <span v-if="item.tanggal_kematian" class="text-[10px] text-slate-600 font-medium">
                                            Wafat: {{ new Date(item.tanggal_kematian).toLocaleDateString('id-ID') }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-600 truncate max-w-[220px]" :title="item.alamat_domisili || item.alamat_rumah">
                                        Rumah duka: {{ item.alamat_domisili || item.alamat_rumah || '-' }}
                                    </div>
                                </div>
                                <div v-else>
                                    <div class="flex items-center gap-1.5 mb-1">
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                            :class="item.status_warga === 'Tetap' || item.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'bg-amber-100 text-amber-800 border border-amber-200'"
                                        >
                                            {{ item.status_warga === 'Lokal' ? 'Warga Tetap' : `Warga ${item.status_warga}` }}
                                        </span>
                                        <span
                                            v-if="item.status_warga === 'Pendatang' && item.alasan_menetap"
                                            class="px-2 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200"
                                        >
                                            {{ item.alasan_menetap }}
                                        </span>
                                    </div>
                                    <div class="text-xs font-semibold text-slate-900 truncate max-w-[220px]" :title="item.alamat_domisili || item.alamat_rumah">
                                        🏠 {{ item.alamat_domisili || item.alamat_rumah || '-' }}
                                    </div>
                                    <div v-if="item.status_warga === 'Pendatang' && item.nama_pemilik_hunian" class="text-[10px] text-amber-700 font-medium truncate max-w-[220px]">
                                        Kost/Milik: {{ item.nama_pemilik_hunian }}
                                    </div>
                                </div>
                            </td>

                            <!-- Kontak WA -->
                            <td class="py-3 px-4 font-mono text-xs">
                                <div>
                                    <a
                                        v-if="item.no_hp"
                                        :href="`https://wa.me/${formatWaPhone(item.no_hp)}`"
                                        target="_blank"
                                        class="text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-2.5 py-1 rounded-lg font-mono text-[11px] font-semibold inline-flex items-center gap-1.5 transition"
                                        title="Buka Chat WhatsApp"
                                    >
                                        <svg class="w-3 h-3 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
                                        </svg>
                                        <span>{{ item.no_hp }}</span>
                                    </a>
                                    <span v-else class="text-slate-400 text-xs">-</span>
                                </div>
                                <div v-if="item.status_warga === 'Pendatang' && item.kontak_darurat_hp" class="mt-1">
                                    <a
                                        :href="`https://wa.me/${formatWaPhone(item.kontak_darurat_hp)}`"
                                        target="_blank"
                                        class="text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2 py-0.5 rounded-md font-mono text-[10px] font-semibold inline-flex items-center gap-1 transition shadow-2xs"
                                        :title="`Kontak Darurat: ${item.kontak_darurat_nama || 'Keluarga'} (${item.kontak_darurat_hubungan || 'Darurat'})`"
                                    >
                                        <span class="text-rose-600 font-bold">SOS:</span>
                                        <span>{{ item.kontak_darurat_hp }}</span>
                                    </a>
                                </div>
                            </td>

                            <!-- Dokumen KTP & KK -->
                            <td class="py-3 px-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button
                                        v-if="item.foto_ktp_url"
                                        type="button"
                                        @click="openDocLightbox(item, 'KTP')"
                                        class="px-2 py-1 rounded-lg border border-sky-200 bg-sky-50 text-sky-800 text-[10px] font-bold hover:bg-sky-100 transition shadow-2xs"
                                        title="Buka Foto KTP"
                                    >
                                        KTP
                                    </button>
                                    <button
                                        v-if="item.foto_kk_url"
                                        type="button"
                                        @click="openDocLightbox(item, 'KK')"
                                        class="px-2 py-1 rounded-lg border border-purple-200 bg-purple-50 text-purple-800 text-[10px] font-bold hover:bg-purple-100 transition shadow-2xs"
                                        title="Buka Foto Kartu Keluarga (KK)"
                                    >
                                        KK
                                    </button>
                                    <span v-if="!item.foto_ktp_url && !item.foto_kk_url" class="text-[10px] text-slate-400">
                                        -
                                    </span>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <!-- Tombol Khusus Validasi Ketua RT -->
                                    <template v-if="isPending(item.status_aktif) && isKetuaRt">
                                        <button
                                            type="button"
                                            @click="openValidasiModal(item, 'setujui')"
                                            class="p-1.5 text-emerald-600 hover:bg-emerald-50 rounded-lg transition"
                                            title="Setujui Data Warga Ini"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            @click="openValidasiModal(item, 'tolak')"
                                            class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                            title="Tolak Pendaftaran Warga Ini"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </template>

                                    <button
                                        type="button"
                                        @click="openMutasiModal(item)"
                                        class="p-1.5 text-slate-400 hover:text-purple-600 hover:bg-purple-50 rounded-lg transition"
                                        title="Ubah Status Mutasi (Aktif / Pindah / Wafat)"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        @click="openDetail(item)"
                                        class="p-1.5 text-slate-400 hover:text-sky-600 hover:bg-sky-50 rounded-lg transition"
                                        title="Lihat Detail Biodata Sensus Lengkap"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        @click="openEditModal(item)"
                                        class="p-1.5 text-slate-400 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition"
                                        title="Edit Data Sensus"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        @click="deletePenduduk(item)"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                        title="Hapus Warga"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Links -->
            <div
                v-if="!isFiltering && penduduk.links && penduduk.links.length > 3"
                class="p-4 border-t border-sky-100 flex items-center justify-between"
            >
                <div class="text-xs text-slate-500">
                    Menampilkan {{ penduduk.from || 0 }} - {{ penduduk.to || 0 }} dari {{ penduduk.total }} data
                </div>
                <div class="flex gap-1">
                    <button
                        v-for="(link, i) in penduduk.links"
                        :key="i"
                        @click="link.url && router.visit(link.url)"
                        :disabled="!link.url || link.active"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition"
                        :class="[
                            link.active
                                ? 'bg-sky-500 text-white'
                                : link.url
                                ? 'text-slate-600 hover:bg-sky-50 border border-sky-100'
                                : 'text-slate-300 cursor-not-allowed border border-transparent'
                        ]"
                        v-html="link.label"
                    ></button>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== TELEPORT: MODAL FORM SENSUS LENGKAP ==================== -->
    <Teleport to="body">
        <div
            v-if="showModal"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5 transition-all"
        >
            <div class="relative bg-white rounded-3xl max-w-3xl w-full p-5 sm:p-7 shadow-2xl border border-sky-100 max-h-[94vh] flex flex-col my-auto">
                <!-- Modal Header -->
                <div class="flex items-start justify-between pb-4 border-b border-sky-100 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-sky-500 text-white flex items-center justify-center font-bold text-lg shadow-xs">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 leading-tight">
                                {{ editingPenduduk ? 'Edit Data Sensus Warga' : 'Pendaftaran Data Warga Baru' }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ isKetuaRt ? 'Data yang disimpan akan langsung berstatus Aktif.' : 'Data yang diinput oleh staf akan diajukan untuk divalidasi oleh Ketua RT.' }}
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showModal = false"
                        class="p-2 text-slate-400 hover:text-slate-600 hover:bg-sky-50 rounded-xl transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <form @submit.prevent="savePenduduk" class="flex-1 overflow-y-auto py-4 space-y-5 pr-1">
                    <!-- SECTION 1: Identitas Pokok & Kependudukan -->
                    <div class="space-y-3">
                        <div class="pb-1 border-b border-sky-100 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-800">1. Identitas Pokok Warga</span>
                            <span class="text-[11px] text-slate-400">Sesuai Dokumen Kependudukan</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Nomor Induk Kependudukan (NIK - 16 Digit)
                                </label>
                                <input
                                    type="text"
                                    v-model="form.nik"
                                    maxlength="16"
                                    placeholder="3471xxxxxxxxxxxx"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs font-mono focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                                <p v-if="form.errors.nik" class="mt-1 text-[11px] text-rose-600 font-medium">{{ form.errors.nik }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Nomor Kartu Keluarga (No. KK - 16 Digit)
                                </label>
                                <input
                                    type="text"
                                    v-model="form.no_kk"
                                    maxlength="16"
                                    placeholder="3471xxxxxxxxxxxx"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs font-mono focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                                <p v-if="form.errors.no_kk" class="mt-1 text-[11px] text-rose-600 font-medium">{{ form.errors.no_kk }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Nama Lengkap Sesuai KTP <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    v-model="form.nama_lengkap"
                                    placeholder="Nama lengkap warga..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs font-medium focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                                <p v-if="form.errors.nama_lengkap" class="mt-1 text-[11px] text-rose-600 font-medium">{{ form.errors.nama_lengkap }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Hubungan dalam Keluarga (SHDK)
                                </label>
                                <select
                                    v-model="form.hubungan_keluarga"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 bg-white"
                                >
                                    <option value="Kepala Keluarga">Kepala Keluarga</option>
                                    <option value="Istri">Istri</option>
                                    <option value="Anak">Anak</option>
                                    <option value="Orang Tua">Orang Tua / Mertua</option>
                                    <option value="Famili Lain">Famili Lain / Anggota</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat Lahir</label>
                                <input
                                    type="text"
                                    v-model="form.tempat_lahir"
                                    placeholder="Kota / Kabupaten..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Lahir</label>
                                <input
                                    type="date"
                                    v-model="form.tanggal_lahir"
                                    class="w-full px-3.5 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                                <select
                                    v-model="form.jenis_kelamin"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 bg-white"
                                >
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Agama</label>
                                <select
                                    v-model="form.agama"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 bg-white"
                                >
                                    <option value="Islam">Islam</option>
                                    <option value="Kristen">Kristen Protestan</option>
                                    <option value="Katolik">Katolik</option>
                                    <option value="Hindu">Hindu</option>
                                    <option value="Buddha">Buddha</option>
                                    <option value="Konghucu">Konghucu</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Perkawinan</label>
                                <select
                                    v-model="form.status_perkawinan"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 bg-white"
                                >
                                    <option value="Belum Kawin">Belum Kawin</option>
                                    <option value="Kawin">Kawin / Menikah</option>
                                    <option value="Cerai Hidup">Cerai Hidup</option>
                                    <option value="Cerai Mati">Cerai Mati</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Pekerjaan</label>
                                <input
                                    type="text"
                                    v-model="form.pekerjaan"
                                    placeholder="Profesi / Pekerjaan..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: Status Warga & Alamat Domisili -->
                    <div class="space-y-3 pt-2">
                        <div class="pb-1 border-b border-sky-100 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-800">2. Status Kependudukan & Alamat</span>
                        </div>

                        <!-- Status Warga Selector -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Kategori Warga <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    class="flex items-center gap-2.5 p-3 rounded-xl border text-xs font-bold cursor-pointer transition"
                                    :class="form.status_warga === 'Tetap' ? 'bg-sky-50 border-sky-400 text-sky-900 shadow-2xs' : 'bg-white border-sky-100 text-slate-600 hover:bg-sky-50/40'"
                                >
                                    <input
                                        type="radio"
                                        value="Tetap"
                                        v-model="form.status_warga"
                                        class="w-4 h-4 text-sky-600 border-sky-300 focus:ring-sky-500"
                                    />
                                    <div>
                                        <div>Warga Tetap</div>
                                        <div class="text-[10px] font-normal text-slate-500">KTP & Domisili di RT setempat</div>
                                    </div>
                                </label>

                                <label
                                    class="flex items-center gap-2.5 p-3 rounded-xl border text-xs font-bold cursor-pointer transition"
                                    :class="form.status_warga === 'Pendatang' ? 'bg-amber-50 border-amber-400 text-amber-900 shadow-2xs' : 'bg-white border-sky-100 text-slate-600 hover:bg-sky-50/40'"
                                >
                                    <input
                                        type="radio"
                                        value="Pendatang"
                                        v-model="form.status_warga"
                                        class="w-4 h-4 text-amber-600 border-amber-300 focus:ring-amber-500"
                                    />
                                    <div>
                                        <div>Warga Pendatang</div>
                                        <div class="text-[10px] font-normal text-slate-500">Kost / Kontrak / Domisili Sementara</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Alamat Domisili -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Alamat Domisili (Tempat Tinggal di RT Ini) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                v-model="form.alamat_domisili"
                                placeholder="Contoh: Jl. Terban No. 14 / Blok A-01..."
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                            />
                            <p v-if="form.errors.alamat_domisili" class="mt-1 text-[11px] text-rose-600 font-medium">{{ form.errors.alamat_domisili }}</p>
                        </div>

                        <!-- Smart Checkbox: Alamat KTP sama dengan Domisili -->
                        <div class="p-3 bg-sky-50/60 rounded-xl border border-sky-100 space-y-2">
                            <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    v-model="sameAddress"
                                    class="w-4 h-4 text-sky-600 rounded border-sky-300 focus:ring-sky-500"
                                />
                                <span>Alamat KTP sama dengan Alamat Domisili</span>
                            </label>

                            <!-- Alamat KTP Asal -->
                            <div v-if="!sameAddress" class="pt-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Alamat KTP Asal (Sesuai KTP Fisik Asli)
                                </label>
                                <textarea
                                    v-model="form.alamat_ktp"
                                    rows="2"
                                    placeholder="Alamat lengkap asal sesuai kartu identitas..."
                                    class="w-full px-3.5 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                                ></textarea>
                            </div>
                        </div>

                        <!-- No HP / WhatsApp -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                No. HP / WhatsApp Warga (Untuk Notifikasi & Informasi RT)
                            </label>
                            <input
                                type="text"
                                v-model="form.no_hp"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs font-mono focus:ring-2 focus:ring-sky-500"
                            />
                        </div>
                    </div>

                    <!-- SECTION 3: Data Pelengkap Khusus Pendatang -->
                    <div v-if="form.status_warga === 'Pendatang'" class="p-4 bg-amber-50/70 rounded-2xl border border-amber-200 space-y-3">
                        <div class="pb-1 border-b border-amber-200 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-amber-900">
                                📋 Data Pelengkap Warga Pendatang (Kost / Kontrakan)
                            </span>
                            <span class="text-[10px] text-amber-700 font-semibold">Wajib untuk arsip keamanan RT</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1">
                                    Tujuan Tinggal / Alasan Domisili <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    v-model="form.alasan_menetap"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 text-xs focus:ring-2 focus:ring-amber-500 bg-white"
                                >
                                    <option value="Bekerja">Bekerja / Karyawan</option>
                                    <option value="Pendidikan">Pendidikan / Kuliah / Sekolah</option>
                                    <option value="Mengontrak">Mengontrak / Sewa Rumah</option>
                                    <option value="Mengikuti Keluarga">Mengikuti Keluarga / Pasangan</option>
                                    <option value="Usaha">Usaha / Bisnis / Wirausaha</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1">
                                    Tanggal Mulai Menetap / Tinggal di RT
                                </label>
                                <input
                                    type="date"
                                    v-model="form.tanggal_mulai_menetap"
                                    class="w-full px-3.5 py-2 rounded-xl border border-amber-300 text-xs focus:ring-2 focus:ring-amber-500 bg-white"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1">
                                    Nama Pemilik Hunian / Induk Semang Kost
                                </label>
                                <input
                                    type="text"
                                    v-model="form.nama_pemilik_hunian"
                                    placeholder="Contoh: Ibu Hj. Maryam (Pemilik Kost)"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 text-xs focus:ring-2 focus:ring-amber-500 bg-white"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-800 mb-1">
                                    No. HP Pemilik Hunian
                                </label>
                                <input
                                    type="text"
                                    v-model="form.no_hp_pemilik"
                                    placeholder="Contoh: 081299887766"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 text-xs font-mono focus:ring-2 focus:ring-amber-500 bg-white"
                                />
                            </div>
                        </div>

                        <!-- Kontak Darurat Warga Pendatang -->
                        <div class="pt-3 border-t border-amber-200/70">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-xs font-bold text-amber-950 flex items-center gap-1.5">
                                    <span>Kontak Darurat (Keluarga / Kerabat)</span>
                                </span>
                                <span class="text-[10px] text-amber-700">Dihubungi saat kondisi darurat / sakit</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1">
                                        Nama Kontak
                                    </label>
                                    <input
                                        type="text"
                                        v-model="form.kontak_darurat_nama"
                                        placeholder="Contoh: Bpk. Haryanto"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 text-xs focus:ring-2 focus:ring-amber-500 bg-white"
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1">
                                        Hubungan
                                    </label>
                                    <select
                                        v-model="form.kontak_darurat_hubungan"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 text-xs focus:ring-2 focus:ring-amber-500 bg-white"
                                    >
                                        <option value="">Pilih Hubungan</option>
                                        <option value="Orang Tua">Orang Tua</option>
                                        <option value="Suami / Istri">Suami / Istri</option>
                                        <option value="Saudara Kandung">Saudara Kandung</option>
                                        <option value="Keluarga / Kerabat">Keluarga / Kerabat</option>
                                        <option value="Wali / Teman">Wali / Teman</option>
                                        <option value="Lainnya">Lainnya</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-800 mb-1">
                                        No. HP Darurat
                                    </label>
                                    <input
                                        type="text"
                                        v-model="form.kontak_darurat_hp"
                                        placeholder="Contoh: 081234567890"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 text-xs font-mono focus:ring-2 focus:ring-amber-500 bg-white"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 4: Dokumen Berkas KTP & KK -->
                    <div class="space-y-3 pt-2">
                        <div class="pb-1 border-b border-sky-100 flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-800">
                                4. Unggah Berkas KTP & Kartu Keluarga (KK)
                            </span>
                            <span class="text-[11px] text-slate-400">Maksimal 3 MB per foto</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Box Upload KTP -->
                            <div class="p-4 rounded-2xl bg-sky-50/50 border border-sky-200 border-dashed flex flex-col justify-between gap-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-sky-900">Foto KTP Warga</span>
                                    <span v-if="previewKtp" class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">Terlampir</span>
                                </div>

                                <div class="w-full h-32 rounded-xl bg-white border border-sky-200 overflow-hidden flex items-center justify-center">
                                    <img
                                        v-if="previewKtp"
                                        :src="previewKtp"
                                        alt="KTP"
                                        class="w-full h-full object-contain p-1"
                                    />
                                    <div v-else class="text-center p-3 text-slate-400">
                                        <svg class="w-8 h-8 mx-auto text-slate-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                        </svg>
                                        <span class="text-[11px] block">Belum ada foto KTP</span>
                                    </div>
                                </div>

                                <div>
                                    <input
                                        ref="fileInputKtp"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        @change="handleKtpUpload"
                                        class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer"
                                    />
                                    <p v-if="form.errors.foto_ktp" class="mt-1 text-[11px] text-rose-600">{{ form.errors.foto_ktp }}</p>
                                </div>
                            </div>

                            <!-- Box Upload KK -->
                            <div class="p-4 rounded-2xl bg-purple-50/50 border border-purple-200 border-dashed flex flex-col justify-between gap-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-purple-900">Foto Kartu Keluarga (KK)</span>
                                    <span v-if="previewKk" class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">Terlampir</span>
                                </div>

                                <div class="w-full h-32 rounded-xl bg-white border border-purple-200 overflow-hidden flex items-center justify-center">
                                    <img
                                        v-if="previewKk"
                                        :src="previewKk"
                                        alt="KK"
                                        class="w-full h-full object-contain p-1"
                                    />
                                    <div v-else class="text-center p-3 text-slate-400">
                                        <svg class="w-8 h-8 mx-auto text-slate-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="text-[11px] block">Belum ada foto KK</span>
                                    </div>
                                </div>

                                <div>
                                    <input
                                        ref="fileInputKk"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        @change="handleKkUpload"
                                        class="block w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-purple-50 file:text-purple-700 hover:file:bg-purple-100 cursor-pointer"
                                    />
                                    <p v-if="form.errors.foto_kk" class="mt-1 text-[11px] text-rose-600">{{ form.errors.foto_kk }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Upload Progress Bar -->
                    <div v-if="form.progress" class="px-1 pt-2">
                        <UploadProgressBar :progress="form.progress" message="Mengunggah berkas foto dokumen warga..." />
                    </div>

                    <!-- Pernyataan Kepatuhan UU PDP (No. 27/2022) -->
                    <div class="p-3 bg-sky-50/70 rounded-xl border border-sky-100 flex items-start gap-2.5 text-slate-600 text-[11px] leading-relaxed">
                        <svg class="w-4 h-4 text-sky-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span>
                            <strong class="font-semibold text-sky-900">Kepatuhan UU Perlindungan Data Pribadi (UU PDP No. 27/2022):</strong>
                            Seluruh data identitas kependudukan ini dicatat secara sah untuk tertib administrasi lingkungan RT dan berkas dokumen identitas dilindungi kerahasiaannya.
                        </span>
                    </div>

                    <!-- Footer Action -->
                    <div class="pt-4 flex justify-end gap-2.5 border-t border-sky-100 shrink-0">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="px-5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <PrimaryButton
                            type="submit"
                            :loading="form.processing"
                            :loading-text="editingPenduduk ? 'Menyimpan Perubahan...' : (isKetuaRt ? 'Menyimpan Warga...' : 'Mengajukan...')"
                        >
                            {{ editingPenduduk ? 'Simpan Perubahan' : (isKetuaRt ? 'Simpan Warga' : 'Ajukan ke Ketua RT') }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>

    <!-- ==================== TELEPORT: MODAL DETAIL BIODATA LENGKAP ==================== -->
    <Teleport to="body">
        <div
            v-if="showDetailModal && activeDetail"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5 transition-all"
        >
            <div class="relative bg-white rounded-3xl max-w-2xl w-full p-5 sm:p-7 shadow-2xl border border-sky-100 max-h-[92vh] flex flex-col my-auto">
                <!-- Header -->
                <div class="flex items-start justify-between pb-3 border-b border-sky-100 shrink-0">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ activeDetail.nama_lengkap }}</h3>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                :class="activeDetail.status_warga === 'Tetap' || activeDetail.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ activeDetail.status_warga === 'Lokal' ? 'Warga Tetap' : `Warga ${activeDetail.status_warga}` }}
                            </span>
                            <span
                                v-if="isPending(activeDetail.status_aktif)"
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-900 border border-amber-300"
                            >
                                ⏳ Menunggu Validasi
                            </span>
                        </div>
                        <p class="font-mono text-xs text-sky-700 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="inline-flex items-center gap-1">
                                <span>NIK: {{ !activeDetail.nik ? '-' : (isUnmasked('detail_nik_' + activeDetail.id) ? activeDetail.nik : maskNumber(activeDetail.nik)) }}</span>
                                <button
                                    v-if="activeDetail.nik"
                                    type="button"
                                    @click="toggleMask('detail_nik_' + activeDetail.id)"
                                    class="text-sky-600 hover:text-sky-800 p-0.5 rounded transition"
                                    :title="isUnmasked('detail_nik_' + activeDetail.id) ? 'Sembunyikan' : 'Buka Sensor'"
                                >
                                    <svg v-if="!isUnmasked('detail_nik_' + activeDetail.id)" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg v-else class="w-3.5 h-3.5 text-sky-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                    </svg>
                                </button>
                            </span>
                            <span class="text-slate-300">•</span>
                            <span class="inline-flex items-center gap-1">
                                <span>No KK: {{ !activeDetail.no_kk ? '-' : (isUnmasked('detail_kk_' + activeDetail.id) ? activeDetail.no_kk : maskNumber(activeDetail.no_kk)) }}</span>
                                <button
                                    v-if="activeDetail.no_kk"
                                    type="button"
                                    @click="toggleMask('detail_kk_' + activeDetail.id)"
                                    class="text-sky-600 hover:text-sky-800 p-0.5 rounded transition"
                                    :title="isUnmasked('detail_kk_' + activeDetail.id) ? 'Sembunyikan' : 'Buka Sensor'"
                                >
                                    <svg v-if="!isUnmasked('detail_kk_' + activeDetail.id)" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <svg v-else class="w-3.5 h-3.5 text-sky-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                    </svg>
                                </button>
                            </span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showDetailModal = false"
                        class="p-2 text-slate-400 hover:text-slate-600 hover:bg-sky-50 rounded-xl transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Content (Scrollable) -->
                <div class="flex-1 overflow-y-auto py-4 space-y-4 pr-1">
                    <!-- Banner Jika Menunggu Validasi -->
                    <div
                        v-if="isPending(activeDetail.status_aktif) && isKetuaRt"
                        class="p-3 bg-amber-50 border border-amber-200 rounded-2xl flex items-center justify-between gap-3 text-xs"
                    >
                        <div class="text-amber-900">
                            <strong>Perlu Verifikasi Ketua RT:</strong> Periksa kesesuaian dokumen di bawah, lalu setujui agar data warga ini aktif resmi.
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <button
                                type="button"
                                @click="openValidasiModal(activeDetail, 'setujui')"
                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition"
                            >
                                Setujui Warga
                            </button>
                            <button
                                type="button"
                                @click="openValidasiModal(activeDetail, 'tolak')"
                                class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition"
                            >
                                Tolak
                            </button>
                        </div>
                    </div>

                    <!-- Banner Status Mutasi: Pindah Keluar -->
                    <div
                        v-else-if="activeDetail.status_aktif === 'Pindah Keluar'"
                        class="p-3.5 bg-purple-50 border border-purple-200 rounded-2xl text-xs space-y-1.5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-purple-900 uppercase text-[10px] flex items-center gap-1">
                                <span>📦 Status Mutasi: Pindah Keluar (Arsip)</span>
                            </span>
                            <button
                                type="button"
                                @click="openMutasiModal(activeDetail)"
                                class="text-[11px] font-bold text-purple-700 hover:underline"
                            >
                                Ubah Mutasi
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-slate-700 pt-0.5">
                            <div>
                                <span class="text-slate-400 text-[10px] block">Tanggal Pindah:</span>
                                <strong>{{ activeDetail.tanggal_pindah ? new Date(activeDetail.tanggal_pindah).toLocaleDateString('id-ID') : '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] block">Alamat Tujuan Baru:</span>
                                <strong>{{ activeDetail.alamat_pindah || '-' }}</strong>
                            </div>
                            <div v-if="activeDetail.catatan_mutasi" class="col-span-2">
                                <span class="text-slate-400 text-[10px] block">Catatan:</span>
                                <span>{{ activeDetail.catatan_mutasi }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Banner Status Mutasi: Meninggal Dunia -->
                    <div
                        v-else-if="activeDetail.status_aktif === 'Meninggal Dunia'"
                        class="p-3.5 bg-slate-100 border border-slate-300 rounded-2xl text-xs space-y-1.5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800 uppercase text-[10px] flex items-center gap-1">
                                <span>🕊️ Status Mutasi: Meninggal Dunia (Arsip)</span>
                            </span>
                            <button
                                type="button"
                                @click="openMutasiModal(activeDetail)"
                                class="text-[11px] font-bold text-slate-700 hover:underline"
                            >
                                Ubah Mutasi
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-slate-700 pt-0.5">
                            <div>
                                <span class="text-slate-400 text-[10px] block">Tanggal Wafat:</span>
                                <strong>{{ activeDetail.tanggal_kematian ? new Date(activeDetail.tanggal_kematian).toLocaleDateString('id-ID') : '-' }}</strong>
                            </div>
                            <div v-if="activeDetail.catatan_mutasi">
                                <span class="text-slate-400 text-[10px] block">Catatan:</span>
                                <span>{{ activeDetail.catatan_mutasi }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Dokumen Card (KTP & KK) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- KTP Status -->
                        <div class="p-3 bg-sky-50/70 rounded-2xl border border-sky-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-8 rounded-lg overflow-hidden border border-sky-300 bg-white shadow-2xs shrink-0">
                                    <img v-if="activeDetail.foto_ktp_url" :src="activeDetail.foto_ktp_url" alt="KTP" class="w-full h-full object-cover" />
                                    <div v-else class="w-full h-full flex items-center justify-center text-[9px] text-slate-400">No Img</div>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-xs font-bold text-sky-900 block truncate">Foto KTP</span>
                                    <span class="text-[10px] text-slate-500 block truncate">{{ activeDetail.foto_ktp_url ? 'Dokumen Terlampir' : 'Belum Ada' }}</span>
                                </div>
                            </div>
                            <button
                                v-if="activeDetail.foto_ktp_url"
                                type="button"
                                @click="openDocLightbox(activeDetail, 'KTP')"
                                class="px-2.5 py-1 bg-sky-500 hover:bg-sky-600 text-white text-[11px] font-bold rounded-xl shadow-2xs transition shrink-0"
                            >
                                Lihat KTP
                            </button>
                        </div>

                        <!-- KK Status -->
                        <div class="p-3 bg-purple-50/70 rounded-2xl border border-purple-200 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-10 h-8 rounded-lg overflow-hidden border border-purple-300 bg-white shadow-2xs shrink-0">
                                    <img v-if="activeDetail.foto_kk_url" :src="activeDetail.foto_kk_url" alt="KK" class="w-full h-full object-cover" />
                                    <div v-else class="w-full h-full flex items-center justify-center text-[9px] text-slate-400">No Img</div>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-xs font-bold text-purple-900 block truncate">Kartu Keluarga (KK)</span>
                                    <span class="text-[10px] text-slate-500 block truncate">{{ activeDetail.foto_kk_url ? 'Dokumen Terlampir' : 'Belum Ada' }}</span>
                                </div>
                            </div>
                            <button
                                v-if="activeDetail.foto_kk_url"
                                type="button"
                                @click="openDocLightbox(activeDetail, 'KK')"
                                class="px-2.5 py-1 bg-purple-600 hover:bg-purple-700 text-white text-[11px] font-bold rounded-xl shadow-2xs transition shrink-0"
                            >
                                Lihat KK
                            </button>
                        </div>
                    </div>

                    <!-- Detail Grid Sensus -->
                    <div class="grid grid-cols-2 gap-3 text-xs bg-sky-50/60 p-4 rounded-2xl border border-sky-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Hubungan Keluarga (SHDK)</span>
                            <span class="font-bold text-slate-900">{{ activeDetail.hubungan_keluarga || 'Kepala Keluarga' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Jenis Kelamin</span>
                            <span class="font-bold text-slate-900">{{ activeDetail.jenis_kelamin || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Tempat, Tanggal Lahir</span>
                            <span class="font-bold text-slate-900">
                                {{ activeDetail.tempat_lahir || '-' }}, {{ activeDetail.tanggal_lahir ? new Date(activeDetail.tanggal_lahir).toLocaleDateString('id-ID') : '-' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Agama & Status Kawin</span>
                            <span class="font-bold text-slate-900">{{ activeDetail.agama || '-' }} • {{ activeDetail.status_perkawinan || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Pekerjaan</span>
                            <span class="font-bold text-slate-900">{{ activeDetail.pekerjaan || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">No. WhatsApp</span>
                            <span class="font-mono font-bold text-sky-700">{{ activeDetail.no_hp || '-' }}</span>
                        </div>
                    </div>

                    <!-- Khusus Data Pendatang Jika Ada -->
                    <div v-if="activeDetail.status_warga === 'Pendatang'" class="p-4 bg-amber-50/60 rounded-2xl border border-amber-200 text-xs space-y-2.5">
                        <span class="text-[10px] font-bold uppercase text-amber-900 block">Informasi Warga Pendatang</span>
                        <div class="grid grid-cols-2 gap-2 text-slate-800">
                            <div>
                                <span class="text-slate-400 text-[10px] block">Tujuan Tinggal:</span>
                                <strong>{{ activeDetail.alasan_menetap || 'Bekerja' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] block">Mulai Menetap:</span>
                                <strong>{{ activeDetail.tanggal_mulai_menetap ? new Date(activeDetail.tanggal_mulai_menetap).toLocaleDateString('id-ID') : '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] block">Pemilik Kost/Hunian:</span>
                                <strong>{{ activeDetail.nama_pemilik_hunian || '-' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 text-[10px] block">Kontak Pemilik:</span>
                                <strong class="font-mono">{{ activeDetail.no_hp_pemilik || '-' }}</strong>
                            </div>
                        </div>

                        <!-- Kontak Darurat Pendatang -->
                        <div class="pt-2 border-t border-amber-200/70 mt-2">
                            <span class="text-[10px] font-bold uppercase text-rose-800 block mb-1.5 flex items-center gap-1">
                                <span>🆘 Kontak Darurat (Keluarga / Kerabat)</span>
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-slate-800">
                                <div>
                                    <span class="text-slate-400 text-[10px] block">Nama & Hubungan:</span>
                                    <strong>
                                        {{ activeDetail.kontak_darurat_nama || '-' }}
                                        <span v-if="activeDetail.kontak_darurat_hubungan" class="text-slate-500 font-normal">
                                            ({{ activeDetail.kontak_darurat_hubungan }})
                                        </span>
                                    </strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 text-[10px] block">No. HP Darurat:</span>
                                    <a
                                        v-if="activeDetail.kontak_darurat_hp"
                                        :href="`https://wa.me/${formatWaPhone(activeDetail.kontak_darurat_hp)}`"
                                        target="_blank"
                                        class="text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2.5 py-1 rounded-lg font-mono text-[11px] font-semibold inline-flex items-center gap-1.5 transition"
                                    >
                                        <span>📞 {{ activeDetail.kontak_darurat_hp }}</span>
                                    </a>
                                    <span v-else class="text-slate-400">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Alamat Compare -->
                    <div class="space-y-2 text-xs">
                        <div class="p-3 bg-white rounded-xl border border-sky-200">
                            <span class="text-[10px] font-bold uppercase text-sky-800 block">Alamat Domisili Tempat Tinggal:</span>
                            <div class="font-semibold text-slate-900 mt-0.5">
                                {{ activeDetail.alamat_domisili || activeDetail.alamat_rumah || '-' }}
                            </div>
                        </div>

                        <div class="p-3 bg-white rounded-xl border border-sky-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Alamat Asal Sesuai KTP Fisik:</span>
                            <div class="text-slate-700 mt-0.5">
                                {{ activeDetail.alamat_ktp || activeDetail.alamat_domisili || activeDetail.alamat_rumah || '-' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-3 flex justify-between items-center border-t border-sky-100 shrink-0">
                    <a
                        v-if="activeDetail.no_hp"
                        :href="`https://wa.me/${formatWaPhone(activeDetail.no_hp)}`"
                        target="_blank"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-2xs"
                    >
                        <span>Chat WhatsApp</span>
                    </a>
                    <span v-else></span>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="openMutasiModal(activeDetail)"
                            class="px-3.5 py-2 bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-200 text-xs font-bold rounded-xl transition flex items-center gap-1.5"
                        >
                            <span>Ubah Status Mutasi</span>
                        </button>
                        <button
                            type="button"
                            @click="showDetailModal = false"
                            class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>

    <!-- ==================== TELEPORT: MODAL DOKUMEN LIGHTBOX (KTP & KK) ==================== -->
    <Teleport to="body">
        <div
            v-if="showDocModal && activeDoc"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4 transition-all"
            @click.self="showDocModal = false"
        >
            <div class="relative bg-white rounded-3xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl border border-sky-100 flex flex-col my-auto">
                <!-- Header -->
                <div class="flex items-start justify-between pb-3 border-b border-sky-100">
                    <div>
                        <div class="flex items-center gap-2">
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                :class="activeDoc.type === 'KTP' ? 'bg-sky-100 text-sky-800' : 'bg-purple-100 text-purple-800'"
                            >
                                Pratinjau {{ activeDoc.type === 'KTP' ? 'Foto KTP Digital' : 'Kartu Keluarga (KK)' }}
                            </span>
                            <span class="text-xs text-slate-400">•</span>
                            <span class="text-xs font-semibold text-slate-600">{{ activeDoc.nama }}</span>
                        </div>
                        <p class="font-mono text-xs text-sky-700 mt-1">
                            {{ activeDoc.type === 'KTP' ? `NIK: ${maskNumber(activeDoc.nik)}` : `No. KK: ${maskNumber(activeDoc.no_kk)}` }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showDocModal = false"
                        class="p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-xl transition"
                        title="Tutup"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Body: Image Display -->
                <div class="py-4">
                    <div class="rounded-2xl border border-slate-200 overflow-hidden bg-slate-950 flex items-center justify-center min-h-[260px] max-h-[70vh]">
                        <img
                            v-if="activeDoc.url"
                            :src="activeDoc.url"
                            :alt="activeDoc.type"
                            class="w-full h-auto max-h-[70vh] object-contain"
                        />
                        <div v-else class="text-center py-12 text-slate-400">
                            <p class="text-xs">Foto dokumen {{ activeDoc.type }} belum diunggah untuk warga ini.</p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-3 flex items-center justify-between border-t border-sky-100 text-xs">
                    <div class="text-[11px] text-slate-500">
                        Dokumen kependudukan resmi terverifikasi
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            v-if="activeDoc.url"
                            :href="activeDoc.url"
                            target="_blank"
                            class="px-4 py-2 bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold rounded-xl border border-sky-200 transition inline-flex items-center gap-1.5 text-xs"
                        >
                            <span>Buka Resolusi Penuh</span>
                        </a>
                        <button
                            type="button"
                            @click="showDocModal = false"
                            class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>

    <!-- ==================== TELEPORT: MODAL VALIDASI KETUA RT ==================== -->
    <Teleport to="body">
        <div
            v-if="showValidasiModal && targetValidasi"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4 transition-all"
            @click.self="showValidasiModal = false"
        >
            <div class="relative bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-sky-100 flex flex-col my-auto">
                <div class="flex items-center gap-3 pb-3 border-b border-sky-100">
                    <div
                        class="w-10 h-10 rounded-2xl flex items-center justify-center text-lg font-bold shrink-0 shadow-2xs"
                        :class="validasiAction === 'setujui' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                    >
                        {{ validasiAction === 'setujui' ? '✓' : '✕' }}
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 leading-tight">
                            {{ validasiAction === 'setujui' ? 'Setujui Pendaftaran Warga' : 'Tolak Pendaftaran Warga' }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ targetValidasi.nama_lengkap }} (NIK: {{ maskNumber(targetValidasi.nik) }})
                        </p>
                    </div>
                </div>

                <div class="py-4 space-y-3 text-xs">
                    <p class="text-slate-600 leading-relaxed">
                        {{ validasiAction === 'setujui'
                            ? 'Dengan menyetujui, warga ini akan resmi berstatus Aktif di lingkungan RT dan masuk ke dalam buku induk sensus.'
                            : 'Pendaftaran warga ini akan ditolak dan tidak akan dicatat sebagai warga aktif.'
                        }}
                    </p>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Catatan / Keterangan (Opsional):
                        </label>
                        <textarea
                            v-model="validasiCatatan"
                            rows="2"
                            :placeholder="validasiAction === 'setujui' ? 'Contoh: Berkas KTP & KK telah diverifikasi lengkap.' : 'Contoh: NIK tidak sesuai atau foto KTP buram.'"
                            class="w-full px-3.5 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                        ></textarea>
                    </div>
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-sky-100">
                    <button
                        type="button"
                        @click="showValidasiModal = false"
                        class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitValidasi"
                        :disabled="validasiProcessing"
                        class="px-5 py-2 text-xs font-bold text-white rounded-xl shadow-xs transition disabled:opacity-50"
                        :class="validasiAction === 'setujui' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
                    >
                        {{ validasiProcessing ? 'Memproses...' : (validasiAction === 'setujui' ? 'Ya, Setujui Warga' : 'Ya, Tolak') }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>

    <!-- ==================== TELEPORT: MODAL MUTASI STATUS WARGA ==================== -->
    <Teleport to="body">
        <div
            v-if="showMutasiModal && targetMutasi"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-950/70 backdrop-blur-xs flex items-center justify-center p-4 transition-all"
            @click.self="showMutasiModal = false"
        >
            <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-sky-100 flex flex-col my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-sky-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 leading-tight">
                            Mutasi Status Kependudukan
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ targetMutasi.nama_lengkap }} (NIK: {{ maskNumber(targetMutasi.nik) }})
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showMutasiModal = false"
                        class="p-1.5 text-slate-400 hover:text-slate-600 rounded-xl transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form @submit.prevent="submitMutasi" class="py-4 space-y-4 text-xs">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Status Mutasi:</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                @click="mutasiForm.status_aktif = 'Aktif'"
                                class="p-2.5 rounded-xl border text-center transition flex flex-col items-center gap-1"
                                :class="mutasiForm.status_aktif === 'Aktif' ? 'border-emerald-500 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-200' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                            >
                                <span class="text-base">🟢</span>
                                <span class="font-bold text-[11px]">Aktif</span>
                            </button>
                            <button
                                type="button"
                                @click="mutasiForm.status_aktif = 'Pindah Keluar'"
                                class="p-2.5 rounded-xl border text-center transition flex flex-col items-center gap-1"
                                :class="mutasiForm.status_aktif === 'Pindah Keluar' ? 'border-purple-500 bg-purple-50 text-purple-800 ring-2 ring-purple-200' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                            >
                                <span class="text-base">📦</span>
                                <span class="font-bold text-[11px]">Pindah Keluar</span>
                            </button>
                            <button
                                type="button"
                                @click="mutasiForm.status_aktif = 'Meninggal Dunia'"
                                class="p-2.5 rounded-xl border text-center transition flex flex-col items-center gap-1"
                                :class="mutasiForm.status_aktif === 'Meninggal Dunia' ? 'border-slate-600 bg-slate-100 text-slate-800 ring-2 ring-slate-300' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                            >
                                <span class="text-base">🕊️</span>
                                <span class="font-bold text-[11px]">Meninggal</span>
                            </button>
                        </div>
                    </div>

                    <!-- Input Khusus Pindah Keluar -->
                    <div v-if="mutasiForm.status_aktif === 'Pindah Keluar'" class="space-y-3 p-3.5 bg-purple-50/70 rounded-2xl border border-purple-200">
                        <div>
                            <label class="block text-[11px] font-bold text-purple-900 mb-1">
                                Tanggal Pindah <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                v-model="mutasiForm.tanggal_pindah"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-purple-200 text-xs bg-white focus:ring-2 focus:ring-purple-500"
                            />
                            <div v-if="mutasiForm.errors.tanggal_pindah" class="text-rose-600 text-[10px] mt-0.5">
                                {{ mutasiForm.errors.tanggal_pindah }}
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-purple-900 mb-1">
                                Alamat Tujuan Baru <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                v-model="mutasiForm.alamat_pindah"
                                placeholder="Contoh: Jl. Merpati No. 10, RT 02/05"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-purple-200 text-xs bg-white focus:ring-2 focus:ring-purple-500"
                            />
                            <div v-if="mutasiForm.errors.alamat_pindah" class="text-rose-600 text-[10px] mt-0.5">
                                {{ mutasiForm.errors.alamat_pindah }}
                            </div>
                        </div>
                    </div>

                    <!-- Input Khusus Meninggal Dunia -->
                    <div v-if="mutasiForm.status_aktif === 'Meninggal Dunia'" class="space-y-3 p-3.5 bg-slate-100 rounded-2xl border border-slate-300">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-800 mb-1">
                                Tanggal Wafat <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="date"
                                v-model="mutasiForm.tanggal_kematian"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs bg-white focus:ring-2 focus:ring-slate-500"
                            />
                            <div v-if="mutasiForm.errors.tanggal_kematian" class="text-rose-600 text-[10px] mt-0.5">
                                {{ mutasiForm.errors.tanggal_kematian }}
                            </div>
                        </div>
                    </div>

                    <!-- Info Penonaktifan Tagihan Iuran -->
                    <div v-if="mutasiForm.status_aktif !== 'Aktif'" class="p-2.5 bg-amber-50 border border-amber-200 rounded-xl text-[11px] text-amber-900">
                        💡 Data akan diarsipkan rapi dan seluruh tagihan iuran yang belum lunas otomatis dihentikan.
                    </div>

                    <!-- Catatan Tambahan -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Catatan Mutasi (Opsional):
                        </label>
                        <textarea
                            v-model="mutasiForm.catatan_mutasi"
                            rows="2"
                            placeholder="Keterangan tambahan mutasi..."
                            class="w-full px-3 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                        ></textarea>
                    </div>

                    <div class="pt-3 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="showMutasiModal = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="mutasiForm.processing"
                            class="px-5 py-2 text-xs font-bold text-white bg-sky-500 hover:bg-sky-600 rounded-xl shadow-xs transition disabled:opacity-50"
                        >
                            {{ mutasiForm.processing ? 'Menyimpan...' : 'Simpan Status Mutasi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
