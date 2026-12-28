<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    show: Boolean,
    resident: Object,
    tarifList: {
        type: Array,
        default: () => [],
    },
    tahun: Number,
    jenisPeriode: {
        type: String,
        default: 'bulanan',
    },
});

const emit = defineEmits(['close']);

const scopedTarifs = computed(() => {
    return (props.tarifList || []).filter(
        (t) => (t.jenis_periode || 'bulanan') === props.jenisPeriode
    );
});

const form = useForm({
    jenis_periode: 'bulanan',
    mode: 'auto',
    tarif_iuran_id: '',
    nominal_iuran_custom: '',
    catatan_iuran_custom: '',
    tahun: props.tahun,
    apply_to_unpaid: true,
});

watch(
    () => [props.show, props.resident, props.jenisPeriode],
    ([isOpen, res, periode]) => {
        if (isOpen && res) {
            form.clearErrors();
            form.jenis_periode = periode || 'bulanan';
            form.mode = res.tarif_mode || 'auto';
            form.tarif_iuran_id = res.tarif_iuran_id || (scopedTarifs.value[0]?.id ?? '');
            form.nominal_iuran_custom = res.nominal_iuran_custom ?? res.tarif_nominal ?? '';
            form.catatan_iuran_custom = res.catatan_iuran_custom || '';
            form.tahun = props.tahun;
            form.apply_to_unpaid = true;
        }
    }
);

const submit = () => {
    if (!props.resident) return;

    form.put(route('admin.iuran.warga.tarif', props.resident.id), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show && resident"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 transition-all"
            @click.self="$emit('close')"
        >
            <div class="relative bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-sky-100 flex flex-col my-auto">
                <!-- Header -->
                <div class="flex items-start justify-between pb-3 border-b border-sky-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 leading-tight">
                            Atur Tarif {{ jenisPeriode === 'harian' ? 'Harian' : 'Bulanan' }} Warga
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ resident.nama_lengkap }} • {{ resident.status_warga }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="$emit('close')"
                        class="p-1.5 text-slate-400 hover:text-slate-600 rounded-xl transition"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Form -->
                <form @submit.prevent="submit" class="py-4 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-2">Mode Penetapan Tarif:</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                @click="form.mode = 'auto'"
                                class="p-2.5 rounded-xl border text-center transition"
                                :class="form.mode === 'auto' ? 'border-sky-500 bg-sky-50 text-sky-800 ring-2 ring-sky-200 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                            >
                                Otomatis
                            </button>
                            <button
                                type="button"
                                @click="form.mode = 'kategori'"
                                class="p-2.5 rounded-xl border text-center transition"
                                :class="form.mode === 'kategori' ? 'border-purple-500 bg-purple-50 text-purple-800 ring-2 ring-purple-200 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                            >
                                Kategori Tarif
                            </button>
                            <button
                                type="button"
                                @click="form.mode = 'custom'"
                                class="p-2.5 rounded-xl border text-center transition"
                                :class="form.mode === 'custom' ? 'border-amber-500 bg-amber-50 text-amber-800 ring-2 ring-amber-200 font-bold' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                            >
                                Custom Rp
                            </button>
                        </div>
                    </div>

                    <!-- Mode: Kategori Tarif -->
                    <div v-if="form.mode === 'kategori'" class="p-3.5 bg-purple-50/60 rounded-2xl border border-purple-200 space-y-2">
                        <label class="block text-[11px] font-bold text-purple-900">Pilih Kategori Tarif:</label>
                        <select
                            v-model="form.tarif_iuran_id"
                            required
                            class="w-full px-3 py-2 rounded-xl border border-purple-200 bg-white text-xs focus:ring-2 focus:ring-purple-500"
                        >
                            <option value="" disabled>-- Pilih Tarif --</option>
                            <option v-for="t in scopedTarifs" :key="t.id" :value="t.id">
                                {{ t.nama_tarif }} (Rp {{ Number(t.nominal).toLocaleString('id-ID') }} / {{ jenisPeriode === 'harian' ? 'hari' : 'bulan' }})
                            </option>
                        </select>
                        <p v-if="form.errors.tarif_iuran_id" class="text-[11px] text-rose-600">{{ form.errors.tarif_iuran_id }}</p>
                    </div>

                    <!-- Mode: Nominal Custom -->
                    <div v-if="form.mode === 'custom'" class="p-3.5 bg-amber-50/60 rounded-2xl border border-amber-200 space-y-2">
                        <label class="block text-[11px] font-bold text-amber-900">
                            Nominal Iuran per {{ jenisPeriode === 'harian' ? 'Hari' : 'Bulan' }} (Rp):
                        </label>
                        <input
                            type="number"
                            min="0"
                            :step="jenisPeriode === 'harian' ? 500 : 1000"
                            v-model="form.nominal_iuran_custom"
                            required
                            :placeholder="jenisPeriode === 'harian' ? 'Contoh: 2500' : 'Contoh: 100000'"
                            class="w-full px-3 py-2 rounded-xl border border-amber-200 bg-white text-xs focus:ring-2 focus:ring-amber-500"
                        />
                        <p v-if="form.errors.nominal_iuran_custom" class="text-[11px] text-rose-600">{{ form.errors.nominal_iuran_custom }}</p>
                    </div>

                    <!-- Catatan -->
                    <div v-if="form.mode !== 'auto'">
                        <label class="block font-semibold text-slate-700 mb-1">Keterangan (Opsional):</label>
                        <input
                            type="text"
                            v-model="form.catatan_iuran_custom"
                            placeholder="Misal: Pemilik ruko / toko kelontong"
                            class="w-full px-3 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                        />
                    </div>

                    <!-- Apply to unpaid -->
                    <div v-if="jenisPeriode !== 'harian'" class="space-y-1.5">
                        <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-700 select-none">
                            <input
                                type="checkbox"
                                v-model="form.apply_to_unpaid"
                                class="w-4 h-4 text-sky-600 rounded border-sky-300 focus:ring-sky-500"
                            />
                            <span>Terapkan ke tagihan belum lunas tahun {{ tahun }}</span>
                        </label>
                        <p class="text-[11px] text-slate-400">
                            Tagihan yang sudah lunas tidak berubah.
                        </p>
                    </div>

                    <!-- Footer -->
                    <div class="pt-3 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="$emit('close')"
                            class="px-4 py-2 font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <PrimaryButton type="submit" :loading="form.processing" loading-text="Menyimpan...">
                            Simpan Tarif
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
