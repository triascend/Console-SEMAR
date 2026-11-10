<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    modules: Array,
});

const togglingKey = ref(null);

const handleToggle = (module) => {
    if (module.is_core) return;

    togglingKey.value = module.key;
    router.post(
        route('admin.pengaturan.modul.toggle'),
        {
            key: module.key,
            is_active: !module.is_active,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                togglingKey.value = null;
            },
        }
    );
};
</script>

<template>
    <Head title="Pengaturan Modul Sistem - Admin RT" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Pengaturan Lisensi & Modul Sistem</h1>
                <p class="text-sm text-slate-500">
                    Kelola aktivasi fitur modular aplikasi. Modul nonaktif akan disembunyikan dari navigasi dan diproteksi aksesnya.
                </p>
            </div>
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-sky-100 text-sky-800 text-xs font-bold border border-sky-200">
                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                <span>Arsitektur Modular Aktif</span>
            </div>
        </div>

        <!-- Module Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <div
                v-for="item in modules"
                :key="item.key"
                class="bg-white rounded-2xl border p-5 sm:p-6 transition flex flex-col justify-between shadow-2xs"
                :class="item.is_active ? 'border-sky-200 shadow-sky-100/50' : 'border-slate-200 opacity-75 bg-slate-50/50'"
            >
                <div>
                    <!-- Top Badge & Status -->
                    <div class="flex items-center justify-between mb-4">
                        <span
                            class="px-2.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider"
                            :class="item.is_core ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-slate-100 text-slate-600'"
                        >
                            {{ item.is_core ? 'Modul Dasar (Wajib)' : 'Modul Add-on' }}
                        </span>

                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-bold"
                            :class="item.is_active ? 'text-emerald-600' : 'text-slate-400'"
                        >
                            <span class="w-2 h-2 rounded-full" :class="item.is_active ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                            {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <!-- Module Title & Description -->
                    <h3 class="text-base font-bold text-slate-900 mb-1.5 flex items-center gap-2">
                        <span>{{ item.name }}</span>
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed mb-6">
                        {{ item.description }}
                    </p>
                </div>

                <!-- Footer Switch Action -->
                <div class="pt-4 border-t border-sky-50 flex items-center justify-between">
                    <span class="text-xs text-slate-400 font-mono">key: {{ item.key }}</span>

                    <!-- Toggle Button -->
                    <button
                        type="button"
                        :disabled="item.is_core || togglingKey === item.key"
                        @click="handleToggle(item)"
                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-sky-500 disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="item.is_active ? 'bg-sky-500' : 'bg-slate-300'"
                        :title="item.is_core ? 'Modul inti tidak dapat dinonaktifkan' : (item.is_active ? 'Klik untuk nonaktifkan' : 'Klik untuk aktifkan')"
                    >
                        <span
                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out"
                            :class="item.is_active ? 'translate-x-5' : 'translate-x-0'"
                        />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
