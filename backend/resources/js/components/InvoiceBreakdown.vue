<template>
    <div>
        <!-- Every cost of the invoice, with the discount that came off it. The
             rows come from the invoice itself when it carries them, and are read
             from its own columns when it was written before that. -->
        <dl class="divide-y divide-slate-100 text-sm dark:divide-white/5">
            <div v-for="row in lines.rows" :key="row.key" class="flex items-start justify-between gap-4 py-2.5">
                <dt class="min-w-0">
                    <span class="text-slate-600 dark:text-slate-300">{{ row.label }}</span>
                    <span v-if="row.off > 0" class="mt-0.5 block text-[11px] text-emerald-600">
                        − {{ money(row.off) }} off
                    </span>
                </dt>
                <dd class="shrink-0 text-right font-medium text-slate-800 tabular-nums dark:text-slate-100">
                    {{ money(row.net) }}
                    <span v-if="row.off > 0" class="block text-[11px] font-normal text-slate-400 line-through">
                        {{ money(row.amount) }}
                    </span>
                </dd>
            </div>

            <!-- An invoice written before the discounts were kept apart carries
                 the whole of it in one figure. -->
            <div v-if="lines.whole" class="flex items-center justify-between gap-4 py-2.5">
                <dt class="text-slate-600 dark:text-slate-300">Discount</dt>
                <dd class="shrink-0 font-medium text-emerald-600">− {{ money(bill.discounts) }}</dd>
            </div>

            <div v-if="lines.rows.length === 0" class="flex items-center justify-between gap-4 py-2.5">
                <dt class="text-slate-400">No charges on this invoice</dt>
                <dd class="font-medium text-slate-800 dark:text-slate-100">{{ money(0) }}</dd>
            </div>
        </dl>

        <dl class="mt-2 divide-y divide-slate-100 text-sm dark:divide-white/5">
            <div class="flex items-center justify-between gap-4 py-2.5">
                <dt class="text-slate-500 dark:text-slate-400">Total</dt>
                <dd class="text-base font-bold text-slate-900 tabular-nums dark:text-white">{{ money(bill.total_due) }}</dd>
            </div>

            <div v-if="paid" class="flex items-center justify-between gap-4 py-2.5">
                <dt class="text-slate-500 dark:text-slate-400">Paid</dt>
                <dd class="font-medium text-emerald-600 tabular-nums">{{ money(bill.amount_paid) }}</dd>
            </div>

            <div v-if="paid" class="flex items-center justify-between gap-4 py-2.5">
                <dt class="text-slate-500 dark:text-slate-400">Balance</dt>
                <dd
                    class="font-bold tabular-nums"
                    :class="balance > 0 ? 'text-rose-600' : 'text-emerald-600'"
                >
                    {{ money(balance) }}
                </dd>
            </div>
        </dl>

        <p v-if="isKhr" class="mt-2 text-[11px] text-slate-400">
            Shown in riel at the dorm's own rate; the invoice itself is kept in US dollars.
        </p>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { invoiceLines } from '~/utils/discount';

/*
| One invoice, cost by cost.
|
| The student's page, the office's page and the receipt the payment sheet ends
| on all print the same thing, so the rows are worked out once (utils/discount)
| and drawn once here.
*/
const props = defineProps({
    bill: { type: Object, default: () => ({}) },
    /** Print the paid / balance lines as well as the total. */
    paid: { type: Boolean, default: true },
});

const { money, isKhr } = useFormat();

const lines = computed(() => invoiceLines(props.bill));
const balance = computed(() => parseFloat(props.bill?.remaining_balance) || 0);
</script>
