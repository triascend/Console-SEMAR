<script setup>
import { ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import UploadProgressBar from '@/Components/UI/UploadProgressBar.vue';

const props = defineProps({
    branding: {
        type: Object,
        default: () => ({
            name: 'SEMAR',
            tagline: 'by Triascend',
            tagline_bottom: 'SISTEM INFORMASI WARGA',
            logo: null,
        }),
    },
});

const page = usePage();

const fileInput = ref(null);
const logoPreview = ref(props.branding.logo || null);

const form = useForm({
    name: props.branding.name || 'SEMAR',
    tagline: props.branding.tagline || 'by Triascend',
    tagline_bottom: props.branding.tagline_bottom || 'SISTEM INFORMASI WARGA',
    logo: null,
    remove_logo: false,
});

const handleFileChange = (e) => {
    const file = e.target.files[0];
    if (!file) return;

    form.logo = file;
    form.remove_logo = false;

    const reader = new FileReader();
    reader.onload = (event) => {
        logoPreview.value = event.target.result;
    };
    reader.readAsDataURL(file);
};

const removeLogo = () => {
    form.logo = null;
    form.remove_logo = true;
    logoPreview.value = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const submit = () => {
    form.post(route('admin.super.branding.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.remove_logo = false;
            form.logo = null;
            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
};
</script>

<template>
    <Head title="Pengaturan Branding & Logo Aplikasi - Super Admin" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-sky-100">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200 uppercase tracking-wide">
                        Super Admin Only
                    </span>
                </div>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Pengaturan Branding & Logo Aplikasi</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Ubah logo utama, nama aplikasi, dan atribusi pengembang yang tampil di portal login dan seluruh platform.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- ==================== KOLOM KIRI: FORM PENGATURAN ==================== -->
            <div class="lg:col-span-7 bg-white p-6 sm:p-7 rounded-3xl border border-sky-100 shadow-xs space-y-6">
                <form @submit.prevent="submit" class="space-y-5">
                    <!-- SECTION 1: UPLOAD LOGO -->
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                            Logo Aplikasi Utama
                        </label>
                        <p class="text-xs text-slate-500 mb-3">
                            Logo ini akan menggantikan ikon default di halaman Login dan header Superadmin. Format disarankan PNG transparan, SVG, atau WebP (maksimal 2MB).
                        </p>

                        <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80">
                            <!-- Preview Box -->
                            <div class="w-20 h-20 rounded-2xl bg-white border border-slate-200 flex items-center justify-center p-2 shadow-xs shrink-0 overflow-hidden">
                                <img
                                    v-if="logoPreview"
                                    :src="logoPreview"
                                    alt="Preview Logo"
                                    class="max-w-full max-h-full object-contain"
                                />
                                <div
                                    v-else
                                    class="w-full h-full rounded-xl bg-gradient-to-tr from-[#7B3FE4] via-[#5663F7] to-[#23B5F3] flex items-center justify-center text-white"
                                >
                                    <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 2L2 7l10 5 10-5-10-5z" />
                                        <path d="M2 12l10 5 10-5" />
                                        <path d="M2 17l10 5 10-5" />
                                    </svg>
                                </div>
                            </div>

                            <!-- Upload & Remove Buttons -->
                            <div class="space-y-2 flex-1 w-full text-center sm:text-left">
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                    class="hidden"
                                    @change="handleFileChange"
                                />
                                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                    <button
                                        type="button"
                                        @click="fileInput.click()"
                                        class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold rounded-xl shadow-xs transition flex items-center gap-1.5"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>{{ logoPreview ? 'Ganti Logo' : 'Pilih Berkas Logo' }}</span>
                                    </button>

                                    <button
                                        v-if="logoPreview"
                                        type="button"
                                        @click="removeLogo"
                                        class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-xl transition border border-rose-200 flex items-center gap-1"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        <span>Gunakan Logo Bawaan</span>
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-400">
                                    {{ logoPreview ? (form.logo ? 'Berkas baru dipilih (klik Simpan untuk menerapkan)' : 'Logo kustom aktif') : 'Menggunakan logo bawaan default SEMAR' }}
                                </p>
                            </div>
                        </div>
                        <p v-if="form.errors.logo" class="mt-1 text-xs text-rose-600">{{ form.errors.logo }}</p>

                        <!-- Progress Bar jika sedang upload -->
                        <div v-if="form.progress" class="mt-2">
                            <UploadProgressBar :progress="form.progress" message="Mengunggah logo baru ke server..." />
                        </div>
                    </div>

                    <!-- SECTION 2: IDENTITAS TEKS -->
                    <div class="pt-4 border-t border-slate-100 space-y-4">
                        <!-- Nama Aplikasi -->
                        <div>
                            <label for="name" class="block text-xs font-bold text-slate-700 mb-1">
                                Nama Aplikasi Utama <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="name"
                                v-model="form.name"
                                type="text"
                                required
                                placeholder="Contoh: SEMAR"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm font-bold text-slate-900 focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
                        </div>

                        <!-- Tagline / Sub-nama -->
                        <div>
                            <label for="tagline" class="block text-xs font-bold text-slate-700 mb-1">
                                Tagline / Sub-nama Pengembang (Di Bawah Nama Aplikasi)
                            </label>
                            <input
                                id="tagline"
                                v-model="form.tagline"
                                type="text"
                                placeholder="Contoh: by Triascend"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm text-slate-700 focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                            />
                            <p class="text-[11px] text-slate-400 mt-1">
                                Teks ini akan diletakkan tepat di bawah tulisan SEMAR.
                            </p>
                            <p v-if="form.errors.tagline" class="mt-1 text-xs text-rose-600">{{ form.errors.tagline }}</p>
                        </div>

                        <!-- Tagline Bawah Login Card -->
                        <div>
                            <label for="tagline_bottom" class="block text-xs font-bold text-slate-700 mb-1">
                                Tagline Bawah (Halaman Login Luar Card)
                            </label>
                            <input
                                id="tagline_bottom"
                                v-model="form.tagline_bottom"
                                type="text"
                                placeholder="Contoh: SISTEM INFORMASI WARGA"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-sky-200 text-sm tracking-wider uppercase font-semibold text-slate-700 focus:ring-2 focus:ring-sky-500 focus:outline-hidden"
                            />
                            <p class="text-[11px] text-slate-400 mt-1">
                                Tampil dengan gaya huruf kapital berjarak di bawah kartu login di atas gradasi gelombang.
                            </p>
                            <p v-if="form.errors.tagline_bottom" class="mt-1 text-xs text-rose-600">{{ form.errors.tagline_bottom }}</p>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <PrimaryButton
                            type="submit"
                            :loading="form.processing"
                            loading-text="Menyimpan Pengaturan..."
                        >
                            Simpan Perubahan Branding
                        </PrimaryButton>
                    </div>
                </form>
            </div>

            <!-- ==================== KOLOM KANAN: LIVE PREVIEW ==================== -->
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white p-6 rounded-3xl border border-sky-100 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">
                            Pratinjau Langsung (Live Preview)
                        </span>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    </div>

                    <!-- 1. Preview Header Login -->
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-semibold text-slate-400 block">Tampilan Header Login:</span>
                        <div class="p-5 rounded-2xl bg-white border border-slate-200/90 shadow-2xs flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <!-- Logo Preview -->
                                <img
                                    v-if="logoPreview"
                                    :src="logoPreview"
                                    alt="Preview Logo"
                                    class="w-10 h-10 object-contain rounded-xl shadow-xs shrink-0"
                                />
                                <div
                                    v-else
                                    class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#7B3FE4] via-[#5663F7] to-[#23B5F3] flex items-center justify-center text-white shadow-md shadow-indigo-500/25 shrink-0"
                                >
                                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 2L2 7l10 5 10-5-10-5z" />
                                        <path d="M2 12l10 5 10-5" />
                                        <path d="M2 17l10 5 10-5" />
                                    </svg>
                                </div>

                                <!-- Text Preview (SEMAR on top, by Triascend underneath) -->
                                <div class="flex flex-col">
                                    <span class="text-2xl font-black text-[#1E1E2D] tracking-tight leading-none font-sans">
                                        {{ form.name || 'SEMAR' }}
                                    </span>
                                    <span class="text-[11px] font-medium text-[#6B7280] tracking-normal leading-tight mt-1">
                                        {{ form.tagline || 'by Triascend' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Preview Tagline Bawah Login (di atas Gelombang Gradasi) -->
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-semibold text-slate-400 block">Tampilan Tagline Bawah Gelombang:</span>
                        <div class="p-5 rounded-2xl bg-gradient-to-r from-[#7B3FE4] via-[#5663F7] to-[#23B5F3] text-center shadow-xs">
                            <p class="text-xs font-semibold tracking-[0.18em] text-white/95 uppercase drop-shadow-xs">
                                {{ form.tagline_bottom || 'SISTEM INFORMASI WARGA' }}
                            </p>
                        </div>
                    </div>

                    <!-- Penjelasan panduan -->
                    <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-100 text-xs text-sky-800 leading-relaxed">
                        <strong>Catatan:</strong> Perubahan logo dan teks di menu ini akan langsung diterapkan secara otomatis di seluruh sistem tanpa perlu kompilasi ulang kode.
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
