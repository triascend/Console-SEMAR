<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Admin/Sidebar.vue';
import Header from '@/Components/Admin/Header.vue';

// Page loading indicator state
const isPageLoading = ref(false);
let removeStartListener = null;
let removeFinishListener = null;

// Flash Alert Notification State
const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);
const showFlashAlert = ref(true);

watch([flashSuccess, flashError], () => {
    if (flashSuccess.value || flashError.value) {
        showFlashAlert.value = true;
    }
});

// Mobile drawer state (< 1024px)
const mobileSidebarOpen = ref(false);

// Desktop sidebar state (>= 1024px) - default open, persists in localStorage
const desktopSidebarOpen = ref(true);

onMounted(() => {
    try {
        const saved = localStorage.getItem('rukunin_admin_desktop_sidebar');
        if (saved !== null) {
            desktopSidebarOpen.value = saved === 'true';
        }
    } catch (e) {
        // localStorage not available
    }

    // Listen to Inertia router navigation events
    removeStartListener = router.on('start', () => {
        isPageLoading.value = true;
    });
    removeFinishListener = router.on('finish', () => {
        isPageLoading.value = false;
    });

    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
    if (typeof removeStartListener === 'function') removeStartListener();
    if (typeof removeFinishListener === 'function') removeFinishListener();
});

const handleKeydown = (e) => {
    // Shortcut Ctrl+B or Alt+B to toggle sidebar
    if ((e.ctrlKey || e.metaKey || e.altKey) && e.key.toLowerCase() === 'b') {
        e.preventDefault();
        toggleSidebar();
    }
};

const toggleSidebar = () => {
    if (window.innerWidth < 1024) {
        mobileSidebarOpen.value = !mobileSidebarOpen.value;
    } else {
        desktopSidebarOpen.value = !desktopSidebarOpen.value;
        try {
            localStorage.setItem('rukunin_admin_desktop_sidebar', desktopSidebarOpen.value);
        } catch (e) {}
    }
};

const closeMobileSidebar = () => {
    mobileSidebarOpen.value = false;
};

const toggleDesktopSidebar = () => {
    desktopSidebarOpen.value = !desktopSidebarOpen.value;
    try {
        localStorage.setItem('rukunin_admin_desktop_sidebar', desktopSidebarOpen.value);
    } catch (e) {}
};
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-sky-50/40">
        <!-- Responsive Sidebar -->
        <Sidebar
            :mobileOpen="mobileSidebarOpen"
            :desktopOpen="desktopSidebarOpen"
            @close-mobile="closeMobileSidebar"
            @toggle-desktop="toggleDesktopSidebar"
        />

        <!-- Main Content Area -->
        <div class="relative flex flex-col flex-1 min-w-0 overflow-x-hidden overflow-y-auto">
            <Header
                :mobileOpen="mobileSidebarOpen"
                :desktopOpen="desktopSidebarOpen"
                @toggle-sidebar="toggleSidebar"
            />
            <main class="w-full max-w-screen-2xl p-3.5 sm:p-5 md:p-6 lg:p-8 2xl:p-10 mx-auto relative">
                <!-- Floating Route Loading Indicator -->
                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="opacity-0 -translate-y-2"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-2"
                >
                    <div
                        v-if="isPageLoading"
                        class="fixed top-4 right-6 z-[9999] pointer-events-none flex items-center gap-2.5 px-3.5 py-1.5 rounded-full bg-slate-900/90 text-white backdrop-blur-md shadow-lg text-xs font-semibold tracking-wide border border-slate-700/50"
                    >
                        <svg class="w-3.5 h-3.5 animate-spin text-sky-400" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Memuat data...</span>
                    </div>
                </Transition>

                <!-- Flash Alert Toast / Banner -->
                <Transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 -translate-y-3"
                    enter-to-class="opacity-100 translate-y-0"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="opacity-100 translate-y-0"
                    leave-to-class="opacity-0 -translate-y-3"
                >
                    <div
                        v-if="showFlashAlert && (flashSuccess || flashError)"
                        class="mb-5 p-4 rounded-2xl flex items-start justify-between gap-3 shadow-xs border transition"
                        :class="flashError ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900'"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0"
                                :class="flashError ? 'bg-rose-500 text-white' : 'bg-emerald-500 text-white'"
                            >
                                <svg v-if="flashError" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </span>
                            <div>
                                <h4 class="text-xs font-bold">{{ flashError ? 'Pemberitahuan Sistem' : 'Berhasil' }}</h4>
                                <p class="text-xs mt-0.5 opacity-90">{{ flashError || flashSuccess }}</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="showFlashAlert = false"
                            class="p-1 rounded-lg opacity-60 hover:opacity-100 transition"
                            title="Tutup pesan"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </Transition>

                <slot />
            </main>
        </div>
    </div>
</template>
