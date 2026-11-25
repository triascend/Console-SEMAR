<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';

const props = defineProps({
    rt: {
        type: Object,
        default: null,
    },
    pengaduan: {
        type: Object,
        default: null,
    },
    searchQuery: {
        type: String,
        default: '',
    },
    notFound: {
        type: Boolean,
        default: false,
    },
});

const inputId = ref(props.searchQuery || '');
const copied = ref(false);
const showFullImage = ref(false);

const handleSearch = () => {
    const cleanId = inputId.value.trim().toUpperCase();
    if (!cleanId) return;

    if (props.rt?.slug) {
        router.visit(route('tenant.tracking.show', { rt: props.rt.slug, tracking_id: cleanId }));
    } else {
        router.visit(route('public.tracking.show', cleanId));
    }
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
                label: 'Menunggu Verifikasi',
                desc: 'Laporan telah masuk ke sistem dan dalam antrian pemeriksaan oleh pengurus RT.',
            };
        case 'Diproses':
            return {
                bg: 'bg-sky-100 text-sky-800 border-sky-300',
                label: 'Sedang Diproses',
                desc: 'Pengurus RT sedang menindaklanjuti atau berkoordinasi untuk penanganan di lapangan.',
            };
        case 'Selesai':
            return {
                bg: 'bg-emerald-100 text-emerald-900 border-emerald-300',
                label: 'Selesai Ditangani',
                desc: 'Tindakan penanganan aduan telah selesai dikerjakan oleh tim lingkungan RT.',
            };
        case 'Ditolak':
            return {
                bg: 'bg-rose-100 text-rose-900 border-rose-300',
                label: 'Laporan Ditolak',
                desc: 'Laporan tidak dapat diproses atau di luar wewenang kepengurusan RT.',
            };
        default:
            return {
                bg: 'bg-gray-100 text-gray-800 border-gray-300',
                label: status,
                desc: '',
            };
    }
};

const whatsappShareUrl = computed(() => {
    if (!props.pengaduan) return '#';

    const p = props.pengaduan;
    const rtName = props.rt?.nama_rt || 'SEMAR';
    const trackingPath = props.rt?.slug ? `/${props.rt.slug}/tracking/${p.tracking_id}` : `/tracking/${p.tracking_id}`;
    const text = encodeURIComponent(
        `*RESI ADUAN ${rtName}*\n\n` +
        `Tracking ID: *${p.tracking_id}*\n` +
        `Pelapor: ${p.penduduk?.nama_lengkap} (${p.penduduk?.alamat_rumah || p.penduduk?.blok_rumah || 'Warga'})\n` +
        `Judul: ${p.judul_laporan}\n` +
        `Status: *${p.status}*\n\n` +
        `Lacak status resmi di:\n${window.location.origin}${trackingPath}`
    );

    return `https://wa.me/?text=${text}`;
});
</script>

