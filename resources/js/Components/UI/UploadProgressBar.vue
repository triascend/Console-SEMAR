<script setup>
import { computed } from 'vue';

const props = defineProps({
    progress: {
        type: [Number, Object],
        default: null,
    },
    label: {
        type: String,
        default: 'Mengunggah berkas...',
    },
});

const percentage = computed(() => {
    if (props.progress === null || props.progress === undefined) return 0;
    if (typeof props.progress === 'number') return Math.min(100, Math.max(0, Math.round(props.progress)));
    if (typeof props.progress === 'object' && props.progress.percentage !== undefined) {
        return Math.min(100, Math.max(0, Math.round(props.progress.percentage)));
    }
    return 0;
});
</script>

<template>
    <div v-if="percentage > 0 && percentage < 100" class="w-full space-y-1.5 py-2">
        <div class="flex items-center justify-between text-xs font-semibold">
            <span class="text-sky-700 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 animate-spin text-sky-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>{{ label }}</span>
            </span>
            <span class="text-sky-600 font-mono text-xs font-bold">{{ percentage }}%</span>
        </div>
        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200/60 shadow-inner">
            <div
                class="bg-gradient-to-r from-sky-500 to-indigo-600 h-2 rounded-full transition-all duration-300 ease-out"
                :style="{ width: percentage + '%' }"
            ></div>
        </div>
    </div>
</template>
