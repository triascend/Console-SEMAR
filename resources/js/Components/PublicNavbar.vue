<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
    rt: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const currentRt = computed(() => props.rt || page.props.rt || null);

const isIuranEnabled = computed(() => {
    if (currentRt.value && currentRt.value.modules) {
        return currentRt.value.modules.iuran !== false;
    }
    return page.props.active_modules?.iuran !== false;
});

const maskedRoutes = computed(() => page.props.masked_routes || {});

const laporUrl = computed(() => {
    return currentRt.value?.slug
        ? route('tenant.lapor.index', currentRt.value.slug)
        : (maskedRoutes.value.lapor || route('public.lapor.index'));
});

const trackingUrl = computed(() => {
    return currentRt.value?.slug
        ? route('tenant.tracking.index', currentRt.value.slug)
        : (maskedRoutes.value.tracking || route('public.tracking.index'));
});

const iuranUrl = computed(() => {
    return currentRt.value?.slug
        ? route('tenant.iuran.index', currentRt.value.slug)
        : (maskedRoutes.value.cek_iuran || route('public.iuran.index'));
});
</script>

<template>
    <header class="bg-white border-b border-sky-100 sticky top-0 z-30 shadow-xs">
        <div class="max-w-5xl mx-auto px-4 sm:px-6">
            <div class="flex justify-between h-16 items-center gap-3">
                <!-- Brand RT / Platform -->
                <Link :href="currentRt ? laporUrl : (maskedRoutes.directory || route('public.directory'))" class="flex items-center gap-2.5 min-w-0">
                    <div v-if="currentRt?.logo" class="w-9 h-9 rounded-xl border border-sky-100 bg-white p-0.5 shrink-0 shadow-2xs">
                        <img :src="currentRt.logo" :alt="currentRt.nama_rt" class="w-full h-full object-contain" />
                    </div>
                    <div v-else class="w-9 h-9 rounded-xl bg-sky-500 flex items-center justify-center text-white font-black text-xs shadow-xs shrink-0 tracking-wider font-mono uppercase">
                        {{ currentRt?.singkatan || (currentRt?.nama_rt ? currentRt.nama_rt.replace(/\s+/g, '').substring(0, 4).toUpperCase() : 'SM') }}
                    </div>
                    <div class="min-w-0">
                        <span class="text-sm sm:text-base font-black text-slate-900 leading-tight block truncate">
                            {{ currentRt?.nama_rt || 'SEMAR by Triascend' }}
                        </span>
                        <span class="text-[11px] text-sky-600 font-bold block truncate">
                            {{ [currentRt?.nama_rw, currentRt?.kelurahan, currentRt?.kota || currentRt?.kabupaten_kota].filter(Boolean).join(' · ') || 'Portal Layanan Warga' }}
                        </span>
                    </div>
                </Link>

                <!-- Navigation Action Links -->
                <nav class="flex items-center gap-1 sm:gap-2">
                    <Link
                        :href="maskedRoutes.directory || route('public.directory')"
                        class="px-2.5 sm:px-3 py-1.5 text-xs font-bold rounded-xl transition"
                        :class="$page.component === 'Public/Directory' ? 'text-sky-700 bg-sky-50 ring-1 ring-sky-200' : 'text-slate-600 hover:text-sky-600 hover:bg-sky-50'"
                    >
                        Direktori RT
                    </Link>

                    <Link
                        :href="laporUrl"
                        class="px-2.5 sm:px-3 py-1.5 text-xs font-bold rounded-xl transition"
                        :class="$page.component === 'Public/Lapor' ? 'text-sky-700 bg-sky-50 ring-1 ring-sky-200' : 'text-slate-600 hover:text-sky-600 hover:bg-sky-50'"
                    >
                        Lapor
                    </Link>

                    <Link
                        :href="trackingUrl"
                        class="px-2.5 sm:px-3 py-1.5 text-xs font-bold rounded-xl transition"
                        :class="$page.component === 'Public/Tracking' ? 'text-sky-700 bg-sky-50 ring-1 ring-sky-200' : 'text-slate-600 hover:text-sky-600 hover:bg-sky-50'"
                    >
                        Lacak Resi
                    </Link>

                    <Link
                        v-if="isIuranEnabled"
                        :href="iuranUrl"
                        class="px-2.5 sm:px-3 py-1.5 text-xs font-bold rounded-xl transition"
                        :class="$page.component === 'Public/CekIuran' ? 'text-sky-700 bg-sky-50 ring-1 ring-sky-200' : 'text-slate-600 hover:text-sky-600 hover:bg-sky-50'"
                    >
                        Cek Iuran
                    </Link>

                    <Link
                        v-if="$page.props.auth?.user"
                        :href="maskedRoutes.dashboard || route('dashboard')"
                        class="ml-1 px-3 py-1.5 text-xs font-bold rounded-xl bg-sky-500 text-white hover:bg-sky-600 transition shadow-xs"
                    >
                        Admin
                    </Link>
                    <Link
                        v-else
                        :href="maskedRoutes.login || route('login')"
                        class="ml-1 px-3 py-1.5 text-xs font-bold rounded-xl text-sky-700 hover:text-sky-800 hover:bg-sky-50 border border-sky-200 transition"
                    >
                        Login
                    </Link>
                </nav>
            </div>
        </div>
    </header>
</template>
