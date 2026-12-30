<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';

defineProps({
    show: Boolean,
    kategoriList: {
        type: Array,
        default: () => [],
    },
});

defineEmits(['close']);

const isEditing = ref(false);
const editingId = ref(null);

const form = useForm({
    nama_jenis: '',
    satuan: 'kg',
    harga_per_satuan: '',
    keterangan: '',
    is_active: true,
});

const resetForm = () => {
    isEditing.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.satuan = 'kg';
    form.is_active = true;
};

const startEdit = (item) => {
    isEditing.value = true;
    editingId.value = item.id;
    form.nama_jenis = item.nama_jenis;
    form.satuan = item.satuan || 'kg';
    form.harga_per_satuan = Number(item.harga_per_satuan);
    form.keterangan = item.keterangan || '';
    form.is_active = !!item.is_active;
};

const save = () => {
    if (isEditing.value) {
        form.put(route('admin.bank-sampah.kategori.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    } else {
        form.post(route('admin.bank-sampah.kategori.store'), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
    }
};

const removeKategori = (item) => {
    if (confirm(`Hapus jenis sampah "${item.nama_jenis}"?`)) {
        router.delete(route('admin.bank-sampah.kategori.destroy', item.id), {
            preserveScroll: true,
            onSuccess: () => {
                if (editingId.value === item.id) resetForm();
            },
        });
    }
};
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 transition-all"
            @click.self="$emit('close')"
        >
            <div class="relative bg-white rounded-3xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl border border-sky-100 max-h-[92vh] flex flex-col">
                <!-- Header -->
                <div class="flex items-center justify-between pb-3.5 border-b border-sky-100 shrink-0">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Kelola Jenis Sampah</h3>
                        <p class="text-xs text-slate-500">Tambah, ubah harga, atau hapus kategori sampah</p>
                    </div>
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="p-1.5 text-slate-400 hover:text-slate-600 hover:bg-sky-50 rounded-xl transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Content -->
                <div class="flex-1 overflow-y-auto py-4 space-y-5 pr-1 text-xs">
                    <!-- Form Tambah / Edit -->
                    <form @submit.prevent="save" class="p-4 rounded-2xl bg-sky-50/60 border border-sky-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-sky-800 uppercase tracking-wider text-[11px]">
                                {{ isEditing ? 'Edit Jenis Sampah' : 'Tambah Jenis Baru' }}
                            </span>
                            <button
                                v-if="isEditing"
                                type="button"
                                @click="resetForm"
                                class="text-slate-500 hover:text-slate-800 underline"
                            >
                                Batal Edit
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                            <div class="sm:col-span-5">
                                <label class="block font-semibold text-slate-700 mb-1">Nama Jenis</label>
                                <input
                                    type="text"
                                    v-model="form.nama_jenis"
                                    required
                                    placeholder="Contoh: Botol Plastik"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 bg-white focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block font-semibold text-slate-700 mb-1">Satuan</label>
                                <select
                                    v-model="form.satuan"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 bg-white focus:ring-2 focus:ring-sky-500"
                                >
                                    <option value="kg">Kilogram (kg)</option>
                                    <option value="liter">Liter</option>
                                    <option value="pcs">Pcs / Buah</option>
                                </select>
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block font-semibold text-slate-700 mb-1">Harga / Satuan (Rp)</label>
                                <input
                                    type="number"
                                    min="0"
                                    step="any"
                                    v-model="form.harga_per_satuan"
                                    required
                                    placeholder="3500"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 bg-white focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <input
                                type="text"
                                v-model="form.keterangan"
                                placeholder="Catatan singkat (opsional)..."
                                class="flex-1 px-3 py-2 rounded-xl border border-sky-200 bg-white focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                            />
                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                <label class="flex items-center gap-1.5 cursor-pointer font-semibold text-slate-700">
                                    <input
                                        type="checkbox"
                                        v-model="form.is_active"
                                        class="w-4 h-4 text-sky-600 rounded border-sky-300"
                                    />
                                    <span>Aktif</span>
                                </label>
                                <PrimaryButton type="submit" :loading="form.processing" loading-text="Menyimpan...">
                                    {{ isEditing ? 'Perbarui' : 'Tambah' }}
                                </PrimaryButton>
                            </div>
                        </div>
                    </form>

                    <!-- List Jenis Sampah -->
                    <div class="space-y-2">
                        <div v-if="kategoriList.length === 0" class="py-8 text-center text-slate-400 bg-slate-50 rounded-2xl">
                            Belum ada jenis sampah terdaftar.
                        </div>

                        <div
                            v-for="kat in kategoriList"
                            :key="kat.id"
                            class="p-3 rounded-2xl border border-sky-100 flex items-center justify-between gap-3 hover:bg-sky-50/40 transition"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900 truncate">{{ kat.nama_jenis }}</span>
                                    <span
                                        v-if="!kat.is_active"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500"
                                    >
                                        Nonaktif
                                    </span>
                                </div>
                                <div v-if="kat.keterangan" class="text-[11px] text-slate-400 truncate mt-0.5">
                                    {{ kat.keterangan }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <div class="text-right">
                                    <span class="font-extrabold text-sm text-emerald-600">
                                        Rp {{ Number(kat.harga_per_satuan).toLocaleString('id-ID') }}
                                    </span>
                                    <span class="text-[10px] text-slate-400 block">/ {{ kat.satuan }}</span>
                                </div>

                                <div class="flex items-center gap-1 border-l border-sky-100 pl-2.5">
                                    <button
                                        type="button"
                                        @click="startEdit(kat)"
                                        class="p-1.5 text-slate-400 hover:text-sky-600 hover:bg-sky-50 rounded-lg transition"
                                        title="Edit"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click="removeKategori(kat)"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                        title="Hapus"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-3 flex justify-end border-t border-sky-100 shrink-0">
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="px-5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition"
                    >
                        Selesai
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
