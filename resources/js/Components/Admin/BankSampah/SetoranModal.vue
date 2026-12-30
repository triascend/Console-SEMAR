<script setup>
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    show: Boolean,
    wargaOptions: {
        type: Array,
        default: () => [],
    },
    kategoriList: {
        type: Array,
        default: () => [],
    },
    defaultPersenWarga: {
        type: Number,
        default: 80,
    },
    preselectedWargaId: {
        type: Number,
        default: null,
    },
});

const emit = defineEmits(['close']);

const wargaSearch = ref('');
const showCustomSplit = ref(false);

const activeKategori = computed(() => {
    return (props.kategoriList || []).filter((k) => k.is_active);
});

const kategoriMap = computed(() => {
    const map = {};
    (props.kategoriList || []).forEach((k) => {
        map[k.id] = k;
    });
    return map;
});

const todayStr = () => new Date().toISOString().slice(0, 10);

const form = useForm({
    penduduk_id: '',
    tanggal_setor: todayStr(),
    persen_warga: 80,
    catatan: '',
    items: [{ kategori_id: '', berat: '' }],
});

watch(
    () => [props.show, props.preselectedWargaId],
    ([isOpen, wargaId]) => {
        if (isOpen) {
            form.clearErrors();
            wargaSearch.value = '';
            showCustomSplit.value = false;
            form.penduduk_id = wargaId || '';
            form.tanggal_setor = todayStr();
            form.persen_warga = props.defaultPersenWarga ?? 80;
            form.catatan = '';
            const firstKatId = activeKategori.value[0]?.id || '';
            form.items = [{ kategori_id: firstKatId, berat: '' }];
        }
    }
);

const filteredWarga = computed(() => {
    const q = wargaSearch.value.trim().toLowerCase();
    if (!q) return props.wargaOptions;
    return props.wargaOptions.filter(
        (w) =>
            w.nama_lengkap.toLowerCase().includes(q) ||
            (w.alamat_rumah || '').toLowerCase().includes(q)
    );
});

const addRow = () => {
    const firstKatId = activeKategori.value[0]?.id || '';
    form.items.push({ kategori_id: firstKatId, berat: '' });
};

const removeRow = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const getItemSubtotal = (item) => {
    const kat = kategoriMap.value[item.kategori_id];
    const berat = parseFloat(item.berat) || 0;
    if (!kat || berat <= 0) return 0;
    return Math.round(berat * Number(kat.harga_per_satuan));
};

const totalBerat = computed(() => {
    return form.items.reduce((sum, item) => sum + (parseFloat(item.berat) || 0), 0);
});

const totalNilai = computed(() => {
    return form.items.reduce((sum, item) => sum + getItemSubtotal(item), 0);
});

const persenWargaSafe = computed(() => {
    const val = parseFloat(form.persen_warga);
    if (isNaN(val)) return 0;
    return Math.min(100, Math.max(0, val));
});

const persenPengurusSafe = computed(() => {
    return Math.round((100 - persenWargaSafe.value) * 100) / 100;
});

const nominalWarga = computed(() => {
    return Math.round(totalNilai.value * (persenWargaSafe.value / 100));
});

const nominalPengurus = computed(() => {
    return Math.max(0, totalNilai.value - nominalWarga.value);
});

const canSubmit = computed(() => {
    return (
        !!form.penduduk_id &&
        form.items.some((i) => i.kategori_id && parseFloat(i.berat) > 0) &&
        !form.processing
    );
});

