<script setup>
import { ref, computed } from 'vue';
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
                bg: 'bg-amber-100 text-amber-900 border-amber-300',
                dot: 'bg-amber-500',
                label: 'Menunggu Verifikasi',
                desc: 'Laporan telah masuk ke sistem dan dalam antrian pemeriksaan oleh pengurus RT.',
            };
        case 'Diproses':
            return {
                bg: 'bg-sky-100 text-sky-800 border-sky-300',
                dot: 'bg-sky-500',
                label: 'Sedang Diproses',
                desc: 'Pengurus RT sedang menindaklanjuti atau berkoordinasi untuk penanganan di lapangan.',
            };
        case 'Selesai':
            return {
                bg: 'bg-emerald-100 text-emerald-900 border-emerald-300',
                dot: 'bg-emerald-600',
                label: 'Selesai Ditangani',
                desc: 'Tindakan penanganan aduan telah selesai dikerjakan oleh tim lingkungan RT.',
            };
        case 'Ditolak':
            return {
                bg: 'bg-rose-100 text-rose-900 border-rose-300',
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

const whatsappShareUrl = computed(() => {
    if (!props.pengaduan) return '#';

    const p = props.pengaduan;
    const text = encodeURIComponent(
        `*RESI ADUAN RUKUNIN RT 02/03*\n\n` +
        `Tracking ID: *${p.tracking_id}*\n` +
        `Pelapor: ${p.penduduk?.nama_lengkap} (${p.penduduk?.alamat_rumah || p.penduduk?.blok_rumah})\n` +
        `Judul: ${p.judul_laporan}\n` +
        `Status: *${p.status}*\n\n` +
        `Lacak status resmi di:\n${window.location.origin}/tracking/${p.tracking_id}`
    );

    return `https://wa.me/?text=${text}`;
});
</script>

<template>
    <Head title="Pelacakan Resi - Rukunin RT 02/03" />

    <div class="min-h-screen bg-sky-50/40 flex flex-col pb-16">
        <PublicNavbar />

        <main class="flex-1 max-w-2xl w-full mx-auto px-4 py-5 sm:py-8 sm:px-6">
            <!-- Flash Message Banner -->
            <div
                v-if="$page.props.flash?.success"
                class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3 shadow-xs"
            >
                <div class="w-7 h-7 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                    ✓
                </div>
                <div>
                    <div class="text-sm font-bold">Laporan Anda Berhasil Terkirim!</div>
                    <div class="text-xs text-emerald-700 mt-0.5">{{ $page.props.flash.success }}</div>
                </div>
            </div>

            <!-- Search Bar Card -->
            <div class="bg-white rounded-2xl p-4 sm:p-6 border border-sky-100 shadow-xs mb-5">
                <h1 class="text-xl font-bold text-slate-900 mb-1">Cek Status Laporan Warga</h1>
                <p class="text-xs text-slate-500 mb-4">
                    Ketik nomor Tracking ID yang tertera pada resi aduan Anda.
                </p>

                <form @submit.prevent="handleSearch" class="flex flex-col sm:flex-row gap-2.5">
                    <div class="relative flex-1">
                        <input
                            type="text"
                            v-model="inputId"
                            placeholder="Contoh: RT-2611-ABCD"
                            class="w-full uppercase font-mono font-bold tracking-wider px-4 py-3 rounded-xl border border-sky-200 text-base sm:text-sm focus:ring-2 focus:ring-sky-500 shadow-2xs"
                        />
                    </div>
                    <button
                        type="submit"
                        class="w-full sm:w-auto px-6 py-3 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-sm shadow-xs transition flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span>Cari Resi</span>
                    </button>
                </form>
            </div>

            <!-- Not Found State -->
            <div v-if="notFound" class="bg-white rounded-2xl border border-dashed border-rose-300 p-8 text-center shadow-xs">
                <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 mx-auto flex items-center justify-center mb-3">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900">Nomor Resi Tidak Ditemukan</h3>
                <p class="mt-1 text-xs text-slate-500 max-w-sm mx-auto">
                    Resi <span class="font-mono font-bold text-rose-600">{{ searchQuery }}</span> tidak terdaftar di sistem kami. Mohon cek kembali ejaan huruf pada resi Anda.
                </p>
                <div class="mt-5">
                    <Link :href="route('public.lapor.index')" class="text-xs font-bold text-sky-600 hover:text-sky-700">
                        &larr; Buat Aduan Baru
                    </Link>
                </div>
            </div>

            <!-- E-RECEIPT CARD (Found State) -->
            <div v-else-if="pengaduan" class="bg-white rounded-3xl border border-sky-100 shadow-md overflow-hidden">
                <!-- E-Receipt Top Notch -->
                <div class="bg-gradient-to-r from-sky-500 to-sky-600 text-white p-5 sm:p-6 text-center relative shadow-xs">
                    <span class="text-[11px] font-bold tracking-widest uppercase opacity-90 block mb-1">
                        BUKTI RESI RESMI RUKUNIN RT 02/03
                    </span>
                    <div class="font-mono text-2xl sm:text-3xl font-black tracking-widest my-1">
                        {{ pengaduan.tracking_id }}
                    </div>
                    <div class="text-xs opacity-90">
                        Diserahkan pada {{ pengaduan.created_at }} ({{ pengaduan.created_at_human }})
                    </div>
                </div>

                <!-- Status Banner Strip -->
                <div class="p-4 sm:p-5 border-b border-sky-100 bg-sky-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Status Penanganan</span>
                        <div class="text-xs text-slate-600 mt-0.5">{{ getStatusBadge(pengaduan.status).desc }}</div>
                    </div>
                    <div>
                        <span
                            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-black border inline-flex items-center gap-2 shadow-2xs"
                            :class="getStatusBadge(pengaduan.status).bg"
                        >
                            <span class="w-2.5 h-2.5 rounded-full" :class="getStatusBadge(pengaduan.status).dot"></span>
                            {{ getStatusBadge(pengaduan.status).label }}
                        </span>
                    </div>
                </div>

                <!-- Receipt Body Content -->
                <div class="p-5 sm:p-6 space-y-5">
                    <!-- Data Warga Pelapor -->
                    <div class="p-3.5 bg-sky-50/60 rounded-2xl border border-sky-100 flex items-center justify-between gap-3 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[11px]">Nama Warga Pelapor:</span>
                            <span class="font-bold text-slate-900 text-sm">{{ pengaduan.penduduk?.nama_lengkap }}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-slate-400 block text-[11px]">Alamat Rumah:</span>
                            <span class="font-bold text-sky-700">{{ pengaduan.penduduk?.alamat_rumah || pengaduan.penduduk?.blok_rumah }}</span>
                        </div>
                    </div>

                    <!-- Judul & Deskripsi -->
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1">
                            Masalah yang Dilaporkan:
                        </span>
                        <h3 class="text-base font-extrabold text-slate-900 mb-2">{{ pengaduan.judul_laporan }}</h3>
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed bg-sky-50/40 p-3.5 rounded-xl border border-sky-100 whitespace-pre-line">
                            {{ pengaduan.deskripsi }}
                        </p>
                    </div>

                    <!-- Foto Bukti Lapangan -->
                    <div>
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">
                            Foto Bukti Warga:
                        </span>
                        <div class="relative inline-block cursor-pointer group" @click="showFullImage = true">
                            <img
                                :src="pengaduan.foto_bukti_url"
                                alt="Foto Bukti"
                                class="h-44 w-auto rounded-2xl object-cover border border-sky-100 shadow-2xs group-hover:opacity-90 transition"
                            />
                            <div class="absolute bottom-2 right-2 bg-white/95 backdrop-blur-xs text-slate-800 text-[11px] font-medium px-2.5 py-1 rounded-lg border border-sky-200 flex items-center gap-1 shadow-sm">
                                🔍 Klik Perbesar
                            </div>
                        </div>
                    </div>

                    <!-- Tanggapan Resmi Pengurus RT -->
                    <div class="border-t border-dashed border-sky-100 pt-4">
                        <span class="text-[11px] font-bold text-sky-700 uppercase tracking-wider block mb-1.5 flex items-center gap-1.5">
                            <span>💬</span>
                            <span>Tanggapan Resmi Pengurus RT:</span>
                        </span>

                        <div
                            v-if="pengaduan.tanggapan_admin"
                            class="p-4 rounded-2xl bg-sky-50/80 border border-sky-200 text-xs sm:text-sm text-slate-900 whitespace-pre-line leading-relaxed font-medium"
                        >
                            {{ pengaduan.tanggapan_admin }}
                        </div>
                        <div
                            v-else
                            class="p-4 rounded-2xl bg-sky-50/30 border border-dashed border-sky-200 text-xs text-slate-500 italic"
                        >
                            Pengurus RT belum menambahkan catatan tanggapan tertulis. Cek berkala halaman ini untuk update tindak lanjut berikutnya.
                        </div>
                    </div>

                    <!-- Action Sharing Buttons (Mobile Friendly) -->
                    <div class="pt-2 border-t border-sky-100 flex flex-col sm:flex-row gap-2.5">
                        <!-- Tombol Salin Resi -->
                        <button
                            type="button"
                            @click="copyTrackingId(pengaduan.tracking_id)"
                            class="flex-1 py-3 px-4 rounded-xl border border-sky-200 hover:bg-sky-50 text-sky-800 text-xs font-bold transition flex items-center justify-center gap-2 shadow-2xs"
                        >
                            <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span>{{ copied ? 'Nomor Resi Berhasil Disalin!' : 'Salin Kode Resi' }}</span>
                        </button>

                        <!-- Tombol Kirim ke WhatsApp -->
                        <a
                            :href="whatsappShareUrl"
                            target="_blank"
                            class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition flex items-center justify-center gap-2 shadow-xs"
                        >
                            <span class="text-sm">📱</span>
                            <span>Bagikan ke WhatsApp</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>

        <!-- Lightbox Modal Foto Penuh -->
        <div
            v-if="showFullImage && pengaduan?.foto_bukti_url"
            class="fixed inset-0 z-50 bg-white/95 backdrop-blur-md flex items-center justify-center p-4"
            @click.self="showFullImage = false"
        >
            <div class="relative max-w-3xl max-h-[90vh]">
                <button
                    @click="showFullImage = false"
                    class="absolute -top-11 right-0 text-slate-700 hover:text-slate-900 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-xs text-xs font-bold flex items-center gap-1 transition"
                >
                    ✕ Tutup Foto
                </button>
                <img
                    :src="pengaduan.foto_bukti_url"
                    alt="Foto Ukuran Penuh"
                    class="rounded-2xl max-h-[80vh] w-auto mx-auto object-contain shadow-xl border border-sky-100"
                />
            </div>
        </div>
    </div>
</template>
