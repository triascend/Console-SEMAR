<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    pengurus: Array,
    filters: Object,
    currentUserId: Number,
    currentRt: {
        type: String,
        default: '14',
    },
    isSuperAdmin: {
        type: Boolean,
        default: false,
    },
    availablePermissions: {
        type: Array,
        default: () => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan', 'pengurus'],
    },
});

const search = ref(props.filters?.search || '');

const handleFilter = () => {
    router.get(
        route('admin.pengurus.index'),
        { search: search.value },
        { preserveState: true, replace: true }
    );
};

// Modal State
const showModal = ref(false);
const editingPengurus = ref(null);

const permissionOptions = [
    {
        key: 'penduduk',
        label: 'Data Warga RT ' + (props.currentRt || '14'),
        desc: 'Melihat, menambah, dan mengedit data kependudukan & berkas KTP',
        badgeColor: 'bg-sky-50 text-sky-700 border-sky-200',
    },
    {
        key: 'iuran',
        label: 'Iuran Warga',
        desc: 'Pencatatan pembayaran iuran bulanan dan rekap tarif',
        badgeColor: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    },
    {
        key: 'keuangan',
        label: 'Kas & Keuangan',
        desc: 'Pencatatan pemasukan, pengeluaran, dan saldo buku kas RT',
        badgeColor: 'bg-teal-50 text-teal-700 border-teal-200',
    },
    {
        key: 'pengaduan',
        label: 'Pengaduan Warga',
        desc: 'Merespons laporan keluhan, saran, dan aspirasi lingkungan',
        badgeColor: 'bg-amber-50 text-amber-700 border-amber-200',
    },
    {
        key: 'bank_sampah',
        label: 'Bank Sampah',
        desc: 'Penimbangan sampah warga, bagi hasil, tabungan warga & kas bank sampah',
        badgeColor: 'bg-lime-50 text-lime-700 border-lime-200',
    },
    {
        key: 'laporan',
        label: 'Laporan & Ekspor',
        desc: 'Mencetak rekapitulasi data kas, iuran, dan laporan PDF',
        badgeColor: 'bg-purple-50 text-purple-700 border-purple-200',
    },
    {
        key: 'pengurus',
        label: 'Kelola Pengurus RT',
        desc: 'Mengelola hak akses, tambah/edit staf pengurus lingkungan',
        badgeColor: 'bg-rose-50 text-rose-700 border-rose-200',
    },
];

const form = useForm({
    name: '',
    jabatan: 'Pengurus RT',
    role: 'admin',
    email: '',
    no_hp: '',
    password: '',
    password_confirmation: '',
    permissions: ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan'],
});

const applyPreset = (presetName) => {
    if (presetName === 'all') {
        form.permissions = ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan', 'pengurus'];
    } else if (presetName === 'bendahara') {
        form.permissions = ['iuran', 'keuangan', 'bank_sampah', 'laporan'];
        if (!form.jabatan || form.jabatan === 'Pengurus RT') form.jabatan = 'Bendahara';
    } else if (presetName === 'sekretaris') {
        form.permissions = ['penduduk', 'pengaduan', 'laporan'];
        if (!form.jabatan || form.jabatan === 'Pengurus RT') form.jabatan = 'Sekretaris';
    } else if (presetName === 'keamanan') {
        form.permissions = ['pengaduan'];
        if (!form.jabatan || form.jabatan === 'Pengurus RT') form.jabatan = 'Seksi Keamanan';
    } else if (presetName === 'bank_sampah') {
        form.permissions = ['bank_sampah'];
        if (!form.jabatan || form.jabatan === 'Pengurus RT') form.jabatan = 'Pengurus Bank Sampah';
    }
};

const togglePermission = (key) => {
    const idx = form.permissions.indexOf(key);
    if (idx > -1) {
        form.permissions.splice(idx, 1);
    } else {
        form.permissions.push(key);
    }
};

let isBackdropMouseDown = false;

const handleBackdropMouseDown = (e) => {
    isBackdropMouseDown = (e.target === e.currentTarget);
};

