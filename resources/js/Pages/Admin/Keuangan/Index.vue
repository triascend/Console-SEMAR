<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    transaksi: Object,
    summary: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const jenisFilter = ref(props.filters?.jenis_transaksi || '');

const handleFilter = () => {
    router.get(
        route('admin.keuangan.index'),
        { search: search.value, jenis_transaksi: jenisFilter.value },
        { preserveState: true, replace: true }
    );
};

// Modal Record State
const showModal = ref(false);
const form = useForm({
    jenis_transaksi: 'Masuk',
    kategori: '',
    nominal: '',
    tanggal_transaksi: new Date().toISOString().split('T')[0],
    keterangan: '',
});

const openModal = () => {
    form.reset();
    form.tanggal_transaksi = new Date().toISOString().split('T')[0];
    form.clearErrors();
    showModal.value = true;
};

const saveTransaksi = () => {
    form.post(route('admin.keuangan.store'), {
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
};

const deleteTransaksi = (item) => {
    if (confirm(`Hapus catatan transaksi [${item.kategori} - ${item.nominal_formatted}]?`)) {
        router.delete(route('admin.keuangan.destroy', item.id));
    }
};
</script>

<template>
    <Head title="Kas & Keuangan RT - Admin" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Buku Kas & Keuangan RT</h1>
                <p class="text-sm text-gray-500">Transparansi dan pencatatan akurat arus kas masuk dan pengeluaran lingkungan RT.</p>
            </div>
            <button
                @click="openModal"
                class="w-full sm:w-auto px-5 py-3 sm:py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm sm:text-xs rounded-xl shadow-xs transition flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Catat Transaksi Baru</span>
            </button>
        </div>

        <!-- Summary Metric Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 sm:gap-4">
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 block mb-1">Total Pemasukan</span>
                <div class="text-2xl font-black text-emerald-600">
                    Rp {{ Number(summary.total_masuk).toLocaleString('id-ID') }}
                </div>
                <div class="mt-1 text-xs text-gray-400">Akumulasi kas masuk</div>
            </div>

            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 block mb-1">Total Pengeluaran</span>
                <div class="text-2xl font-black text-rose-600">
                    Rp {{ Number(summary.total_keluar).toLocaleString('id-ID') }}
                </div>
                <div class="mt-1 text-xs text-gray-400">Biaya & operasional RT</div>
            </div>

            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200 shadow-xs">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 block mb-1">Saldo Kas Berjalan</span>
                <div class="text-2xl font-black text-gray-900">
                    {{ summary.saldo_formatted }}
                </div>
                <div class="mt-1 text-xs text-gray-400">Total kas saat ini</div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-gray-200 shadow-xs flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input
                    type="text"
                    v-model="search"
                    @keyup.enter="handleFilter"
                    placeholder="Cari kategori atau keterangan transaksi..."
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500"
                />
                <div class="absolute left-3.5 top-3 text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <div class="flex gap-2">
                <select
                    v-model="jenisFilter"
                    @change="handleFilter"
                    class="flex-1 sm:w-48 px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">Semua Transaksi</option>
                    <option value="Masuk">Pemasukan (Masuk)</option>
                    <option value="Keluar">Pengeluaran (Keluar)</option>
                </select>

                <button
                    @click="handleFilter"
                    class="px-5 py-2.5 bg-gray-900 text-white text-xs font-semibold rounded-xl hover:bg-gray-800 transition shrink-0"
                >
                    Filter
                </button>
            </div>
        </div>

        <!-- Desktop Table View (Hidden on mobile) -->
        <div class="hidden md:block bg-white rounded-2xl border border-gray-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-6">Tanggal</th>
                            <th class="py-3.5 px-6">Jenis</th>
                            <th class="py-3.5 px-6">Kategori</th>
                            <th class="py-3.5 px-6">Nominal</th>
                            <th class="py-3.5 px-6">Keterangan</th>
                            <th class="py-3.5 px-6">Pencatat</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="transaksi.data.length === 0">
                            <td colspan="7" class="py-8 text-center text-gray-400 text-xs">
                                Belum ada catatan transaksi kas.
                            </td>
                        </tr>
                        <tr v-for="item in transaksi.data" :key="item.id" class="hover:bg-gray-50/80 transition">
                            <td class="py-4 px-6 text-gray-600 font-medium whitespace-nowrap">
                                {{ item.tanggal_transaksi_formatted }}
                            </td>
                            <td class="py-4 px-6">
                                <span
                                    class="px-2.5 py-1 rounded-full text-xs font-bold"
                                    :class="item.jenis_transaksi === 'Masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                >
                                    {{ item.jenis_transaksi }}
                                </span>
                            </td>
                            <td class="py-4 px-6 font-semibold text-gray-900">
                                {{ item.kategori }}
                            </td>
                            <td
                                class="py-4 px-6 font-mono font-bold whitespace-nowrap"
                                :class="item.jenis_transaksi === 'Masuk' ? 'text-emerald-600' : 'text-rose-600'"
                            >
                                {{ item.jenis_transaksi === 'Masuk' ? '+' : '-' }} {{ item.nominal_formatted }}
                            </td>
                            <td class="py-4 px-6 text-gray-500 max-w-xs truncate">
                                {{ item.keterangan || '-' }}
                            </td>
                            <td class="py-4 px-6 text-xs text-gray-400">
                                {{ item.pencatat }}
                            </td>
                            <td class="py-4 px-6 text-right">
                                <button
                                    @click="deleteTransaksi(item)"
                                    class="px-2.5 py-1 text-xs text-red-600 hover:text-red-800 border border-red-200 rounded-lg hover:bg-red-50 transition"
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
            <div v-if="transaksi.data.length === 0" class="bg-white p-6 rounded-2xl border border-gray-200 text-center text-gray-400 text-xs">
                Belum ada catatan transaksi kas.
            </div>

            <div
                v-for="item in transaksi.data"
                :key="item.id"
                class="bg-white p-4 rounded-2xl border border-gray-200 shadow-xs space-y-3"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs text-gray-500 font-medium">{{ item.tanggal_transaksi_formatted }}</div>
                        <div class="font-bold text-gray-900 text-sm mt-0.5">{{ item.kategori }}</div>
                    </div>
                    <span
                        class="px-2.5 py-1 rounded-full text-[11px] font-bold shrink-0"
                        :class="item.jenis_transaksi === 'Masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                    >
                        {{ item.jenis_transaksi }}
                    </span>
                </div>

                <div
                    class="font-mono text-lg font-black tracking-tight"
                    :class="item.jenis_transaksi === 'Masuk' ? 'text-emerald-600' : 'text-rose-600'"
                >
                    {{ item.jenis_transaksi === 'Masuk' ? '+' : '-' }} {{ item.nominal_formatted }}
                </div>

                <div v-if="item.keterangan" class="text-xs text-gray-600 bg-gray-50 p-2.5 rounded-xl">
                    {{ item.keterangan }}
                </div>

                <div class="pt-2 border-t border-gray-100 flex items-center justify-between text-xs text-gray-400">
                    <span>Oleh: {{ item.pencatat }}</span>
                    <button
                        @click="deleteTransaksi(item)"
                        class="py-1 px-3 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <div v-if="transaksi.meta?.links && transaksi.meta.links.length > 3" class="bg-white p-4 rounded-2xl border border-gray-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-500">
            <div>Menampilkan {{ transaksi.meta.from }} - {{ transaksi.meta.to }} dari {{ transaksi.meta.total }} transaksi</div>
            <div class="flex gap-1 overflow-x-auto max-w-full pb-1 sm:pb-0">
                <button
                    v-for="(link, i) in transaksi.meta.links"
                    :key="i"
                    :disabled="!link.url || link.active"
                    @click="router.visit(link.url)"
                    v-html="link.label"
                    class="px-3 py-1.5 rounded-lg border text-xs whitespace-nowrap"
                    :class="link.active ? 'bg-blue-600 text-white border-blue-600 font-bold' : 'border-gray-200 text-gray-700 hover:bg-gray-50 disabled:opacity-40'"
                ></button>
            </div>
        </div>

        <!-- Modal Record Transaksi -->
        <div v-if="showModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4 overflow-y-auto" @click.self="showModal = false">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 sm:p-8 shadow-xl my-8">
                <h3 class="text-lg font-bold text-gray-900 mb-1">Catat Transaksi Kas Baru</h3>
                <p class="text-xs text-gray-500 mb-6">Pemasukan iuran atau pengeluaran operasional lingkungan RT.</p>

                <form @submit.prevent="saveTransaksi" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Transaksi</label>
                            <select
                                v-model="form.jenis_transaksi"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500 font-semibold"
                                :class="form.jenis_transaksi === 'Masuk' ? 'text-emerald-700' : 'text-rose-700'"
                            >
                                <option value="Masuk">Pemasukan (Masuk)</option>
                                <option value="Keluar">Pengeluaran (Keluar)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Transaksi</label>
                            <input
                                type="date"
                                v-model="form.tanggal_transaksi"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500"
                            />
                            <p v-if="form.errors.tanggal_transaksi" class="mt-1 text-xs text-red-600">{{ form.errors.tanggal_transaksi }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Kategori Transaksi</label>
                        <input
                            type="text"
                            v-model="form.kategori"
                            placeholder="Contoh: Iuran Bulanan Warga, Perbaikan Gapura, dll."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500"
                        />
                        <p v-if="form.errors.kategori" class="mt-1 text-xs text-red-600">{{ form.errors.kategori }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nominal (Rupiah)</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-2.5 text-sm font-bold text-gray-400">Rp</span>
                            <input
                                type="number"
                                step="100"
                                v-model="form.nominal"
                                placeholder="150000"
                                class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-gray-300 text-sm font-mono font-bold focus:ring-2 focus:ring-blue-500"
                            />
                        </div>
                        <p v-if="form.errors.nominal" class="mt-1 text-xs text-red-600">{{ form.errors.nominal }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Keterangan Tambahan (Opsional)</label>
                        <textarea
                            v-model="form.keterangan"
                            rows="3"
                            placeholder="Catatan kwitansi, rincian nota, atau sumber dana..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:ring-2 focus:ring-blue-500"
                        ></textarea>
                        <p v-if="form.errors.keterangan" class="mt-1 text-xs text-red-600">{{ form.errors.keterangan }}</p>
                    </div>

                    <div class="pt-4 flex justify-end gap-2 border-t border-gray-100">
                        <button
                            type="button"
                            @click="showModal = false"
                            class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-xl"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs"
                        >
                            {{ form.processing ? 'Menyimpan...' : 'Simpan Transaksi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
