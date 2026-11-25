<script setup>
defineProps({
    count: {
        type: Number,
        default: 4,
    },
});
</script>

<template>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 animate-pulse">
        <div
            v-for="i in count"
            :key="'stat-skeleton-' + i"
            class="bg-white p-5 rounded-2xl border border-sky-100 shadow-xs space-y-3"
        >
            <div class="flex items-center justify-between">
                <div class="h-3 bg-slate-200 rounded w-24"></div>
                <div class="w-8 h-8 rounded-lg bg-slate-100"></div>
            </div>
            <div class="h-8 bg-slate-200 rounded w-16"></div>
            <div class="flex items-center gap-2 pt-1">
                <div class="h-2.5 bg-slate-200 rounded w-16"></div>
                <div class="h-2 bg-slate-100 rounded-full w-2"></div>
                <div class="h-2.5 bg-slate-200 rounded w-20"></div>
            </div>
        </div>
    </div>
</template>
