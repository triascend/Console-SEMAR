<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    penduduk: Object,
    filters: Object,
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

// Modal Create / Edit State
const showModal = ref(false);
const editingPenduduk = ref(null);

const form = useForm({
    nama_lengkap: '',
    status_warga: 'Lokal',
    alamat_rumah: '',
    no_hp: '',
});

const openCreateModal = () => {
    editingPenduduk.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (item) => {
    editingPenduduk.value = item;
    form.clearErrors();
    form.nama_lengkap = item.nama_lengkap;
    form.status_warga = item.status_warga;
    form.alamat_rumah = item.alamat_rumah || item.blok_rumah || '';
    form.no_hp = item.no_hp || '';
    showModal.value = true;
};

const savePenduduk = () => {
    if (editingPenduduk.value) {
        form.put(route('admin.penduduk.update', editingPenduduk.value.id), {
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
    const alamat = item.alamat_rumah || item.blok_rumah;
    if (confirm(`Apakah Anda yakin ingin menghapus data warga [${item.nama_lengkap} - ${alamat}]?`)) {
        router.delete(route('admin.penduduk.destroy', item.id));
    }
};
</script>

<template>
    <Head title="Kelola Data Penduduk - Admin RT" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Data Master Penduduk</h1>
                <p class="text-sm text-slate-500">Kelola informasi warga lokal dan pendatang untuk keperluan administrasi dan validasi aduan.</p>
            </div>
            <button
                @click="openCreateModal"
                class="w-full sm:w-auto px-5 py-3 sm:py-2.5 bg-sky-500 hover:bg-sky-600 text-white font-semibold text-sm sm:text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Warga Baru</span>
            </button>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    placeholder="Cari nama, alamat rumah, atau nomor HP..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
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
                    class="flex-1 sm:w-48 px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                >
                    <option value="">Semua Status</option>
                    <option value="Lokal">Lokal</option>
                    <option value="Pendatang">Pendatang</option>
                </select>

                <button
                    @click="handleFilter"
                    class="px-5 py-2.5 bg-sky-500 text-white text-xs font-semibold rounded-xl hover:bg-sky-600 transition shrink-0 shadow-xs"
                >
                    Filter
                </button>
            </div>
        </div>

        <!-- Desktop Table View (Hidden on mobile) -->
        <div class="hidden md:block bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-sky-50/60 border-b border-sky-100 text-xs font-semibold text-sky-800 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-6">Nama Lengkap</th>
                            <th class="py-3.5 px-6">Status Warga</th>
                            <th class="py-3.5 px-6">Alamat Rumah</th>
                            <th class="py-3.5 px-6">No. Telepon/WA</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50">
                        <tr v-if="penduduk.data.length === 0">
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">
                                Tidak ada data penduduk yang cocok.
                            </td>
                        </tr>
                        <tr v-for="item in penduduk.data" :key="item.id" class="hover:bg-sky-50/40 transition">
                            <td class="py-4 px-6 font-semibold text-slate-900">
                                {{ item.nama_lengkap }}
                            </td>
                            <td class="py-4 px-6">
                                <span
                                    class="px-2.5 py-1 rounded-full text-xs font-bold"
                                    :class="item.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-700' : 'bg-purple-100 text-purple-700'"
                                >
                                    {{ item.status_warga }}
                                </span>
                            </td>
                            <td class="py-4 px-6 font-medium text-slate-700">
                                {{ item.alamat_rumah || item.blok_rumah }}
                            </td>
                            <td class="py-4 px-6 text-slate-500 font-mono text-xs">
                                {{ item.no_hp || '-' }}
                            </td>
                            <td class="py-4 px-6 text-right space-x-2">
                                <button
                                    @click="openEditModal(item)"
                                    class="px-3 py-1 text-xs font-medium text-sky-700 hover:text-sky-800 border border-sky-200 rounded-lg hover:bg-sky-50 transition"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="deletePenduduk(item)"
                                    class="px-3 py-1 text-xs font-medium text-rose-600 hover:text-rose-800 border border-rose-200 rounded-lg hover:bg-rose-50 transition"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card View (Visible on mobile/small screen) -->
        <div class="md:hidden space-y-3">
            <div v-if="penduduk.data.length === 0" class="bg-white p-6 rounded-2xl border border-sky-100 text-center text-slate-400 text-xs">
                Tidak ada data penduduk yang cocok.
            </div>

            <div
                v-for="item in penduduk.data"
                :key="item.id"
                class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs space-y-3"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-sky-100 text-sky-700 font-bold flex items-center justify-center text-sm shrink-0">
                            {{ item.nama_lengkap.charAt(0) }}
                        </div>
                        <div>
                            <div class="font-bold text-slate-900 text-sm">{{ item.nama_lengkap }}</div>
                            <div class="text-xs font-semibold text-sky-700">{{ item.alamat_rumah || item.blok_rumah }}</div>
                        </div>
                    </div>
                    <span
                        class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0"
                        :class="item.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-700' : 'bg-purple-100 text-purple-700'"
                    >
                        {{ item.status_warga }}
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
                        Edit Data
                    </button>
                    <button
                        @click="deletePenduduk(item)"
                        class="py-2 px-4 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition text-center border border-rose-100"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="penduduk.links && penduduk.links.length > 3" class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <div>Menampilkan {{ penduduk.from }} - {{ penduduk.to }} dari {{ penduduk.total }} data</div>
            <div class="flex gap-1 overflow-x-auto max-w-full pb-1 sm:pb-0">
                <button
                    v-for="(link, i) in penduduk.links"
                    :key="i"
                    :disabled="!link.url || link.active"
                    @click="router.visit(link.url)"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg border text-xs whitespace-nowrap"
                    :class="link.active ? 'bg-sky-500 text-white border-sky-500 font-bold' : 'border-sky-200 text-slate-700 hover:bg-sky-50 disabled:opacity-40'"
                ></button>
            </div>
        </div>

        <!-- Modal Create/Edit -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-sky-950/20 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" @click.self="showModal = false">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 sm:p-8 shadow-xl my-8 border border-sky-100">
                <h3 class="text-lg font-bold text-slate-900 mb-1">
                    {{ editingPenduduk ? 'Edit Data Warga' : 'Tambah Warga Baru' }}
                </h3>
                <p class="text-xs text-slate-500 mb-6">Pastikan data alamat rumah akurat untuk membedakan warga dengan nama serupa.</p>

                <form @submit.prevent="savePenduduk" class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                        <input
                            type="text"
                            v-model="form.nama_lengkap"
                            placeholder="Contoh: Budi Santoso"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                        />
                        <p v-if="form.errors.nama_lengkap" class="mt-1 text-xs text-rose-600">{{ form.errors.nama_lengkap }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status Warga</label>
                            <select
                                v-model="form.status_warga"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                            >
                                <option value="Lokal">Lokal</option>
                                <option value="Pendatang">Pendatang</option>
                            </select>
                            <p v-if="form.errors.status_warga" class="mt-1 text-xs text-rose-600">{{ form.errors.status_warga }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Rumah</label>
                            <input
                                type="text"
                                v-model="form.alamat_rumah"
                                placeholder="Contoh: Jl. Mawar No 05 / Samping Pos"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                            />
                            <p v-if="form.errors.alamat_rumah || form.errors.blok_rumah" class="mt-1 text-xs text-rose-600">{{ form.errors.alamat_rumah || form.errors.blok_rumah }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor HP / WhatsApp (Opsional)</label>
                        <input
                            type="text"
                            v-model="form.no_hp"
                            placeholder="Contoh: 081234567890"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                        />
                        <p v-if="form.errors.no_hp" class="mt-1 text-xs text-rose-600">{{ form.errors.no_hp }}</p>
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
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Data' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
