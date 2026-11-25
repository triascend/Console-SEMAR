<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import SkeletonTable from '@/Components/UI/SkeletonTable.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    pengaduan: Object,
    counts: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const currentStatus = ref(props.filters?.status || '');
const isFiltering = ref(false);

const handleFilter = (status = currentStatus.value) => {
    currentStatus.value = status;
    isFiltering.value = true;
    router.get(
        route('admin.pengaduan.index'),
        { status: status, search: search.value },
        {
            preserveState: true,
            replace: true,
            onFinish: () => {
                isFiltering.value = false;
            },
        }
    );
};

// Modal Detail & Tindak Lanjut
const selectedItem = ref(null);
const showModal = ref(false);
let isBackdropMouseDown = false;
const handleBackdropMouseDown = (e) => {
    isBackdropMouseDown = (e.target === e.currentTarget);
};
const handleBackdropMouseUp = (e) => {
    const selection = window.getSelection();
    const hasSelection = selection && selection.toString().trim().length > 0;
    if (isBackdropMouseDown && e.target === e.currentTarget && !hasSelection) {
        showModal.value = false;
    }
    isBackdropMouseDown = false;
};

const updateForm = useForm({
    status: 'Menunggu',
    tanggapan_admin: '',
});

const openDetailModal = (item) => {
    selectedItem.value = item;
    updateForm.clearErrors();
    updateForm.status = item.status;
    updateForm.tanggapan_admin = item.tanggapan_admin || '';
    showModal.value = true;
};

const saveStatus = () => {
    if (!selectedItem.value) return;

    updateForm.put(route('admin.pengaduan.update-status', selectedItem.value.id), {
        onSuccess: () => {
            showModal.value = false;
        },
    });
};

const deletePengaduan = (item) => {
    if (confirm(`Hapus pengaduan [${item.tracking_id}] secara permanen?`)) {
        router.delete(route('admin.pengaduan.destroy', item.id));
    }
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'Menunggu':
            return 'bg-amber-100 text-amber-800 border-amber-300';
        case 'Diproses':
            return 'bg-sky-100 text-sky-800 border-sky-300';
        case 'Selesai':
            return 'bg-emerald-100 text-emerald-800 border-emerald-300';
        case 'Ditolak':
            return 'bg-rose-100 text-rose-800 border-rose-300';
        default:
            return 'bg-slate-100 text-slate-800 border-slate-300';
    }
};
</script>

