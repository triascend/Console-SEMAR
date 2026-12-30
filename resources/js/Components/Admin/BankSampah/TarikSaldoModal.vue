<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    show: Boolean,
    resident: Object,
});

const emit = defineEmits(['close']);

const todayStr = () => new Date().toISOString().slice(0, 10);

const form = useForm({
    penduduk_id: null,
    nominal: '',
    tanggal_tarik: todayStr(),
    metode: 'Tunai',
    catatan: '',
});

const saldoTersedia = computed(() => Number(props.resident?.saldo || 0));

const sisaSaldo = computed(() => {
    const tarik = Number(form.nominal) || 0;
    return Math.max(0, Math.round((saldoTersedia.value - tarik) * 100) / 100);
});

const tarikSemua = () => {
    form.nominal = saldoTersedia.value;
};

watch(
    () => [props.show, props.resident],
    ([isOpen, res]) => {
        if (isOpen && res) {
            form.clearErrors();
            form.penduduk_id = res.id;
            form.nominal = Number(res.saldo || 0);
            form.tanggal_tarik = todayStr();
            form.metode = 'Tunai';
            form.catatan = '';
        }
    }
);

const submit = () => {
    form.post(route('admin.bank-sampah.penarikan.store'), {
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
            <div class="relative bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-sky-100">
                <div class="flex items-center justify-between pb-3 border-b border-sky-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Cairkan Saldo Warga</h3>
                        <p class="text-xs text-slate-500">{{ resident.nama_lengkap }}</p>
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
                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-emerald-900 block">Saldo Tersedia</span>
                            <span class="text-[11px] text-emerald-700">
                                Sisa setelah ditarik: <b>Rp {{ sisaSaldo.toLocaleString('id-ID') }}</b>
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-lg font-black text-emerald-700 block">
                                Rp {{ saldoTersedia.toLocaleString('id-ID') }}
                            </span>
                            <button
                                v-if="Number(form.nominal) !== saldoTersedia"
                                type="button"
                                @click="tarikSemua"
                                class="text-[11px] font-bold text-sky-600 hover:underline"
                            >
                                Tarik Semua (Jadi Rp 0)
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="font-bold text-slate-700">Nominal Ditarik (Rp)</label>
                            </div>
                            <input
                                type="number"
                                min="1"
                                :max="saldoTersedia"
                                step="any"
                                v-model="form.nominal"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-sky-200 font-bold focus:ring-2 focus:ring-sky-500"
                            />
                            <p v-if="form.errors.nominal" class="mt-1 text-[11px] text-rose-600">{{ form.errors.nominal }}</p>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Tanggal</label>
                            <input
                                type="date"
                                v-model="form.tanggal_tarik"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-sky-200 focus:ring-2 focus:ring-sky-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <label
                            class="flex items-center gap-2 p-2.5 rounded-xl border font-semibold cursor-pointer"
                            :class="form.metode === 'Tunai' ? 'bg-sky-50 border-sky-400 text-sky-900' : 'border-slate-200 text-slate-600'"
                        >
                            <input type="radio" value="Tunai" v-model="form.metode" class="text-sky-600" />
                            <span>Tunai</span>
                        </label>
                        <label
                            class="flex items-center gap-2 p-2.5 rounded-xl border font-semibold cursor-pointer"
                            :class="form.metode === 'Transfer' ? 'bg-sky-50 border-sky-400 text-sky-900' : 'border-slate-200 text-slate-600'"
                        >
                            <input type="radio" value="Transfer" v-model="form.metode" class="text-sky-600" />
                            <span>Transfer</span>
                        </label>
                    </div>

                    <input
                        type="text"
                        v-model="form.catatan"
                        placeholder="Catatan opsional..."
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                    />

                    <div class="pt-3 flex justify-end gap-2 border-t border-sky-100">
                        <button
                            type="button"
                            @click="$emit('close')"
                            class="px-4 py-2 font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <PrimaryButton type="submit" :loading="form.processing" loading-text="Memproses...">
                            Konfirmasi Cairkan
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
