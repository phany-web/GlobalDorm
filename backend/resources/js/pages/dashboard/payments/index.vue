<template>
    <div>
        <AppPageHeader
            title="Payments"
            :subtitle="
                isStudent
                    ? 'Your receipts, and what each one paid for'
                    : 'Every receipt in the register, and how the money arrived'
            "
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <NuxtLink v-if="isStudent" to="/dashboard/billing" class="btn btn-primary btn-sm">
                    <CreditCard class="h-4 w-4" />
                    Pay an invoice
                </NuxtLink>
            </template>
        </AppPageHeader>

        <!-- The API refused or the network failed: one panel, one way out. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Payments could not be loaded</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- The first answer, on its way. -->
        <div v-else-if="loading" class="card p-6">
            <span class="skeleton block h-4 w-40" />
            <span class="skeleton mt-4 block h-10 w-full" />
            <span class="skeleton mt-2 block h-10 w-full" />
            <span class="skeleton mt-2 block h-10 w-3/4" />
        </div>

        <template v-else>
            <!-- What the receipts come to, at a glance (the office). -->
            <div v-if="!isStudent" class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    label="Received"
                    :value="money(totals.received)"
                    :icon="Banknote"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                    hint="What these receipts came to"
                />
                <AppStat label="Receipts" :value="number(totals.count)" :icon="Receipt" hint="In this view" />
                <AppStat
                    label="This month"
                    :value="money(totals.month)"
                    :icon="CalendarDays"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                    hint="Banked since the 1st"
                />
                <AppStat
                    label="Not cleared"
                    :value="number(totals.pending)"
                    :icon="Clock"
                    tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
                    hint="Pending, failed or refunded"
                />
            </div>

            <!-- A student: what they have handed over, and what is still owed. -->
            <div v-else class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AppStat
                        label="Paid to date"
                        :value="money(totals.received)"
                        :icon="CheckCircle2"
                        tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                        :hint="moneyBoth(totals.received)"
                    />
                    <AppStat
                        label="Total Receipts"
                        :value="number(totals.count)"
                        :icon="Receipt"
                        hint="All verified payments"
                    />
                    <AppStat
                        label="Paid This Month"
                        :value="money(totals.month)"
                        :icon="CalendarDays"
                        tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                        hint="Banked since 1st of month"
                    />
                    <AppStat
                        label="Outstanding"
                        :value="money(outstanding)"
                        :icon="Clock"
                        tone="bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
                        :hint="outstanding > 0 ? 'Across your open invoices' : 'Nothing is outstanding'"
                    >
                        <template #footer>
                            <NuxtLink
                                to="/dashboard/billing"
                                class="text-xs font-semibold text-brand-600 dark:text-brand-300 flex items-center gap-1 hover:underline mt-1"
                            >
                                <span>Go to Invoices</span>
                                <ArrowRight class="h-3 w-3" />
                            </NuxtLink>
                        </template>
                    </AppStat>
                </div>

            <AppTable
                :columns="columns"
                :table="table"
                :title="isStudent ? 'Your receipts' : 'All receipts'"
                singular="receipt"
                plural="receipts"
                search-placeholder="Receipt number, student or invoice…"
                empty-title="No payments found"
                empty-message="Nothing here matches what is being looked for."
            >
                <template #filters>
                    <select v-model="status" class="input w-full py-2 sm:w-40">
                        <option value="">All statuses</option>
                        <option v-for="option in statuses" :key="option" :value="option">{{ humanise(option) }}</option>
                    </select>
                    <select v-model="method" class="input w-full py-2 sm:w-44">
                        <option value="">All methods</option>
                        <option v-for="option in PAYMENT_METHODS" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </template>

                <template #cell-payment_number="{ row }">
                    <div class="min-w-0">
                        <p class="truncate font-mono text-xs">{{ row.payment_number }}</p>
                        <p v-if="row.reference_number" class="truncate font-mono text-[11px] text-slate-400">
                            {{ row.reference_number }}
                        </p>
                    </div>
                </template>

                <template #cell-student.full_name="{ row }">
                    <div class="min-w-0">
                        <p class="truncate font-medium text-slate-800 dark:text-slate-100">{{ studentName(row) }}</p>
                        <p class="truncate text-[11px] text-slate-400">{{ registerNo(row) }}</p>
                    </div>
                </template>

                <template #cell-bill.bill_number="{ row }">
                    <NuxtLink
                        v-if="row.bill_id"
                        :to="`/dashboard/billing/${row.bill_id}`"
                        class="font-mono text-xs text-brand-600 dark:text-brand-300"
                    >
                        {{ row.bill?.bill_number || 'Open invoice' }}
                    </NuxtLink>
                    <span v-else class="text-slate-400">—</span>
                </template>

                <template #cell-paid_at="{ row }">
                    <span class="whitespace-nowrap">{{ whenLabel(row) }}</span>
                </template>

                <template #cell-payment_method="{ row }">
                    {{ methodLabel(row.payment_method) }}
                </template>

                <template #cell-amount="{ row }">
                    <span class="font-semibold tabular-nums">{{ money(row.amount) }}</span>
                    <span v-if="riel(row)" class="block text-[11px] font-normal text-slate-400">
                        {{ riel(row) }} handed over
                    </span>
                </template>

                <template #cell-status="{ row }">
                    <AppBadge :status="row.status" />
                </template>

                <template #cell-actions="{ row }">
                    <NuxtLink :to="`/dashboard/payments/${row.id}`" class="btn btn-secondary btn-sm">Receipt</NuxtLink>
                </template>
            </AppTable>
        </template>
    </div>
