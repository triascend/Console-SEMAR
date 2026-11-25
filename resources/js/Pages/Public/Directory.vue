<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PublicNavbar from '@/Components/PublicNavbar.vue';

const props = defineProps({
    rts: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const searchQuery = ref(props.filters?.search || '');

const handleSearch = () => {
    router.get(
        route('public.directory'),
        { search: searchQuery.value },
        { preserveState: true, replace: true }
    );
};
</script>

<template>
    <Head title="Direktori Portal Layanan Warga RT - SEMAR by Triascend" />

    <div class="min-h-screen bg-sky-50/40 text-slate-800 flex flex-col pb-16">
        <!-- Top Navbar -->
        <PublicNavbar />

        <!-- Main Content -->
        <main class="flex-1 max-w-5xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-8">
            <!-- Hero Header -->
            <div class="text-center space-y-3">
                <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold bg-sky-100 text-sky-800 border border-sky-200/60">
                    SEMAR by Triascend
                </span>
                <h1 class="text-2xl sm:text-4xl font-black text-slate-900 tracking-tight">
                    Portal Layanan & Pengaduan Warga RT
                </h1>
                <p class="text-xs sm:text-base text-slate-600 max-w-2xl mx-auto leading-relaxed">
                    Pilih unit RT tempat tinggal Anda untuk menyampaikan pengaduan lingkungan, melacak status tindak lanjut penanganan resi, atau memeriksa transparansi iuran warga.
                </p>
            </div>

            <!-- Search Bar -->
            <div class="max-w-xl mx-auto">
                <form @submit.prevent="handleSearch" class="flex gap-2">
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari nama RT, nomor RT, perumahan, kelurahan, kota..."
                        class="flex-1 px-4 py-3 rounded-xl border border-sky-200 text-sm focus:ring-2 focus:ring-sky-500 shadow-2xs bg-white"
                    />
                    <button
                        type="submit"
                        class="px-5 py-3 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold text-sm shadow-xs transition shrink-0"
                    >
                        Cari RT
                    </button>
                </form>
            </div>

            <!-- RT List Grid -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider">
                        Daftar Unit RT Terdaftar ({{ rts.length }})
                    </h2>
                    <span v-if="searchQuery" class="text-xs text-sky-700 font-semibold">
                        Menampilkan hasil untuk "{{ searchQuery }}"
                    </span>
                </div>

                <div v-if="rts.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="rt in rts"
                        :key="rt.id"
                        class="bg-white rounded-2xl p-5 border border-sky-100 hover:border-sky-300 shadow-xs hover:shadow-md transition flex flex-col justify-between gap-4"
                    >
                        <div class="space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-mono font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                        {{ rt.nama_rt }} / {{ rt.nama_rw }}
                                    </div>
                                    <h3 class="text-lg font-black text-slate-900 mt-1">
                                        {{ rt.nama_rt }}
                                    </h3>
                                    <p class="text-xs font-semibold text-sky-700">
                                        {{ [rt.kelurahan, rt.kota || rt.kabupaten_kota].filter(Boolean).join(', ') }}
                                    </p>
                                </div>
                                <div v-if="rt.logo" class="w-10 h-10 rounded-xl border border-sky-100 bg-white p-0.5 shrink-0 shadow-2xs">
                                    <img :src="rt.logo" :alt="rt.nama_rt" class="w-full h-full object-contain" />
                                </div>
                                <div v-else class="w-10 h-10 rounded-xl bg-sky-500 text-white flex items-center justify-center font-black text-xs shrink-0 shadow-xs uppercase font-mono">
                                    {{ rt.singkatan || (rt.nama_rt ? rt.nama_rt.replace(/\s+/g, '').substring(0, 4).toUpperCase() : 'RT') }}
                                </div>
                            </div>

                            <p class="text-xs text-slate-500 leading-relaxed">
                                {{ rt.kelurahan ? `Kel. ${rt.kelurahan}, Kec. ${rt.kecamatan}, ${rt.kota || rt.kabupaten_kota || ''}` : 'Wilayah Terintegrasi SEMAR' }}
                            </p>

                            <!-- Feature Badges -->
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                    Pengaduan Warga
                                </span>
                                <span
                                    v-if="rt.modules?.iuran !== false"
                                    class="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                >
                                    Transparansi Iuran
                                </span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="pt-3 border-t border-sky-100 grid grid-cols-3 gap-2 text-center text-xs">
                            <Link
                                :href="route('tenant.lapor.index', rt.slug)"
                                class="py-2 px-2.5 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-bold transition shadow-2xs"
                            >
                                Lapor
                            </Link>
                            <Link
                                :href="route('tenant.tracking.index', rt.slug)"
                                class="py-2 px-2.5 rounded-xl border border-sky-200 bg-white hover:bg-sky-50 text-sky-700 font-bold transition"
                            >
                                Lacak Resi
                            </Link>
                            <Link
                                v-if="rt.modules?.iuran !== false"
                                :href="route('tenant.iuran.index', rt.slug)"
                                class="py-2 px-2.5 rounded-xl border border-sky-200 bg-white hover:bg-sky-50 text-sky-700 font-bold transition"
                            >
                                Cek Iuran
                            </Link>
                            <div
                                v-else
                                class="py-2 px-2.5 rounded-xl border border-slate-100 bg-slate-50 text-slate-400 font-medium"
                            >
                                Nonaktif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="bg-white rounded-2xl p-10 border border-sky-100 text-center shadow-xs">
                    <div class="w-12 h-12 rounded-full bg-sky-100 text-sky-600 font-black text-lg mx-auto flex items-center justify-center mb-3">
                        ?
                    </div>
                    <h3 class="font-black text-slate-900 text-base mb-1">RT Tidak Ditemukan</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto leading-relaxed mb-4">
                        Tidak ada unit RT terdaftar yang cocok dengan kata kunci pencarian "{{ searchQuery }}".
                    </p>
                    <button
                        type="button"
                        @click="searchQuery = ''; handleSearch()"
                        class="px-4 py-2 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 text-xs font-bold hover:bg-sky-100 transition"
                    >
                        Lihat Semua RT
                    </button>
                </div>
            </div>
        </main>
    </div>
</template>