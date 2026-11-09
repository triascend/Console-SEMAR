<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    pengurus: Array,
    filters: Object,
    currentUserId: Number,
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

const form = useForm({
    name: '',
    jabatan: 'Pengurus RT',
    email: '',
    no_hp: '',
    password: '',
    password_confirmation: '',
});

const openCreateModal = () => {
    editingPengurus.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (item) => {
    editingPengurus.value = item;
    form.clearErrors();
    form.name = item.name;
    form.jabatan = item.jabatan || 'Pengurus RT';
    form.email = item.email;
    form.no_hp = item.no_hp || '';
    form.password = '';
    form.password_confirmation = '';
    showModal.value = true;
};

const savePengurus = () => {
    if (editingPengurus.value) {
        form.put(route('admin.pengurus.update', editingPengurus.value.id), {
            onSuccess: () => {
                showModal.value = false;
            },
        });
    } else {
        form.post(route('admin.pengurus.store'), {
            onSuccess: () => {
                showModal.value = false;
                form.reset();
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
        default:
            return 'bg-gray-100 text-gray-800 border-gray-200';
    }
};
</script>

<template>
    <Head title="Kelola Pengurus RT - Admin" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Akun Pengurus RT</h1>
                <p class="text-sm text-slate-500">Kelola akun pengurus lingkungan (Ketua, Sekretaris, Bendahara) untuk akses login dan pencatatan kas/aduan.</p>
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

        <!-- Flash Message -->
        <div
            v-if="$page.props.flash?.error"
            class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium flex items-center gap-2"
        >
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ $page.props.flash.error }}</span>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    placeholder="Cari pengurus berdasarkan nama, email, jabatan, atau no HP..."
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
                            <th class="py-3.5 px-6">Jabatan / Peran</th>
                            <th class="py-3.5 px-6">Email Login</th>
                            <th class="py-3.5 px-6">No. WhatsApp</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50">
                        <tr v-if="pengurus.length === 0">
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data pengurus yang cocok.
                            </td>
                        </tr>
                        <tr v-for="item in pengurus" :key="item.id" class="hover:bg-sky-50/40 transition">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-sky-100 text-sky-700 font-bold flex items-center justify-center text-sm shrink-0">
                                        {{ item.name.charAt(0) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-900 flex items-center gap-2">
                                            <span>{{ item.name }}</span>
                                            <span v-if="item.id === currentUserId" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-500 text-white shadow-2xs">
                                                Anda
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold border" :class="getJabatanBadge(item.jabatan)">
                                    {{ item.jabatan }}
                                </span>
                            </td>
                            <td class="py-4 px-6 font-mono text-xs text-slate-600">
                                {{ item.email }}
                            </td>
                            <td class="py-4 px-6 font-mono text-xs text-slate-600">
                                {{ item.no_hp || '-' }}
                            </td>
                            <td class="py-4 px-6 text-right space-x-2 whitespace-nowrap">
                                <button
                                    @click="openEditModal(item)"
                                    class="px-3 py-1.5 text-xs font-medium text-sky-700 hover:text-sky-800 border border-sky-200 rounded-lg hover:bg-sky-50 transition"
                                >
                                    Edit
                                </button>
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
                Tidak ada data pengurus yang cocok.
            </div>

            <div
                v-for="item in pengurus"
                :key="item.id"
                class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs space-y-3"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-sky-100 text-sky-700 font-bold flex items-center justify-center text-sm shrink-0">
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

                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border shrink-0" :class="getJabatanBadge(item.jabatan)">
                        {{ item.jabatan }}
                    </span>
                </div>

                <div v-if="item.no_hp" class="text-xs text-slate-600 bg-sky-50/50 border border-sky-100 px-3 py-2 rounded-xl flex items-center justify-between">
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
                        Edit Akun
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
        <div v-if="showModal" class="fixed inset-0 z-50 bg-sky-950/20 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" @click.self="showModal = false">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 sm:p-8 shadow-xl my-8 border border-sky-100">
                <h3 class="text-lg font-bold text-slate-900 mb-1">
                    {{ editingPengurus ? 'Edit Akun Pengurus' : 'Tambah Akun Pengurus Baru' }}
                </h3>
                <p class="text-xs text-slate-500 mb-6">Akun ini memiliki hak akses untuk login dan mengelola sistem administrasi RT.</p>

                <form @submit.prevent="savePengurus" class="space-y-4">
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
                                <span v-if="editingPengurus" class="text-slate-400 font-normal">(opsional)</span>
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

                    <div class="pt-4 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 bg-sky-500 hover:bg-sky-600 text-white text-xs font-semibold rounded-xl shadow-xs transition"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Akun' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
