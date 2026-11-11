<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const logoError = ref(false);
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-sky-50/40 px-4 pt-10 sm:justify-center sm:pt-0"
    >
        <div class="text-center">
            <Link href="/" class="inline-flex flex-col items-center gap-2.5">
                <img
                    v-if="!logoError"
                    src="/images/logo-login.png"
                    alt="Logo Gria RT 14"
                    class="h-20 w-auto max-w-[220px] object-contain drop-shadow-xs transition"
                    @error="logoError = true"
                />
                <div
                    v-else
                    class="w-14 h-14 rounded-2xl bg-sky-500 text-white font-black text-2xl flex items-center justify-center shadow-xs tracking-wider"
                >
                    G14
                </div>
                <div>
                    <span class="text-xl font-extrabold text-slate-900 block tracking-tight">Gria RT 14</span>
                    <span class="text-xs font-bold text-sky-600 uppercase tracking-wider">Sistem Informasi Warga</span>
                </div>
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-6 border border-sky-100 shadow-md rounded-2xl sm:max-w-md"
        >
            <slot />
        </div>
    </div>
</template>