<template>
    <Head title="Kelola Pengaduan Warga - Admin RT" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Pengaduan Masuk dari Warga</h1>
                <p class="text-sm text-slate-500">Tinjau, validasi bukti foto, proses, dan berikan tanggapan resmi pengurus RT.</p>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-sky-100 shadow-xs space-y-4">
            <!-- Tabs Status (Horizontal scroll on mobile) -->
            <div class="flex items-center gap-2 overflow-x-auto pb-2 sm:pb-3 border-b border-sky-50 no-scrollbar">
                <button
                    @click="handleFilter('')"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 whitespace-nowrap shrink-0"
                    :class="!currentStatus ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-sky-50'"
                >
                    <span>Semua</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="!currentStatus ? 'bg-sky-600 text-white' : 'bg-sky-100 text-sky-800'">
                        {{ counts.semua }}
                    </span>
                </button>

                <button
                    @click="handleFilter('Menunggu')"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 whitespace-nowrap shrink-0"
                    :class="currentStatus === 'Menunggu' ? 'bg-amber-600 text-white shadow-xs' : 'text-amber-700 hover:bg-amber-50'"
                >
                    <span>Menunggu</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="currentStatus === 'Menunggu' ? 'bg-amber-700 text-white' : 'bg-amber-100 text-amber-800'">
                        {{ counts.menunggu }}
                    </span>
                </button>

                <button
                    @click="handleFilter('Diproses')"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 whitespace-nowrap shrink-0"
                    :class="currentStatus === 'Diproses' ? 'bg-sky-500 text-white shadow-xs' : 'text-sky-700 hover:bg-sky-50'"
                >
                    <span>Diproses</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="currentStatus === 'Diproses' ? 'bg-sky-600 text-white' : 'bg-sky-100 text-sky-800'">
                        {{ counts.diproses }}
                    </span>
                </button>

                <button
                    @click="handleFilter('Selesai')"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 whitespace-nowrap shrink-0"
                    :class="currentStatus === 'Selesai' ? 'bg-emerald-600 text-white shadow-xs' : 'text-emerald-700 hover:bg-emerald-50'"
                >
                    <span>Selesai</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="currentStatus === 'Selesai' ? 'bg-emerald-700 text-white' : 'bg-emerald-100 text-emerald-800'">
                        {{ counts.selesai }}
                    </span>
                </button>

                <button
                    @click="handleFilter('Ditolak')"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition flex items-center gap-1.5 whitespace-nowrap shrink-0"
                    :class="currentStatus === 'Ditolak' ? 'bg-rose-600 text-white shadow-xs' : 'text-rose-700 hover:bg-rose-50'"
                >
                    <span>Ditolak</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px]" :class="currentStatus === 'Ditolak' ? 'bg-rose-700 text-white' : 'bg-rose-100 text-rose-800'">
                        {{ counts.ditolak }}
                    </span>
                </button>
            </div>

            <!-- Search Field -->
            <div class="flex gap-2">
                <div class="flex-1 relative">
                    <input
                        type="text"
                        v-model="search"
                        @keyup.enter="handleFilter(currentStatus)"
                        placeholder="Cari resi (RT-XXXX), nama, atau judul..."
                        class="w-full pl-10 pr-4 py-2 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                    />
                    <div class="absolute left-3.5 top-2.5 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                </div>
                <button
                    @click="handleFilter(currentStatus)"
                    class="px-5 py-2 bg-sky-500 text-white text-xs font-semibold rounded-xl hover:bg-sky-600 transition shrink-0 shadow-xs"
                >
                    Cari
                </button>
            </div>
        </div>

        <!-- Skeleton Loading saat Filter / Pencarian Pengaduan -->
        <SkeletonTable v-if="isFiltering" :rows="6" :cols="7" />

        <template v-else>
            <!-- Desktop Table View (Hidden on mobile) -->
            <div class="hidden md:block bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-sky-50/60 border-b border-sky-100 text-xs font-semibold text-sky-800 uppercase tracking-wider">
                            <tr>
                                <th class="py-3.5 px-6">Tracking ID</th>
                                <th class="py-3.5 px-6">Warga Pelapor</th>
                                <th class="py-3.5 px-6">Judul Laporan</th>
                                <th class="py-3.5 px-6">Foto Bukti</th>
                                <th class="py-3.5 px-6">Status</th>
                                <th class="py-3.5 px-6">Tanggal</th>
                                <th class="py-3.5 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sky-50">
                            <tr v-if="pengaduan.data.length === 0">
                                <td colspan="7" class="py-10 text-center text-slate-400 text-xs">
                                    Tidak ada data pengaduan yang sesuai.
                                </td>
                            </tr>
                            <tr v-for="item in pengaduan.data" :key="item.id" class="hover:bg-sky-50/40 transition">
                                <td class="py-4 px-6 font-mono font-bold text-slate-900 whitespace-nowrap">
                                    {{ item.tracking_id }}
                                </td>
                                <td class="py-4 px-6">
                                    <div class="font-semibold text-slate-900">{{ item.penduduk?.nama_lengkap }}</div>
                                    <div class="text-xs text-slate-500">{{ item.penduduk?.blok_rumah }}</div>
                                </td>
                                <td class="py-4 px-6 max-w-xs">
                                    <div class="font-medium text-slate-900 truncate">{{ item.judul_laporan }}</div>
                                    <div class="text-xs text-slate-500 truncate">{{ item.deskripsi }}</div>
                                </td>
                                <td class="py-4 px-6">
                                    <img
                                        v-if="item.foto_bukti_url"
                                        :src="item.foto_bukti_url"
                                        alt="Thumbnail"
                                        class="w-12 h-12 rounded-lg object-cover border border-sky-100 cursor-pointer shadow-2xs hover:opacity-80"
                                        @click="openDetailModal(item)"
                                    />
                                    <span v-else class="text-xs text-slate-400">-</span>
                                </td>
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold border" :class="getStatusBadge(item.status)">
                                        {{ item.status }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-xs text-slate-500 whitespace-nowrap">
                                    {{ item.created_at }}
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap space-x-2">
                                    <button
                                        @click="openDetailModal(item)"
                                        class="px-3 py-1.5 text-xs font-semibold text-sky-700 hover:text-sky-800 bg-sky-50 border border-sky-200 rounded-lg hover:bg-sky-100 transition"
                                    >
                                        Tanggapi
                                    </button>
                                    <button
                                        @click="deletePengaduan(item)"
                                        class="px-2.5 py-1.5 text-xs text-rose-600 hover:text-rose-800 border border-rose-200 rounded-lg hover:bg-rose-50 transition"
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
                <div v-if="pengaduan.data.length === 0" class="bg-white p-6 rounded-2xl border border-sky-100 text-center text-slate-400 text-xs">
                    Tidak ada data pengaduan yang sesuai.
                </div>

                <div
                    v-for="item in pengaduan.data"
                    :key="item.id"
                    class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs space-y-3"
                >
                    <!-- Top Info Bar -->
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-mono text-xs font-bold text-slate-900 bg-sky-50 border border-sky-100 px-2 py-0.5 rounded inline-block">
                                {{ item.tracking_id }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-1">{{ item.created_at }}</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border shrink-0" :class="getStatusBadge(item.status)">
                            {{ item.status }}
                        </span>
                    </div>

                    <!-- Warga & Judul -->
                    <div>
                        <div class="text-xs text-slate-500">
                            Oleh: <span class="font-bold text-slate-900">{{ item.penduduk?.nama_lengkap }}</span> ({{ item.penduduk?.blok_rumah }})
                        </div>
                        <div class="font-bold text-slate-900 text-sm mt-1">{{ item.judul_laporan }}</div>
                        <div class="text-xs text-slate-600 mt-1 line-clamp-2">{{ item.deskripsi }}</div>
                    </div>

                    <!-- Foto Thumbnail & Action -->
                    <div v-if="item.foto_bukti_url" class="relative">
                        <img
                            :src="item.foto_bukti_url"
                            alt="Bukti"
                            class="w-full h-36 rounded-xl object-cover border border-sky-100"
                            @click="openDetailModal(item)"
                        />
                    </div>

                    <!-- Action Bar -->
                    <div class="pt-2 border-t border-sky-50 flex items-center justify-between gap-2">
                        <button
                            @click="openDetailModal(item)"
                            class="flex-1 py-2.5 px-3 text-xs font-bold text-sky-700 bg-sky-50 hover:bg-sky-100 rounded-xl transition text-center border border-sky-100"
                        >
                            Tindak Lanjut / Tanggapi
                        </button>
                        <button
                            @click="deletePengaduan(item)"
                            class="py-2.5 px-3 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition text-center border border-rose-100"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="pengaduan.meta?.links && pengaduan.meta.links.length > 3" class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                <div>Menampilkan {{ pengaduan.meta.from }} - {{ pengaduan.meta.to }} dari {{ pengaduan.meta.total }} pengaduan</div>
                <div class="flex gap-1 overflow-x-auto max-w-full pb-1 sm:pb-0">
                    <button
                        v-for="(link, i) in pengaduan.meta.links"
                        :key="i"
                        :disabled="!link.url || link.active"
                        @click="router.visit(link.url)"
                        v-html="link.label"
                        class="px-3 py-1.5 rounded-lg border text-xs whitespace-nowrap"
                        :class="link.active ? 'bg-sky-500 text-white border-sky-500 font-bold' : 'border-sky-200 text-slate-700 hover:bg-sky-50 disabled:opacity-40'"
                    ></button>
                </div>
            </div>
        </template>

        <!-- Modal Detail & Tanggapan Admin -->
        <Teleport to="body">
            <div
                v-if="showModal && selectedItem"
                class="fixed inset-0 z-[9999] bg-sky-950/40 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
                @mousedown="handleBackdropMouseDown"
                @mouseup="handleBackdropMouseUp"
            >
                <div
                    class="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl max-h-[90vh] overflow-y-auto my-8 border border-sky-100"
                    @mousedown.stop
                    @click.stop
                >
                    <!-- Header Modal -->
                    <div class="flex items-start justify-between border-b border-sky-100 pb-4 mb-4">
                        <div>
                            <span class="text-xs font-bold text-sky-600 uppercase tracking-wider">Tindak Lanjut Aduan</span>
                            <h2 class="text-xl font-bold font-mono text-slate-900 tracking-wide">{{ selectedItem.tracking_id }}</h2>
                        </div>
                        <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 p-1">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <!-- Data Pelapor & Waktu -->
                        <div class="p-3 bg-sky-50/50 rounded-xl text-xs grid grid-cols-2 gap-2 border border-sky-100">
                            <div>
                                <span class="text-slate-500 block">Warga Pelapor</span>
                                <span class="font-bold text-slate-900">{{ selectedItem.penduduk?.nama_lengkap }} ({{ selectedItem.penduduk?.blok_rumah }})</span>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Waktu Submit</span>
                                <span class="font-semibold text-slate-900">{{ selectedItem.created_at }}</span>
                            </div>
                        </div>

                        <!-- Judul & Deskripsi -->
                        <div>
                            <h3 class="font-bold text-slate-900 text-base mb-1">{{ selectedItem.judul_laporan }}</h3>
                            <p class="text-sm text-slate-700 bg-sky-50/30 p-3.5 rounded-xl border border-sky-100 whitespace-pre-line leading-relaxed">
                                {{ selectedItem.deskripsi }}
                            </p>
                        </div>

                        <!-- Foto Bukti -->
                        <div v-if="selectedItem.foto_bukti_url">
                            <span class="text-xs font-semibold text-slate-500 block mb-1">Foto Bukti Lapangan:</span>
                            <a :href="selectedItem.foto_bukti_url" target="_blank" title="Klik untuk buka ukuran penuh">
                                <img
                                    :src="selectedItem.foto_bukti_url"
                                    alt="Bukti"
                                    class="max-h-60 w-auto rounded-xl object-contain border border-sky-100 shadow-xs hover:opacity-95"
                                />
                            </a>
                        </div>

                        <!-- Update Status Form -->
                        <form @submit.prevent="saveStatus" class="border-t border-sky-100 pt-4 space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-900 mb-1">Ubah Status Aduan</label>
                                <select
                                    v-model="updateForm.status"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm font-semibold focus:ring-2 focus:ring-sky-500"
                                >
                                    <option value="Menunggu">Menunggu (Antrian)</option>
                                    <option value="Diproses">Diproses (Sedang ditindaklanjuti)</option>
                                    <option value="Selesai">Selesai (Penanganan tuntas)</option>
                                    <option value="Ditolak">Ditolak (Tidak dapat diproses)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-900 mb-1">
                                    Tanggapan / Keterangan Resmi Pengurus RT
                                </label>
                                <p class="text-[11px] text-slate-500 mb-1.5">
                                    Tanggapan ini akan langsung dapat dibaca oleh warga saat memeriksa status resi pelacakan.
                                </p>
                                <textarea
                                    v-model="updateForm.tanggapan_admin"
                                    rows="3"
                                    placeholder="Tuliskan tindakan yang telah diambil atau penjelasan status pengaduan..."
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500"
                                ></textarea>
                                <p v-if="updateForm.errors.tanggapan_admin" class="mt-1 text-xs text-rose-600">{{ updateForm.errors.tanggapan_admin }}</p>
                            </div>

                            <div class="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    @click="showModal = false"
                                    class="px-4 py-2 text-xs font-medium text-slate-600 hover:bg-sky-50 rounded-xl transition"
                                >
                                    Batal
                                </button>
                                <PrimaryButton
                                    type="submit"
                                    :loading="updateForm.processing"
                                    loading-text="Menyimpan..."
                                >
                                    Perbarui Status
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
