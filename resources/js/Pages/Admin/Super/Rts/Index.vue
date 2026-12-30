<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import SkeletonTable from '@/Components/UI/SkeletonTable.vue';
import UploadProgressBar from '@/Components/UI/UploadProgressBar.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    rts: Array,
    filters: Object,
    availableModules: Array,
});

const search = ref(props.filters?.search || '');
const isSearching = ref(false);

const handleFilter = () => {
    isSearching.value = true;
    router.get(
        route('admin.super.rts.index'),
        { search: search.value },
        {
            preserveState: true,
            replace: true,
            onFinish: () => {
                isSearching.value = false;
            },
        }
    );
};

// Safe backdrop handling
let isBackdropMouseDown = false;
const handleBackdropMouseDown = (e) => {
    isBackdropMouseDown = (e.target === e.currentTarget);
};
const closeBackdropIfClean = (e, closeFn) => {
    const selection = window.getSelection();
    const hasSelection = selection && selection.toString().trim().length > 0;
    if (isBackdropMouseDown && e.target === e.currentTarget && !hasSelection) {
        closeFn();
    }
    isBackdropMouseDown = false;
};

// Modal Tambah RT Baru
const showCreateModal = ref(false);
const createLogoInput = ref(null);
const createLogoPreview = ref(null);
const createModalContainer = ref(null);
const isSlugManuallyEdited = ref(false);

const createForm = useForm({
    nama_rt: '',
    singkatan: '',
    nama_rw: 'RW 03',
    kelurahan: '',
    kecamatan: '',
    kota: '',
    kabupaten_kota: '',
    provinsi: 'D.I. Yogyakarta',
    kode_pos: '',
    slug: '',
    logo: null,
    status_aktif: true,
    keterangan: '',
    modules: {
        penduduk: true,
        keuangan: true,
        iuran: true,
        pengaduan: true,
        bank_sampah: true,
        laporan: true,
        pengurus: true,
    },
    ketua_name: '',
    ketua_email: '',
    ketua_no_hp: '',
    ketua_password: '',
});

const handleCreateLogoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        createForm.logo = file;
        createLogoPreview.value = URL.createObjectURL(file);
    }
};

const openCreateModal = () => {
    createForm.reset();
    createForm.clearErrors();
    createForm.nama_rw = 'RW 03';
    createForm.provinsi = 'D.I. Yogyakarta';
    createForm.status_aktif = true;
    createForm.logo = null;
    createLogoPreview.value = null;
    isSlugManuallyEdited.value = false;
    if (createLogoInput.value) {
        createLogoInput.value.value = '';
    }
    createForm.modules = {
        penduduk: true,
        keuangan: true,
        iuran: true,
        pengaduan: true,
        bank_sampah: true,
        laporan: true,
        pengurus: true,
    };
    showCreateModal.value = true;
};

// Otomatis buat slug saat nama_rt diketik jika belum diedit manual
const handleNamaRtChange = () => {
    if (!isSlugManuallyEdited.value && createForm.nama_rt) {
        createForm.slug = createForm.nama_rt.toLowerCase().replace(/[^a-z0-9]/g, '');
    }
};

const handleSlugInput = (e) => {
    isSlugManuallyEdited.value = true;
    createForm.slug = (e.target.value || '').toLowerCase().replace(/[^a-z0-9-_]/g, '');
};

const saveNewRt = () => {
    createForm.post(route('admin.super.rts.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
            createLogoPreview.value = null;
            isSlugManuallyEdited.value = false;
        },
        onError: () => {
            if (createModalContainer.value) {
                createModalContainer.value.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
    });
};

// Modal Edit Identitas RT
const showEditModal = ref(false);
const editingRt = ref(null);
const editLogoInput = ref(null);
const editLogoPreview = ref(null);
const editCurrentLogo = ref(null);
const editModalContainer = ref(null);
const showEditPassword = ref(false);

const editForm = useForm({
    nama_rt: '',
    singkatan: '',
    nama_rw: '',
    kelurahan: '',
    kecamatan: '',
    kota: '',
    kabupaten_kota: '',
    provinsi: '',
    kode_pos: '',
    slug: '',
    logo: null,
    remove_logo: false,
    status_aktif: true,
    keterangan: '',
    ketua_name: '',
    ketua_email: '',
    ketua_no_hp: '',
    ketua_password: '',
});

const handleEditLogoChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        editForm.logo = file;
        editLogoPreview.value = URL.createObjectURL(file);
        editForm.remove_logo = false;
    }
};

