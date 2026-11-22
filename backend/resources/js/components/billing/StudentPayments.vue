<template>
    <div class="mx-auto max-w-3xl">
        <!-- The summary, in a sentence rather than four tiles. -->
        <section class="rounded-3xl border border-slate-200/80 bg-white px-5 py-6 sm:px-8 dark:border-white/10 dark:bg-slate-900">
            <template v-if="payments.length">
                <p class="text-sm text-slate-500 dark:text-slate-400">
                    {{ year === thisYear ? 'Paid so far this year' : `Paid in ${year}` }}
                </p>
                <p class="mt-2 text-[40px] leading-none font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">
                    {{ money(yearTotal) }}
                </p>
                <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">
                    {{ yearReceipts.length }} {{ yearReceipts.length === 1 ? 'receipt' : 'receipts' }}
                    <template v-if="years.length > 1">, {{ money(allTotal) }} since you moved in</template>
                </p>
            </template>

            <div v-else class="flex items-center gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400">
                    <Receipt class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">No payments yet</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Your receipts will show up here after you pay an invoice.</p>
                </div>
            </div>

            <!-- Still owed: the way to pay, right where the money is counted. -->
            <div
                v-if="outstanding > 0"
                class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-amber-50 px-4 py-3 dark:bg-amber-500/10"
            >
                <p class="text-sm text-amber-800 dark:text-amber-200">
                    <span class="font-semibold tabular-nums">{{ money(outstanding) }}</span> is still open on your invoices.
                </p>
                <NuxtLink :to="payLink" class="btn btn-primary btn-sm">
                    <QrCode class="h-4 w-4" />
                    Pay now
                </NuxtLink>
            </div>
        </section>

        <!-- Receipts, a month at a time. -->
        <section v-if="payments.length" class="mt-8" aria-labelledby="receipts-heading">
            <div class="flex items-center justify-between gap-3">
                <h2 id="receipts-heading" class="text-[15px] font-semibold text-slate-800 dark:text-slate-100">Receipts</h2>

                <div v-if="years.length > 1" class="inline-flex rounded-xl bg-slate-100 p-0.5 dark:bg-white/5" role="group" aria-label="Year">
                    <button
                        v-for="option in years"
                        :key="option"
                        type="button"
                        class="rounded-[10px] px-3 py-1 text-xs font-semibold tabular-nums transition-colors"
                        :class="year === option
                            ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                            : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                        :aria-pressed="year === option"
                        @click="year = option"
                    >
                        {{ option }}
                    </button>
                </div>
            </div>

            <div v-for="group in groups" :key="group.key" class="mt-5">
                <h3 class="flex items-baseline justify-between px-1 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <span>{{ group.label }}</span>
                    <span v-if="group.items.length > 1" class="tabular-nums">{{ money(group.total) }}</span>
                </h3>

                <ul class="mt-2 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200/80 bg-white dark:divide-white/5 dark:border-white/10 dark:bg-slate-900">
                    <li v-for="payment in group.items" :key="payment.id">
                        <NuxtLink
                            :to="`/dashboard/payments/${payment.id}`"
                            class="flex items-center gap-3.5 px-4 py-3.5 transition-colors hover:bg-slate-50 focus-visible:bg-slate-50 sm:px-5 dark:hover:bg-white/[0.03] dark:focus-visible:bg-white/[0.03]"
                        >
                            <span
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                                :class="methodStyle(payment.payment_method)"
                                aria-hidden="true"
                            >
                                <component :is="methodIcon(payment.payment_method)" class="h-5 w-5" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ purpose(payment) }}</p>
                                <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                    {{ methodLabel(payment.payment_method) }}, {{ when(payment) }}
                                </p>
                            </div>

                            <div class="shrink-0 text-right">
                                <p class="text-sm font-semibold text-slate-900 tabular-nums dark:text-white">{{ money(payment.amount) }}</p>
                                <p v-if="payment.status !== 'completed'" class="text-[11px] font-semibold" :class="statusTone(payment.status)">
                                    {{ humanise(payment.status) }}
                                </p>
                                <p v-else-if="riel(payment)" class="text-[11px] text-slate-500 tabular-nums dark:text-slate-400">{{ riel(payment) }}</p>
                            </div>

                            <ChevronRight class="h-4 w-4 shrink-0 text-slate-300 dark:text-slate-600" aria-hidden="true" />
                        </NuxtLink>
                    </li>
                </ul>
            </div>
        </section>
    </div>
