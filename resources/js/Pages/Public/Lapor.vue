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
    penduduk_id: null,
    judul_laporan: '',
    deskripsi: '',
    foto_bukti: null,
});

// Autocomplete State
const searchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);
const showDropdown = ref(false);
const selectedPenduduk = ref(null);
let debounceTimer = null;

// File Upload Preview
const previewUrl = ref(null);
const cameraInput = ref(null);
const galleryInput = ref(null);
const fileError = ref(null);
const fileSizeMb = ref(null);

const searchUrl = computed(() => {
    return props.rt?.slug
        ? route('tenant.penduduk.search', props.rt.slug)
        : route('public.penduduk.search');
});

const submitUrl = computed(() => {
    return props.rt?.slug
        ? route('tenant.lapor.store', props.rt.slug)
        : route('public.lapor.store');
});

const handleSearch = () => {
    clearTimeout(debounceTimer);
    const query = searchQuery.value.trim();

    if (query.length < 2) {
        searchResults.value = [];
        showDropdown.value = false;
        return;
    }

    isSearching.value = true;
    debounceTimer = setTimeout(async () => {
        try {
            const res = await axios.get(searchUrl.value, {
                params: { q: query },
            });
            searchResults.value = res.data;
            showDropdown.value = true;
        } catch (err) {
            console.error('Failed to search penduduk', err);
        } finally {
            isSearching.value = false;
        }
    }, 300);
};

const selectPenduduk = (person) => {
    selectedPenduduk.value = person;
    form.penduduk_id = person.id;
    searchQuery.value = person.nama_lengkap;
    showDropdown.value = false;
};

const clearSelectedPenduduk = () => {
    selectedPenduduk.value = null;
    form.penduduk_id = null;
    searchQuery.value = '';
    searchResults.value = [];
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
    form.post(submitUrl.value, {
        preserveScroll: true,
        onError: () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
};
</script>

<template>
    <Head :title="`Lapor Aduan - ${rt?.nama_rt || 'Gria'}`" />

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
                        {{ rt?.nama_rt || 'RT 14' }} &bull; {{ rt?.nama_lingkungan || 'Lingkungan Warga' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ rt?.kelurahan ? `Kelurahan ${rt.kelurahan}, Kecamatan ${rt.kecamatan}, ${rt.kabupaten_kota}` : 'Sistem Informasi RT Terpadu' }}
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
                    Sampaikan kendala atau aspirasi lingkungan Anda langsung ke pengurus {{ rt?.nama_rt || 'RT' }}. Tidak perlu registrasi akun, cukup pilih nama Anda di bawah.
                </p>
            </div>

            <!-- Form Wrapper Card -->
            <form @submit.prevent="submit" class="space-y-4 sm:space-y-6">
                <!-- LANGKAH 1: Identitas Warga -->
                <div class="bg-white rounded-2xl p-5 sm:p-6 border border-sky-100 shadow-xs">
                    <div class="flex items-center gap-2 mb-3">
                        <span class="w-6 h-6 rounded-full bg-sky-500 text-white font-bold text-xs flex items-center justify-center shrink-0">1</span>
                        <h2 class="text-base font-bold text-slate-900">Nama Anda (Warga {{ rt?.nama_rt || 'RT' }})</h2>
                    </div>

                    <!-- Selected Warga Card -->
                    <div v-if="selectedPenduduk" class="p-3.5 bg-sky-50/80 border border-sky-200 rounded-xl flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-sky-500 text-white font-bold text-xs flex items-center justify-center shrink-0 shadow-xs">
                                OK
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 text-sm truncate">{{ selectedPenduduk.nama_lengkap }}</div>
                                <div class="text-xs text-sky-700 font-semibold truncate">{{ selectedPenduduk.alamat_rumah || selectedPenduduk.blok_rumah }}</div>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="clearSelectedPenduduk"
                            class="px-3 py-1.5 text-xs font-bold text-rose-600 hover:text-rose-800 bg-white border border-rose-200 rounded-lg shrink-0 shadow-2xs transition"
                        >
                            Ubah
                        </button>
                    </div>

                    <!-- Search Input -->
                    <div v-else class="relative">
                        <input
                            type="text"
                            v-model="searchQuery"
                            @input="handleSearch"
                            placeholder="Ketik minimal 2 huruf nama Anda..."
                            class="w-full px-4 py-3.5 rounded-xl border border-sky-200 text-base sm:text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition shadow-2xs"
                            :class="{ 'border-rose-500': form.errors.penduduk_id }"
                        />

                        <!-- Loading Spinner -->
                        <div v-if="isSearching" class="absolute right-3.5 top-3.5">
                            <div class="w-5 h-5 border-2 border-sky-500 border-t-transparent rounded-full animate-spin"></div>
                        </div>

                        <!-- Dropdown Autocomplete -->
                        <div
                            v-if="showDropdown && searchResults.length > 0"
                            class="absolute left-0 right-0 mt-1.5 bg-white border border-sky-100 rounded-2xl shadow-xl z-30 max-h-64 overflow-y-auto divide-y divide-sky-50"
                        >
                            <button
                                type="button"
                                v-for="person in searchResults"
                                :key="person.id"
                                @click="selectPenduduk(person)"
                                class="w-full text-left p-3.5 hover:bg-sky-50 transition flex items-center justify-between gap-2"
                            >
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 text-sm truncate">{{ person.nama_lengkap }}</div>
                                    <div class="text-xs text-slate-500 truncate">{{ person.alamat_rumah || person.blok_rumah }}</div>
                                </div>
                                <span class="px-2.5 py-1 text-xs font-bold text-sky-700 bg-sky-100 rounded-lg shrink-0">
                                    Pilih
                                </span>
                            </button>
                        </div>

                        <!-- Not found hint -->
                        <div
                            v-if="showDropdown && searchResults.length === 0 && !isSearching && searchQuery.length >= 2"
                            class="absolute left-0 right-0 mt-1.5 bg-white border border-sky-100 rounded-2xl p-4 shadow-xl z-30 text-center text-xs text-slate-500"
                        >
                            Nama tidak terdaftar di {{ rt?.nama_rt || 'RT ini' }}. Pastikan Anda membuka portal RT yang sesuai.
                        </div>
                    </div>

                    <p v-if="form.errors.penduduk_id" class="mt-2 text-xs text-rose-600 font-semibold">
                        {{ form.errors.penduduk_id }}
                    </p>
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
                        :disabled="form.processing || !form.penduduk_id"
                        class="w-full py-4 rounded-2xl bg-sky-500 hover:bg-sky-600 disabled:opacity-50 text-white font-extrabold text-base shadow-md transition flex items-center justify-center gap-2"
                    >
                        <div v-if="form.processing" class="w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                        <span>{{ form.processing ? 'Sedang Mengirim Laporan...' : 'Kirim Laporan Pengaduan' }}</span>
                    </button>
                </div>

                <!-- Mobile Sticky Bottom Action Bar -->
                <div class="sm:hidden fixed bottom-0 left-0 right-0 p-3 bg-white/95 backdrop-blur-md border-t border-sky-100 z-30 shadow-lg">
                    <button
                        type="submit"
                        :disabled="form.processing || !form.penduduk_id"
                        class="w-full py-3.5 rounded-xl bg-sky-500 hover:bg-sky-600 disabled:opacity-50 text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2"
                    >
                        <div v-if="form.processing" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                        <span>{{ form.processing ? 'Mengirim...' : (form.penduduk_id ? 'Kirim Laporan Pengaduan' : 'Pilih Nama Anda Dulu') }}</span>
                    </button>
                </div>
            </form>
        </main>
    </div>
</template>
