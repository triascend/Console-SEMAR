<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import Sidebar from '@/Components/Admin/Sidebar.vue';
import Header from '@/Components/Admin/Header.vue';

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

    window.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeydown);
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
            <main class="w-full max-w-screen-2xl p-3.5 sm:p-5 md:p-6 lg:p-8 2xl:p-10 mx-auto">
                <slot />
            </main>
        </div>
    </div>
</template>