const handleBackdropMouseUp = (e) => {
    const selection = window.getSelection();
    const hasSelection = selection && selection.toString().trim().length > 0;

    if (isBackdropMouseDown && e.target === e.currentTarget && !hasSelection) {
        closeModal();
    }
    isBackdropMouseDown = false;
};

const closeModal = () => {
    showModal.value = false;
    editingPengurus.value = null;
    form.reset();
    form.clearErrors();
};

const openCreateModal = () => {
    editingPengurus.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'admin';
    form.permissions = ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan'];
    showModal.value = true;
};

const openEditModal = (item) => {
    editingPengurus.value = item;
    form.clearErrors();
    form.name = item.name;
    form.jabatan = item.jabatan || 'Pengurus RT';
    form.role = item.role || 'admin';
    form.email = item.email;
    form.no_hp = item.no_hp || '';
    form.password = '';
    form.password_confirmation = '';
    form.permissions = Array.isArray(item.permissions) ? [...item.permissions] : ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan'];
    showModal.value = true;
};

const savePengurus = () => {
    if (editingPengurus.value) {
        form.put(route('admin.pengurus.update', editingPengurus.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
            },
        });
    } else {
        form.post(route('admin.pengurus.store'), {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
            },
        });
    }
};

const deletePengurus = (item) => {
    if (confirm(`Apakah Anda yakin ingin menghapus akun pengurus [${item.name} - ${item.jabatan}]?`)) {
        router.delete(route('admin.pengurus.destroy', item.id));
    }
};

const getJabatanBadge = (jabatan) => {
    switch (jabatan) {
        case 'Ketua RT':
            return 'bg-indigo-100 text-indigo-800 border-indigo-200';
        case 'Sekretaris':
            return 'bg-sky-100 text-sky-800 border-sky-200';
        case 'Bendahara':
            return 'bg-emerald-100 text-emerald-800 border-emerald-200';
        case 'Seksi Keamanan':
            return 'bg-amber-100 text-amber-800 border-amber-200';
        case 'Seksi Kebersihan':
            return 'bg-teal-100 text-teal-800 border-teal-200';
        default:
            return 'bg-slate-100 text-slate-800 border-slate-200';
    }
};
</script>

