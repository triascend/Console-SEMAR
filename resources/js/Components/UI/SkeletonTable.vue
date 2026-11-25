<script setup>
defineProps({
    rows: {
        type: Number,
        default: 5,
    },
    cols: {
        type: Number,
        default: 5,
    },
    showMobile: {
        type: Boolean,
        default: true,
    },
});
</script>

<template>
    <div class="w-full">
        <!-- Desktop Table Skeleton -->
        <div class="hidden md:block bg-white rounded-2xl border border-sky-100 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm animate-pulse">
                    <thead class="bg-sky-50/60 border-b border-sky-100">
                        <tr>
                            <th v-for="c in cols" :key="'th-' + c" class="py-3.5 px-6">
                                <div class="h-3.5 bg-slate-200/80 rounded-md w-24"></div>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sky-50/70">
                        <tr v-for="r in rows" :key="'tr-' + r" class="hover:bg-slate-50/40">
                            <!-- Col 1: Avatar + 2 lines of text -->
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-slate-200 shrink-0"></div>
                                    <div class="space-y-1.5 flex-1 min-w-[120px]">
                                        <div class="h-3.5 bg-slate-200 rounded w-32"></div>
                                        <div class="h-2.5 bg-slate-100 rounded w-20"></div>
                                    </div>
                                </div>
                            </td>
                            <!-- Middle cols -->
                            <td v-for="c in (cols - 2)" :key="'td-' + r + '-' + c" class="py-4 px-6">
                                <div class="space-y-1.5">
                                    <div class="h-3 bg-slate-200 rounded" :style="{ width: (50 + ((r * 13 + c * 17) % 40)) + '%' }"></div>
                                    <div class="h-2 bg-slate-100 rounded" :style="{ width: (30 + ((r * 11 + c * 19) % 30)) + '%' }"></div>
                                </div>
                            </td>
                            <!-- Action Col -->
                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <div class="w-14 h-7 bg-slate-200 rounded-lg"></div>
                                    <div class="w-14 h-7 bg-slate-200/70 rounded-lg"></div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Card Skeleton -->
        <div v-if="showMobile" class="md:hidden space-y-3 animate-pulse">
            <div
                v-for="m in rows"
                :key="'m-' + m"
                class="bg-white p-4 rounded-2xl border border-sky-100 shadow-xs space-y-3"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="w-10 h-10 rounded-xl bg-slate-200 shrink-0"></div>
                        <div class="space-y-1.5 flex-1">
                            <div class="h-3.5 bg-slate-200 rounded w-36"></div>
                            <div class="h-2.5 bg-slate-100 rounded w-24"></div>
                        </div>
                    </div>
                    <div class="w-14 h-5 bg-slate-200 rounded-full shrink-0"></div>
                </div>

                <div class="p-2.5 bg-slate-50 rounded-xl space-y-2">
                    <div class="h-2.5 bg-slate-200 rounded w-3/4"></div>
                    <div class="h-2 bg-slate-100 rounded w-1/2"></div>
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                    <div class="flex-1 h-8 bg-slate-200 rounded-xl"></div>
                    <div class="w-16 h-8 bg-slate-200/70 rounded-xl"></div>
                </div>
            </div>
        </div>
    </div>
</template>
