<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';
import axios from 'axios';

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
const fileInput = ref(null);
const fileError = ref(null);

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
            const res = await axios.get(route('public.penduduk.search'), {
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

const handleFileChange = (e) => {
    const file = e.target.files[0];
    fileError.value = null;

    if (!file) return;

    if (!['image/jpeg', 'image/png', 'image/webp', 'image/jpg'].includes(file.type)) {
        fileError.value = 'Format file harus JPG, PNG, atau WEBP.';
        return;
    }

    if (file.size > 3 * 1024 * 1024) {
        fileError.value = 'Ukuran file maksimal 3 MB.';
        return;
    }

    form.foto_bukti = file;
    previewUrl.value = URL.createObjectURL(file);
};

const removeFile = () => {
    form.foto_bukti = null;
    previewUrl.value = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const submit = () => {
    form.post(route('public.lapor.store'), {
        preserveScroll: true,
        onError: () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
    });
};
</script>

<template>
    <Head title="Lapor Aduan Warga - RT 01" />

    <div class="min-h-screen bg-gray-50 flex flex-col">
        <PublicNavbar />

        <main class="flex-1 max-w-4xl w-full mx-auto px-4 py-8 sm:px-6 lg:px-8">
            <!-- Header Hero -->
            <div class="mb-8 text-center sm:text-left">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 mb-3">
                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                    Portal Aduan Warga Semi-Open
                </span>
                <h1 class="text-3xl font-extrabold text-gray-900 tracking-tight sm:text-4xl">
                    Sampaikan Aspirasi & Aduan Lingkungan
                </h1>
                <p class="mt-2 text-gray-600 max-w-2xl text-sm sm:text-base">
                    Warga dapat menyampaikan pengaduan tanpa perlu mendaftar akun. Cukup ketik nama Anda untuk validasi data warga dan pantau status tindak lanjutnya melalui Resi Pelacakan.
                </p>
            </div>

            <!-- Form Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex justify-between items-center">
                    <h2 class="font-semibold text-lg">Formulir Pengaduan</h2>
                    <span class="text-xs bg-white/20 px-2.5 py-1 rounded-full">Respon Cepat Pengurus</span>
                </div>

                <form @submit.prevent="submit" class="p-6 sm:p-8 space-y-6">
                    <!-- 1. Autocomplete Nama Warga -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-1">
                            Nama Warga Pelapor <span class="text-red-500">*</span>
                        </label>
                        <p class="text-xs text-gray-500 mb-2">
                            Ketik minimal 2 huruf nama Anda, lalu pilih nama dan blok rumah yang sesuai.
                        </p>

                        <!-- Selected Badge -->
                        <div v-if="selectedPenduduk" class="flex items-center justify-between p-3.5 bg-blue-50 border border-blue-200 rounded-xl">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-sm">
                                    {{ selectedPenduduk.nama_lengkap.charAt(0) }}
                                </div>
                                <div>
                                    <div class="font-bold text-gray-900">{{ selectedPenduduk.nama_lengkap }}</div>
                                    <div class="text-xs text-blue-800 font-medium">{{ selectedPenduduk.blok_rumah }}</div>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="clearSelectedPenduduk"
                                class="text-xs text-red-600 hover:text-red-800 font-semibold px-2 py-1 rounded bg-white border border-red-200 shadow-xs"
                            >
                                Ganti Nama
                            </button>
                        </div>

                        <!-- Search Input -->
                        <div v-else class="relative">
                            <input
                                type="text"
                                v-model="searchQuery"
                                @input="handleSearch"
                                placeholder="Ketik nama Anda (contoh: Budi Santoso)..."
                                class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-sm"
                                :class="{ 'border-red-500': form.errors.penduduk_id }"
                            />

                            <!-- Loading Spinner -->
                            <div v-if="isSearching" class="absolute right-3.5 top-3.5">
                                <div class="w-5 h-5 border-2 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                            </div>

                            <!-- Dropdown Results -->
                            <div
                                v-if="showDropdown && searchResults.length > 0"
                                class="absolute left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-lg z-20 max-h-60 overflow-y-auto divide-y divide-gray-100"
                            >
                                <button
                                    type="button"
                                    v-for="person in searchResults"
                                    :key="person.id"
                                    @click="selectPenduduk(person)"
                                    class="w-full text-left px-4 py-3 hover:bg-blue-50 transition flex justify-between items-center"
                                >
                                    <div>
                                        <div class="font-medium text-gray-900 text-sm">{{ person.nama_lengkap }}</div>
                                        <div class="text-xs text-gray-500">{{ person.blok_rumah }}</div>
                                    </div>
                                    <span class="text-xs text-blue-600 font-semibold">Pilih</span>
                                </button>
                            </div>

                            <div
                                v-if="showDropdown && searchResults.length === 0 && !isSearching && searchQuery.length >= 2"
                                class="absolute left-0 right-0 mt-1 bg-white border border-gray-200 rounded-xl p-4 shadow-lg z-20 text-center text-xs text-gray-500"
                            >
                                Nama tidak ditemukan dalam data RT. Hubungi pengurus jika Anda warga baru.
                            </div>
                        </div>

                        <p v-if="form.errors.penduduk_id" class="mt-1 text-xs text-red-600">
                            {{ form.errors.penduduk_id }}
                        </p>
                    </div>

                    <!-- 2. Judul Laporan -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-1">
                            Judul Pengaduan <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            v-model="form.judul_laporan"
                            placeholder="Contoh: Lampu Penerangan Jalan Depan Blok A Rusak"
                            class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-sm"
                            :class="{ 'border-red-500': form.errors.judul_laporan }"
                        />
                        <p v-if="form.errors.judul_laporan" class="mt-1 text-xs text-red-600">
                            {{ form.errors.judul_laporan }}
                        </p>
                    </div>

                    <!-- 3. Deskripsi Lengkap -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-1">
                            Deskripsi Kejadian / Kebutuhan <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            v-model="form.deskripsi"
                            rows="4"
                            placeholder="Jelaskan secara rinci lokasi, kronologi, atau dampak dari masalah yang diadukan..."
                            class="w-full px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition text-sm"
                            :class="{ 'border-red-500': form.errors.deskripsi }"
                        ></textarea>
                        <p v-if="form.errors.deskripsi" class="mt-1 text-xs text-red-600">
                            {{ form.errors.deskripsi }}
                        </p>
                    </div>

                    <!-- 4. Upload Foto Bukti -->
                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-1">
                            Foto Bukti Lapangan <span class="text-red-500">*</span>
                        </label>
                        <p class="text-xs text-gray-500 mb-2">Lampirkan foto jelas sebagai bukti untuk ditindaklanjuti (Maks. 3MB, format JPG/PNG/WEBP).</p>

                        <!-- Preview Area -->
                        <div v-if="previewUrl" class="relative inline-block mt-2">
                            <img :src="previewUrl" alt="Bukti" class="h-44 w-auto rounded-xl object-cover border border-gray-300 shadow-sm" />
                            <button
                                type="button"
                                @click="removeFile"
                                class="absolute -top-2 -right-2 bg-red-600 hover:bg-red-700 text-white rounded-full p-1.5 shadow-md transition"
                                title="Hapus foto"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                        <!-- Upload Zone -->
                        <div
                            v-else
                            @click="fileInput?.click()"
                            class="border-2 border-dashed border-gray-300 hover:border-blue-500 rounded-xl p-6 text-center cursor-pointer transition bg-gray-50 hover:bg-blue-50/50"
                        >
                            <svg class="mx-auto h-10 w-10 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span class="mt-2 block text-sm font-medium text-gray-700">Klik untuk memilih foto dari perangkat Anda</span>
                            <span class="text-xs text-gray-500">Mendukung kamera langsung di smartphone</span>
                        </div>

                        <input
                            ref="fileInput"
                            type="file"
                            accept="image/*"
                            capture="environment"
                            @change="handleFileChange"
                            class="hidden"
                        />

                        <p v-if="fileError" class="mt-1.5 text-xs text-red-600 font-medium">
                            {{ fileError }}
                        </p>
                        <p v-if="form.errors.foto_bukti" class="mt-1.5 text-xs text-red-600 font-medium">
                            {{ form.errors.foto_bukti }}
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <div class="text-xs text-gray-500 text-center sm:text-left">
                            Dengan mengirimkan laporan, Anda menyetujui bahwa data laporan adalah benar dan untuk kepentingan bersama lingkungan RT.
                        </div>
                        <button
                            type="submit"
                            :disabled="form.processing || !form.penduduk_id"
                            class="w-full sm:w-auto px-7 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-semibold text-sm shadow-md transition flex items-center justify-center gap-2"
                        >
                            <div v-if="form.processing" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
                            <span>{{ form.processing ? 'Mengirim...' : 'Kirim Laporan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</template>