<template>
    <Head :title="`Kelola Pengurus RT ${currentRt || '14'} - Admin`" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Akun Pengurus RT {{ currentRt || '14' }}</h1>
                <p class="text-sm text-slate-500">
                    Kelola anggota pengurus lingkungan RT {{ currentRt || '14' }} dan atur izin menu (custom modul) yang dapat diakses oleh masing-masing staf.
                </p>
            </div>
            <button
                @click="openCreateModal"
                class="w-full sm:w-auto px-5 py-3 sm:py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-semibold text-sm sm:text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Pengurus Baru</span>
            </button>
        </div>

        <!-- Flash Messages -->
        <div
            v-if="$page.props.flash?.error"
            class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-2 shadow-2xs"
        >
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ $page.props.flash.error }}</span>
        </div>

        <div
            v-if="$page.props.flash?.success"
            class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2 shadow-2xs"
        >
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ $page.props.flash.success }}</span>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    :placeholder="`Cari pengurus RT ${currentRt || '14'} berdasarkan nama, email, jabatan, atau no WA...`"
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                />
                <div class="absolute left-3.5 top-3 text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
            <button
                @click="handleFilter"
                class="px-5 py-2.5 bg-sky-500 text-white text-xs font-semibold rounded-xl hover:bg-sky-600 transition shadow-xs"
            >
                Cari
            </button>
        </div>

        <!-- Desktop Table View (Hidden on mobile) -->
        <div class="hidden md:block bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-sky-50/60 border-b border-sky-100 text-xs font-semibold text-sky-800 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-6">Nama Pengurus</th>
                            <th class="py-3.5 px-6">Jabatan</th>
                            <th class="py-3.5 px-6">Hak Akses Menu</th>
                            <th class="py-3.5 px-6">Kontak & Login</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50">
                        <tr v-if="pengurus.length === 0">
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data pengurus yang cocok untuk lingkungan RT {{ currentRt || '14' }}.
                            </td>
                        </tr>
                        <tr v-for="item in pengurus" :key="item.id" class="hover:bg-sky-50/40 transition">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full font-bold flex items-center justify-center text-sm shrink-0 shadow-2xs bg-sky-100 text-sky-700">
                                        {{ item.name.charAt(0) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-900 flex items-center gap-2">
                                            <span>{{ item.name }}</span>
                                            <span v-if="item.id === currentUserId" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-500 text-white shadow-2xs">
                                                Anda
                                            </span>
                                        </div>
                                        <div class="text-xs text-slate-400 font-mono">{{ item.email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border" :class="getJabatanBadge(item.jabatan)">
                                    {{ item.jabatan }}
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <div v-if="item.is_ketua_rt" class="flex items-center gap-1.5 text-xs text-indigo-700 font-semibold">
                                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>👑 Ketua RT (Semua Menu RT {{ currentRt || '14' }})</span>
                                </div>
                                <div v-else class="flex flex-wrap gap-1 max-w-xs">
                                    <span
                                        v-for="permKey in item.permissions"
                                        :key="permKey"
                                        class="inline-block px-2 py-0.5 rounded-md text-[11px] font-medium border"
                                        :class="permissionOptions.find(p => p.key === permKey)?.badgeColor || 'bg-slate-50 text-slate-600 border-slate-200'"
                                    >
                                        {{ permissionOptions.find(p => p.key === permKey)?.label || permKey }}
                                    </span>
                                    <span v-if="!item.permissions || item.permissions.length === 0" class="text-xs text-rose-500 italic">
                                        Tidak ada akses menu
                                    </span>
                                </div>
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-600">
                                <div v-if="item.no_hp" class="flex items-center gap-1 font-mono">
                                    <span>WA:</span>
                                    <a :href="`https://wa.me/${item.no_hp.replace(/^0/, '62')}`" target="_blank" class="text-emerald-600 hover:underline font-semibold">
                                        {{ item.no_hp }} ↗
                                    </a>
                                </div>
                                <span v-else class="text-slate-400 italic">No WA belum ada</span>
                            </td>
                            <td class="py-4 px-6 text-right space-x-2 whitespace-nowrap">
                                <!-- Edit Button -->
                                <button
                                    @click="openEditModal(item)"
                                    class="px-3 py-1.5 text-xs font-medium text-sky-700 hover:text-sky-800 border border-sky-200 rounded-lg hover:bg-sky-50 transition"
                                >
                                    Edit & Izin
                                </button>

                                <!-- Delete Button -->
                                <button
                                    v-if="item.id !== currentUserId"
                                    @click="deletePengurus(item)"
                                    class="px-3 py-1.5 text-xs font-medium text-rose-600 hover:text-rose-800 border border-rose-200 rounded-lg hover:bg-rose-50 transition"
                                >
                                    Hapus
                                </button>
                                <span v-else class="text-xs text-slate-400 italic px-2 py-1">Akun Aktif</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card View (Visible only on mobile/small screen) -->
        <div class="md:hidden space-y-3">
            <div v-if="pengurus.length === 0" class="bg-white p-6 rounded-2xl border border-sky-100 text-center text-slate-400 text-xs">
                Tidak ada data pengurus yang cocok untuk lingkungan RT {{ currentRt || '14' }}.
            </div>

            <div
                v-for="item in pengurus"
                :key="item.id"
                class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs space-y-3"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full font-bold flex items-center justify-center text-sm shrink-0 bg-sky-100 text-sky-700">
                            {{ item.name.charAt(0) }}
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                                <span>{{ item.name }}</span>
                                <span v-if="item.id === currentUserId" class="text-[10px] font-bold px-1.5 py-0.2 rounded-full bg-sky-500 text-white shadow-2xs">
                                    Anda
                                </span>
                            </div>
                            <div class="text-xs text-slate-500 font-mono">{{ item.email }}</div>
                        </div>
                    </div>

                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border shrink-0" :class="getJabatanBadge(item.jabatan)">
                        {{ item.jabatan }}
                    </span>
                </div>

                <!-- Hak Akses Menu Mobile -->
                <div class="bg-sky-50/50 border border-sky-100 p-2.5 rounded-xl space-y-1.5">
                    <span class="text-[10px] uppercase font-bold text-sky-700 tracking-wider block">Hak Akses Menu:</span>
                    <div v-if="item.is_ketua_rt" class="text-xs text-indigo-700 font-semibold">
                        <span>👑 Ketua RT (Semua Menu RT {{ currentRt || '14' }})</span>
                    </div>
                    <div v-else class="flex flex-wrap gap-1">
                        <span
                            v-for="permKey in item.permissions"
                            :key="permKey"
                            class="inline-block px-2 py-0.5 rounded-md text-[10px] font-medium border"
                            :class="permissionOptions.find(p => p.key === permKey)?.badgeColor || 'bg-slate-50 text-slate-600 border-slate-200'"
                        >
                            {{ permissionOptions.find(p => p.key === permKey)?.label || permKey }}
                        </span>
                        <span v-if="!item.permissions || item.permissions.length === 0" class="text-xs text-rose-500 italic">
                            Tidak ada izin menu
                        </span>
                    </div>
                </div>

                <div v-if="item.no_hp" class="text-xs text-slate-600 bg-sky-50/30 border border-sky-100 px-3 py-2 rounded-xl flex items-center justify-between">
                    <span>No. WhatsApp:</span>
                    <a :href="`https://wa.me/${item.no_hp.replace(/^0/, '62')}`" target="_blank" class="font-mono font-semibold text-emerald-600 hover:underline">
                        {{ item.no_hp }} ↗
                    </a>
                </div>

                <div class="pt-2 border-t border-sky-50 flex items-center justify-end gap-2">
                    <button
                        @click="openEditModal(item)"
                        class="flex-1 py-2 text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 rounded-xl transition text-center border border-sky-100"
                    >
                        Edit & Izin Menu
                    </button>
                    <button
                        v-if="item.id !== currentUserId"
                        @click="deletePengurus(item)"
                        class="py-2 px-4 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition text-center border border-rose-100"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Tambah/Edit Pengurus -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-[9999] bg-sky-950/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
                @mousedown="handleBackdropMouseDown"
                @mouseup="handleBackdropMouseUp"
            >
                <div
                    class="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl my-8 border border-sky-100 max-h-[90vh] overflow-y-auto"
                    @mousedown.stop
                    @click.stop
                >
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">
                            {{ editingPengurus ? 'Edit Akun Pengurus & Hak Akses' : `Tambah Akun Pengurus RT ${currentRt || '14'} Baru` }}
                        </h3>
                        <p class="text-xs text-slate-500">
                            Kelola identitas akun dan atur menu mana saja yang tampil untuk pengurus ini di lingkungan RT {{ currentRt || '14' }}.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeModal"
                        class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Notification inside modal if error occurs -->
                <div v-if="$page.props.flash?.error" class="mb-4 p-3 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ $page.props.flash.error }}</span>
                </div>

                <div v-if="form.hasErrors" class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-xl flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <div class="font-bold">Gagal Menyimpan Data:</div>
                        <ul class="list-disc list-inside mt-1 space-y-0.5 text-[11px]">
                            <li v-for="(err, field) in form.errors" :key="field">{{ err }}</li>
                        </ul>
                    </div>
                </div>

                <form @submit.prevent="savePengurus" class="space-y-4">
                    <!-- Basic Information -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Pengurus</label>
                        <input
                            type="text"
                            v-model="form.name"
                            placeholder="Contoh: Siti Rahma"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan / Posisi</label>
                            <select
                                v-model="form.jabatan"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 font-medium"
                            >
                                <option value="Ketua RT">Ketua RT</option>
                                <option value="Sekretaris">Sekretaris</option>
                                <option value="Bendahara">Bendahara</option>
                                <option value="Seksi Keamanan">Seksi Keamanan</option>
                                <option value="Seksi Kebersihan">Seksi Kebersihan</option>
                                <option value="Pengurus RT">Pengurus RT Lainnya</option>
                            </select>
                            <p v-if="form.errors.jabatan" class="mt-1 text-xs text-rose-600">{{ form.errors.jabatan }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp</label>
                            <input
                                type="text"
                                v-model="form.no_hp"
                                placeholder="081234567890"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                            />
                            <p v-if="form.errors.no_hp" class="mt-1 text-xs text-rose-600">{{ form.errors.no_hp }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login</label>
                        <input
                            type="email"
                            v-model="form.email"
                            placeholder="nama@rt.local"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 font-mono"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Password
                                <span v-if="editingPengurus" class="text-slate-400 font-normal">(kosongkan jika tidak diubah)</span>
                            </label>
                            <input
                                type="password"
                                v-model="form.password"
                                placeholder="Minimal 6 karakter"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                            />
                            <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password</label>
                            <input
                                type="password"
                                v-model="form.password_confirmation"
                                placeholder="Ulangi password"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                            />
                        </div>
                    </div>

                    <!-- Custom Permissions Section (Menu Access Control) -->
                    <div class="pt-4 border-t border-sky-100">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-900">Hak Akses Menu Pengurus (Custom Modul)</label>
                                <p class="text-[11px] text-slate-500">Tentukan menu mana saja yang boleh dilihat dan digunakan oleh pengurus ini.</p>
                            </div>

                            <!-- Quick Presets -->
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <button
                                    type="button"
                                    @click="applyPreset('all')"
                                    class="px-2 py-1 text-[10px] font-semibold bg-sky-50 hover:bg-sky-100 text-sky-700 rounded-lg border border-sky-200 transition"
                                >
                                    Semua Menu
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset('bendahara')"
                                    class="px-2 py-1 text-[10px] font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-lg border border-emerald-200 transition"
                                >
                                    Preset Bendahara
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset('sekretaris')"
                                    class="px-2 py-1 text-[10px] font-semibold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg border border-indigo-200 transition"
                                >
                                    Preset Sekretaris
                                </button>
                                <button
                                    type="button"
                                    @click="applyPreset('keamanan')"
                                    class="px-2 py-1 text-[10px] font-semibold bg-amber-50 hover:bg-amber-100 text-amber-700 rounded-lg border border-amber-200 transition"
                                >
                                    Preset Keamanan
                                </button>
                            </div>
                        </div>

                        <!-- Checkbox Grid -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div
                                v-for="option in permissionOptions"
                                :key="option.key"
                                @click="togglePermission(option.key)"
                                class="p-3 rounded-xl border text-left cursor-pointer transition flex items-start gap-3 select-none"
                                :class="form.permissions.includes(option.key)
                                    ? 'bg-sky-50/70 border-sky-300 ring-1 ring-sky-300 shadow-2xs'
                                    : 'bg-white border-slate-200 hover:border-sky-200 hover:bg-sky-50/30'"
                            >
                                <input
                                    type="checkbox"
                                    :value="option.key"
                                    :checked="form.permissions.includes(option.key)"
                                    @click.stop="togglePermission(option.key)"
                                    class="mt-0.5 rounded border-sky-300 text-sky-600 focus:ring-sky-500 cursor-pointer"
                                />
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                        <span>{{ option.label }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 leading-tight mt-0.5">
                                        {{ option.desc }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p v-if="form.errors.permissions" class="mt-1 text-xs text-rose-600">{{ form.errors.permissions }}</p>
                    </div>

                    <div class="pt-4 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="closeModal"
                            class="px-4 py-2.5 text-xs font-medium text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2.5 bg-sky-500 hover:bg-sky-600 disabled:opacity-50 text-white text-xs font-semibold rounded-xl shadow-xs transition"
                        >
                            {{ form.processing ? 'Menyimpan...' : (editingPengurus ? 'Simpan Perubahan' : 'Simpan Akun & Izin') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </Teleport>
    </div>
</template>
