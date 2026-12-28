<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: Boolean,
    resident: Object,
    tahun: Number,
    bulan: Number,
    bulanNama: {
        type: String,
        default: '',
    },
    daysInMonth: {
        type: Number,
        default: 30,
    },
    initialDay: {
        type: Number,
        default: null,
    },
});

const emit = defineEmits(['close']);

const form = useForm({
    penduduk_id: null,
    tahun: null,
    bulan: null,
    hari: [],
    metode_pembayaran: 'Tunai',
    catatan: '',
});

const dayItems = computed(() => {
    const paidMap = props.resident?.iuran_harian || {};
    const dailyRate = Number(props.resident?.tarif_nominal || 0);
    const items = [];

    for (let d = 1; d <= props.daysInMonth; d++) {
        const paid = paidMap[d];
        items.push({
            hari: d,
            isLunas: !!paid && paid.status === 'Lunas',
            nominal: paid ? Number(paid.nominal) : dailyRate,
            kwitansi: paid?.nomor_kwitansi || null,
        });
    }
    return items;
});

const unpaidDays = computed(() => dayItems.value.filter((i) => !i.isLunas).map((i) => i.hari));

watch(
    () => [props.show, props.resident, props.initialDay],
    ([isOpen, res, initDay]) => {
        if (isOpen && res) {
            form.clearErrors();
            form.penduduk_id = res.id;
            form.tahun = props.tahun;
            form.bulan = props.bulan;
            form.metode_pembayaran = 'Tunai';
            form.catatan = '';

            const paidMap = res.iuran_harian || {};
            if (initDay && !paidMap[initDay]) {
                form.hari = [initDay];
            } else {
                const firstUnpaid = unpaidDays.value[0];
                form.hari = firstUnpaid ? [firstUnpaid] : [];
            }
        }
    },
    { immediate: true }
);

const toggleDay = (day, isLunas) => {
    if (isLunas) return;
    const idx = form.hari.indexOf(day);
    if (idx >= 0) {
        form.hari.splice(idx, 1);
    } else {
        form.hari.push(day);
        form.hari.sort((a, b) => a - b);
    }
};

const selectNextDays = (count) => {
    const available = unpaidDays.value.filter((d) => !form.hari.includes(d)).slice(0, count);
    form.hari = [...new Set([...form.hari, ...available])].sort((a, b) => a - b);
};

const toggleSelectAllUnpaid = () => {
    if (form.hari.length === unpaidDays.value.length) {
        form.hari = [];
    } else {
        form.hari = [...unpaidDays.value];
    }
};

const totalNominal = computed(() => {
    const rate = Number(props.resident?.tarif_nominal || 0);
    return form.hari.length * rate;
});

