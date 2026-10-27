<template>
    <div>
        <AppPageHeader
            eyebrow="Receipt"
            :title="payment?.payment_number || 'Receipt'"
            :subtitle="subtitle"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <NuxtLink to="/dashboard/payments" class="btn btn-secondary btn-sm print:hidden">
                    <ArrowLeft class="h-4 w-4" />
                    {{ isStudent ? 'My receipts' : 'Register' }}
                </NuxtLink>

                <button
                    v-if="payment"
                    type="button"
                    class="btn btn-secondary btn-sm print:hidden"
                    @click="printReceipt"
                >
                    <Printer class="h-4 w-4" />
                    Print
                </button>
            </template>
        </AppPageHeader>

        <!-- The API refused or the network failed: one panel, one way out. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        This receipt could not be loaded
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- The first answer, on its way. -->
        <div v-else-if="loading && !payment" class="grid gap-5 lg:grid-cols-3">
            <div class="card p-6 lg:col-span-2">
                <span class="skeleton block h-4 w-40" />
                <span class="skeleton mt-4 block h-10 w-full" />
                <span class="skeleton mt-2 block h-10 w-full" />
                <span class="skeleton mt-2 block h-10 w-3/4" />
            </div>
            <div class="card p-6">
                <span class="skeleton block h-4 w-24" />
                <span class="skeleton mt-4 block h-10 w-full" />
                <span class="skeleton mt-2 block h-10 w-2/3" />
            </div>
        </div>

        <div v-else-if="payment" class="grid gap-5 lg:grid-cols-3">
            <!-- The receipt itself: what a printed copy says, centred like one. -->
            <div class="card lg:col-span-2">
                <div class="card-body">
                    <div class="mx-auto max-w-xl">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <img
                                    src="/Logo/gsc-mark.png"
                                    alt=""
                                    class="h-11 w-11 rounded-2xl bg-white object-contain p-1 ring-1 ring-slate-200 dark:ring-white/10"
                                />
                                <div>
                                    <p class="text-base font-bold tracking-tight">GSCDorm</p>
                                    <p class="text-[11px] text-slate-400">Student Housing &amp; Payment Management</p>
                                </div>
                            </div>
                            <AppBadge :status="payment.status" />
                        </div>

                        <div class="mt-5 border-t border-dashed border-slate-200 pt-5 dark:border-white/10">
                            <p class="text-center text-[11px] font-semibold tracking-widest text-slate-400 uppercase">
                                Payment receipt
                            </p>
                            <p class="mt-1 text-center font-mono text-sm text-slate-600 dark:text-slate-300">
                                {{ payment.payment_number }}
                            </p>
                        </div>

                        <dl class="mt-5 space-y-3 border-t border-dashed border-slate-200 pt-5 text-sm dark:border-white/10">
                            <div v-for="row in facts" :key="row.label" class="flex items-start justify-between gap-4">
                                <dt class="text-slate-500 dark:text-slate-400">{{ row.label }}</dt>
                                <dd
                                    class="text-right font-medium text-slate-800 dark:text-slate-100"
                                    :class="row.mono ? 'font-mono text-xs' : ''"
                                >
                                    {{ row.value }}
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-slate-50 p-4 dark:bg-white/5">
                            <div class="flex items-center gap-3">
                                <span class="icon-chip" :class="statusTone">
                                    <component :is="statusIcon" class="h-5 w-5" />
                                </span>
                                <div>
                                    <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                        {{ cleared ? 'Amount paid' : `Amount ${humanise(payment.status)}` }}
                                    </p>
                                    <p class="text-2xl font-bold tabular-nums">{{ money(payment.amount) }}</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ moneyBoth(payment.amount) }}
                                </p>
                                <p v-if="riel(payment)" class="text-[11px] text-slate-400">
                                    {{ riel(payment) }} handed over
                                </p>
                            </div>
                        </div>

                        <p
                            class="mt-5 border-t border-dashed border-slate-200 pt-5 text-center text-xs text-slate-500 dark:border-white/10 dark:text-slate-400"
                        >
                            Thank you for your payment.
                        </p>
                    </div>
                </div>
            </div>

            <!-- The right rail: how it was paid, who paid it, and the invoice. -->
            <div class="space-y-5">
                <div class="card">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">How it was paid</p>
                            <p class="card-subtitle truncate">{{ methodLabel(payment.payment_method) }}</p>
                        </div>
                        <span class="icon-chip" :class="statusTone">
                            <component :is="statusIcon" class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="card-body space-y-4">
                        <dl class="space-y-3 text-sm">
                            <div v-for="row in methodFacts" :key="row.label" class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">{{ row.label }}</dt>
                                <dd
                                    class="text-right font-medium text-slate-800 dark:text-slate-100"
                                    :class="row.mono ? 'font-mono text-xs' : ''"
                                >
                                    {{ row.value }}
                                </dd>
                            </div>
                        </dl>

                        <div v-if="payment.notes" class="rounded-2xl bg-slate-50 p-4 dark:bg-white/5">
                            <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Note</p>
                            <p class="mt-1 text-xs leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300">
                                {{ payment.notes }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Who handed the money over. -->
                <div class="card">
                    <div class="card-header">
                        <p class="card-title">Who paid</p>
                    </div>
                    <div class="card-body">
                        <div class="flex items-center gap-3">
                            <AppAvatar :name="studentName" :photo="student?.user?.photo" />
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                                    {{ studentName }}
                                </p>
                                <p class="truncate text-xs text-slate-400">
                                    {{ student?.student_id || 'No register number' }}
                                </p>
                            </div>
                        </div>

                        <dl
                            v-if="payerFacts.length"
                            class="mt-4 space-y-3 border-t border-slate-100 pt-4 text-sm dark:border-white/5"
                        >
                            <div v-for="row in payerFacts" :key="row.label" class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">{{ row.label }}</dt>
                                <dd
                                    class="text-right font-medium text-slate-800 dark:text-slate-100"
                                    :class="row.mono ? 'font-mono text-xs' : ''"
                                >
                                    {{ row.value }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Where the money went: the invoice, and where it stands now. -->
                <div v-if="bill" class="card">
                    <div class="card-header">
                        <div class="min-w-0">
                            <p class="card-title">The invoice it settled</p>
                            <p class="card-subtitle truncate font-mono">{{ bill.bill_number }}</p>
                        </div>
                        <AppBadge :status="bill.status" />
                    </div>
                    <div class="card-body space-y-4">
                        <dl class="space-y-3 text-sm">
                            <div v-for="row in billFacts" :key="row.label" class="flex items-start justify-between gap-3">
                                <dt class="text-slate-500 dark:text-slate-400">{{ row.label }}</dt>
                                <dd class="text-right font-medium" :class="row.tone || 'text-slate-800 dark:text-slate-100'">
                                    {{ row.value }}
                                </dd>
                            </div>
                        </dl>

                        <div class="border-t border-slate-100 pt-4 print:hidden dark:border-white/5">
                            <NuxtLink :to="`/dashboard/billing/${bill.id}`" class="btn btn-secondary btn-sm">
                                <CreditCard class="h-4 w-4" />
                                {{ payable && isStudent ? 'Pay the rest' : 'Open the invoice' }}
                            </NuxtLink>
                            <p v-if="payable" class="mt-2 text-xs text-slate-400">{{ moneyBoth(balance) }} still owed</p>
                        </div>
                    </div>
                </div>

                <div v-else class="card card-body">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        This receipt is not booked against an invoice.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { AlertTriangle, ArrowLeft, CheckCircle2, Clock, CreditCard, Printer, Receipt } from '@lucide/vue';
import { PAYMENT_METHODS } from '~/utils/constants';

/*
| One payment, as the receipt it is.
|
| The register (pages/dashboard/payments) is the list; this is what a single
| receipt says: what was paid, when, how the money arrived, who handed it over,
| and which invoice it was booked against.
|
| The receipt is read from the API rather than handed over by the list, so the
| page is right when it is opened from a bookmark, a link, or the register's own
| "Receipt" button.
*/
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Receipt' });

const api = useApi();
const route = useRoute();
const auth = useAuthStore();
const { money, moneyBoth, number, formatDate, formatDateTime, monthLabel, humanise } = useFormat();

const isStudent = computed(() => auth.isStudent);

const { data, loading, error, load } = useResource(() => api.get(`/payments/${route.params.id}`), {
    message: 'This receipt could not be loaded.',
});

// One receipt to the next reuses this page, so the id in the address is watched.
watch(
    () => route.params.id,
    (id) => {
        if (id) load();
    },
);

const payment = computed(() => data.value || null);
const student = computed(() => payment.value?.student || null);
const bill = computed(() => payment.value?.bill || null);

const studentName = computed(() => student.value?.full_name || student.value?.user?.name || '—');

/** '2026-10-08 09:14' -> 'Oct 8, 2026, 09:14 AM'. */
const paidAt = computed(() => formatDateTime(payment.value?.paid_at || payment.value?.created_at));

/* 'Sok Dara · Oct 8, 2026, 09:14 AM' under the receipt number. A student knows
   whose receipt this is, so their own name is left off. */
const subtitle = computed(() => {
    if (!payment.value) return 'Payment receipt';

    return isStudent.value ? paidAt.value : `${studentName.value} · ${paidAt.value}`;
});

/** 'aba' -> 'ABA Bank'. */
function methodLabel(method) {
    return PAYMENT_METHODS.find((option) => option.value === method)?.label || humanise(method);
}

/*
| A payment is stored in dollars, whatever was handed over: `currency` and
| `exchange_rate` keep the note of what the visitor actually counted out, so the
| riel figure is worked back out of the two of them for the quiet line.
*/
function riel(value) {
    if (value?.currency !== 'KHR') return '';

    const rate = parseFloat(value?.exchange_rate) || 0;
    const usd = parseFloat(value?.amount) || 0;
    if (!rate || !usd) return '';

    return money(usd * rate, 'KHR');
}

/* The receipt's own summary, in the order a receipt reads. */
const facts = computed(() => {
    const p = payment.value || {};

    return [
        { label: 'Receipt no.', value: p.payment_number, mono: true },
        { label: 'Student', value: studentName.value },
        {
            label: 'Invoice',
            value: bill.value?.bill_number || 'Not booked to an invoice',
            mono: Boolean(bill.value?.bill_number),
        },
        { label: 'Paid on', value: paidAt.value },
        { label: 'Method', value: methodLabel(p.payment_method) },
        { label: 'Reference', value: p.reference_number || '—', mono: Boolean(p.reference_number) },
    ];
});

/* How the money arrived, including the note of the riel it was counted in. */
const methodFacts = computed(() => {
    const p = payment.value || {};
    const rate = parseFloat(p.exchange_rate) || 0;

    return [
        { label: 'Method', value: methodLabel(p.payment_method) },
        { label: 'Reference no.', value: p.reference_number || '—', mono: Boolean(p.reference_number) },
        { label: 'Currency', value: p.currency || 'USD' },
        { label: 'Exchange rate', value: rate ? `${number(rate)}៛ / $1` : '—' },
        { label: 'Recorded', value: formatDate(p.created_at) },
    ];
});

/* Who handed it over. The API sends the student with their user, no bed. */
const payerFacts = computed(() => {
    const s = student.value || {};
    const user = s.user || {};

    return [
        { label: 'Register no.', value: s.student_id, mono: true },
        { label: 'University', value: s.university },
        { label: 'Faculty', value: s.faculty },
        { label: 'Phone', value: user.phone },
    ].filter((row) => row.value);
});

/* The invoice this receipt was booked against, and where it stands now. */
const balance = computed(() => parseFloat(bill.value?.remaining_balance) || 0);

const payable = computed(() => Boolean(bill.value) && balance.value > 0 && bill.value.status !== 'cancelled');

const billFacts = computed(() => {
    const b = bill.value || {};

    return [
        { label: 'Period', value: monthLabel(b.month, b.year) },
        { label: 'Issued', value: formatDate(b.created_at) },
        { label: 'Total due', value: money(b.total_due) },
        { label: 'Paid against it', value: money(b.amount_paid) },
        {
            label: 'Still owed',
            value: money(b.remaining_balance),
            tone: payable.value ? 'text-rose-600' : 'text-emerald-600',
        },
    ];
});

/* The chip beside the amount: green once the money is through. */
const statusIcon = computed(() => {
    if (payment.value?.status === 'completed') return CheckCircle2;
    if (payment.value?.status === 'failed') return AlertTriangle;
    return Clock;
});

const statusTone = computed(() => {
    if (payment.value?.status === 'completed') {
        return 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300';
    }
    if (payment.value?.status === 'failed') {
        return 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300';
    }

    return 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300';
});

/* --------------------------------------------------------------- printing */

/** What is on the screen, on paper: the chrome around it hides itself. */
function printReceipt() {
    window.print();
}
</script>