</template>

<script setup>
import { Banknote, ChevronRight, CreditCard, Landmark, QrCode, Receipt, Smartphone } from '@lucide/vue';
import { PAYMENT_METHODS } from '~/utils/constants';

/*
| A resident's payments: what they have paid this year, what is still open
| (with the way to pay it), and every receipt grouped by the month it was paid.
| The office keeps its register; this is only the student's view.
*/
const props = defineProps({
    payments: { type: Array, default: () => [] },
    bills: { type: Array, default: () => [] },
});

const { money, monthLabel, monthIndex, humanise } = useFormat();

const thisYear = new Date().getFullYear();

function paidOn(payment) {
    return new Date(payment?.paid_at || payment?.created_at || 0);
}

function amount(list) {
    return list.reduce((sum, payment) => sum + (parseFloat(payment.amount) || 0), 0);
}

/** Money that actually counts: refunded or failed receipts are listed, not added. */
const counted = computed(() => props.payments.filter((payment) => payment.status === 'completed'));

const years = computed(() =>
    [...new Set(props.payments.map((payment) => paidOn(payment).getFullYear()).filter((y) => y > 1970))].sort((a, b) => b - a),
);

const year = ref(thisYear);

watch(
    years,
    (list) => {
        if (list.length && !list.includes(year.value)) year.value = list[0];
    },
    { immediate: true },
);

const yearReceipts = computed(() => props.payments.filter((payment) => paidOn(payment).getFullYear() === year.value));
const yearTotal = computed(() => amount(counted.value.filter((payment) => paidOn(payment).getFullYear() === year.value)));
const allTotal = computed(() => amount(counted.value));

/** Receipts of the chosen year, newest month first. */
const groups = computed(() => {
    const byMonth = new Map();

    [...yearReceipts.value]
        .sort((a, b) => paidOn(b) - paidOn(a))
        .forEach((payment) => {
            const month = paidOn(payment).getMonth();
            if (!byMonth.has(month)) byMonth.set(month, []);
            byMonth.get(month).push(payment);
        });

    return [...byMonth.entries()].map(([month, items]) => ({
        key: `${year.value}-${month}`,
        label: monthLabel(month + 1, year.value),
        items,
        total: amount(items.filter((payment) => payment.status === 'completed')),
    }));
});

/* -------------------------------------------------------- what is still owed */

const owing = computed(() =>
    props.bills
        .filter((bill) => (parseFloat(bill.remaining_balance) || 0) > 0)
        .sort((a, b) => Number(a.year) * 12 + monthIndex(a.month) - (Number(b.year) * 12 + monthIndex(b.month))),
);

const outstanding = computed(() => owing.value.reduce((sum, bill) => sum + (parseFloat(bill.remaining_balance) || 0), 0));

/** Billing opens the pay sheet on the oldest open invoice. */
const payLink = computed(() => (owing.value[0] ? `/dashboard/billing?pay=${owing.value[0].id}` : '/dashboard/billing'));

/* ------------------------------------------------------------- one receipt */

/** 'November 2026 rent', or what the office called the invoice. */
function purpose(payment) {
    const bill = payment.bill;
    if (!bill) return 'Payment';
    const month = monthLabel(bill.month, bill.year);
    return bill.title ? `${bill.title}, ${month}` : `${month} rent`;
}

function when(payment) {
    return paidOn(payment).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
}

function methodLabel(value) {
    if (value === 'aba') return 'KHQR';
    return PAYMENT_METHODS.find((option) => option.value === value)?.label || humanise(value);
}

function methodIcon(value) {
    return { aba: QrCode, cash: Banknote, bank_transfer: Landmark, credit_card: CreditCard, wing: Smartphone, piay: Smartphone }[value] || Receipt;
}

function methodStyle(value) {
    if (value === 'aba') return 'bg-red-50 text-[#E12328] dark:bg-red-500/10 dark:text-red-300';
    if (value === 'cash') return 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300';
    return 'bg-slate-100 text-slate-600 dark:bg-white/5 dark:text-slate-300';
}

function statusTone(status) {
    return status === 'pending' ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400';
}

/** What was counted out in riel, worked back from the stored dollars. */
function riel(payment) {
    if (payment?.currency !== 'KHR') return '';
    const rate = parseFloat(payment?.exchange_rate) || 0;
    const usd = parseFloat(payment?.amount) || 0;
    return rate && usd ? money(usd * rate, 'KHR') : '';
}
</script>