</template>

<script setup>
import { AlertTriangle, ArrowRight, Banknote, CalendarDays, CheckCircle2, Clock, CreditCard, Receipt } from '@lucide/vue';
import { PAYMENT_METHODS } from '~/utils/constants';

/*
| Payments: one page, two jobs.
|
| The office reads the register: every receipt that has been written, what it
| came to, how the money arrived (ABA, cash, a transfer) and which invoice it was
| booked against, with a way through to the receipt itself.
|
| A student sees their own receipts - the API only ever hands over their own -
| what they have paid to date, and what is still owed on their open invoices.
|
| Searching, sorting and paging all happen in the browser (the API answers with
| whole collections), so a page of the register costs no request.
*/
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Payments' });

const api = useApi();
const auth = useAuthStore();
const { money, moneyBoth, number, formatDateTime, humanise } = useFormat();

const isStudent = computed(() => auth.isStudent);

const status = ref('');
const method = ref('');

const { data, loading, error, load } = useResource(async () => {
    const [payments, bills] = await Promise.all([
        api.get('/payments'),
        // A student's own invoices, for what is still owed. The office reads
        // those on Billing, so it is not asked for them here.
        isStudent.value ? api.get('/bills') : Promise.resolve([]),
    ]);

    return {
        payments: Array.isArray(payments) ? payments : (payments?.data ?? []),
        bills: Array.isArray(bills) ? bills : (bills?.data ?? []),
    };
});

const payments = computed(() => data.value?.payments || []);
const bills = computed(() => data.value?.bills || []);

/** The filters applied here, so the page never flickers while a request is in
 *  flight. */
const filtered = computed(() =>
    payments.value.filter((payment) => {
        if (status.value && payment.status !== status.value) return false;
        if (method.value && payment.payment_method !== method.value) return false;
        return true;
    }),
);

const statuses = computed(() => [...new Set(payments.value.map((payment) => payment.status).filter(Boolean))]);

/** When a receipt happened, whichever of the two dates the API filled in. */
function paidOn(payment) {
    return new Date(payment?.paid_at || payment?.created_at || 0);
}

const totals = computed(() => {
    const now = new Date();

    return {
        received: filtered.value.reduce((sum, payment) => sum + (parseFloat(payment.amount) || 0), 0),
        count: filtered.value.length,
        month: filtered.value
            .filter((payment) => {
                const when = paidOn(payment);
                if (Number.isNaN(when.getTime())) return false;
                return when.getMonth() === now.getMonth() && when.getFullYear() === now.getFullYear();
            })
            .reduce((sum, payment) => sum + (parseFloat(payment.amount) || 0), 0),
        pending: filtered.value.filter((payment) => payment.status !== 'completed').length,
    };
});

/** What the student's open invoices still come to (0 for the office). */
const outstanding = computed(() =>
    bills.value.reduce((sum, bill) => sum + (parseFloat(bill.remaining_balance) || 0), 0),
);

const columns = computed(() => {
    const all = [
        { key: 'payment_number', label: 'Receipt', width: '12rem' },
        { key: 'student.full_name', label: 'Student' },
        { key: 'bill.bill_number', label: 'Invoice', width: '11rem' },
        { key: 'paid_at', label: 'When', width: '11rem' },
        { key: 'payment_method', label: 'Method' },
        { key: 'amount', label: 'Amount', class: 'text-right' },
        { key: 'status', label: 'Status' },
        { key: 'actions', label: 'Actions', sortable: false, class: 'text-right', width: '8rem', sticky: 'right' },
    ];

    return isStudent.value ? all.filter((column) => column.key !== 'student.full_name') : all;
});

const table = useTable(filtered, {
    fields: ['payment_number', 'student.full_name', 'student.user.name', 'bill.bill_number', 'reference_number'],
    sortKey: 'created_at',
    sortDir: 'desc',
    perPage: 12,
});

function studentName(payment) {
    return payment?.student?.full_name || payment?.student?.user?.name || `Student #${payment?.student_id ?? '—'}`;
}

function registerNo(payment) {
    return payment?.student?.student_id || 'No register number';
}

/** '2026-10-08 09:14' -> 'Oct 8, 2026, 09:14 AM'. */
function whenLabel(payment) {
    return formatDateTime(payment?.paid_at || payment?.created_at);
}

/** 'aba' -> 'ABA Bank'. */
function methodLabel(value) {
    return PAYMENT_METHODS.find((option) => option.value === value)?.label || humanise(value);
}

/*
| A payment is stored in dollars, whatever was handed over: `currency` and
| `exchange_rate` keep the note of what the visitor actually counted out, so the
| riel figure is worked back out of the two of them for the quiet line.
*/
function riel(payment) {
    if (payment?.currency !== 'KHR') return '';

    const rate = parseFloat(payment?.exchange_rate) || 0;
    const usd = parseFloat(payment?.amount) || 0;
    if (!rate || !usd) return '';

    return money(usd * rate, 'KHR');
}
</script>
