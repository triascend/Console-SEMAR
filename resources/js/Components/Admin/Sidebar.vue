<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const logoError = ref(false);

const props = defineProps({
    mobileOpen: Boolean,
    desktopOpen: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close-mobile', 'toggle-desktop']);

const page = usePage();

const safeRoute = (name, fallback = '#') => {
    try {
        if (typeof route === 'function' && route().has(name)) {
            return route(name);
        }
    } catch (e) {
        // Fallback gracefully
    }
    return fallback;
};

const isSuper = computed(() => {
    const user = page.props.auth?.user;
    return !!(user?.is_super_admin || user?.role === 'super_admin');
});
const currentRt = computed(() => page.props.current_rt);

const rtDisplayName = computed(() => {
    if (isSuper.value) return 'SEMAR';
    if (currentRt.value?.nama_rt) return currentRt.value.nama_rt;
    if (currentRt.value?.singkatan) return currentRt.value.singkatan;
    if (currentRt.value?.nomor_rt) return 'RT ' + currentRt.value.nomor_rt;
    return 'SEMAR';
});

const rtSubtitle = computed(() => {
    if (isSuper.value) return 'by Triascend';
    if (currentRt.value?.singkatan) return currentRt.value.singkatan + ' · Admin RT';
    if (currentRt.value?.nama_rt) return 'Admin ' + currentRt.value.nama_rt;
    if (currentRt.value?.nomor_rt) return 'Admin RT ' + currentRt.value.nomor_rt;
    return 'Admin RT';
});

const rtInitialBadge = computed(() => {
    if (isSuper.value) return 'SM';
    if (currentRt.value?.singkatan) return currentRt.value.singkatan.substring(0, 4).toUpperCase();
    if (currentRt.value?.nomor_rt) return 'RT' + currentRt.value.nomor_rt;
    if (currentRt.value?.nama_rt) return currentRt.value.nama_rt.substring(0, 3).toUpperCase();
    return 'SM';
});

const maskedRoutes = computed(() => page.props.masked_routes || {});

// Super Admin Navigation (Platform Level Only)
const superAdminNavigation = computed(() => [
    {
        name: 'Kelola RT Mitra',
        href: maskedRoutes.value.super_rts || safeRoute('admin.super.rts.index', '/admin/super/rts'),
        active: page.url.startsWith('/admin/super/rts') || page.component?.startsWith('Admin/Super/Rts'),
        icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    },
    {
        name: 'Branding & Logo',
        href: maskedRoutes.value.super_branding || safeRoute('admin.super.branding.index', '/admin/super/branding'),
        active: page.url.startsWith('/admin/super/branding') || page.component?.startsWith('Admin/Super/Branding'),
        icon: 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
    },
    {
        name: 'Kelola Modul (Add-on)',
        href: maskedRoutes.value.pengaturan_modul || safeRoute('admin.pengaturan.modul', '/admin/pengaturan/modul'),
        active: page.url.startsWith('/admin/pengaturan/modul') || page.component?.startsWith('Admin/Pengaturan'),
        icon: 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
    },
]);

// Computed navigation list for RT Administrators (RT Operational Level)
const navigation = computed(() => {
    // If Super Admin, return empty list (Super Admin uses superAdminNavigation instead)
    if (isSuper.value) {
        return [];
    }

    const active = page.props.active_modules || {};
    const user = page.props.auth?.user || {};
    const allowed = user.permissions || [];
    const isKetua = !!user.is_ketua_rt;

    const items = [
        {
            name: 'Dashboard',
            href: maskedRoutes.value.dashboard || route('admin.dashboard'),
            active: page.url.startsWith('/admin/dashboard') || page.url === '/dashboard' || page.component === 'Admin/Dashboard',
            icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        },
        {
            name: currentRt.value?.nama_rt ? 'Data Warga ' + currentRt.value.nama_rt : 'Data Warga',
            module_key: 'penduduk',
            permission: 'penduduk',
            href: maskedRoutes.value.penduduk || route('admin.penduduk.index'),
            active: page.url.startsWith('/admin/penduduk') || page.component?.startsWith('Admin/Penduduk'),
            badge: Number(page.props.pending_validasi_count || 0),
            icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
        },
        {
            name: 'Iuran Warga',
            module_key: 'iuran',
            permission: 'iuran',
            href: maskedRoutes.value.iuran || (typeof route === 'function' && route().has('admin.iuran.index') ? route('admin.iuran.index') : '#'),
            active: page.url.startsWith('/admin/iuran') || page.component?.startsWith('Admin/Iuran'),
            icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
        },
        {
            name: 'Kas & Keuangan',
            module_key: 'keuangan',
            permission: 'keuangan',
            href: maskedRoutes.value.keuangan || route('admin.keuangan.index'),
            active: page.url.startsWith('/admin/keuangan') || page.component?.startsWith('Admin/Keuangan'),
            icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        },
        {
            name: 'Pengaduan Warga',
            module_key: 'pengaduan',
            permission: 'pengaduan',
            href: maskedRoutes.value.pengaduan || route('admin.pengaduan.index'),
            active: page.url.startsWith('/admin/pengaduan') || page.component?.startsWith('Admin/Pengaduan'),
            icon: 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        },
        {
            name: 'Bank Sampah',
            module_key: 'bank_sampah',
            permission: 'bank_sampah',
            href: maskedRoutes.value.bank_sampah || safeRoute('admin.bank-sampah.index', '/admin/bank-sampah'),
            active: page.url.startsWith('/admin/bank-sampah') || page.component?.startsWith('Admin/BankSampah'),
            icon: 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
        },
        {
            name: 'Laporan & Ekspor',
            module_key: 'laporan',
            permission: 'laporan',
            href: maskedRoutes.value.laporan || (typeof route === 'function' && route().has('admin.laporan.index') ? route('admin.laporan.index') : '#'),
            active: page.url.startsWith('/admin/laporan') || page.component?.startsWith('Admin/Laporan'),
            icon: 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        },
        {
            name: 'Pengurus RT',
            module_key: 'pengurus',
            permission: 'pengurus',
            href: maskedRoutes.value.pengurus || route('admin.pengurus.index'),
            active: page.url.startsWith('/admin/pengurus') || page.component?.startsWith('Admin/Pengurus'),
            icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        },
    ];

    return items.filter(item => {
        // 1. Dashboard is always visible for RT Admin
        if (!item.permission) return true;

        // 2. Check ModuleManager active status
        if (item.module_key) {
            if (active[item.module_key] === false) return false;
            if (item.module_key === 'iuran') {
                try {
                    if (typeof route === 'function' && !route().has('admin.iuran.index')) return false;
                } catch (e) {
                    return false;
                }
            }
            if (item.module_key === 'laporan') {
                try {
                    if (typeof route === 'function' && !route().has('admin.laporan.index')) return false;
                } catch (e) {
                    return false;
                }
            }
        }

        // 3. Check User permissions:
        // Ketua RT sees all active items
        if (isKetua) return true;

        // Staff: check if permission is granted
        return allowed.includes(item.permission);
    });
});

const handleNavClick = () => {
    emit('close-mobile');
};
</script>

<template>
    <!-- Mobile Backdrop -->
    <div
        v-if="mobileOpen"
        class="fixed inset-0 z-40 bg-sky-950/20 backdrop-blur-xs lg:hidden transition-opacity"
        @click="$emit('close-mobile')"
    ></div>

    <!-- Sidebar Container -->
    <aside
        class="fixed lg:static inset-y-0 left-0 z-50 bg-white text-slate-700 flex flex-col shrink-0 transition-all duration-300 ease-in-out"
        :class="[
            mobileOpen ? 'translate-x-0 shadow-2xl w-64 border-r border-sky-100' : '-translate-x-full lg:translate-x-0 w-64',
            desktopOpen ? 'lg:w-64 lg:border-r border-sky-100 lg:opacity-100' : 'lg:w-0 lg:border-r-0 lg:opacity-0 lg:overflow-hidden lg:pointer-events-none'
        ]"
    >
        <!-- Inner fixed-width container prevents content squishing during desktop width transition -->
        <div class="w-64 flex flex-col h-full shrink-0">
            <!-- Brand Header -->
            <div class="h-[72px] flex items-center justify-between px-5 bg-white border-b border-sky-100 shrink-0">
                <Link
                    :href="isSuper ? (maskedRoutes.super_rts || safeRoute('admin.super.rts.index', '/admin/super/rts')) : (maskedRoutes.dashboard || safeRoute('admin.dashboard', '/admin/dashboard'))"
                    class="flex items-center gap-3 min-w-0"
                    @click="handleNavClick"
                >
                    <!-- 1. Jika Super Admin: Tampilkan custom logo SEMAR atau badge inisial resmi -->
                    <img
                        v-if="isSuper && page.props.app_branding?.logo"
                        :src="page.props.app_branding.logo"
                        :alt="page.props.app_branding?.name || 'SEMAR'"
                        class="h-9 w-auto max-w-[42px] object-contain shrink-0 rounded-lg"
                    />
                    <div
                        v-else-if="isSuper"
                        class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-white text-xs shadow-xs tracking-wider shrink-0 bg-gradient-to-tr from-purple-600 to-indigo-600 font-mono"
                    >
                        SM
                    </div>

                    <!-- 2. Custom RT Logo jika diatur Super Admin -->
                    <img
                        v-else-if="!logoError && currentRt?.logo"
                        :src="currentRt.logo"
                        :alt="'Logo ' + rtDisplayName"
                        class="h-9 w-auto max-w-[42px] object-contain shrink-0 rounded-lg"
                        @error="logoError = true"
                    />

                    <!-- 3. Khusus RT 14 jika belum upload custom logo, fallback ke logo default RT 14 -->
                    <img
                        v-else-if="!logoError && (currentRt?.nomor_rt == '14' || currentRt?.id == 1)"
                        src="/images/logo-dashboard.png"
                        :alt="'Logo ' + rtDisplayName"
                        class="h-9 w-auto max-w-[42px] object-contain shrink-0"
                        @error="logoError = true"
                    />

                    <!-- 4. RT lainnya (misal: RT 15 SIMOJO): Tampilkan badge inisial/singkatan RT tersebut sendiri -->
                    <div
                        v-else
                        class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-white text-xs shadow-xs tracking-wider shrink-0 bg-sky-500 uppercase font-mono"
                    >
                        {{ rtInitialBadge }}
                    </div>
                    <div class="min-w-0">
                        <span class="font-extrabold text-base tracking-tight text-slate-900 block truncate">
                            {{ isSuper ? (page.props.app_branding?.name || 'SEMAR') : rtDisplayName }}
                        </span>
                        <span
                            class="text-[10px] font-semibold tracking-wider block truncate"
                            :class="isSuper ? 'text-purple-600 normal-case' : 'text-sky-600 uppercase'"
                        >
                            {{ isSuper ? (page.props.app_branding?.tagline || 'by Triascend') : rtSubtitle }}
                        </span>
                    </div>
                </Link>

                <div class="flex items-center gap-1">
                    <!-- Desktop Collapse / Hide Button -->
                    <button
                        type="button"
                        @click="$emit('toggle-desktop')"
                        class="hidden lg:flex p-2 rounded-xl text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition items-center justify-center border border-sky-100/70 shadow-2xs"
                        title="Sembunyikan Sidebar (Ctrl+B)"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                        </svg>
                    </button>

                    <!-- Mobile Close Button -->
                    <button
                        type="button"
                        @click="$emit('close-mobile')"
                        class="lg:hidden p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-sky-50 transition border border-transparent hover:border-sky-100"
                        title="Tutup Menu"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto bg-white">
                <!-- SUPER ADMIN MENU (Only shown for Super Admin) -->
                <template v-if="isSuper">
                    <div class="text-[11px] font-bold text-purple-700 uppercase tracking-wider px-3 mb-2">
                        Manajemen Platform
                    </div>

                    <Link
                        v-for="item in superAdminNavigation"
                        :key="item.name"
                        :href="item.href"
                        @click="handleNavClick"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition"
                        :class="item.active ? 'bg-purple-600 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-purple-50 hover:text-purple-700'"
                    >
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                        </svg>
                        <span>{{ item.name }}</span>
                    </Link>

                    <!-- Tombol Logout Khusus Super Admin di Menu -->
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-rose-600 hover:bg-rose-50 transition text-left cursor-pointer"
                    >
                        <svg class="w-5 h-5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Keluar (Logout)</span>
                    </Link>

                    <div class="pt-6 mt-6 border-t border-sky-100">
                        <div class="text-[11px] font-bold text-sky-700 uppercase tracking-wider px-3 mb-2">
                            Akses Cepat
                        </div>
                        <Link
                            :href="maskedRoutes.directory || safeRoute('public.directory', '/directory')"
                            target="_blank"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-medium text-slate-600 hover:text-sky-700 hover:bg-sky-50 transition border border-sky-100/70"
                        >
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                                <span class="font-semibold">Direktori RT (Publik)</span>
                            </span>
                            <span class="text-[10px] bg-purple-100 text-purple-800 font-bold px-2 py-0.5 rounded-full">Publik</span>
                        </Link>
                    </div>
                </template>

                <!-- RT ADMINISTRATOR MENU (Only shown for non-superadmin) -->
                <template v-else>
                    <div class="text-[11px] font-bold text-sky-700 uppercase tracking-wider px-3 mb-2">
                        Menu Utama
                    </div>

                    <Link
                        v-for="item in navigation"
                        :key="item.name"
                        :href="item.href"
                        @click="handleNavClick"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition"
                        :class="item.active ? 'bg-sky-500 text-white font-semibold shadow-xs' : 'text-slate-600 hover:bg-sky-50 hover:text-sky-700'"
                    >
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                        </svg>
                        <span class="truncate">{{ item.name }}</span>
                        <span
                            v-if="item.badge && item.badge > 0"
                            class="ml-auto px-2 py-0.5 text-[10px] font-extrabold rounded-full transition shrink-0"
                            :class="item.active ? 'bg-white text-sky-700 font-black' : 'bg-amber-500 text-white shadow-2xs'"
                        >
                            {{ item.badge }}
                        </span>
                    </Link>

                    <!-- Tombol Logout di Menu Pengurus RT -->
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-rose-600 hover:bg-rose-50 transition text-left cursor-pointer"
                    >
                        <svg class="w-5 h-5 shrink-0 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Keluar (Logout)</span>
                    </Link>

                    <div class="pt-6 mt-6 border-t border-sky-100">
                        <div class="text-[11px] font-bold text-sky-700 uppercase tracking-wider px-3 mb-2">
                            Akses Cepat
                        </div>
                        <Link
                            :href="maskedRoutes.lapor || route('public.lapor.index')"
                            target="_blank"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-medium text-slate-600 hover:text-sky-700 hover:bg-sky-50 transition border border-sky-100/70"
                        >
                            <span class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                                <span class="font-semibold">Portal Warga (Publik)</span>
                            </span>
                            <span class="text-[10px] bg-sky-100 text-sky-800 font-bold px-2 py-0.5 rounded-full">Baru</span>
                        </Link>
                    </div>
                </template>
            </nav>

            <!-- Footer User Profile -->
            <div class="p-4 bg-sky-50/60 border-t border-sky-100 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div
                        class="w-9 h-9 rounded-full font-bold flex items-center justify-center text-xs shrink-0 shadow-xs text-white"
                        :class="isSuper ? 'bg-purple-600' : 'bg-sky-500'"
                    >
                        {{ $page.props.auth.user?.name?.charAt(0) || 'A' }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">{{ $page.props.auth.user?.name }}</div>
                        <div
                            class="text-[10px] uppercase font-bold truncate"
                            :class="isSuper ? 'text-purple-600' : 'text-sky-600'"
                        >
                            {{ isSuper ? 'Super Admin Platform' : ($page.props.auth.user?.jabatan || 'Pengurus RT') }}
                        </div>
                    </div>
                </div>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="p-2 text-slate-400 hover:text-rose-600 hover:bg-white rounded-lg transition border border-transparent hover:border-rose-100"
                    title="Keluar"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </Link>
            </div>
        </div>
    </aside>
</template>
