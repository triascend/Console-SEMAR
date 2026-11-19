<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-slate-50/70 px-4 pt-10 sm:justify-center sm:pt-0"
    >
        <div class="text-center">
            <Link href="/login" class="inline-flex flex-col items-center gap-3 group">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-sky-600 via-sky-500 to-indigo-600 text-white flex items-center justify-center shadow-lg shadow-sky-500/25 ring-4 ring-sky-100 group-hover:scale-105 transition-transform duration-200">
                    <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div class="text-center">
                    <span class="text-3xl font-black text-slate-900 tracking-wider block font-sans">SEMAR</span>
                    <span class="text-xs font-semibold text-slate-500 tracking-normal block -mt-0.5">by Triascend</span>
                </div>
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-6 border border-slate-200/80 shadow-md rounded-2xl sm:max-w-md"
        >
            <slot />
        </div>

        <div class="mt-6 text-center text-xs text-slate-400">
            &copy; {{ new Date().getFullYear() }} SEMAR by Triascend. All rights reserved.
        </div>
    </div>
</template>
