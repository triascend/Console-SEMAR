<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';

const props = defineProps({
    pengaduan: Object,
    searchQuery: String,
    notFound: Boolean,
});

const inputId = ref(props.searchQuery || '');
const copied = ref(false);
const showFullImage = ref(false);

const handleSearch = () => {
    const cleanId = inputId.value.trim().toUpperCase();
    if (!cleanId) return;
    router.visit(route('public.tracking.show', cleanId));
};

const copyTrackingId = (id) => {
    navigator.clipboard.writeText(id);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'Menunggu':
            return {
                bg: 'bg-amber-100 text-amber-800 border-amber-300',
                dot: 'bg-amber-500',
                label: 'Menunggu Verifikasi',
                desc: 'Laporan Anda sudah masuk dalam sistem dan sedang menunggu antrian tinjauan pengurus RT.',
            };
        case 'Diproses':
            return {
                bg: 'bg-blue-100 text-blue-800 border-blue-300',
                dot: 'bg-blue-600',
                label: 'Sedang Diproses',
                desc: 'Pengurus RT sedang menindaklanjuti atau mengkoordinasikan penanganan di lapangan.',
            };
        case 'Selesai':
            return {
                bg: 'bg-emerald-100 text-emerald-800 border-emerald-300',
                dot: 'bg-emerald-600',
                label: 'Selesai Ditangani',
                desc: 'Penanganan aduan telah selesai dikerjakan oleh tim lingkungan RT.',
            };
        case 'Ditolak':
            return {
                bg: 'bg-rose-100 text-rose-800 border-rose-300',
                dot: 'bg-rose-600',
                label: 'Laporan Ditolak',
                desc: 'Laporan tidak dapat diproses atau di luar wewenang kepengurusan RT.',
            };
        default:
            return {
                bg: 'bg-gray-100 text-gray-800 border-gray-300',
                dot: 'bg-gray-500',
                label: status,
                desc: '',
            };
    }
};
</script>

