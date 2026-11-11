<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    penduduk: Object,
    filters: Object,
    stats: Object,
});

const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');

const handleFilter = () => {
    router.get(
        route('admin.penduduk.index'),
        { search: search.value, status: statusFilter.value },
        { preserveState: true, replace: true }
    );
};

// Modal Sensus Form State
const showModal = ref(false);
const editingPenduduk = ref(null);
const sameAddress = ref(true);
const previewImage = ref(null);
const fileInput = ref(null);

// Detail / KTP Lightbox Modal State
const showDetailModal = ref(false);
const activeDetail = ref(null);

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
    hubungan_keluarga: 'Kepala Keluarga',
    status_warga: 'Tetap',
    alamat_domisili: '',
    alamat_ktp: '',
    no_hp: '',
    foto_ktp: null,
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

const handleFileUpload = (e) => {
    const file = e.target.files[0];
    if (!file) return;

    form.foto_ktp = file;
    const reader = new FileReader();
    reader.onload = (event) => {
        previewImage.value = event.target.result;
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
    sameAddress.value = true;
    previewImage.value = null;
    if (fileInput.value) fileInput.value.value = '';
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
    form.hubungan_keluarga = item.hubungan_keluarga || 'Kepala Keluarga';
    form.status_warga = (item.status_warga === 'Lokal' ? 'Tetap' : item.status_warga) || 'Tetap';
    form.alamat_domisili = item.alamat_domisili || item.alamat_rumah || '';
    form.alamat_ktp = item.alamat_ktp || form.alamat_domisili;
    form.no_hp = item.no_hp || '';
    form.foto_ktp = null;

    sameAddress.value = form.alamat_domisili === form.alamat_ktp;
    previewImage.value = item.foto_ktp_url || null;
    if (fileInput.value) fileInput.value.value = '';

    showModal.value = true;
};

const savePenduduk = () => {
    if (editingPenduduk.value) {
        // Inertia POST with _method = PUT for multipart form-data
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

const formatWaPhone = (phone) => {
    if (!phone) return '';
    return phone.replace(/^0/, '62').replace(/[^0-9]/g, '');
};
</script>

<template>
    <Head title="Sensus & Data Penduduk - Admin RT" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 uppercase tracking-wider">
                        Buku Induk Kependudukan
                    </span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Standar KTP & KK</span>
                </div>
                <h1 class="text-2xl font-bold text-slate-900">Sensus & Data Penduduk</h1>
                <p class="text-sm text-slate-500">
                    Manajemen data warga terpadu, NIK & KK digital, arsip foto KTP, dan pemisahan alamat domisili vs alamat KTP.
                </p>
            </div>
            <button
                @click="openCreateModal"
                class="w-full sm:w-auto px-5 py-3 sm:py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-bold text-sm sm:text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Warga (Sensus Baru)</span>
            </button>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-sky-700 block mb-1">Total Penduduk</span>
                <div class="text-2xl font-black text-slate-900">
                    {{ stats?.total_penduduk || 0 }} <span class="text-xs font-normal text-slate-400">Jiwa</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">Terdaftar di lingkungan RT 02 / RW 03</div>
            </div>

            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 block mb-1">Warga Tetap</span>
                <div class="text-2xl font-black text-emerald-600">
                    {{ stats?.total_tetap || 0 }} <span class="text-xs font-normal text-slate-400">Orang</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">Domisili & KTP RT setempat</div>
            </div>

            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-600 block mb-1">Warga Pendatang</span>
                <div class="text-2xl font-black text-amber-600">
                    {{ stats?.total_pendatang || 0 }} <span class="text-xs font-normal text-slate-400">Orang</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">Kontrak / Kost / Sementara</div>
            </div>

            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-sky-100 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-purple-700 block mb-1">Kepala Keluarga</span>
                <div class="text-2xl font-black text-purple-700">
                    {{ stats?.total_kk || 0 }} <span class="text-xs font-normal text-slate-400">KK</span>
                </div>
                <div class="mt-1 text-xs text-slate-400">Nomor KK terdata unik</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    placeholder="Cari NIK, No KK, nama warga, atau alamat... (Tekan Enter)"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-sky-200 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                />
                <div class="absolute left-3.5 top-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="flex gap-2">
                <select
                    v-model="statusFilter"
                    @change="handleFilter"
                    class="px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs sm:text-sm focus:ring-2 focus:ring-sky-500 bg-white"
                >
                    <option value="">Semua Status Warga</option>
                    <option value="Tetap">Warga Tetap</option>
                    <option value="Pendatang">Warga Pendatang</option>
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

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead class="bg-sky-50/70 border-b border-sky-100 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                        <tr>
                            <th class="py-3 px-3 text-center w-12">KTP</th>
                            <th class="py-3 px-4">Nama Lengkap & NIK</th>
                            <th class="py-3 px-4">No. KK & Keluarga</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 min-w-[200px]">Alamat Domisili & KTP</th>
                            <th class="py-3 px-4">Kontak WA</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50 text-slate-700">
                        <tr v-if="penduduk.data.length === 0">
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                Tidak ada data warga yang cocok dengan pencarian / filter ini.
                            </td>
                        </tr>

                        <tr
                            v-for="item in penduduk.data"
                            :key="item.id"
                            class="hover:bg-sky-50/40 transition group"
                        >
                            <!-- Foto KTP Thumbnail -->
                            <td class="py-3 px-3 text-center">
                                <button
                                    type="button"
                                    @click="openDetail(item)"
                                    class="w-10 h-7 rounded-lg border border-sky-200 overflow-hidden bg-sky-50 inline-flex items-center justify-center hover:scale-105 transition shadow-2xs"
                                    :title="item.foto_ktp ? 'Klik untuk melihat foto KTP' : 'Belum upload KTP'"
                                >
                                    <img
                                        v-if="item.foto_ktp_url"
                                        :src="item.foto_ktp_url"
                                        alt="KTP"
                                        class="w-full h-full object-cover"
                                    />
                                    <svg v-else class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                </button>
                            </td>

                            <!-- Nama & NIK -->
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900 text-xs">{{ item.nama_lengkap }}</div>
                                <div class="font-mono text-[11px] text-slate-500 mt-0.5">
                                    {{ item.nik ? item.nik : 'NIK belum diisi' }}
                                </div>
                            </td>

                            <!-- No. KK & Hubungan -->
                            <td class="py-3 px-4">
                                <div class="text-xs font-semibold text-slate-800">
                                    {{ item.hubungan_keluarga || 'Kepala Keluarga' }}
                                </div>
                                <div class="font-mono text-[10px] text-slate-400 mt-0.5">
                                    KK: {{ item.no_kk || '-' }}
                                </div>
                            </td>

                            <!-- Status Warga Badge -->
                            <td class="py-3 px-4 text-center">
                                <span
                                    class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                                    :class="item.status_warga === 'Tetap' || item.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800 border border-sky-200' : 'bg-amber-100 text-amber-800 border border-amber-200'"
                                >
                                    {{ item.status_warga === 'Lokal' ? 'Tetap' : item.status_warga }}
                                </span>
                            </td>

                            <!-- Alamat Domisili vs Alamat KTP -->
                            <td class="py-3 px-4">
                                <div class="text-xs font-semibold text-slate-900 truncate max-w-[240px]">
                                    🏠 {{ item.alamat_domisili || item.alamat_rumah || '-' }}
                                </div>
                                <div
                                    v-if="item.alamat_ktp && item.alamat_ktp !== (item.alamat_domisili || item.alamat_rumah)"
                                    class="text-[10px] text-slate-400 truncate max-w-[240px] mt-0.5"
                                    :title="`KTP Asal: ${item.alamat_ktp}`"
                                >
                                    🆔 KTP: {{ item.alamat_ktp }}
                                </div>
                            </td>

                            <!-- Kontak WA -->
                            <td class="py-3 px-4 font-mono text-xs">
                                <a
                                    v-if="item.no_hp"
                                    :href="`https://wa.me/${formatWaPhone(item.no_hp)}`"
                                    target="_blank"
                                    class="text-sky-600 hover:text-sky-800 font-semibold hover:underline inline-flex items-center gap-1"
                                >
                                    <span>{{ item.no_hp }}</span>
                                </a>
                                <span v-else class="text-slate-400">-</span>
                            </td>

                            <!-- Actions -->
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button
                                        type="button"
                                        @click="openDetail(item)"
                                        class="p-1.5 text-slate-400 hover:text-sky-600 hover:bg-sky-50 rounded-lg transition"
                                        title="Detail Warga & KTP"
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
                v-if="penduduk.links && penduduk.links.length > 3"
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

        <!-- ==================== MODAL FORM SENSUS LENGKAP ==================== -->
        <div
            v-if="showModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5 transition-all"
        >
            <div class="relative bg-white rounded-3xl max-w-3xl w-full p-5 sm:p-7 shadow-2xl border border-sky-100 max-h-[94vh] flex flex-col">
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
                                {{ editingPenduduk ? 'Edit Data Sensus Warga' : 'Form Sensus & Pendataan KTP Warga' }}
                            </h3>
                            <p class="text-xs text-slate-500">
                                Isi data identitas kependudukan, status domisili, dan berkas foto KTP warga.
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
                <form @submit.prevent="savePenduduk" class="flex-1 overflow-y-auto py-4 space-y-6 pr-1">
                    <!-- SECTION 1: Identitas KTP & KK -->
                    <div class="space-y-3">
                        <div class="flex items-center gap-2 pb-1 border-b border-sky-100">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-800">1. Identitas Pokok KTP & KK</span>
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
                                    placeholder="320102xxxxxxxxxx"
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
                                    placeholder="320102xxxxxxxxxx"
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
                                    placeholder="Nama lengkap..."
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
                                    placeholder="Kota / Kab..."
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
                                    placeholder="Pekerjaan / Profesi..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: Status Warga & Alamat Domisili vs KTP -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-center gap-2 pb-1 border-b border-sky-100">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-800">2. Status Kependudukan & Alamat</span>
                        </div>

                        <!-- Status Warga Selector -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Status Keberadaan Warga <span class="text-rose-500">*</span>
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
                                        <div class="text-[10px] font-normal text-slate-500">KTP & Domisili di RT 02 / RW 03</div>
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
                                        <div class="text-[10px] font-normal text-slate-500">Kontrak / Kost / KTP Luar RT</div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Alamat Domisili RT Setempat -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Alamat Domisili (Tempat Tinggal di RT 02 / RW 03) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                v-model="form.alamat_domisili"
                                placeholder="Contoh: Jl. Mawar No. 05 RT 02 / RW 03..."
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

                            <!-- Alamat KTP (jika tidak sama) -->
                            <div v-if="!sameAddress" class="pt-2 animate-fade-in">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Alamat KTP Asal (Sesuai KTP Fisik)
                                </label>
                                <textarea
                                    v-model="form.alamat_ktp"
                                    rows="2"
                                    placeholder="Contoh: Desa Karang Tengah RT 02/RW 01, Kec. Banyumas, Kab. Banyumas..."
                                    class="w-full px-3.5 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                                ></textarea>
                            </div>
                        </div>

                        <!-- No HP / WhatsApp -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                No. HP / WhatsApp (Untuk Kwitansi & Informasi)
                            </label>
                            <input
                                type="text"
                                v-model="form.no_hp"
                                placeholder="Contoh: 081234567890"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs font-mono focus:ring-2 focus:ring-sky-500"
                            />
                        </div>
                    </div>

                    <!-- SECTION 3: Berkas Foto KTP Asli -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-center gap-2 pb-1 border-b border-sky-100">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <span class="text-xs font-bold uppercase tracking-wider text-sky-800">3. Berkas Foto KTP Asli</span>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-sky-50/50 border border-sky-200 border-dashed">
                            <!-- Preview Box -->
                            <div class="w-40 h-28 rounded-xl bg-white border border-sky-200 shadow-2xs overflow-hidden flex items-center justify-center shrink-0">
                                <img
                                    v-if="previewImage"
                                    :src="previewImage"
                                    alt="Pratinjau KTP"
                                    class="w-full h-full object-cover"
                                />
                                <div v-else class="text-center p-2 text-slate-400">
                                    <svg class="w-8 h-8 mx-auto text-sky-300 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span class="text-[10px] block leading-tight">Belum ada foto</span>
                                </div>
                            </div>

                            <!-- Upload Input -->
                            <div class="flex-1 space-y-1.5 text-center sm:text-left">
                                <label class="block text-xs font-bold text-slate-700">
                                    Unggah Foto KTP (JPG, PNG, atau WEBP, maks 3 MB)
                                </label>
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/jpg,image/webp"
                                    @change="handleFileUpload"
                                    class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-sky-500 file:text-white hover:file:bg-sky-600 file:cursor-pointer"
                                />
                                <p v-if="form.errors.foto_ktp" class="text-[11px] text-rose-600 font-medium">{{ form.errors.foto_ktp }}</p>
                                <div class="text-[11px] text-slate-400">
                                    Foto KTP tersimpan aman dan hanya dapat diakses oleh akun pengurus RT resmi.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pt-4 flex justify-end gap-2 border-t border-sky-100 shrink-0">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-6 py-2.5 bg-sky-500 hover:bg-sky-600 disabled:bg-slate-300 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-2"
                        >
                            <svg v-if="form.processing" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ form.processing ? 'Menyimpan...' : (editingPenduduk ? 'Perbarui Data Sensus' : 'Simpan Data Sensus') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ==================== MODAL DETAIL / KTP LIGHTBOX ==================== -->
        <div
            v-if="showDetailModal && activeDetail"
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 transition-all"
        >
            <div class="relative bg-white rounded-3xl max-w-2xl w-full p-5 sm:p-7 shadow-2xl border border-sky-100 max-h-[92vh] flex flex-col">
                <!-- Header -->
                <div class="flex items-start justify-between pb-3 border-b border-sky-100">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ activeDetail.nama_lengkap }}</h3>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="activeDetail.status_warga === 'Tetap' || activeDetail.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ activeDetail.status_warga === 'Lokal' ? 'Tetap' : activeDetail.status_warga }}
                            </span>
                        </div>
                        <p class="font-mono text-xs text-sky-700 mt-0.5">NIK: {{ activeDetail.nik || '-' }} • No KK: {{ activeDetail.no_kk || '-' }}</p>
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

                <!-- Content -->
                <div class="flex-1 overflow-y-auto py-4 space-y-4 pr-1">
                    <!-- Foto KTP Display -->
                    <div class="rounded-2xl border border-sky-200 overflow-hidden bg-slate-900 shadow-sm max-h-72 flex items-center justify-center">
                        <img
                            v-if="activeDetail.foto_ktp_url"
                            :src="activeDetail.foto_ktp_url"
                            alt="Foto KTP"
                            class="max-h-72 w-full object-contain"
                        />
                        <div v-else class="text-center py-12 text-slate-400">
                            <svg class="w-10 h-10 mx-auto text-slate-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span class="text-xs">Foto KTP belum diunggah untuk warga ini.</span>
                        </div>
                    </div>

                    <!-- Detail Grid -->
                    <div class="grid grid-cols-2 gap-3 text-xs bg-sky-50/60 p-4 rounded-2xl border border-sky-100">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-400 block">Hubungan Keluarga</span>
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

                    <!-- Alamat Compare -->
                    <div class="space-y-2 text-xs">
                        <div class="p-3 bg-white rounded-xl border border-sky-200">
                            <span class="text-[10px] font-bold uppercase text-sky-800 block">Alamat Domisili (RT 02 / RW 03):</span>
                            <div class="font-semibold text-slate-900 mt-0.5">
                                {{ activeDetail.alamat_domisili || activeDetail.alamat_rumah || '-' }}
                            </div>
                        </div>

                        <div class="p-3 bg-white rounded-xl border border-sky-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Alamat Asal Sesuai KTP:</span>
                            <div class="text-slate-700 mt-0.5">
                                {{ activeDetail.alamat_ktp || activeDetail.alamat_domisili || activeDetail.alamat_rumah || '-' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-3 flex justify-between items-center border-t border-sky-100">
                    <a
                        v-if="activeDetail.no_hp"
                        :href="`https://wa.me/${formatWaPhone(activeDetail.no_hp)}`"
                        target="_blank"
                        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5"
                    >
                        <span>Chat WhatsApp</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                    <span v-else></span>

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
</template>