const submit = () => {
    form.post(route('admin.bank-sampah.setoran.store'), {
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
            <div class="relative bg-white rounded-3xl max-w-xl w-full p-5 sm:p-6 shadow-2xl border border-sky-100 max-h-[92vh] flex flex-col">
                <!-- Header -->
                <div class="flex items-center justify-between pb-3.5 border-b border-sky-100 shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Timbang Setoran Sampah</h3>
                            <p class="text-xs text-slate-500">Otomatis bagi hasil ke warga & kas pengurus</p>
                        </div>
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

                <!-- Body -->
                <form @submit.prevent="submit" class="flex-1 overflow-y-auto py-4 space-y-4 pr-1 text-xs">
                    <!-- Pilih Warga & Tanggal -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2 space-y-1.5">
                            <label class="block font-bold text-slate-700">Warga Penyetor</label>
                            <input
                                type="text"
                                v-model="wargaSearch"
                                placeholder="Cari cepat nama warga..."
                                class="w-full px-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                            />
                            <select
                                v-model="form.penduduk_id"
                                required
                                class="w-full px-3 py-2.5 rounded-xl border border-sky-200 bg-white text-xs font-semibold focus:ring-2 focus:ring-sky-500"
                            >
                                <option value="" disabled>-- Pilih Warga ({{ filteredWarga.length }}) --</option>
                                <option v-for="w in filteredWarga" :key="w.id" :value="w.id">
                                    {{ w.nama_lengkap }} — {{ w.alamat_rumah || w.status_warga }}
                                </option>
                            </select>
                            <p v-if="form.errors.penduduk_id" class="text-[11px] text-rose-600">{{ form.errors.penduduk_id }}</p>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Tanggal</label>
                            <input
                                type="date"
                                v-model="form.tanggal_setor"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-sky-200 text-xs focus:ring-2 focus:ring-sky-500"
                            />
                        </div>
                    </div>

                    <!-- Daftar Item Timbangan -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="font-bold text-slate-700">Rincian Timbangan</label>
                            <button
                                type="button"
                                @click="addRow"
                                :disabled="activeKategori.length === 0"
                                class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-[11px] border border-sky-200 transition"
                            >
                                + Tambah Jenis
                            </button>
                        </div>

                        <div v-if="activeKategori.length === 0" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800">
                            Belum ada jenis sampah aktif. Tambahkan terlebih dahulu di menu <b>Jenis Sampah</b>.
                        </div>

                        <div v-else class="space-y-2">
                            <div
                                v-for="(item, idx) in form.items"
                                :key="idx"
                                class="p-2.5 rounded-2xl bg-slate-50/80 border border-sky-100 flex flex-col sm:flex-row sm:items-center gap-2"
                            >
                                <select
                                    v-model="item.kategori_id"
                                    required
                                    class="flex-1 px-3 py-2 rounded-xl border border-sky-200 bg-white text-xs font-medium focus:ring-2 focus:ring-sky-500"
                                >
                                    <option v-for="kat in activeKategori" :key="kat.id" :value="kat.id">
                                        {{ kat.nama_jenis }} (Rp {{ Number(kat.harga_per_satuan).toLocaleString('id-ID') }}/{{ kat.satuan }})
                                    </option>
                                </select>

                                <div class="flex items-center gap-2">
                                    <div class="relative w-28 shrink-0">
                                        <input
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            v-model="item.berat"
                                            required
                                            placeholder="0.0"
                                            class="w-full pl-3 pr-10 py-2 rounded-xl border border-sky-200 bg-white text-xs font-bold focus:ring-2 focus:ring-sky-500"
                                        />
                                        <span class="absolute right-2.5 top-2 text-[10px] font-bold text-slate-400">
                                            {{ kategoriMap[item.kategori_id]?.satuan || 'kg' }}
                                        </span>
                                    </div>

                                    <div class="w-24 text-right font-bold text-slate-800 shrink-0">
                                        Rp {{ getItemSubtotal(item).toLocaleString('id-ID') }}
                                    </div>

                                    <button
                                        v-if="form.items.length > 1"
                                        type="button"
                                        @click="removeRow(idx)"
                                        class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg transition"
                                        title="Hapus baris"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p v-if="form.errors.items" class="mt-1 text-[11px] text-rose-600">{{ form.errors.items }}</p>
                    </div>

                    <!-- Catatan Singkat -->
                    <div>
                        <input
                            type="text"
                            v-model="form.catatan"
                            placeholder="Catatan opsional..."
                            class="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                        />
                    </div>

                    <!-- Kalkulasi Bagi Hasil Otomatis -->
                    <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-900">
                                Pembagian Hasil ({{ totalBerat.toFixed(2).replace(/\.00$/, '') }} total)
                            </span>
                            <button
                                type="button"
                                @click="showCustomSplit = !showCustomSplit"
                                class="text-[11px] font-bold text-emerald-700 hover:underline"
                            >
                                {{ showCustomSplit ? 'Tutup Ubah %' : 'Ubah % Transaksi Ini' }}
                            </button>
                        </div>

                        <div v-if="showCustomSplit" class="flex items-center gap-3 p-2.5 bg-white rounded-xl border border-emerald-200">
                            <label class="font-semibold text-slate-700 shrink-0">Porsi Warga (%):</label>
                            <input
                                type="number"
                                min="0"
                                max="100"
                                step="1"
                                v-model="form.persen_warga"
                                class="w-20 px-2.5 py-1.5 rounded-lg border border-emerald-300 font-bold text-center"
                            />
                            <span class="text-slate-500">Pengurus: <b>{{ persenPengurusSafe }}%</b></span>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="p-2.5 rounded-xl bg-white border border-emerald-100">
                                <div class="text-[10px] text-slate-400 font-semibold">Nilai Kotor</div>
                                <div class="text-sm font-black text-slate-900 mt-0.5">
                                    Rp {{ totalNilai.toLocaleString('id-ID') }}
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-white border border-emerald-200">
                                <div class="text-[10px] text-emerald-600 font-bold">Warga ({{ persenWargaSafe }}%)</div>
                                <div class="text-sm font-black text-emerald-700 mt-0.5">
                                    Rp {{ nominalWarga.toLocaleString('id-ID') }}
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-white border border-sky-200">
                                <div class="text-[10px] text-sky-700 font-bold">Pengurus ({{ persenPengurusSafe }}%)</div>
                                <div class="text-sm font-black text-sky-700 mt-0.5">
                                    Rp {{ nominalPengurus.toLocaleString('id-ID') }}
                                </div>
                            </div>
                        </div>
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
                        <button
                            type="submit"
                            :disabled="!canSubmit"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold rounded-xl shadow-xs transition"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Setoran' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>