const submitBayar = () => {
    form.post(route('admin.iuran.harian.bayar'), {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
        },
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
            <div class="relative bg-white rounded-3xl max-w-xl w-full p-5 sm:p-7 shadow-2xl border border-sky-100 max-h-[92vh] flex flex-col">
                <!-- Header Modal -->
                <div class="flex items-start justify-between pb-4 border-b border-sky-100 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-sky-500 text-white flex items-center justify-center font-bold text-lg shadow-xs">
                            Rp
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 leading-tight">
                                Bayar Iuran Harian
                            </h3>
                            <p class="text-xs text-slate-500">
                                Periode <span class="font-bold text-sky-600">{{ bulanNama }} {{ tahun }}</span>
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

                <!-- Resident Info Card -->
                <div class="mt-4 p-3.5 bg-sky-50/70 rounded-2xl border border-sky-100/80 flex items-center justify-between gap-2 shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-slate-900 text-sm truncate">{{ resident.nama_lengkap }}</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="resident.status_warga === 'Lokal' || resident.status_warga === 'Tetap' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                            >
                                {{ resident.status_warga }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 truncate mt-0.5">
                            {{ resident.alamat_rumah || 'Alamat belum diatur' }}
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="text-[11px] font-bold text-sky-700 bg-white px-2.5 py-1 rounded-lg border border-sky-200/60 shadow-2xs block">
                            Rp {{ Number(resident.tarif_nominal || 0).toLocaleString('id-ID') }} / hari
                        </span>
                    </div>
                </div>

                <!-- Scrollable Body -->
                <form @submit.prevent="submitBayar" class="flex-1 overflow-y-auto py-4 space-y-4 pr-1">
                    <!-- Grid Pilihan Tanggal -->
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Pilih Tanggal ({{ form.hari.length }} dipilih)
                            </label>
                            <div v-if="unpaidDays.length > 0" class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="selectNextDays(7)"
                                    class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 text-[11px] font-bold border border-sky-200 transition"
                                >
                                    +7 Hari
                                </button>
                                <button
                                    type="button"
                                    @click="toggleSelectAllUnpaid"
                                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-bold transition"
                                >
                                    {{ form.hari.length === unpaidDays.length ? 'Reset' : 'Semua Belum Lunas' }}
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
                            <button
                                v-for="item in dayItems"
                                :key="item.hari"
                                type="button"
                                :disabled="item.isLunas"
                                @click="toggleDay(item.hari, item.isLunas)"
                                class="h-10 rounded-xl border text-xs font-bold flex flex-col items-center justify-center transition select-none"
                                :class="[
                                    item.isLunas
                                        ? 'bg-emerald-50 border-emerald-200 text-emerald-600 cursor-not-allowed opacity-75'
                                        : form.hari.includes(item.hari)
                                        ? 'bg-sky-500 border-sky-600 text-white shadow-xs scale-[1.02]'
                                        : 'bg-white border-sky-100 text-slate-700 hover:border-sky-300 hover:bg-sky-50/50 cursor-pointer'
                                ]"
                                :title="item.isLunas ? `Tanggal ${item.hari} Sudah Lunas` : `Pilih Tanggal ${item.hari}`"
                            >
                                <span>{{ item.hari }}</span>
                                <span v-if="item.isLunas" class="text-[9px] leading-none font-extrabold">✓</span>
                            </button>
                        </div>

                        <p v-if="form.errors.hari" class="mt-1.5 text-xs text-rose-600 font-medium">
                            {{ form.errors.hari }}
                        </p>
                    </div>

                    <!-- Metode Pembayaran -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            Metode Pembayaran
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label
                                class="flex items-center gap-2.5 p-3 rounded-xl border text-xs font-semibold cursor-pointer transition"
                                :class="form.metode_pembayaran === 'Tunai' ? 'bg-sky-50 border-sky-400 text-sky-900 shadow-2xs' : 'bg-white border-sky-100 text-slate-600 hover:bg-sky-50/30'"
                            >
                                <input
                                    type="radio"
                                    value="Tunai"
                                    v-model="form.metode_pembayaran"
                                    class="w-4 h-4 text-sky-600 border-sky-300 focus:ring-sky-500"
                                />
                                <span>Uang Tunai (Cash)</span>
                            </label>

                            <label
                                class="flex items-center gap-2.5 p-3 rounded-xl border text-xs font-semibold cursor-pointer transition"
                                :class="form.metode_pembayaran === 'Transfer' ? 'bg-sky-50 border-sky-400 text-sky-900 shadow-2xs' : 'bg-white border-sky-100 text-slate-600 hover:bg-sky-50/30'"
                            >
                                <input
                                    type="radio"
                                    value="Transfer"
                                    v-model="form.metode_pembayaran"
                                    class="w-4 h-4 text-sky-600 border-sky-300 focus:ring-sky-500"
                                />
                                <span>Transfer / QRIS</span>
                            </label>
                        </div>
                    </div>

                    <!-- Catatan Opsional -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Catatan (Opsional)
                        </label>
                        <input
                            type="text"
                            v-model="form.catatan"
                            placeholder="Contoh: Setoran jimpitan / iuran harian..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                        />
                    </div>

                    <!-- Total Kalkulasi Box -->
                    <div class="p-4 rounded-2xl bg-sky-500 text-white flex items-center justify-between shadow-xs">
                        <div>
                            <div class="text-[11px] font-semibold text-sky-100 uppercase tracking-wider">
                                Total Tagihan ({{ form.hari.length }} Hari)
                            </div>
                            <div class="text-xs text-sky-100 mt-0.5">
                                Otomatis masuk ke Buku Kas RT
                            </div>
                        </div>
                        <div class="text-2xl font-black">
                            Rp {{ Number(totalNominal).toLocaleString('id-ID') }}
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pt-3 flex justify-end gap-2 border-t border-sky-100 shrink-0">
                        <button
                            type="button"
                            @click="$emit('close')"
                            class="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:bg-sky-50 rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing || form.hari.length === 0"
                            class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-2"
                        >
                            <svg v-if="form.processing" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ form.processing ? 'Memproses...' : 'Konfirmasi & Simpan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
