<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    loadingText: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center gap-2 rounded-xl border border-transparent bg-rose-600 px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-white transition duration-150 ease-in-out hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2 active:bg-rose-800 shadow-xs disabled:opacity-60 disabled:cursor-not-allowed select-none"
    >
        <svg
            v-if="loading"
            class="w-4 h-4 animate-spin text-white shrink-0"
            fill="none"
            viewBox="0 0 24 24"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
        </svg>
        <span v-if="loading && loadingText">{{ loadingText }}</span>
        <slot v-else />
    </button>
</template>
