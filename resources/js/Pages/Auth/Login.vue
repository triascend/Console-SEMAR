<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
        default: true,
    },
    status: {
        type: String,
        default: null,
    },
});

const page = usePage();

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

const showPassword = ref(false);
const logoError = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Log In - SEMAR by Triascend" />

    <div class="min-h-screen relative overflow-hidden bg-white flex flex-col justify-between font-poppins selection:bg-indigo-500 selection:text-white">
        <!-- ==================== BACKGROUND WAVE & TEXTURE ==================== -->
        <div class="absolute inset-0 pointer-events-none z-0">
            <svg
                class="w-full h-full object-cover object-bottom"
                viewBox="0 0 1440 900"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
                preserveAspectRatio="none"
            >
                <defs>
                    <!-- Diagonal Wave Gradient: Violet -> Royal Blue -> Sky Cyan -->
                    <linearGradient id="waveGradient" x1="0%" y1="90%" x2="100%" y2="15%">
                        <stop offset="0%" stop-color="#7B3FE4" />
                        <stop offset="48%" stop-color="#5663F7" />
                        <stop offset="100%" stop-color="#23B5F3" />
                    </linearGradient>

                    <!-- Subtle White Dot Grid Texture Pattern -->
                    <pattern id="dotGrid" x="0" y="0" width="24" height="24" patternUnits="userSpaceOnUse">
                        <circle cx="2" cy="2" r="1.25" fill="#FFFFFF" fill-opacity="0.14" />
                    </pattern>
                </defs>

                <!-- Wave Path: Starts mid-left, dips bottom-left of card, sweeps high right, slopes to right edge -->
                <path
                    d="M 0,470 C 240,470 380,590 580,590 C 780,590 940,225 1170,225 C 1290,225 1375,280 1440,340 L 1440,900 L 0,900 Z"
                    fill="url(#waveGradient)"
                />

                <!-- Clipped Dot Grid Texture Layer Overlay -->
                <path
                    d="M 0,470 C 240,470 380,590 580,590 C 780,590 940,225 1170,225 C 1290,225 1375,280 1440,340 L 1440,900 L 0,900 Z"
                    fill="url(#dotGrid)"
                />
            </svg>
        </div>

        <!-- ==================== TOP HEADER ==================== -->
        <header class="w-full px-6 py-6 sm:px-12 sm:py-8 flex items-center justify-between z-20 shrink-0">
            <!-- Brand Logo (Top-Left) -->
            <div class="flex items-center gap-3.5 select-none">
                <!-- If Custom Logo uploaded by Superadmin -->
                <img
                    v-if="page.props.app_branding?.logo && !logoError"
                    :src="page.props.app_branding.logo"
                    :alt="page.props.app_branding?.name || 'SEMAR'"
                    class="h-10 w-auto max-w-[56px] object-contain rounded-xl shadow-xs shrink-0"
                    @error="logoError = true"
                />
                <!-- Default Icon (3 Stacked Isometric Layers from reference image) -->
                <div
                    v-else
                    class="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#7B3FE4] via-[#5663F7] to-[#23B5F3] flex items-center justify-center text-white shadow-md shadow-indigo-500/25 shrink-0"
                >
                    <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2L2 7l10 5 10-5-10-5z" />
                        <path d="M2 12l10 5 10-5" />
                        <path d="M2 17l10 5 10-5" />
                    </svg>
                </div>

                <!-- SEMAR on top, by Triascend underneath -->
                <div class="flex flex-col">
                    <span class="text-2xl font-black text-[#1E1E2D] tracking-tight leading-none font-sans">
                        {{ page.props.app_branding?.name || 'SEMAR' }}
                    </span>
                    <span class="text-[11px] font-medium text-[#6B7280] tracking-normal leading-tight mt-1">
                        {{ page.props.app_branding?.tagline || 'by Triascend' }}
                    </span>
                </div>
            </div>

            <!-- Top-Right: Completely empty per specifications -->
            <div class="w-12 h-6"></div>
        </header>

        <!-- ==================== MAIN CONTENT & LOGIN CARD ==================== -->
        <main class="flex-1 flex flex-col items-center justify-center px-4 py-6 sm:py-8 z-10 w-full my-auto">
            <!-- Centered Floating White Login Card -->
            <div class="w-full max-w-[460px] bg-white rounded-xl px-7 py-9 sm:px-10 sm:py-11 shadow-[0_20px_60px_-15px_rgba(15,23,42,0.18)] border border-slate-100/60 relative">
                <!-- Card Title -->
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-7 text-center tracking-tight">
                    Welcome back!
                </h1>

                <!-- Status / Flash Error Message -->
                <div v-if="status" class="mb-5 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 p-3 rounded-lg flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ status }}</span>
                </div>
                <div v-if="page.props.flash?.error" class="mb-5 text-xs font-medium text-rose-800 bg-rose-50 border border-rose-200 p-3 rounded-lg flex items-center gap-2">
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ page.props.flash.error }}</span>
                </div>

                <!-- Login Form -->
                <form @submit.prevent="submit" class="space-y-5">
                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-gray-800 mb-1.5">
                            Email
                        </label>
                        <div class="relative flex items-center">
                            <!-- Outline Envelope Icon -->
                            <span class="absolute left-3.5 text-gray-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Enter your email"
                                class="w-full pl-10 pr-4 py-3 bg-white border border-gray-200 rounded-lg text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition duration-150"
                                :class="{ 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30': form.errors.email }"
                            />
                        </div>
                        <p v-if="form.errors.email" class="mt-1.5 text-xs text-rose-500 font-medium">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-gray-800 mb-1.5">
                            Password
                        </label>
                        <div class="relative flex items-center">
                            <!-- Outline Lock Icon -->
                            <span class="absolute left-3.5 text-gray-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0110 0v4" />
                                </svg>
                            </span>
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Enter password"
                                class="w-full pl-10 pr-32 py-3 bg-white border border-gray-200 rounded-lg text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition duration-150"
                                :class="{ 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30': form.errors.password }"
                            />
                            <!-- Inline Clickable Link "Forgot Password?" -->
                            <div class="absolute right-3.5 flex items-center">
                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-xs font-medium text-indigo-500 hover:text-indigo-600 transition focus:outline-none"
                                >
                                    Forgot Password?
                                </Link>
                                <span
                                    v-else
                                    class="text-xs font-medium text-indigo-500"
                                >
                                    Forgot Password?
                                </span>
                            </div>
                        </div>
                        <p v-if="form.errors.password" class="mt-1.5 text-xs text-rose-500 font-medium">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full py-3.5 mt-6 rounded-lg bg-[#7B68EE] hover:bg-[#6A56E5] active:bg-[#5E4AD8] text-white font-semibold shadow-lg shadow-indigo-500/30 transition duration-150 flex items-center justify-center gap-2 disabled:opacity-70 disabled:cursor-not-allowed cursor-pointer"
                    >
                        <svg v-if="form.processing" class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Log In</span>
                    </button>
                </form>
            </div>

            <!-- Bottom Tagline (Outside Card) -->
            <p class="text-xs font-semibold tracking-[0.18em] text-white/95 uppercase mt-8 text-center select-none drop-shadow-xs">
                {{ page.props.app_branding?.tagline_bottom || 'SISTEM INFORMASI WARGA' }}
            </p>
        </main>

        <!-- Bottom Spacer to keep layout balanced on all screens -->
        <footer class="w-full py-4 z-20 shrink-0"></footer>
    </div>
</template>
