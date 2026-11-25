<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';
import axios from 'axios';

const props = defineProps({
    rt: {
        type: Object,
        default: null,
    },
});

const form = useForm({
    nik: '',
    penduduk_id: null,
    judul_laporan: '',
    deskripsi: '',
    foto_bukti: null,
});

// NIK Verification State
const nikInput = ref('');
const isVerifying = ref(false);
const verificationError = ref(null);
const verifiedPenduduk = ref(null);

// File Upload Preview
const previewUrl = ref(null);
const cameraInput = ref(null);
const galleryInput = ref(null);
const fileError = ref(null);
const fileSizeMb = ref(null);

const checkNikUrl = computed(() => {
    return props.rt?.slug
        ? route('tenant.nik.check', props.rt.slug)
        : route('public.nik.check');
});

const submitUrl = computed(() => {
    return props.rt?.slug
        ? route('tenant.lapor.store', props.rt.slug)
        : route('public.lapor.store');
});

const handleNikInput = (e) => {
    // Hanya perbolehkan karakter angka & maksimal 16 digit
    const clean = e.target.value.replace(/\D/g, '').slice(0, 16);
    nikInput.value = clean;
    verificationError.value = null;

    // Otomatis verifikasi jika 16 digit telah lengkap diketik
    if (clean.length === 16) {
        verifyNik();
    }
};

const verifyNik = async () => {
    const nik = nikInput.value.trim();
    if (nik.length !== 16) {
        verificationError.value = 'NIK harus berjumlah 16 digit angka sesuai KTP.';
        return;
    }

    isVerifying.value = true;
    verificationError.value = null;

    try {
        const res = await axios.post(checkNikUrl.value, { nik });
        if (res.data.valid && res.data.penduduk) {
            verifiedPenduduk.value = res.data.penduduk;
            form.nik = nik;
            form.penduduk_id = res.data.penduduk.id;
        } else {
            throw new Error(res.data.message || 'NIK tidak terdaftar');
        }
    } catch (err) {
        verifiedPenduduk.value = null;
        form.nik = '';
        form.penduduk_id = null;
        if (err.response && err.response.data && err.response.data.message) {
            verificationError.value = err.response.data.message;
        } else {
            verificationError.value = `NIK tidak terdaftar sebagai warga di ${props.rt?.nama_rt || 'unit RT ini'}. Pastikan NIK Anda sesuai KTP terdata di RT.`;
        }
    } finally {
        isVerifying.value = false;
    }
};

const resetNik = () => {
    verifiedPenduduk.value = null;
    form.nik = '';
    form.penduduk_id = null;
    nikInput.value = '';
    verificationError.value = null;
};

const processFile = (file) => {
    fileError.value = null;
    if (!file) return;

    if (!['image/jpeg', 'image/png', 'image/webp', 'image/jpg'].includes(file.type)) {
        fileError.value = 'Format file harus foto (JPG, PNG, atau WEBP).';
        return;
    }

    if (file.size > 3 * 1024 * 1024) {
        fileError.value = 'Ukuran foto maksimal 3 MB. Coba pilih foto lain.';
        return;
    }

    form.foto_bukti = file;
    fileSizeMb.value = (file.size / (1024 * 1024)).toFixed(2);
    previewUrl.value = URL.createObjectURL(file);
};

const handleCameraChange = (e) => {
    processFile(e.target.files[0]);
};

const handleGalleryChange = (e) => {
    processFile(e.target.files[0]);
};

const removeFile = () => {
    form.foto_bukti = null;
    previewUrl.value = null;
    fileSizeMb.value = null;
    if (cameraInput.value) cameraInput.value.value = '';
    if (galleryInput.value) galleryInput.value.value = '';
};