<template>
    <Head :title="`Pelacakan Resi - ${rt?.nama_rt || 'SEMAR'}`" />

    <div class="min-h-screen bg-sky-50/40 flex flex-col pb-16">
        <PublicNavbar :rt="rt" />

        <main class="flex-1 max-w-2xl w-full mx-auto px-4 py-5 sm:py-8 sm:px-6">
            <!-- Kop Identitas Wilayah RT -->
            <div v-if="rt" class="mb-5 bg-white border border-sky-100 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="text-[11px] font-bold text-sky-600 uppercase tracking-wider">Unit RT Terpilih</div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight truncate">
                        {{ rt.nama_rt }} &bull; {{ rt.nama_rw }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        {{ [rt.kelurahan ? 'Kel. ' + rt.kelurahan : null, rt.kecamatan ? 'Kec. ' + rt.kecamatan : null, rt.kota || rt.kabupaten_kota].filter(Boolean).join(', ') }}
                    </p>
                </div>
                <Link
                    :href="route('public.directory')"
                    class="text-xs font-bold text-sky-700 hover:text-sky-900 bg-sky-50 hover:bg-sky-100 border border-sky-200 px-3 py-2 rounded-xl transition text-center shrink-0"
                >
                    Pilih RT Lain
                </Link>
            </div>

            <!-- Flash Message Banner -->
            <div
                v-if="$page.props.flash?.success"
                class="mb-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-start gap-3 shadow-xs"
            >
                <div class="w-6 h-6 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">
                    OK
                </div>
                <div>
                    <h3 class="font-bold text-sm">Laporan Berhasil Terkirim!</h3>
                    <p class="text-xs mt-0.5 text-emerald-700 leading-relaxed">{{ $page.props.flash.success }}</p>
                </div>
            </div>

            <!-- Search Card -->
            <div class="bg-white rounded-2xl p-5 sm:p-6 border border-sky-100 shadow-xs mb-6">
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight mb-1">
                    Lacak Status Resi Pengaduan
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 mb-4 leading-relaxed">
                    Masukkan Tracking ID yang Anda peroleh saat membuat aduan untuk memantau progres penanganan di unit {{ rt?.nama_rt || 'RT' }}.
                </p>

                <form @submit.prevent="handleSearch" class="flex flex-col sm:flex-row gap-2.5">
                    <input
                        type="text"
                        v-model="inputId"
                        placeholder="Contoh: RT-2611-ABCD"
                        class="flex-1 px-4 py-3 rounded-xl border border-sky-200 uppercase font-mono text-base sm:text-sm tracking-wider focus:ring-2 focus:ring-sky-500"
                    />
                    <button
                        type="submit"
                        class="px-6 py-3 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-sm shadow-xs transition"
                    >
                        Cari Resi
                    </button>
                </form>
            </div>

            <!-- Not Found State -->
            <div v-if="notFound" class="bg-white rounded-2xl p-8 border border-rose-200 text-center shadow-xs">
                <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 font-black text-lg mx-auto flex items-center justify-center mb-3">
                    !
                </div>
                <h3 class="font-black text-slate-900 text-base mb-1">Resi Tidak Ditemukan</h3>
                <p class="text-xs text-slate-600 max-w-sm mx-auto leading-relaxed">
                    Nomor resi <span class="font-mono font-bold text-rose-600">{{ searchQuery }}</span> tidak ditemukan di unit {{ rt?.nama_rt || 'RT' }}. Mohon periksa kembali resi Anda.
                </p>
            </div>

            <!-- Detail Result Card -->
            <div v-if="pengaduan" class="space-y-4">
                <!-- Status Main Card -->
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-sky-100 shadow-xs">
                    <!-- Tracking ID Header -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-sky-100">
                        <div>
                            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Tracking ID Resi</span>
                            <span class="font-mono text-lg font-black text-sky-700 tracking-wider">
                                {{ pengaduan.tracking_id }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="copyTrackingId(pengaduan.tracking_id)"
                                class="px-3 py-1.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-700 text-xs font-bold hover:bg-sky-100 transition"
                            >
                                {{ copied ? 'Tersalin' : 'Salin Resi' }}
                            </button>
                            <a
                                :href="whatsappShareUrl"
                                target="_blank"
                                rel="noopener"
                                class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition"
                            >
                                Bagikan ke WA
                            </a>
                        </div>
                    </div>

                    <!-- Status Hero Badge -->
                    <div class="py-4">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-2">Status Penanganan</span>
                        <div
                            class="p-4 rounded-xl border flex flex-col gap-1"
                            :class="getStatusBadge(pengaduan.status).bg"
                        >
                            <span class="font-black text-base">{{ getStatusBadge(pengaduan.status).label }}</span>
                            <p class="text-xs leading-relaxed opacity-90">{{ getStatusBadge(pengaduan.status).desc }}</p>
                        </div>
                    </div>

                    <!-- Tanggapan Admin Card -->
                    <div v-if="pengaduan.tanggapan_admin" class="mt-2 p-4 rounded-xl bg-sky-50/70 border border-sky-200">
                        <div class="text-xs font-bold text-sky-900 mb-1">Catatan Pengurus RT:</div>
                        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ pengaduan.tanggapan_admin }}</p>
                    </div>

                    <!-- Laporan Information -->
                    <div class="mt-5 space-y-3 pt-4 border-t border-sky-100">
                        <div>
                            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Pelapor</span>
                            <div class="text-sm font-bold text-slate-800">
                                {{ pengaduan.penduduk?.nama_lengkap || 'Warga' }}
                                <span class="font-normal text-xs text-slate-500">
                                    ({{ pengaduan.penduduk?.alamat_rumah || pengaduan.penduduk?.blok_rumah || 'Warga RT' }})
                                </span>
                            </div>
                        </div>

                        <div>
                            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Judul Laporan</span>
                            <div class="text-sm font-black text-slate-900">{{ pengaduan.judul_laporan }}</div>
                        </div>

                        <div>
                            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Deskripsi & Lokasi</span>
                            <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line mt-0.5">{{ pengaduan.deskripsi }}</p>
                        </div>

                        <div>
                            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block">Waktu Dikirim</span>
                            <div class="text-xs text-slate-600">{{ pengaduan.created_at_formatted }}</div>
                        </div>
                    </div>

                    <!-- Foto Bukti -->
                    <div v-if="pengaduan.foto_bukti_url" class="mt-5 pt-4 border-t border-sky-100">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider block mb-2">Foto Bukti Lampiran</span>
                        <div class="rounded-xl overflow-hidden border border-sky-100 bg-sky-50/50 max-h-72 flex items-center justify-center">
                            <img
                                :src="pengaduan.foto_bukti_url"
                                alt="Foto Bukti Aduan"
                                class="max-h-72 w-full object-contain cursor-pointer"
                                @click="showFullImage = true"
                            />
                        </div>
                    </div>
                </div>

                <!-- Back to Form Button -->
                <div class="text-center pt-2">
                    <Link
                        :href="rt?.slug ? route('tenant.lapor.index', rt.slug) : route('public.lapor.index')"
                        class="inline-block px-5 py-2.5 rounded-xl border border-sky-200 bg-white hover:bg-sky-50 text-sky-700 text-xs font-bold transition shadow-xs"
                    >
                        Buat Laporan Baru
                    </Link>
                </div>
            </div>
        </main>

        <!-- Lightbox Modal Foto -->
        <div
            v-if="showFullImage && pengaduan?.foto_bukti_url"
            class="fixed inset-0 z-50 bg-white/95 backdrop-blur-md flex items-center justify-center p-4"
            @click.self="showFullImage = false"
        >
            <div class="relative max-w-3xl max-h-[90vh]">
                <button
                    @click="showFullImage = false"
                    class="absolute -top-11 right-0 text-slate-700 hover:text-slate-900 bg-white border border-slate-200 px-3 py-1.5 rounded-xl shadow-xs text-xs font-bold transition"
                >
                    Tutup Foto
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