const removeEditLogo = () => {
    editForm.logo = null;
    editLogoPreview.value = null;
    editCurrentLogo.value = null;
    editForm.remove_logo = true;
    if (editLogoInput.value) {
        editLogoInput.value.value = '';
    }
};

const openEditModal = (rt) => {
    editingRt.value = rt;
    editForm.clearErrors();
    editForm.nama_rt = rt.nama_rt;
    editForm.singkatan = rt.singkatan || '';
    editForm.nama_rw = rt.nama_rw || '';
    editForm.kelurahan = rt.kelurahan || '';
    editForm.kecamatan = rt.kecamatan || '';
    editForm.kota = rt.kota || rt.kabupaten_kota || '';
    editForm.kabupaten_kota = rt.kota || rt.kabupaten_kota || '';
    editForm.provinsi = rt.provinsi || '';
    editForm.kode_pos = rt.kode_pos || '';
    editForm.slug = rt.slug;
    editForm.status_aktif = !!rt.status_aktif;
    editForm.keterangan = rt.keterangan || '';
    editForm.logo = null;
    editForm.remove_logo = false;
    editForm.ketua_name = rt.ketua_rt?.name || '';
    editForm.ketua_email = rt.ketua_rt?.email || '';
    editForm.ketua_no_hp = rt.ketua_rt?.no_hp || '';
    editForm.ketua_password = '';
    showEditPassword.value = false;
    editCurrentLogo.value = rt.logo || null;
    editLogoPreview.value = null;
    if (editLogoInput.value) {
        editLogoInput.value.value = '';
    }
    showEditModal.value = true;
};

