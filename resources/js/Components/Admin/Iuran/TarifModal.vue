<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    show: Boolean,
    tarifList: {
        type: Array,
        default: () => [],
    },
    defaultPeriode: {
        type: String,
        default: 'bulanan',
    },
});

const emit = defineEmits(['close']);

const activePeriode = ref(props.defaultPeriode || 'bulanan');
const isEditing = ref(false);
const editingId = ref(null);

const form = useForm({
    nama_tarif: '',
    jenis_periode: props.defaultPeriode || 'bulanan',
    nominal: '',
    target_warga: 'Semua',
    keterangan: '',
    is_active: true,
});

watch(
    () => [props.show, props.defaultPeriode],
    ([isOpen, periode]) => {
        if (isOpen && periode) {
            activePeriode.value = periode;
            if (!isEditing.value) {
                form.jenis_periode = periode;
            }
        }
    }
);

const switchPeriode = (periode) => {
    activePeriode.value = periode;
    resetForm();
};

const filteredTarifs = computed(() => {
    return (props.tarifList || []).filter(
        (t) => (t.jenis_periode || 'bulanan') === activePeriode.value
    );
});

const resetForm = () => {
    isEditing.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.jenis_periode = activePeriode.value;
    form.target_warga = 'Semua';
    form.is_active = true;
};

const startEdit = (tarif) => {
    isEditing.value = true;
    editingId.value = tarif.id;
    form.nama_tarif = tarif.nama_tarif;
    form.jenis_periode = tarif.jenis_periode || activePeriode.value;
    form.nominal = tarif.nominal;
    form.target_warga = tarif.target_warga === 'Tetap' ? 'Lokal' : tarif.target_warga;
    form.keterangan = tarif.keterangan || '';
    form.is_active = !!tarif.is_active;
};

const saveTarif = () => {
    if (isEditing.value) {
        form.put(route('admin.iuran.tarif.update', editingId.value), {
            preserveScroll: true,
            onSuccess: () => {
                resetForm();
            },
        });
    } else {
        form.post(route('admin.iuran.tarif.store'), {
            preserveScroll: true,
            onSuccess: () => {
                resetForm();
            },
        });
    }
};

