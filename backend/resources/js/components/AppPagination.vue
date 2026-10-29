<template>
    <div
        v-if="total > 0"
        class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100/90 px-4 py-3 sm:px-5 sm:py-3.5 dark:border-white/[0.06] bg-slate-50/50 dark:bg-white/[0.015]"
    >
        <!-- Left: Per page selector -->
        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <span class="font-medium">{{ t('pagination.show') }}</span>
            <AppSelect
                v-if="perPage"
                :model-value="perPage"
                class="input select py-1 px-2.5 text-xs w-auto min-w-[70px] rounded-lg font-semibold bg-white dark:bg-white/5 border-slate-200/80 dark:border-white/10"
                :aria-label="t('pagination.rowsPerPage')"
                @update:model-value="$emit('update:perPage', Number($event))"
            >
                <option v-for="opt in perPageOptions" :key="opt" :value="opt">{{ opt }}</option>
            </AppSelect>
            <span class="font-medium">{{ t('pagination.perPage') }}</span>
        </div>

        <!-- Center: Showing Range -->
        <p class="text-xs text-slate-500 dark:text-slate-400">
            {{ t('pagination.showing') }}
            <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ range.from }}–{{ range.to }}</span>
            {{ t('pagination.of') }}
            <span class="font-bold text-slate-900 dark:text-white tabular-nums">{{ number(total) }}</span>
            {{ t('pagination.entries') }}
        </p>

        <!-- Right: Modern Page Buttons -->
        <div class="flex items-center gap-1">
            <!-- First -->
            <button
                type="button"
                class="btn btn-ghost btn-sm h-8 w-8 p-0 rounded-lg text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white disabled:opacity-30"
                :disabled="page <= 1"
                :aria-label="t('pagination.first')"
                :title="t('pagination.first')"
                @click="go(1)"
            >
                <ChevronsLeft class="h-3.5 w-3.5" />
            </button>

            <!-- Prev -->
            <button
                type="button"
                class="btn btn-ghost btn-sm h-8 w-8 p-0 rounded-lg text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white disabled:opacity-30"
                :disabled="page <= 1"
                :aria-label="t('pagination.previous')"
                :title="t('pagination.previous')"
                @click="go(page - 1)"
            >
                <ChevronLeft class="h-3.5 w-3.5" />
            </button>

            <!-- Numbered Pages -->
            <div class="hidden sm:flex items-center gap-1">
                <template v-for="(p, idx) in visiblePages" :key="`p-${idx}`">
                    <span v-if="p === '...'" class="px-1.5 text-xs text-slate-400 select-none">…</span>
                    <button
                        v-else
                        type="button"
                        class="h-8 min-w-[32px] px-2 text-xs font-bold rounded-lg transition-all duration-150 tabular-nums"
                        :class="
                            page === p
                                ? 'bg-gradient-to-r from-brand-600 to-violet-600 text-white shadow-xs ring-1 ring-brand-500/40'
                                : 'text-slate-600 hover:bg-slate-200/60 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white'
                        "
                        @click="go(p)"
                    >
                        {{ p }}
                    </button>
                </template>
            </div>

            <!-- Mobile compact page indicator -->
            <span class="sm:hidden px-2 text-xs font-bold text-slate-700 dark:text-slate-200 tabular-nums">
                {{ page }} / {{ pageCount }}
            </span>

            <!-- Next -->
            <button
                type="button"
                class="btn btn-ghost btn-sm h-8 w-8 p-0 rounded-lg text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white disabled:opacity-30"
                :disabled="page >= pageCount"
                :aria-label="t('pagination.next')"
                :title="t('pagination.next')"
                @click="go(page + 1)"
            >
                <ChevronRight class="h-3.5 w-3.5" />
            </button>

            <!-- Last -->
            <button
                type="button"
                class="btn btn-ghost btn-sm h-8 w-8 p-0 rounded-lg text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white disabled:opacity-30"
                :disabled="page >= pageCount"
                :aria-label="t('pagination.last')"
                :title="t('pagination.last')"
                @click="go(pageCount)"
            >
                <ChevronsRight class="h-3.5 w-3.5" />
            </button>
        </div>
    </div>
</template>


<script setup>
import { computed } from 'vue';
import { ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from '@lucide/vue';

/*
| 2026 Full Option Table Pagination:
| Per-page selector, smart page pill jumpers, and exact item range indicators.
*/
const props = defineProps({
    page: { type: Number, default: 1 },
    pageCount: { type: Number, default: 1 },
    total: { type: Number, default: 0 },
    range: { type: Object, default: () => ({ from: 0, to: 0 }) },
    perPage: { type: Number, default: 10 },
    perPageOptions: { type: Array, default: () => [10, 25, 50, 100] },
});

const emit = defineEmits(['update:page', 'update:perPage']);

const { number } = useFormat();

/** 'Show', 'per page', 'Showing … of … entries' - the words under every table. */
const { t } = useLocale();

function go(next) {
    const clamped = Math.min(Math.max(1, next), props.pageCount);
    if (clamped !== props.page) emit('update:page', clamped);
}

const visiblePages = computed(() => {
    const totalP = props.pageCount;
    const current = props.page;

    if (totalP <= 7) {
        return Array.from({ length: totalP }, (_, i) => i + 1);
    }

    if (current <= 4) {
        return [1, 2, 3, 4, 5, '...', totalP];
    }

    if (current >= totalP - 3) {
        return [1, '...', totalP - 4, totalP - 3, totalP - 2, totalP - 1, totalP];
    }

    return [1, '...', current - 1, current, current + 1, '...', totalP];
});
</script>