const saveEditRt = () => {
    if (!editingRt.value) return;
    editForm.post(route('admin.super.rts.update', editingRt.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showEditModal.value = false;
        },
        onError: () => {
            if (editModalContainer.value) {
                editModalContainer.value.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
    });
};

// Modal Atur Modul RT
const showModulesModal = ref(false);
const targetRt = ref(null);
const modulesForm = useForm({
    modules: {},
});

const openModulesModal = (rt) => {
    targetRt.value = rt;
    modulesForm.clearErrors();

    const currentMods = {};
    props.availableModules.forEach((m) => {
        if (rt.modules && typeof rt.modules[m.key] !== 'undefined') {
            currentMods[m.key] = !!rt.modules[m.key];
        } else {
            currentMods[m.key] = true;
        }
    });

    modulesForm.modules = currentMods;
    showModulesModal.value = true;
};

const toggleModule = (key) => {
    modulesForm.modules[key] = !modulesForm.modules[key];
};

const saveModules = () => {
    if (!targetRt.value) return;
    modulesForm.put(route('admin.super.rts.modules', targetRt.value.id), {
        onSuccess: () => {
            showModulesModal.value = false;
        },
    });
};

// Toggle Status RT
const toggleStatusRt = (rt) => {
    const actionText = rt.status_aktif ? 'menonaktifkan' : 'mengaktifkan kembali';
    if (confirm(`Apakah Anda yakin ingin ${actionText} akses untuk ${rt.nama_rt}?`)) {
        router.put(route('admin.super.rts.status', rt.id), {}, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Kelola RT Mitra - Super Admin" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold text-sky-600 uppercase tracking-wider block">Panel Platform Owner</span>
                <h1 class="text-2xl font-bold text-slate-900">Kelola RT Mitra (Multi-RT)</h1>
                <p class="text-sm text-slate-500">
                    Daftar seluruh unit RT yang menggunakan platform SEMAR by Triascend, manajemen kustomisasi nama RT, logo, akun pengurus, dan lisensi modul.
                </p>
            </div>
            <button
                @click="openCreateModal"
                class="w-full sm:w-auto px-5 py-3 sm:py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-semibold text-sm rounded-xl shadow-xs transition text-center"
            >
                + Daftarkan RT Baru
            </button>
        </div>

        <!-- Flash Messages -->
        <div
            v-if="$page.props.flash?.success"
            class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-2xs"
        >
            {{ $page.props.flash.success }}
        </div>
        <div
            v-if="$page.props.flash?.error"
            class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium shadow-2xs"
        >
            {{ $page.props.flash.error }}
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    placeholder="Cari berdasarkan nama RT, nomor, lingkungan, kelurahan, atau nama Ketua RT..."
                    class="w-full px-4 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                />
            </div>
            <button
                @click="handleFilter"
                :disabled="isSearching"
                class="px-5 py-2.5 bg-sky-500 text-white text-xs font-semibold rounded-xl hover:bg-sky-600 transition shadow-xs flex items-center justify-center gap-1.5 disabled:opacity-60"
            >
                <svg v-if="isSearching" class="w-3.5 h-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>{{ isSearching ? 'Mencari...' : 'Cari' }}</span>
            </button>
        </div>

        <!-- Skeleton Loading saat pencarian / filtering -->
        <SkeletonTable v-if="isSearching" :rows="4" :cols="6" />

        <template v-else>
        <!-- Desktop Table View -->
        <div class="hidden md:block bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-sky-50/60 border-b border-sky-100 text-xs font-semibold text-sky-800 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-6">Unit RT & Lingkungan</th>
                            <th class="py-3.5 px-6">Wilayah</th>
                            <th class="py-3.5 px-6">Ketua RT & Kontak</th>
                            <th class="py-3.5 px-6">Data & Modul</th>
                            <th class="py-3.5 px-6">Status</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50">
                        <tr v-if="rts.length === 0">
                            <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                Belum ada data RT yang cocok dengan pencarian.
                            </td>
                        </tr>
                        <tr v-for="rt in rts" :key="rt.id" class="hover:bg-sky-50/40 transition">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <img
                                        v-if="rt.logo"
                                        :src="rt.logo"
                                        :alt="rt.nama_rt"
                                        class="w-10 h-10 object-contain rounded-xl border border-sky-100 bg-white p-0.5 shrink-0 shadow-2xs"
                                    />
                                    <div
                                        v-else
                                        class="w-10 h-10 rounded-xl bg-sky-50 text-sky-700 font-bold text-xs flex items-center justify-center shrink-0 border border-sky-200 shadow-2xs font-mono uppercase"
                                    >
                                        {{ rt.singkatan || (rt.nama_rt ? rt.nama_rt.replace(/\s+/g, '').substring(0, 4).toUpperCase() : 'RT') }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 text-sm flex items-center gap-2">
                                            <span>{{ rt.nama_rt }}</span>
                                            <span v-if="rt.singkatan" class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase font-mono">
                                                {{ rt.singkatan }}
                                            </span>
                                            <span class="text-[11px] font-mono font-medium px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 border border-sky-200">
                                                /{{ rt.slug }}
                                            </span>
                                        </div>
                                        <div class="text-xs text-slate-500 font-medium mt-0.5">
                                            {{ rt.nama_rw }} · {{ [rt.kelurahan, rt.kota || rt.kabupaten_kota].filter(Boolean).join(', ') }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-600">
                                <div v-if="rt.kelurahan || rt.kecamatan">
                                    <span>{{ [rt.kelurahan, rt.kecamatan].filter(Boolean).join(', ') }}</span>
                                    <div class="text-[11px] text-slate-400">{{ rt.kota || rt.kabupaten_kota || '-' }}</div>
                                </div>
                                <span v-else class="text-slate-400 italic">Belum diisi</span>
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-700">
                                <div v-if="rt.ketua_rt">
                                    <div class="font-semibold text-slate-900">{{ rt.ketua_rt.name }}</div>
                                    <div class="font-mono text-slate-400 text-[11px]">{{ rt.ketua_rt.email }}</div>
                                    <div v-if="rt.ketua_rt.no_hp" class="text-emerald-600 font-mono text-[11px] mt-0.5">
                                        WA: {{ rt.ketua_rt.no_hp }}
                                    </div>
                                </div>
                                <span v-else class="text-slate-400 italic">Belum ada akun</span>
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-600">
                                <div class="font-medium text-slate-800">
                                    {{ rt.penduduk_count }} Warga · {{ rt.users_count }} Staf
                                </div>
                                <div class="text-[11px] text-sky-700 font-medium mt-0.5">
                                    {{ Object.values(rt.modules || {}).filter(Boolean).length }} Modul Aktif
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <span
                                    class="inline-block px-2.5 py-1 rounded-full text-xs font-bold border"
                                    :class="rt.status_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                                >
                                    {{ rt.status_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right space-x-2 whitespace-nowrap">
                                <button
                                    @click="openModulesModal(rt)"
                                    class="px-3 py-1.5 text-xs font-semibold text-sky-700 hover:text-sky-800 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-lg transition"
                                >
                                    Atur Modul
                                </button>
                                <button
                                    @click="openEditModal(rt)"
                                    class="px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-slate-900 border border-slate-200 rounded-lg hover:bg-slate-50 transition"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="toggleStatusRt(rt)"
                                    class="px-3 py-1.5 text-xs font-semibold rounded-lg border transition"
                                    :class="rt.status_aktif
                                        ? 'text-amber-700 border-amber-200 hover:bg-amber-50'
                                        : 'text-emerald-700 border-emerald-200 hover:bg-emerald-50'"
                                >
                                    {{ rt.status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card View -->
        <div class="md:hidden space-y-3">
            <div v-if="rts.length === 0" class="bg-white p-6 rounded-2xl border border-sky-100 text-center text-slate-400 text-xs">
                Belum ada data RT yang cocok dengan pencarian.
            </div>

            <div
                v-for="rt in rts"
                :key="rt.id"
                class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs space-y-3"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img
                            v-if="rt.logo"
                            :src="rt.logo"
                            :alt="rt.nama_rt"
                            class="w-10 h-10 object-contain rounded-xl border border-sky-100 bg-white p-0.5 shrink-0 shadow-2xs"
                        />
                        <div
                            v-else
                            class="w-10 h-10 rounded-xl bg-sky-50 text-sky-700 font-bold text-xs flex items-center justify-center shrink-0 border border-sky-200 font-mono uppercase"
                        >
                            {{ rt.singkatan || (rt.nama_rt ? rt.nama_rt.replace(/\s+/g, '').substring(0, 4).toUpperCase() : 'RT') }}
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 text-sm flex items-center gap-1.5 flex-wrap">
                                <span class="truncate">{{ rt.nama_rt }}</span>
                                <span v-if="rt.singkatan" class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase font-mono shrink-0">
                                    {{ rt.singkatan }}
                                </span>
                                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200 shrink-0">
                                    /{{ rt.slug }}
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 font-medium truncate">
                                {{ rt.nama_rw }} · {{ [rt.kelurahan, rt.kota || rt.kabupaten_kota].filter(Boolean).join(', ') }}
                            </div>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border shrink-0"
                        :class="rt.status_aktif ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                    >
                        {{ rt.status_aktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div class="text-xs text-slate-600 bg-sky-50/40 p-2.5 rounded-xl space-y-1">
                    <div v-if="rt.ketua_rt">
                        <span class="text-slate-400">Ketua RT:</span>
                        <span class="font-semibold text-slate-800 ml-1">{{ rt.ketua_rt.name }}</span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-1 border-t border-sky-100">
                        <span>{{ rt.penduduk_count }} Warga · {{ rt.users_count }} Staf</span>
                        <span class="text-sky-700 font-semibold">{{ Object.values(rt.modules || {}).filter(Boolean).length }} Modul</span>
                    </div>
                </div>

                <div class="pt-2 border-t border-sky-50 flex items-center justify-end gap-2">
                    <button
                        @click="openModulesModal(rt)"
                        class="flex-1 py-2 text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 rounded-xl transition text-center border border-sky-100"
                    >
                        Atur Modul
                    </button>
                    <button
                        @click="openEditModal(rt)"
                        class="px-3 py-2 text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-slate-100 rounded-xl transition text-center border border-slate-200"
                    >
                        Edit
                    </button>
                    <button
                        @click="toggleStatusRt(rt)"
                        class="px-3 py-2 text-xs font-semibold rounded-xl transition text-center border"
                        :class="rt.status_aktif
                            ? 'text-amber-700 border-amber-200 bg-amber-50'
                            : 'text-emerald-700 border-emerald-200 bg-emerald-50'"
                    >
                        {{ rt.status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </div>
            </div>
        </div>
        </template>

        <!-- Modal Daftarkan RT Baru -->
        <Teleport to="body">
            <div
                v-if="showCreateModal"
                class="fixed inset-0 z-[9999] bg-sky-950/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
                @mousedown="handleBackdropMouseDown"
                @mouseup="closeBackdropIfClean($event, () => showCreateModal = false)"
            >
                <div
                    ref="createModalContainer"
                    class="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl my-8 border border-sky-100 max-h-[90vh] overflow-y-auto"
                    @mousedown.stop
                    @click.stop
                >
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Daftarkan Unit RT Baru</h3>
                        <p class="text-xs text-slate-500">
                            Masukkan data wilayah RT, akun login Ketua RT pertama, dan modul awal yang diizinkan.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showCreateModal = false"
                        class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition"
                    >
                        ✕
                    </button>
                </div>

                <!-- Error Alert Box -->
                <div
                    v-if="createForm.hasErrors"
                    class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-2xs space-y-1.5"
                >
                    <div class="font-bold flex items-center gap-2 text-rose-700">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Gagal mendaftarkan RT baru. Silakan periksa kesalahan isian berikut:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-600 pl-1 font-medium">
                        <li v-for="(errMsg, errKey) in createForm.errors" :key="errKey">
                            {{ errMsg }}
                        </li>
                    </ul>
                </div>

                <form @submit.prevent="saveNewRt" class="space-y-4">
                    <!-- Bagian 1: Wilayah RT -->
                    <div class="p-4 bg-sky-50/50 rounded-xl border border-sky-100 space-y-3">
                        <div class="text-xs font-bold text-sky-800 uppercase tracking-wider">
                            1. Identitas Wilayah RT
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama RT / Wilayah</label>
                                <input
                                    type="text"
                                    v-model="createForm.nama_rt"
                                    @input="handleNamaRtChange"
                                    placeholder="Contoh: Griya 15 atau RT 15"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="createForm.errors.nama_rt" class="mt-1 text-xs text-rose-600">{{ createForm.errors.nama_rt }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Singkatan / Kode</label>
                                <input
                                    type="text"
                                    v-model="createForm.singkatan"
                                    placeholder="Contoh: GR15"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 font-mono uppercase"
                                />
                                <p v-if="createForm.errors.singkatan" class="mt-1 text-xs text-rose-600">{{ createForm.errors.singkatan }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama RW</label>
                                <input
                                    type="text"
                                    v-model="createForm.nama_rw"
                                    placeholder="Contoh: RW 03"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="createForm.errors.nama_rw" class="mt-1 text-xs text-rose-600">{{ createForm.errors.nama_rw }}</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Logo RT (Opsional)</label>
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-xl border border-sky-200 bg-sky-50 flex items-center justify-center overflow-hidden shrink-0">
                                    <img
                                        v-if="createLogoPreview"
                                        :src="createLogoPreview"
                                        alt="Preview"
                                        class="w-full h-full object-contain p-1"
                                    />
                                    <span v-else class="text-[10px] text-slate-400 font-bold uppercase">No Logo</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <input
                                        ref="createLogoInput"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                        @change="handleCreateLogoChange"
                                        class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer"
                                    />
                                    <p class="text-[11px] text-slate-400 mt-1">Format: PNG, JPG, WEBP, atau SVG (Maks. 2MB)</p>
                                </div>
                            </div>
                            <UploadProgressBar :progress="createForm.progress" label="Mengunggah file logo..." />
                            <p v-if="createForm.errors.logo" class="mt-1 text-xs text-rose-600">{{ createForm.errors.logo }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kelurahan / Desa</label>
                                <input
                                    type="text"
                                    v-model="createForm.kelurahan"
                                    placeholder="Contoh: Pasir Angin"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="createForm.errors.kelurahan" class="mt-1 text-xs text-rose-600">{{ createForm.errors.kelurahan }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kecamatan</label>
                                <input
                                    type="text"
                                    v-model="createForm.kecamatan"
                                    placeholder="Contoh: Cileungsi"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="createForm.errors.kecamatan" class="mt-1 text-xs text-rose-600">{{ createForm.errors.kecamatan }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kabupaten / Kota</label>
                                <input
                                    type="text"
                                    v-model="createForm.kabupaten_kota"
                                    placeholder="Contoh: Kab. Bogor"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="createForm.errors.kabupaten_kota" class="mt-1 text-xs text-rose-600">{{ createForm.errors.kabupaten_kota }}</p>
                                <p v-else-if="createForm.errors.kota" class="mt-1 text-xs text-rose-600">{{ createForm.errors.kota }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Slug URL Portal Warga</label>
                                <div class="flex items-center">
                                    <span class="px-2.5 py-2 bg-slate-100 border border-r-0 border-sky-200 rounded-l-xl text-xs text-slate-500 font-mono">/</span>
                                    <input
                                        type="text"
                                        v-model="createForm.slug"
                                        @input="handleSlugInput"
                                        placeholder="rt15"
                                        class="w-full px-3 py-2 rounded-r-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 font-mono"
                                    />
                                </div>
                                <p v-if="createForm.errors.slug" class="mt-1 text-xs text-rose-600">{{ createForm.errors.slug }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Akun Ketua RT Pertama -->
                    <div class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-100 space-y-3">
                        <div class="text-xs font-bold text-emerald-800 uppercase tracking-wider">
                            2. Akun Login Ketua RT Pertama
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Ketua RT</label>
                                <input
                                    type="text"
                                    v-model="createForm.ketua_name"
                                    placeholder="Contoh: Budi Santoso"
                                    class="w-full px-3 py-2 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500"
                                />
                                <p v-if="createForm.errors.ketua_name" class="mt-1 text-xs text-rose-600">{{ createForm.errors.ketua_name }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp</label>
                                <input
                                    type="text"
                                    v-model="createForm.ketua_no_hp"
                                    placeholder="081234567890"
                                    class="w-full px-3 py-2 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500"
                                />
                                <p v-if="createForm.errors.ketua_no_hp" class="mt-1 text-xs text-rose-600">{{ createForm.errors.ketua_no_hp }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login</label>
                                <input
                                    type="email"
                                    v-model="createForm.ketua_email"
                                    placeholder="admin@rt15.local"
                                    class="w-full px-3 py-2 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500 font-mono"
                                />
                                <p v-if="createForm.errors.ketua_email" class="mt-1 text-xs text-rose-600">{{ createForm.errors.ketua_email }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Password Awal</label>
                                <input
                                    type="password"
                                    v-model="createForm.ketua_password"
                                    placeholder="Minimal 6 karakter"
                                    class="w-full px-3 py-2 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500"
                                />
                                <p v-if="createForm.errors.ketua_password" class="mt-1 text-xs text-rose-600">{{ createForm.errors.ketua_password }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 3: Modul yang Diaktifkan -->
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-2">
                        <div class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-1">
                            3. Pilihan Modul Awal untuk RT Ini
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <label
                                v-for="mod in availableModules"
                                :key="mod.key"
                                class="flex items-center gap-2.5 p-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-800 cursor-pointer"
                            >
                                <input
                                    type="checkbox"
                                    v-model="createForm.modules[mod.key]"
                                    class="rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                                />
                                <span>{{ mod.name }}</span>
                            </label>
                        </div>
                        <p v-if="createForm.errors.modules" class="mt-1 text-xs text-rose-600">{{ createForm.errors.modules }}</p>
                    </div>

                    <!-- Error notification above submit button if user is scrolled to bottom -->
                    <div
                        v-if="createForm.hasErrors"
                        class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium flex items-center gap-2"
                    >
                        <svg class="w-4 h-4 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Terdapat kesalahan pada input form. Gulir ke atas untuk melihat detailnya.</span>
                    </div>

                    <div class="pt-4 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="showCreateModal = false"
                            class="px-4 py-2.5 text-xs font-medium text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <PrimaryButton
                            type="submit"
                            :loading="createForm.processing"
                            loading-text="Mendaftarkan RT & Akun..."
                        >
                            Daftarkan RT & Buat Akun
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>

        <!-- Modal Edit Identitas RT -->
        <Teleport to="body">
            <div
                v-if="showEditModal"
                class="fixed inset-0 z-[9999] bg-sky-950/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
                @mousedown="handleBackdropMouseDown"
                @mouseup="closeBackdropIfClean($event, () => showEditModal = false)"
            >
                <div
                    ref="editModalContainer"
                    class="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl my-8 border border-sky-100 max-h-[90vh] overflow-y-auto"
                    @mousedown.stop
                    @click.stop
                >
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Edit Identitas & Pengurus RT</h3>
                        <p class="text-xs text-slate-500">Perbarui nama wilayah, singkatan kode, custom logo, dan kredensial login akun pengurus.</p>
                    </div>
                    <button
                        type="button"
                        @click="showEditModal = false"
                        class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition"
                    >
                        ✕
                    </button>
                </div>

                <!-- Error Alert Box Edit -->
                <div
                    v-if="editForm.hasErrors"
                    class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs shadow-2xs space-y-1.5"
                >
                    <div class="font-bold flex items-center gap-2 text-rose-700">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Gagal memperbarui data RT. Periksa kesalahan berikut:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-600 pl-1 font-medium">
                        <li v-for="(errMsg, errKey) in editForm.errors" :key="errKey">
                            {{ errMsg }}
                        </li>
                    </ul>
                </div>

                <form @submit.prevent="saveEditRt" class="space-y-4">
                    <!-- Bagian 1: Identitas & Nama Wilayah RT -->
                    <div class="p-4 bg-sky-50/50 rounded-xl border border-sky-100 space-y-3">
                        <div class="text-xs font-bold text-sky-800 uppercase tracking-wider flex items-center justify-between">
                            <span>1. Kustomisasi Nama & Wilayah RT</span>
                            <span class="text-[11px] font-normal text-slate-500 normal-case">Contoh: Griya 14 disingkat GR14</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama RT / Wilayah</label>
                                <input
                                    type="text"
                                    v-model="editForm.nama_rt"
                                    placeholder="Contoh: Griya 14 atau RT 14"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="editForm.errors.nama_rt" class="mt-1 text-xs text-rose-600">{{ editForm.errors.nama_rt }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Singkatan / Kode</label>
                                <input
                                    type="text"
                                    v-model="editForm.singkatan"
                                    placeholder="Contoh: GR14"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 font-mono uppercase"
                                />
                                <p v-if="editForm.errors.singkatan" class="mt-1 text-xs text-rose-600">{{ editForm.errors.singkatan }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama RW</label>
                                <input
                                    type="text"
                                    v-model="editForm.nama_rw"
                                    placeholder="Contoh: RW 03"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="editForm.errors.nama_rw" class="mt-1 text-xs text-rose-600">{{ editForm.errors.nama_rw }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Slug URL Portal Warga</label>
                                <input
                                    type="text"
                                    v-model="editForm.slug"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 font-mono"
                                />
                                <p v-if="editForm.errors.slug" class="mt-1 text-xs text-rose-600">{{ editForm.errors.slug }}</p>
                            </div>
                        </div>

                        <!-- Custom Logo RT -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Custom Logo RT</label>
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-14 rounded-xl border border-sky-200 bg-white flex items-center justify-center overflow-hidden shrink-0 shadow-2xs">
                                    <img
                                        v-if="editLogoPreview"
                                        :src="editLogoPreview"
                                        alt="Preview Logo"
                                        class="w-full h-full object-contain p-1"
                                    />
                                    <img
                                        v-else-if="editCurrentLogo"
                                        :src="editCurrentLogo"
                                        alt="Logo Saat Ini"
                                        class="w-full h-full object-contain p-1"
                                    />
                                    <span v-else class="text-[10px] text-slate-400 font-bold uppercase">No Logo</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <input
                                        ref="editLogoInput"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                        @change="handleEditLogoChange"
                                        class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer"
                                    />
                                    <div class="flex items-center justify-between mt-1">
                                        <span class="text-[11px] text-slate-400">Format: PNG, JPG, WEBP, SVG (Maks. 2MB)</span>
                                        <button
                                            v-if="editCurrentLogo || editLogoPreview"
                                            type="button"
                                            @click="removeEditLogo"
                                            class="text-[11px] text-rose-600 hover:underline font-semibold"
                                        >
                                            Hapus Logo
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <UploadProgressBar :progress="editForm.progress" label="Mengunggah file logo..." />
                            <p v-if="editForm.errors.logo" class="mt-1 text-xs text-rose-600">{{ editForm.errors.logo }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kelurahan / Desa</label>
                                <input
                                    type="text"
                                    v-model="editForm.kelurahan"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="editForm.errors.kelurahan" class="mt-1 text-xs text-rose-600">{{ editForm.errors.kelurahan }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kecamatan</label>
                                <input
                                    type="text"
                                    v-model="editForm.kecamatan"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="editForm.errors.kecamatan" class="mt-1 text-xs text-rose-600">{{ editForm.errors.kecamatan }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kabupaten / Kota</label>
                                <input
                                    type="text"
                                    v-model="editForm.kabupaten_kota"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                />
                                <p v-if="editForm.errors.kabupaten_kota" class="mt-1 text-xs text-rose-600">{{ editForm.errors.kabupaten_kota }}</p>
                                <p v-else-if="editForm.errors.kota" class="mt-1 text-xs text-rose-600">{{ editForm.errors.kota }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 2: Kredensial Login Pengurus RT (Ketua RT / Admin RT) -->
                    <div class="p-4 bg-emerald-50/50 rounded-xl border border-emerald-100 space-y-3">
                        <div class="text-xs font-bold text-emerald-800 uppercase tracking-wider flex items-center justify-between">
                            <span>2. Kredensial Login Pengurus / Ketua RT</span>
                            <span class="text-[11px] font-normal text-emerald-600 normal-case">Ubah email/username & sandi login</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Pengurus</label>
                                <input
                                    type="text"
                                    v-model="editForm.ketua_name"
                                    placeholder="Contoh: Budi Santoso"
                                    class="w-full px-3 py-2 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500"
                                />
                                <p v-if="editForm.errors.ketua_name" class="mt-1 text-xs text-rose-600">{{ editForm.errors.ketua_name }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp / HP</label>
                                <input
                                    type="text"
                                    v-model="editForm.ketua_no_hp"
                                    placeholder="081234567890"
                                    class="w-full px-3 py-2 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500"
                                />
                                <p v-if="editForm.errors.ketua_no_hp" class="mt-1 text-xs text-rose-600">{{ editForm.errors.ketua_no_hp }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email / Username Login</label>
                                <input
                                    type="email"
                                    v-model="editForm.ketua_email"
                                    placeholder="admin@rt.local"
                                    class="w-full px-3 py-2 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500 font-mono"
                                />
                                <p v-if="editForm.errors.ketua_email" class="mt-1 text-xs text-rose-600">{{ editForm.errors.ketua_email }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi Baru</label>
                                <div class="relative">
                                    <input
                                        :type="showEditPassword ? 'text' : 'password'"
                                        v-model="editForm.ketua_password"
                                        placeholder="Kosongkan jika tidak diubah"
                                        class="w-full px-3 py-2 pr-16 rounded-xl border border-emerald-200 text-sm focus:ring-2 focus:ring-emerald-500"
                                    />
                                    <button
                                        type="button"
                                        @click="showEditPassword = !showEditPassword"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs font-medium"
                                    >
                                        {{ showEditPassword ? 'Sembunyi' : 'Lihat' }}
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-1">Kosongkan jika tidak ingin mengubah sandi (min. 6 karakter)</p>
                                <p v-if="editForm.errors.ketua_password" class="mt-1 text-xs text-rose-600">{{ editForm.errors.ketua_password }}</p>
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="editForm.hasErrors"
                        class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium flex items-center gap-2"
                    >
                        <svg class="w-4 h-4 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Terdapat kesalahan pada input form. Gulir ke atas untuk melihat detailnya.</span>
                    </div>

                    <div class="pt-4 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="showEditModal = false"
                            class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <PrimaryButton
                            type="submit"
                            :loading="editForm.processing"
                            loading-text="Menyimpan Perubahan..."
                        >
                            Simpan Perubahan
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>

        <!-- Modal Atur Modul RT -->
        <Teleport to="body">
            <div
                v-if="showModulesModal"
                class="fixed inset-0 z-[9999] bg-sky-950/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
                @mousedown="handleBackdropMouseDown"
                @mouseup="closeBackdropIfClean($event, () => showModulesModal = false)"
            >
                <div
                    class="bg-white rounded-2xl max-w-lg w-full p-6 sm:p-8 shadow-2xl my-8 border border-sky-100 max-h-[90vh] overflow-y-auto"
                    @mousedown.stop
                    @click.stop
                >
                    <div class="flex items-start justify-between gap-4 mb-4">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">
                                Atur Modul: {{ targetRt?.nama_rt }}
                            </h3>
                            <p class="text-xs text-slate-500">
                                Pilih modul apa saja yang diizinkan untuk unit {{ targetRt?.nama_rt }}.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="showModulesModal = false"
                            class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition"
                        >
                            ✕
                        </button>
                    </div>

                    <form @submit.prevent="saveModules" class="space-y-4">
                        <div class="space-y-2.5">
                            <div
                                v-for="mod in availableModules"
                                :key="mod.key"
                                @click="toggleModule(mod.key)"
                                class="p-3.5 rounded-xl border cursor-pointer transition flex items-start gap-3 select-none"
                                :class="modulesForm.modules[mod.key]
                                    ? 'bg-sky-50/70 border-sky-300 ring-1 ring-sky-300'
                                    : 'bg-white border-slate-200 hover:border-sky-200'"
                            >
                                <input
                                    type="checkbox"
                                    :checked="modulesForm.modules[mod.key]"
                                    @click.stop="toggleModule(mod.key)"
                                    class="mt-0.5 rounded border-sky-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-800 flex items-center gap-2">
                                        <span>{{ mod.name }}</span>
                                        <span v-if="mod.is_core" class="text-[10px] font-bold px-1.5 py-0.2 bg-slate-100 text-slate-600 rounded">
                                            Modul Inti
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 leading-tight mt-0.5">
                                        {{ mod.description }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 flex justify-end gap-2 border-t border-sky-100">
                            <button
                                type="button"
                                @click="showModulesModal = false"
                                class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-sky-50 rounded-xl transition"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="modulesForm.processing"
                                class="px-5 py-2 bg-sky-500 hover:bg-sky-600 text-white text-xs font-semibold rounded-xl shadow-xs transition"
                            >
                                {{ modulesForm.processing ? 'Menyimpan...' : 'Terapkan Lisensi Modul' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </div>
</template>
