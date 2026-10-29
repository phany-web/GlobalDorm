<template>
    <header class="mb-5 flex flex-wrap items-end justify-between gap-3 sm:mb-6 sm:gap-4">
        <div class="min-w-0">
            <p v-if="eyebrow" class="text-[11px] font-semibold tracking-wider text-brand-600 uppercase dark:text-brand-300">
                {{ tc(eyebrow) }}
            </p>
            <h1 class="mt-1 truncate text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl dark:text-white">
                {{ tc(title) }}
            </h1>
            <p v-if="subtitle" class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ tc(subtitle) }}</p>
        </div>

        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto print:hidden">
            <slot name="actions" />
            <AppCurrencyToggle v-if="currency" />
            <button v-if="refresh" type="button" class="btn btn-secondary btn-sm" :disabled="busy" @click="emit('refresh')">
                <RefreshCw class="h-4 w-4" :class="busy ? 'animate-spin' : ''" />
                {{ t('common.refresh') }}
            </button>
        </div>
    </header>
</template>

<script setup>
import { RefreshCw } from '@lucide/vue';

/*
| The top of every dashboard page: what this page is, one quiet line about it,
| and the buttons that belong to it on the right - the currency switch and a
| retry, plus whatever the page passes in the `actions` slot.
|
|   <AppPageHeader title="Billing" subtitle="Invoices and outstanding balances" refresh :busy="loading" @refresh="load">
|       <template #actions><NuxtLink to="/dashboard/billing/create" class="btn btn-primary">...</NuxtLink></template>
|   </AppPageHeader>
*/
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
    eyebrow: { type: String, default: '' },
    /** Show the USD/KHR switch. */
    currency: { type: Boolean, default: true },
    /** Show the refresh button. */
    refresh: { type: Boolean, default: false },
    /** A request is in flight: the refresh icon turns. */
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['refresh']);

/*
| The title and the line under it arrive as English props from the page
| (`title="Students"`), so they are translated on the way out rather than at
| every call site - see i18n/content.js and tc() in useLocale().
*/
const { t, tc } = useLocale();
</script>