<template>
    <Head title="Pelacakan Aduan Warga - RT 01" />

    <div class="min-h-screen bg-gray-50 flex flex-col">
        <PublicNavbar />

        <main class="flex-1 max-w-4xl w-full mx-auto px-4 py-8 sm:px-6 lg:px-8">
            <!-- Flash Message Banner -->
            <div
                v-if="$page.props.flash?.success"
                class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3 shadow-xs"
            >
                <svg class="w-5 h-5 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <div class="text-sm font-medium">
                    {{ $page.props.flash.success }}
                </div>
            </div>

            <!-- Search Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-8 mb-8">
                <h1 class="text-2xl font-bold text-gray-900 mb-2">Pelacakan Resi Aduan</h1>
                <p class="text-sm text-gray-600 mb-6">
                    Masukkan nomor Tracking ID yang Anda dapatkan saat mengirimkan laporan (contoh: <span class="font-mono font-semibold text-blue-600">RT-2611-ABCD</span>).
                </p>

                <form @submit.prevent="handleSearch" class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <input
                            type="text"
                            v-model="inputId"
                            placeholder="Ketik Tracking ID..."
                            class="w-full uppercase font-mono px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm font-semibold tracking-wider"
                        />
                    </div>
                    <button
                        type="submit"
                        class="px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm transition shadow-sm flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Cari Status</span>
                    </button>
                </form>
            </div>

            <!-- Not Found State -->
            <div v-if="notFound" class="bg-white rounded-2xl border border-dashed border-red-300 p-8 text-center shadow-xs">
                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900">Tracking ID Tidak Ditemukan</h3>
                <p class="mt-1 text-sm text-gray-500 max-w-md mx-auto">
                    Resi <span class="font-mono font-bold text-red-600">{{ searchQuery }}</span> tidak terdaftar dalam basis data kami. Mohon periksa kembali penulisan kode resi Anda.
                </p>
                <div class="mt-5">
                    <Link :href="route('public.lapor.index')" class="text-sm font-medium text-blue-600 hover:text-blue-800">
                        &larr; Buat Pengaduan Baru
                    </Link>
                </div>
            </div>

            <!-- Detail Result Card -->
            <div v-else-if="pengaduan" class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <!-- Status Header Banner -->
                <div class="p-6 border-b border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs uppercase font-bold tracking-wider text-gray-400">Tracking ID</span>
                            <button
                                @click="copyTrackingId(pengaduan.tracking_id)"
                                class="text-xs text-blue-600 hover:text-blue-800 font-medium inline-flex items-center gap-1"
                            >
                                <span>{{ copied ? 'Tersalin!' : 'Salin' }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                            </button>
                        </div>
                        <div class="font-mono text-xl sm:text-2xl font-black text-gray-900 tracking-wider">
                            {{ pengaduan.tracking_id }}
                        </div>
                    </div>

                    <!-- Badge Status -->
                    <div class="flex items-center">
                        <span
                            class="px-4 py-2 rounded-xl text-sm font-bold border inline-flex items-center gap-2 shadow-xs"
                            :class="getStatusBadge(pengaduan.status).bg"
                        >
                            <span class="w-2.5 h-2.5 rounded-full" :class="getStatusBadge(pengaduan.status).dot"></span>
                            {{ getStatusBadge(pengaduan.status).label }}
                        </span>
                    </div>
                </div>

                <!-- Status Progress Note -->
                <div class="px-6 py-3.5 bg-blue-50/60 border-b border-blue-100 text-xs text-blue-800 flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ getStatusBadge(pengaduan.status).desc }}</span>
                </div>

                <div class="p-6 sm:p-8 space-y-6">
                    <!-- Detail Informasi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm bg-gray-50 p-4 rounded-xl border border-gray-200">
                        <div>
                            <span class="text-xs text-gray-500 block">Warga Pelapor</span>
                            <span class="font-semibold text-gray-900">{{ pengaduan.penduduk?.nama_lengkap }}</span>
                            <span class="text-xs text-gray-500 block">({{ pengaduan.penduduk?.blok_rumah }})</span>
                        </div>
                        <div>
                            <span class="text-xs text-gray-500 block">Waktu Submit Laporan</span>
                            <span class="font-medium text-gray-900">{{ pengaduan.created_at }}</span>
                            <span class="text-xs text-gray-500 block">({{ pengaduan.created_at_human }})</span>
                        </div>
                    </div>

                    <!-- Judul & Deskripsi -->
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 mb-2">{{ pengaduan.judul_laporan }}</h2>
                        <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line bg-white p-4 rounded-xl border border-gray-200">
                            {{ pengaduan.deskripsi }}
                        </p>
                    </div>

                    <!-- Foto Bukti -->
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900 mb-2">Foto Bukti Lapangan:</h3>
                        <div class="relative inline-block cursor-pointer" @click="showFullImage = true">
                            <img
                                :src="pengaduan.foto_bukti_url"
                                alt="Foto Bukti"
                                class="h-48 w-auto rounded-xl object-cover border border-gray-300 shadow-xs hover:opacity-95 transition"
                            />
                            <div class="absolute bottom-2 right-2 bg-black/60 text-white text-xs px-2 py-1 rounded-md flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7" />
                                </svg>
                                <span>Perbesar</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tanggapan Resmi Pengurus RT -->
                    <div class="border-t border-gray-200 pt-6">
                        <h3 class="text-sm font-bold text-gray-900 mb-2 flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                            </svg>
                            Tanggapan Resmi Pengurus RT:
                        </h3>

                        <div
                            v-if="pengaduan.tanggapan_admin"
                            class="p-4 rounded-xl bg-blue-50/70 border border-blue-200 text-sm text-gray-800 whitespace-pre-line leading-relaxed"
                        >
                            {{ pengaduan.tanggapan_admin }}
                        </div>
                        <div
                            v-else
                            class="p-4 rounded-xl bg-gray-50 border border-dashed border-gray-300 text-xs text-gray-500 italic"
                        >
                            Belum ada catatan atau tanggapan tertulis dari pengurus. Pantau berkala halaman ini untuk update tindak lanjut berikutnya.
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Lightbox Modal Foto -->
        <div
            v-if="showFullImage && pengaduan?.foto_bukti_url"
            class="fixed inset-0 z-50 bg-black/80 flex items-center justify-center p-4"
            @click.self="showFullImage = false"
        >
            <div class="relative max-w-4xl max-h-[90vh]">
                <button
                    @click="showFullImage = false"
                    class="absolute -top-10 right-0 text-white hover:text-gray-300 text-sm font-bold flex items-center gap-1"
                >
                    <span>Tutup</span>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
                <img
                    :src="pengaduan.foto_bukti_url"
                    alt="Foto Ukuran Penuh"
                    class="rounded-xl max-h-[85vh] w-auto mx-auto object-contain shadow-2xl"
                />
            </div>
        </div>
    </div>
</template>