const submit = () => {
    if (!verifiedPenduduk.value || !form.nik) {
        verificationError.value = 'Silakan verifikasi NIK Anda terlebih dahulu sebelum mengirim laporan.';
        window.scrollTo({ top: 0, behavior: 'smooth' });
        return;
    }

    form.post(submitUrl.value, {
        preserveScroll: true,
        onError: () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
};
</script>

<template>
    <Head :title="`Lapor Aduan - ${rt?.nama_rt || 'SEMAR'}`" />

    <div class="min-h-screen bg-sky-50/40 flex flex-col pb-24 sm:pb-12">
        <PublicNavbar :rt="rt" />

        <main class="flex-1 max-w-2xl w-full mx-auto px-4 py-5 sm:py-8 sm:px-6">
            <!-- Kop Identitas Wilayah RT Resmi (Mencegah Salah Sasaran) -->
            <div class="mb-5 bg-white border border-sky-100 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-100 text-sky-800 mb-1">
                        Portal Resmi Unit RT
                    </div>
                    <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight truncate">
                        {{ rt?.nama_rt || 'RT 14' }} &bull; {{ rt?.nama_rw || 'RW 03' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ rt?.kelurahan ? `Kelurahan ${rt.kelurahan}, Kecamatan ${rt.kecamatan}, ${rt.kota || rt.kabupaten_kota || ''}` : 'Sistem Informasi RT Terpadu' }}
                    </p>
                </div>
                <Link
                    :href="route('public.directory')"
                    class="text-xs font-bold text-sky-700 hover:text-sky-900 bg-sky-50 hover:bg-sky-100 border border-sky-200 px-3 py-2 rounded-xl transition text-center shrink-0"
                >
                    Pilih RT Lain
                </Link>
            </div>

            <!-- Header Lapor Title -->
            <div class="mb-6 text-center sm:text-left">
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Sampaikan Pengaduan Warga
                </h1>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Sampaikan kendala atau aspirasi lingkungan Anda langsung ke pengurus {{ rt?.nama_rt || 'RT' }}. Gunakan NIK Anda untuk verifikasi warga dan mencegah laporan spam.
                </p>
            </div>

            <!-- Form Wrapper Card -->
            <form @submit.prevent="submit" class="space-y-4 sm:space-y-6">
                <!-- LANGKAH 1: Identitas Warga via NIK (Anti-Spam) -->
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-sky-100 shadow-xs">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="w-6 h-6 rounded-full bg-sky-500 text-white font-bold text-xs flex items-center justify-center shrink-0">1</span>
                        <h2 class="text-base font-bold text-slate-900">Verifikasi NIK Warga (Anti-Spam)</h2>
                    </div>
                    <p class="text-xs text-slate-500 mb-4">
                        Masukkan 16 digit NIK sesuai e-KTP Anda untuk memvalidasi bahwa Anda adalah warga resmi terdaftar di {{ rt?.nama_rt || 'RT ini' }}.
                    </p>

                    <!-- Kartu Warga Terverifikasi -->
                    <div v-if="verifiedPenduduk" class="p-4 bg-emerald-50/80 border border-emerald-200 rounded-xl flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full bg-emerald-500 text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900 text-sm truncate">{{ verifiedPenduduk.nama_lengkap }}</span>
                                    <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 rounded-full shrink-0">Warga Terverifikasi</span>
                                </div>
                                <div class="text-xs text-slate-600 mt-0.5 truncate">
                                    <span class="font-mono text-slate-700">NIK: {{ verifiedPenduduk.nik_masked }}</span>
                                    <span class="mx-1 text-slate-300">&bull;</span>
                                    <span>{{ verifiedPenduduk.alamat_rumah || verifiedPenduduk.blok_rumah }}</span>
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="resetNik"
                            class="px-3 py-1.5 text-xs font-bold text-slate-600 hover:text-slate-800 bg-white border border-slate-200 rounded-lg shrink-0 shadow-2xs transition"
                        >
                            Ubah NIK
                        </button>
                    </div>

                    <!-- Input NIK -->
                    <div v-else class="space-y-3">
                        <div class="relative">
                            <input
                                type="tel"
                                inputmode="numeric"
                                maxlength="16"
                                :value="nikInput"
                                @input="handleNikInput"
                                @keyup.enter="verifyNik"
                                placeholder="Masukkan 16 digit NIK Anda (Contoh: 3471xxxxxxxxxxxx)"
                                class="w-full px-4 py-3.5 pr-28 rounded-xl border border-sky-200 text-base sm:text-sm font-mono tracking-wider focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition shadow-2xs"
                                :class="{ 'border-rose-500 ring-rose-200': verificationError || form.errors.nik }"
                            />

                            <!-- Tombol Verifikasi di dalam Input -->
                            <div class="absolute right-2 top-2 bottom-2 flex items-center">
                                <button
                                    type="button"
                                    @click="verifyNik"
                                    :disabled="isVerifying || nikInput.length < 16"
                                    class="h-full px-3.5 rounded-lg bg-sky-500 hover:bg-sky-600 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-bold transition flex items-center gap-1.5 shadow-xs"
                                >
                                    <div v-if="isVerifying" class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                                    <span>{{ isVerifying ? 'Cek...' : 'Verifikasi' }}</span>
                                </button>
                            </div>
                        </div>

                        <!-- Info Keamanan & Penghitung Digit -->
                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                            <span class="flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-sky-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                Kerahasiaan NIK dijamin & hanya dicocokkan dengan basis data RT.
                            </span>
                            <span :class="nikInput.length === 16 ? 'text-emerald-600 font-bold' : 'text-slate-400 font-mono'">
                                {{ nikInput.length }}/16 digit
                            </span>
                        </div>

                        <!-- Pesan Error Verifikasi -->
                        <div v-if="verificationError" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div>
                                <div class="font-bold text-rose-800">Verifikasi NIK Gagal</div>
                                <div class="mt-0.5 leading-relaxed">{{ verificationError }}</div>
                            </div>
                        </div>

                        <p v-if="form.errors.nik" class="text-xs text-rose-600 font-semibold">
                            {{ form.errors.nik }}
                        </p>
                    </div>
                </div>

                <!-- LANGKAH 2: Rincian Aduan -->
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-sky-100 shadow-xs space-y-4">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="w-6 h-6 rounded-full bg-sky-500 text-white font-bold text-xs flex items-center justify-center shrink-0">2</span>
                        <h2 class="text-base font-bold text-slate-900">Rincian Pengaduan</h2>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul Singkat Masalah</label>
                        <input
                            type="text"
                            v-model="form.judul_laporan"
                            placeholder="Contoh: Lampu jalan depan Blok B padam"
                            class="w-full px-4 py-3 rounded-xl border border-sky-200 text-base sm:text-sm focus:ring-2 focus:ring-sky-500 shadow-2xs"
                            :class="{ 'border-rose-500': form.errors.judul_laporan }"
                        />
                        <p v-if="form.errors.judul_laporan" class="mt-1 text-xs text-rose-600 font-semibold">
                            {{ form.errors.judul_laporan }}
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Lengkap & Lokasi</label>
                        <textarea
                            v-model="form.deskripsi"
                            rows="4"
                            placeholder="Jelaskan secara jelas masalahnya dan lokasi spesifik agar pengurus dapat segera mengecek ke lokasi..."
                            class="w-full px-4 py-3 rounded-xl border border-sky-200 text-base sm:text-sm focus:ring-2 focus:ring-sky-500 shadow-2xs"
                            :class="{ 'border-rose-500': form.errors.deskripsi }"
                        ></textarea>
                        <p v-if="form.errors.deskripsi" class="mt-1 text-xs text-rose-600 font-semibold">
                            {{ form.errors.deskripsi }}
                        </p>
                    </div>
                </div>

                <!-- LANGKAH 3: Foto Bukti Lapangan -->
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-sky-100 shadow-xs">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="w-6 h-6 rounded-full bg-sky-500 text-white font-bold text-xs flex items-center justify-center shrink-0">3</span>
                        <h2 class="text-base font-bold text-slate-900">Lampirkan Foto Bukti</h2>
                    </div>
                    <p class="text-xs text-slate-500 mb-4">Foto wajib dilampirkan agar pengurus RT dapat memverifikasi kondisi lapangan (Maks. 3MB).</p>

                    <!-- Preview Jika Ada File -->
                    <div v-if="previewUrl" class="space-y-3">
                        <div class="relative rounded-2xl overflow-hidden border border-sky-100 bg-sky-50/60 aspect-video sm:aspect-auto sm:max-h-64 flex items-center justify-center">
                            <img :src="previewUrl" alt="Bukti Foto" class="max-h-64 w-full object-contain" />
                            <div class="absolute top-2 right-2 bg-white/90 backdrop-blur-xs text-slate-800 text-[11px] font-mono px-2 py-0.5 rounded-md border border-sky-200 shadow-xs">
                                {{ fileSizeMb }} MB
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="removeFile"
                            class="w-full py-2.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-700 text-xs font-bold hover:bg-rose-100 transition text-center"
                        >
                            Ganti / Hapus Foto
                        </button>
                    </div>

                    <!-- Pilihan Tombol Kamera vs Galeri (Mobile Friendly) -->
                    <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <!-- Tombol Kamera Langsung -->
                        <button
                            type="button"
                            @click="cameraInput?.click()"
                            class="p-4 rounded-xl border-2 border-dashed border-sky-300 hover:border-sky-500 bg-sky-50/60 hover:bg-sky-100/60 text-sky-700 font-bold text-sm transition flex flex-col items-center justify-center gap-2 group min-h-[90px]"
                        >
                            <span class="w-8 h-8 rounded-full bg-sky-500 text-white flex items-center justify-center font-bold text-xs">Foto</span>
                            <span>Ambil Kamera HP</span>
                        </button>

                        <!-- Tombol Pilih Galeri -->
                        <button
                            type="button"
                            @click="galleryInput?.click()"
                            class="p-4 rounded-xl border-2 border-dashed border-sky-200 hover:border-sky-400 bg-white hover:bg-sky-50/70 text-sky-800 font-bold text-sm transition flex flex-col items-center justify-center gap-2 group min-h-[90px]"
                        >
                            <span class="w-8 h-8 rounded-full bg-sky-600 text-white flex items-center justify-center font-bold text-xs">Galeri</span>
                            <span>Pilih dari Galeri</span>
                        </button>
                    </div>

                    <!-- Hidden Inputs -->
                    <input
                        ref="cameraInput"
                        type="file"
                        accept="image/*"
                        capture="environment"
                        @change="handleCameraChange"
                        class="hidden"
                    />
                    <input
                        ref="galleryInput"
                        type="file"
                        accept="image/*"
                        @change="handleGalleryChange"
                        class="hidden"
                    />

                    <p v-if="fileError" class="mt-2 text-xs text-rose-600 font-semibold">{{ fileError }}</p>
                    <p v-if="form.errors.foto_bukti" class="mt-2 text-xs text-rose-600 font-semibold">{{ form.errors.foto_bukti }}</p>
                </div>

                <!-- Desktop Action Button -->
                <div class="hidden sm:block">
                    <button
                        type="submit"
                        :disabled="form.processing || !verifiedPenduduk || !form.nik"
                        class="w-full py-4 rounded-2xl bg-sky-500 hover:bg-sky-600 disabled:opacity-50 disabled:cursor-not-allowed text-white font-extrabold text-base shadow-md transition flex items-center justify-center gap-2"
                    >
                        <div v-if="form.processing" class="w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                        <span>{{ form.processing ? 'Sedang Mengirim Laporan...' : (verifiedPenduduk ? 'Kirim Laporan Pengaduan' : 'Verifikasi NIK Anda Terlebih Dahulu') }}</span>
                    </button>
                </div>

                <!-- Mobile Sticky Bottom Action Bar -->
                <div class="sm:hidden fixed bottom-0 left-0 right-0 p-3 bg-white/95 backdrop-blur-md border-t border-sky-100 z-30 shadow-lg">
                    <button
                        type="submit"
                        :disabled="form.processing || !verifiedPenduduk || !form.nik"
                        class="w-full py-3.5 rounded-xl bg-sky-500 hover:bg-sky-600 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2"
                    >
                        <div v-if="form.processing" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                        <span>{{ form.processing ? 'Mengirim...' : (verifiedPenduduk ? 'Kirim Laporan Pengaduan' : 'Verifikasi NIK Anda Terlebih Dahulu') }}</span>
                    </button>
                </div>
            </form>
        </main>
    </div>
</template>
