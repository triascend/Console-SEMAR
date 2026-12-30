<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    show: Boolean,
    setting: {
        type: Object,
        default: () => ({ persen_warga: 80, persen_pengurus: 20 }),
    },
});

const emit = defineEmits(['close']);

const form = useForm({
    persen_warga: 80,
});

watch(
    () => [props.show, props.setting],
    ([isOpen, s]) => {
        if (isOpen && s) {
            form.clearErrors();
            form.persen_warga = Number(s.persen_warga ?? 80);
        }
    },
    { immediate: true }
);

const persenPengurus = computed(() => {
    const w = Math.min(100, Math.max(0, Number(form.persen_warga) || 0));
    return Math.round((100 - w) * 100) / 100;
});

const presets = [90, 85, 80, 75, 70];

const submit = () => {
    form.put(route('admin.bank-sampah.setting'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 transition-all"
            @click.self="$emit('close')"
        >
            <div class="relative bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-sky-100">
                <div class="flex items-center justify-between pb-3 border-b border-sky-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Atur Bagi Hasil Timbangan</h3>
                        <p class="text-xs text-slate-500">Sesuai kesepakatan musyawarah warga</p>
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

                <form @submit.prevent="submit" class="py-4 space-y-4 text-xs">
                    <!-- Quick Presets -->
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="p in presets"
                            :key="p"
                            type="button"
                            @click="form.persen_warga = p"
                            class="px-2.5 py-1.5 rounded-xl border font-bold transition cursor-pointer"
                            :class="Number(form.persen_warga) === p ? 'bg-sky-500 text-white border-sky-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-sky-50'"
                        >
                            {{ p }}% : {{ 100 - p }}%
                        </button>
                    </div>

                    <!-- Slider & Numeric Input -->
                    <div class="space-y-2">
                        <input
                            type="range"
                            min="0"
                            max="100"
                            step="1"
                            v-model="form.persen_warga"
                            class="w-full accent-emerald-600 cursor-pointer"
                        />

                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200">
                                <label class="block text-[11px] font-bold text-emerald-800 mb-1">Porsi Warga (%)</label>
                                <input
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.5"
                                    v-model="form.persen_warga"
                                    required
                                    class="w-full px-3 py-1.5 rounded-xl border border-emerald-300 bg-white text-base font-black text-emerald-700"
                                />
                                <span class="block text-[10px] text-emerald-700 mt-1">Masuk saldo masing-masing warga</span>
                            </div>

                            <div class="p-3 rounded-2xl bg-sky-50 border border-sky-200 flex flex-col justify-between">
                                <span class="text-[11px] font-bold text-sky-800">Porsi Pengurus (%)</span>
                                <div class="text-2xl font-black text-sky-700 py-1">{{ persenPengurus }}%</div>
                                <span class="text-[10px] text-sky-700">Masuk Kas Bank Sampah</span>
                            </div>
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-400">
                        Perubahan berlaku untuk setoran baru. Riwayat setoran lama tetap aman.
                    </p>

                    <div class="pt-3 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="$emit('close')"
                            class="px-4 py-2 font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <PrimaryButton type="submit" :loading="form.processing" loading-text="Menyimpan...">
                            Simpan Rasio
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