const deleteTarif = (tarif) => {
    if (confirm(`Yakin ingin menghapus tarif "${tarif.nama_tarif}"?`)) {
        router.delete(route('admin.iuran.tarif.destroy', tarif.id), {
            preserveScroll: true,
            onSuccess: () => {
                if (editingId.value === tarif.id) {
                    resetForm();
                }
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
        >
        <div class="relative bg-white rounded-3xl max-w-2xl w-full p-5 sm:p-7 shadow-2xl border border-sky-100 max-h-[92vh] flex flex-col">
            <!-- Modal Header -->
            <div class="flex items-start justify-between pb-4 border-b border-sky-100 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-lg">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 leading-tight">
                            Kelola Kategori Tarif Iuran
                        </h3>
                        <p class="text-xs text-slate-500">
                            Atur standar tarif iuran per kategori warga (Lokal, Pendatang, Usaha/Khusus).
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="p-2 text-slate-400 hover:text-slate-600 hover:bg-sky-50 rounded-xl transition"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal Content (Scrollable) -->
            <div class="flex-1 overflow-y-auto py-4 space-y-5 pr-1">
                <!-- Switcher Tarif Bulanan vs Harian -->
                <div class="inline-flex p-1 rounded-xl bg-slate-100 border border-slate-200/70">
                    <button
                        type="button"
                        @click="switchPeriode('bulanan')"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold transition"
                        :class="activePeriode === 'bulanan' ? 'bg-white text-sky-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    >
                        Tarif Bulanan
                    </button>
                    <button
                        type="button"
                        @click="switchPeriode('harian')"
                        class="px-4 py-1.5 rounded-lg text-xs font-bold transition"
                        :class="activePeriode === 'harian' ? 'bg-white text-sky-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    >
                        Tarif Harian
                    </button>
                </div>

                <!-- Form Add / Edit Tarif -->
                <div class="p-4 sm:p-5 rounded-2xl bg-sky-50/60 border border-sky-100">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold text-sky-800 uppercase tracking-wider">
                            {{ isEditing ? `Edit Tarif ${activePeriode === 'harian' ? 'Harian' : 'Bulanan'}` : `Tambah Tarif ${activePeriode === 'harian' ? 'Harian' : 'Bulanan'}` }}
                        </span>
                        <button
                            v-if="isEditing"
                            type="button"
                            @click="resetForm"
                            class="text-xs text-slate-500 hover:text-slate-800 underline"
                        >
                            Batal Edit
                        </button>
                    </div>

                    <form @submit.prevent="saveTarif" class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tarif</label>
                                <input
                                    type="text"
                                    v-model="form.nama_tarif"
                                    placeholder="Misal: Iuran Warga Tetap"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                                <p v-if="form.errors.nama_tarif" class="mt-1 text-[11px] text-rose-600 font-medium">{{ form.errors.nama_tarif }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">
                                    Nominal per {{ activePeriode === 'harian' ? 'Hari' : 'Bulan' }} (Rp)
                                </label>
                                <input
                                    type="number"
                                    v-model="form.nominal"
                                    :placeholder="activePeriode === 'harian' ? '2000' : '50000'"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                                <p v-if="form.errors.nominal" class="mt-1 text-[11px] text-rose-600 font-medium">{{ form.errors.nominal }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sasaran Warga</label>
                                <select
                                    v-model="form.target_warga"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                >
                                    <option value="Semua">Semua Warga</option>
                                    <option value="Lokal">Warga Tetap (Lokal)</option>
                                    <option value="Pendatang">Warga Pendatang (Kontrak/Kost)</option>
                                    <option value="Khusus">Khusus (Ruko / Usaha / Lainnya)</option>
                                </select>
                                <p v-if="form.errors.target_warga" class="mt-1 text-[11px] text-rose-600 font-medium">{{ form.errors.target_warga }}</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan (Opsional)</label>
                                <input
                                    type="text"
                                    v-model="form.keterangan"
                                    placeholder="Keterangan rincian peruntukan"
                                    class="w-full px-3 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                                />
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-slate-700 select-none">
                                <input
                                    type="checkbox"
                                    v-model="form.is_active"
                                    class="w-4 h-4 text-sky-600 rounded border-sky-300 focus:ring-sky-500"
                                />
                                <span>Tarif Aktif Digunakan</span>
                            </label>

                            <PrimaryButton
                                type="submit"
                                :loading="form.processing"
                                loading-text="Menyimpan..."
                            >
                                {{ isEditing ? 'Perbarui Tarif' : 'Simpan Tarif' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Existing Tariffs List -->
                <div>
                    <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Daftar Tarif Terdaftar
                    </h4>

                    <div v-if="filteredTarifs.length === 0" class="text-center py-6 text-xs text-slate-400 bg-slate-50 rounded-2xl border border-slate-100">
                        Belum ada tarif {{ activePeriode }}. Silakan tambahkan tarif baru di atas.
                    </div>

                    <div v-else class="space-y-2">
                        <div
                            v-for="tarif in filteredTarifs"
                            :key="tarif.id"
                            class="p-3.5 rounded-2xl border border-sky-100 flex items-center justify-between hover:bg-sky-50/30 transition bg-white"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900 text-xs truncate">{{ tarif.nama_tarif }}</span>
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="{
                                            'bg-sky-100 text-sky-800': tarif.target_warga === 'Lokal',
                                            'bg-amber-100 text-amber-800': tarif.target_warga === 'Pendatang',
                                            'bg-emerald-100 text-emerald-800': tarif.target_warga === 'Semua',
                                            'bg-purple-100 text-purple-800': tarif.target_warga === 'Khusus',
                                        }"
                                    >
                                        {{ tarif.target_warga }}
                                    </span>
                                    <span
                                        v-if="!tarif.is_active"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500"
                                    >
                                        Nonaktif
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ tarif.keterangan || 'Tidak ada keterangan' }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <div class="text-right">
                                    <span class="font-extrabold text-sm text-sky-600">
                                        Rp {{ Number(tarif.nominal).toLocaleString('id-ID') }}
                                    </span>
                                    <span class="text-[10px] text-slate-400 block">/ {{ activePeriode === 'harian' ? 'hari' : 'bulan' }}</span>
                                </div>

                                <div class="flex items-center gap-1 border-l border-sky-100 pl-3">
                                    <button
                                        type="button"
                                        @click="startEdit(tarif)"
                                        class="p-1.5 text-slate-400 hover:text-sky-600 hover:bg-sky-50 rounded-lg transition"
                                        title="Edit Tarif"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteTarif(tarif)"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                        title="Hapus Tarif"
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
            </div>

            <!-- Footer -->
            <div class="pt-3 flex justify-end border-t border-sky-100 shrink-0">
                <button
                    type="button"
                    @click="$emit('close')"
                    class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition"
                >
                    Selesai
                </button>
            </div>
        </div>
    </div>
    </Teleport>
</template>
