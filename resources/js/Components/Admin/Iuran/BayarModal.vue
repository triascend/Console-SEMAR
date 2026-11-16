<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: Boolean,
    resident: Object,
    tahun: Number,
});

const emit = defineEmits(['close']);

const namaBulan = [
    '',
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];

const form = useForm({
    penduduk_id: null,
    tahun: null,
    bulan: [],
    metode_pembayaran: 'Tunai',
    catatan: '',
});

watch(
    () => [props.show, props.resident],
    ([newShow, newRes]) => {
        if (newShow && newRes) {
            form.clearErrors();
            form.penduduk_id = newRes.id;
            form.tahun = props.tahun;
            form.metode_pembayaran = 'Tunai';
            form.catatan = '';

            // Otomatis centang bulan pertama yang belum lunas
            const firstUnpaid = Object.values(newRes.iuran_bulanan || {}).find(item => item.status !== 'Lunas');
            form.bulan = firstUnpaid ? [firstUnpaid.bulan] : [];
        }
    },
    { immediate: true }
);

const bulanItems = computed(() => {
    if (!props.resident || !props.resident.iuran_bulanan) return [];

    return Object.values(props.resident.iuran_bulanan).map(item => ({
        bulan: item.bulan,
        nama: item.bulan_nama || namaBulan[item.bulan],
        nominal: item.nominal,
        isLunas: item.status === 'Lunas',
        tanggalBayar: item.tanggal_bayar,
        kwitansi: item.nomor_kwitansi,
    }));
});

const unpaidMonths = computed(() => {
    return bulanItems.value.filter(item => !item.isLunas);
});

const toggleSelectAllUnpaid = () => {
    if (form.bulan.length === unpaidMonths.value.length) {
        form.bulan = [];
    } else {
        form.bulan = unpaidMonths.value.map(item => item.bulan);
    }
};

const totalNominal = computed(() => {
    if (!props.resident?.iuran_bulanan) return 0;
    return form.bulan.reduce((sum, b) => {
        const item = props.resident.iuran_bulanan[b];
        return sum + (item ? Number(item.nominal) : 0);
    }, 0);
});

const submitBayar = () => {
    form.post(route('admin.iuran.bayar'), {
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
                            Catat Pembayaran Iuran
                        </h3>
                        <p class="text-xs text-slate-500">
                            Tahun Buku <span class="font-bold text-sky-600">{{ tahun }}</span>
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
            <div class="mt-4 p-3.5 bg-sky-50/70 rounded-2xl border border-sky-100/80 flex items-center justify-between shrink-0">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900 text-sm truncate">{{ resident.nama_lengkap }}</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                            :class="resident.status_warga === 'Lokal' ? 'bg-sky-100 text-sky-800' : 'bg-amber-100 text-amber-800'"
                        >
                            {{ resident.status_warga }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 truncate mt-0.5">
                        {{ resident.alamat_rumah || 'Alamat belum diatur' }}
                    </div>
                </div>
                <div v-if="resident.no_hp" class="text-right shrink-0">
                    <span class="text-[11px] font-semibold text-sky-700 bg-white px-2.5 py-1 rounded-lg border border-sky-200/60 shadow-2xs">
                        {{ resident.no_hp }}
                    </span>
                </div>
            </div>

            <!-- Scrollable Body -->
            <form @submit.prevent="submitBayar" class="flex-1 overflow-y-auto py-4 space-y-4 pr-1">
                <!-- Checklist Bulan -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Pilih Bulan Tagihan
                        </label>
                        <button
                            type="button"
                            v-if="unpaidMonths.length > 0"
                            @click="toggleSelectAllUnpaid"
                            class="text-xs font-semibold text-sky-600 hover:text-sky-800 underline transition"
                        >
                            {{ form.bulan.length === unpaidMonths.length ? 'Batal Pilih Semua' : 'Pilih Semua Belum Lunas' }}
                        </button>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <label
                            v-for="item in bulanItems"
                            :key="item.bulan"
                            class="relative flex items-center gap-2 p-2.5 rounded-xl border text-xs font-medium cursor-pointer transition select-none"
                            :class="[
                                item.isLunas
                                    ? 'bg-slate-50 border-slate-200/80 text-slate-400 cursor-not-allowed opacity-60'
                                    : form.bulan.includes(item.bulan)
                                    ? 'bg-sky-50 border-sky-400 text-sky-900 shadow-2xs font-semibold'
                                    : 'bg-white border-sky-100 text-slate-700 hover:border-sky-300 hover:bg-sky-50/40'
                            ]"
                        >
                            <input
                                type="checkbox"
                                :value="item.bulan"
                                v-model="form.bulan"
                                :disabled="item.isLunas"
                                class="w-4 h-4 text-sky-600 rounded border-sky-300 focus:ring-sky-500 disabled:opacity-40"
                            />
                            <div class="min-w-0 flex-1">
                                <div class="truncate">{{ item.nama }}</div>
                                <div class="text-[10px] font-bold" :class="item.isLunas ? 'text-emerald-600' : 'text-slate-500'">
                                    {{ item.isLunas ? 'Lunas' : `Rp ${Number(item.nominal).toLocaleString('id-ID')}` }}
                                </div>
                            </div>
                        </label>
                    </div>

                    <p v-if="form.errors.bulan" class="mt-1 text-xs text-rose-600 font-medium">
                        {{ form.errors.bulan }}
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
                        Catatan Transaksi (Opsional)
                    </label>
                    <input
                        type="text"
                        v-model="form.catatan"
                        placeholder="Contoh: Titip lewat Pak RT / Transfer via BCA..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                    />
                </div>

                <!-- Total Kalkulasi Box -->
                <div class="p-4 rounded-2xl bg-sky-500 text-white flex items-center justify-between shadow-xs">
                    <div>
                        <div class="text-[11px] font-semibold text-sky-100 uppercase tracking-wider">
                            Total Tagihan ({{ form.bulan.length }} Bulan)
                        </div>
                        <div class="text-xs text-sky-100 mt-0.5">
                            Otomatis disinkronkan ke Buku Kas RT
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
                        :disabled="form.processing || form.bulan.length === 0"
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
