<script setup>
import { ref } from 'vue';
import Sidebar from '@/Components/Admin/Sidebar.vue';
import Header from '@/Components/Admin/Header.vue';

const sidebarOpen = ref(false);
</script>

<template>
    <div class="flex h-screen overflow-hidden bg-sky-50/40">
        <Sidebar :sidebarOpen="sidebarOpen" @close-sidebar="sidebarOpen = false" />
        <div class="relative flex flex-col flex-1 overflow-x-hidden overflow-y-auto">
            <Header :sidebarOpen="sidebarOpen" @toggle-sidebar="sidebarOpen = !sidebarOpen" />
            <main class="w-full max-w-screen-2xl p-4 mx-auto md:p-6 2xl:p-10">
                <slot />
            </main>
        </div>
    </div>
</template>
