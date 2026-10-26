<template>
    <div>
        <AppPageHeader
            :eyebrow="isStudent ? 'Student Workspace' : 'Finance & Billing'"
            :title="isStudent ? 'My Invoices & Billing' : 'Billing Register'"
            :subtitle="
                isStudent
                    ? 'Track your monthly dormitory bills, payment statements and receipts'
                    : 'Overview of all estate invoices, receivable balances and collections'
            "
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <button
                    v-if="auth.isSuperAdmin"
                    type="button"
                    class="btn btn-secondary btn-sm border-rose-300/80 bg-rose-50/60 text-rose-700 hover:bg-rose-100 hover:text-rose-800 dark:border-rose-500/30 dark:bg-rose-950/30 dark:text-rose-300 dark:hover:bg-rose-900/40"
                    @click="showQuickRoleModal = true"
                >
                    <Zap class="h-4 w-4 text-rose-600 dark:text-rose-400" />
                    <span>Quick Role Billing</span>
                </button>

                <NuxtLink v-if="canCreate" to="/dashboard/billing/create" class="btn btn-primary btn-sm">
                    <Plus class="h-4 w-4" />
                    <span>Create Invoice</span>
                </NuxtLink>

                <button
                    v-if="isStudent && balance > 0 && current"
                    type="button"
                    class="btn btn-primary btn-sm shadow-sm"
                    @click="openPay(current)"
                >
                    <CreditCard class="h-4 w-4" />
                    <span>Pay {{ money(balance) }}</span>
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
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Billing could not be loaded</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- Skeleton Loading -->
        <div v-else-if="loading" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div v-for="tile in 4" :key="tile" class="card p-5">
                <span class="skeleton block h-3 w-24" />
                <span class="skeleton mt-3 block h-7 w-20" />
                <span class="skeleton mt-3 block h-3 w-32" />
            </div>
        </div>

        <template v-else>
            <!-- 1. KPI Stats Grid for Office / Admin -->
            <div v-if="!isStudent" class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    label="Total Invoiced"
                    :value="money(totals.invoiced)"
                    :icon="Receipt"
                    :hint="`${number(filtered.length)} invoices in register`"
                    tone="bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                />
                <AppStat
                    label="Collected Revenue"
                    :value="money(totals.collected)"
                    :icon="CheckCircle2"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                    hint="Settled in full or partial"
                />
                <AppStat
                    label="Still Owed"
                    :value="money(totals.outstanding)"
                    :icon="Clock"
                    tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
                    hint="Remaining open balances"
                />
                <AppStat
                    label="Unpaid Invoices"
                    :value="number(totals.unpaid)"
                    :icon="FileWarning"
                    tone="bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
                    hint="Waiting on student settlement"
                />
            </div>

            <!-- 2. KPI Stats Grid for Student -->
            <div v-if="isStudent" class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    label="Total Balance Due"
                    :value="money(balance)"
                    :hint="balance > 0 ? moneyBoth(balance) : 'All invoices settled in full'"
                    :icon="Wallet"
                    :tone="balance > 0 ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400'"
                />
                <AppStat
                    label="Current Statement"
                    :value="current ? money(current.total_due) : 'None Due'"
                    :hint="current ? (current.status === 'paid' ? 'Paid in full' : `Due ${formatDate(current.due_date)}`) : 'No open bills'"
                    :icon="Receipt"
                    tone="bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                />
                <AppStat
                    label="Paid To Date"
                    :value="money(totals.collected)"
                    :hint="`${number(paidCount)} settled statements`"
                    :icon="CheckCircle2"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />
                <AppStat
                    label="Total Statements"
                    :value="number(bills.length)"
                    :hint="`${number(unpaidCount)} pending payment`"
                    :icon="FileText"
                    tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                />
            </div>

            <!-- 3. Student Active Invoice Spotlight & Quick Services -->
            <div v-if="isStudent && current" class="mb-6 grid gap-5 lg:grid-cols-3">
                <!-- Left 2 Cols: Statement Card -->
                <div class="card card-sheen transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark lg:col-span-2">
                    <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400 shadow-xs">
                                <ReceiptText class="h-4.5 w-4.5" />
                            </span>
                            <div class="min-w-0">
                                <p class="card-title truncate text-sm font-bold text-slate-800 dark:text-slate-100">
                                    {{ monthLabel(current.month, current.year) }} Billing Statement
                                </p>
                                <p class="card-subtitle font-mono text-[11px] text-slate-400">
                                    Invoice #{{ current.bill_number }}
                                </p>
                            </div>
                        </div>
                        <AppBadge :status="current.status" />
                    </div>

                    <div class="card-body">
                        <!-- 4-metric charge breakdown -->
                        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 dark:border-white/5 dark:bg-white/5">
                                <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                    Total Billed
                                </dt>
                                <dd class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white">
                                    {{ money(current.total_due) }}
                                </dd>
                            </div>
                            <div class="rounded-xl border border-emerald-100 bg-emerald-50/40 p-3.5 dark:border-emerald-500/10 dark:bg-emerald-500/5">
                                <dt class="text-[10px] font-bold tracking-wider text-emerald-600 dark:text-emerald-400 uppercase">
                                    Amount Paid
                                </dt>
                                <dd class="mt-1 text-lg font-extrabold text-emerald-600 dark:text-emerald-400">
                                    {{ money(current.amount_paid) }}
                                </dd>
                            </div>
                            <div class="rounded-xl border border-amber-100 bg-amber-50/40 p-3.5 dark:border-amber-500/10 dark:bg-amber-500/5">
                                <dt class="text-[10px] font-bold tracking-wider text-amber-600 dark:text-amber-400 uppercase">
                                    Remaining
                                </dt>
                                <dd class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white">
                                    {{ money(current.remaining_balance) }}
                                </dd>
                            </div>
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5 dark:border-white/5 dark:bg-white/5">
                                <dt class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                    Due Date
                                </dt>
                                <dd class="mt-1 text-sm font-semibold text-slate-800 dark:text-slate-200">
                                    {{ formatDate(current.due_date) }}
                                </dd>
                            </div>
                        </dl>

                        <!-- Progress indicator -->
                        <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50/50 p-3 dark:border-white/5 dark:bg-white/5">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-slate-700 dark:text-slate-300">Payment Fulfillment</span>
                                <span class="font-bold text-slate-900 dark:text-white">{{ percent(paidShare(current)) }} Complete</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200/80 dark:bg-white/10">
                                <div
                                    class="h-full animate-grow-x origin-left rounded-full bg-gradient-to-r from-brand-500 to-emerald-500 transition-all duration-500"
                                    :style="{ width: `${paidShare(current)}%` }"
                                />
                            </div>
                        </div>

                        <!-- Action Bar -->
                        <div class="mt-5 flex flex-wrap items-center gap-2.5">
                            <button
                                v-if="owes(current)"
                                type="button"
                                class="btn btn-primary btn-sm shadow-sm"
                                @click="openPay(current)"
                            >
                                <CreditCard class="h-4 w-4" />
                                <span>Pay Now with ABA / KHQR (${{ current.remaining_balance }})</span>
                            </button>

                            <NuxtLink :to="`/dashboard/billing/${current.id}`" class="btn btn-secondary btn-sm">
                                <ReceiptText class="h-4 w-4" />
                                <span>View Detailed Statement</span>
                            </NuxtLink>

                            <NuxtLink to="/dashboard/payments" class="btn btn-ghost btn-sm text-slate-600 dark:text-slate-300">
                                <Wallet class="h-4 w-4" />
                                <span>Payment Receipts</span>
                            </NuxtLink>
                        </div>
                    </div>
                </div>

                <!-- Right 1 Col: KHQR & Quick Help -->
                <div class="card card-sheen flex flex-col justify-between transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark">
                    <div>
                        <div class="card-header border-b border-slate-100 dark:border-white/5 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    <QrCode class="h-4 w-4" />
                                </span>
                                <div>
                                    <p class="card-title text-sm font-bold text-slate-800 dark:text-slate-100">KHQR Instant Pay</p>
                                    <p class="card-subtitle text-[11px] text-slate-400">Scan & pay with any mobile banking app</p>
                                </div>
                            </div>
                        </div>

                        <div class="card-body space-y-3.5">
                            <!-- Visual mini badge banner -->
                            <div class="rounded-2xl border border-red-100 bg-gradient-to-br from-[#E12328]/10 via-[#E12328]/5 to-transparent p-3.5 dark:border-red-500/20">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E12328] text-white font-black text-xs shadow-xs">
                                        KH
                                    </span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-900 dark:text-white">National Bank of Cambodia Standard</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Scan using Bakong, ABA, ACLEDA, Canadia, Wing, or Sathapana</p>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-1.5 text-xs text-slate-500 dark:text-slate-400">
                                <div class="flex items-center justify-between">
                                    <span>Account Status:</span>
                                    <span class="font-bold" :class="balance > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'">
                                        {{ balance > 0 ? 'Payment Due' : 'All Settled' }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span>Outstanding:</span>
                                    <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ money(balance) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 border-t border-slate-100/80 bg-slate-50/50 dark:border-white/5 dark:bg-white/5">
                        <NuxtLink to="/dashboard/payments" class="btn btn-secondary btn-sm w-full">
                            <Wallet class="h-4 w-4" />
                            <span>View Receipts & History</span>
                        </NuxtLink>
                    </div>
                </div>
            </div>

            <!-- Zero Balance Rewarding State (if student has no active bill) -->
            <div v-else-if="isStudent && !current" class="mb-6 card card-sheen p-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 shadow-sm dark:bg-emerald-500/10 dark:text-emerald-400">
                    <CheckCircle2 class="h-7 w-7" />
                </div>
                <h3 class="mt-3.5 text-base font-bold text-slate-900 dark:text-white">
                    All Caught Up! No Invoices Outstanding
                </h3>
                <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    You have zero pending invoices. Past statements and payment receipts remain in the register below.
                </p>
            </div>

            <!-- 4. The Master Invoices Table -->
            <AppTable
                :columns="columns"
                :table="table"
                :title="isStudent ? 'Invoice History' : 'All Invoices'"
                singular="invoice"
                plural="invoices"
                :loading="loading"
                :selectable="true"
                search-placeholder="Search invoice number, student name or room…"
                empty-title="No invoices found"
                empty-message="Nothing matches what is being looked for."
            >
                <template #filters>
                    <select v-model="status" class="input w-full py-2 sm:w-40">
                        <option value="">All statuses</option>
                        <option v-for="option in statuses" :key="option" :value="option">{{ humanise(option) }}</option>
                    </select>
                    <select v-model="year" class="input w-full py-2 sm:w-32">
                        <option value="">All years</option>
                        <option v-for="option in years" :key="option" :value="option">{{ option }}</option>
                    </select>
                </template>

                <!-- Invoice Number with Document Chip and Date -->
                <template #cell-bill_number="{ row }">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-400">
                            <ReceiptText class="h-4 w-4" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate font-mono text-xs font-bold text-slate-900 dark:text-white">
                                {{ row.bill_number }}
                            </p>
                            <p class="truncate text-[10px] text-slate-400">
                                {{ formatDate(row.created_at) }}
                            </p>
                        </div>
                    </div>
                </template>

                <template #cell-student.full_name="{ row }">
                    <div class="flex items-center gap-2.5">
                        <AppAvatar :name="studentName(row)" size="sm" />
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-xs text-slate-800 dark:text-slate-100">{{ studentName(row) }}</p>
                            <p class="truncate text-[10px] text-slate-400">{{ roomLabel(row) }}</p>
                        </div>
                    </div>
                </template>

                <template #cell-period="{ row }">
                    <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600 dark:bg-white/10 dark:text-slate-300">
                        <Calendar class="h-3 w-3 text-slate-400" />
                        {{ monthLabel(row.month, row.year) }}
                    </span>
                </template>

                <template #cell-total_due="{ row }">
                    <span class="font-bold tabular-nums text-slate-900 dark:text-white">{{ money(row.total_due) }}</span>
                </template>

                <template #cell-amount_paid="{ row }">
                    <span class="font-bold tabular-nums text-emerald-600 dark:text-emerald-400">{{ money(row.amount_paid) }}</span>
                </template>

                <template #cell-remaining_balance="{ row }">
                    <span
                        v-if="owes(row)"
                        class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-bold tabular-nums text-rose-700 dark:bg-rose-950/40 dark:text-rose-300"
                    >
                        {{ money(row.remaining_balance) }}
                    </span>
                    <span v-else class="text-xs font-medium text-emerald-600 dark:text-emerald-400 tabular-nums">
                        $0.00
                    </span>
                </template>

                <template #cell-status="{ row }">
                    <AppBadge :status="row.status" />
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-1.5">
                        <button
                            v-if="owes(row)"
                            type="button"
                            class="btn btn-primary btn-xs"
                            @click="openPay(row)"
                        >
                            <CreditCard class="h-3.5 w-3.5" />
                            <span>{{ isStudent ? 'Pay' : 'Collect' }}</span>
                        </button>
                        <NuxtLink :to="`/dashboard/billing/${row.id}`" class="btn btn-secondary btn-xs font-semibold">
                            <span>Open</span>
                            <ArrowRight class="h-3 w-3" />
                        </NuxtLink>
                    </div>
                </template>
            </AppTable>
        </template>
    </div>

    <PaySheet
        :open="payOpen"
        :bill="payingBill"
        :student-name="payingBill ? studentName(payingBill) : studentName()"
        @close="closePay"
        @paid="onPaid"
    />

    <QuickRoleBillingModal
        :open="showQuickRoleModal"
        @close="showQuickRoleModal = false"
        @created="load"
    />
</template>

<script setup>
import {
    AlertTriangle,
    ArrowRight,
    Calendar,
    CheckCircle2,
    Clock,
    CreditCard,
    FileText,
    FileWarning,
    Plus,
    QrCode,
    Receipt,
    ReceiptText,
    Wallet,
    Zap,
} from '@lucide/vue';
import QuickRoleBillingModal from '~/components/QuickRoleBillingModal.vue';

/*
| Billing: one page, two jobs.
|
| The office sees every invoice in the register - what it was for, what has been
| paid and what is still owed - and can create this month's invoices or record a
| payment against any of them.
|
| A student sees their own invoices (the API only ever hands over their own), the
| one they owe now with the way to pay it, and the history behind it.
|
| Filtering, searching and sorting all happen in the browser (the API answers
| with whole collections), so a page of the register costs no request.
*/
definePageMeta({ layout: 'dashboard', middleware: 'auth' });

const api = useApi();
const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const { money, moneyBoth, number, formatDate, monthLabel, monthIndex, humanise, percent } = useFormat();

const isStudent = computed(() => auth.isStudent);
const canCreate = computed(() => auth.isAdmin);

const status = ref('');
const year = ref('');
const showQuickRoleModal = ref(false);

const { data, loading, error, load } = useResource(async () => {
    const answer = await api.get('/bills');
    return Array.isArray(answer) ? answer : (answer?.data ?? []);
});

const bills = computed(() => data.value || []);

/** The filters the API carries, applied here so the page never flickers while
 *  a request is in flight. */
const filtered = computed(() =>
    bills.value.filter((bill) => {
        if (status.value && bill.status !== status.value) return false;
        if (year.value && String(bill.year) !== String(year.value)) return false;
        return true;
    }),
);

const statuses = computed(() => [...new Set(bills.value.map((bill) => bill.status).filter(Boolean))]);
const years = computed(() => [...new Set(bills.value.map((bill) => Number(bill.year)).filter(Boolean))].sort((a, b) => b - a));

/** The invoice the student owes now: the oldest one still outstanding. */
const current = computed(() => {
    const owing = bills.value
        .filter((bill) => owes(bill))
        // Oldest first. The month is the name the API writes ('October'), so it
        // is read as a month number - as text, 'May' sorts before 'October'.
        .sort(
            (a, b) =>
                Number(a.year) - Number(b.year) || monthIndex(a.month) - monthIndex(b.month),
        );

    return owing[0] || bills.value[0] || null;
});

const balance = computed(() => filtered.value.reduce((total, bill) => total + (parseFloat(bill.remaining_balance) || 0), 0));

const totals = computed(() => ({
    invoiced: filtered.value.reduce((total, bill) => total + (parseFloat(bill.total_due) || 0), 0),
    collected: filtered.value.reduce((total, bill) => total + (parseFloat(bill.amount_paid) || 0), 0),
    outstanding: filtered.value.reduce((total, bill) => total + (parseFloat(bill.remaining_balance) || 0), 0),
    unpaid: filtered.value.filter((bill) => bill.status !== 'paid').length,
}));

const paidCount = computed(() => bills.value.filter((b) => b.status === 'paid').length);
const unpaidCount = computed(() => bills.value.filter((b) => owes(b)).length);

function paidShare(bill) {
    if (!bill) return 0;
    const total = parseFloat(bill.total_due) || 0;
    if (total <= 0) return 100;
    const paid = parseFloat(bill.amount_paid) || 0;
    return Math.min(100, Math.max(0, Math.round((paid / total) * 100)));
}

const columns = computed(() => {
    const all = [
        { key: 'bill_number', label: 'Invoice', width: '10rem' },
        { key: 'student.full_name', label: 'Student' },
        { key: 'period', label: 'Month', sortable: false },
        { key: 'total_due', label: 'Total' },
        { key: 'amount_paid', label: 'Paid' },
        { key: 'remaining_balance', label: 'Balance' },
        { key: 'status', label: 'Status' },
        { key: 'actions', label: 'Actions', sortable: false, class: 'text-right', width: '10.5rem', sticky: 'right' },
    ];

    return isStudent.value ? all.filter((column) => column.key !== 'student.full_name') : all;
});

const table = useTable(filtered, {
    fields: ['bill_number', 'title', 'student.full_name', 'user.name', 'student.bed.room.room_number', 'month', 'year'],
    sortKey: 'created_at',
    sortDir: 'desc',
    perPage: 12,
});

/** Does this invoice still owe anything? */
function owes(bill) {
    return (parseFloat(bill?.remaining_balance) || 0) > 0;
}

function studentName(bill = null) {
    if (!bill) return auth.user?.name || '';

    return bill.student?.full_name || bill.student?.user?.name || bill.user?.name || '—';
}

/** 'Room 204 · Bed 3', or custom title / role under the name. */
function roomLabel(bill) {
    if (bill?.title) return bill.title;
    const bed = bill?.student?.bed;
    const room = bed?.room;

    if (room) return `Room ${room.room_number}${bed.bed_number ? ` · Bed ${bed.bed_number}` : ''}`;
    if (bill?.user) return `Role: ${humanise(bill.user.role)}`;
    return 'No bed assigned';
}

/* -------------------------------------------------------------- paying one */

const payOpen = ref(false);
const payingBill = ref(null);

function openPay(bill) {
    if (!bill) return;
    payingBill.value = bill;
    payOpen.value = true;
}

/** The API has moved the money: re-read the register behind the receipt. */
function onPaid() {
    load();
}

/**
 * Closing the sheet (paid, or simply dismissed) also spends the `?pay=` deep
 * link, otherwise the register reloading after a payment would re-open the
 * sheet on the invoice that was just settled.
 */
function closePay() {
    payOpen.value = false;

    if (!route.query.pay) return;

    const rest = { ...route.query };
    delete rest.pay;
    router.replace({ query: rest });
}

// The dashboard's "Pay now" arrives as /dashboard/billing?pay=12.
watch([bills, () => route.query.pay], () => {
    const wanted = route.query.pay;
    if (!wanted || payOpen.value) return;

    const bill = bills.value.find((row) => String(row.id) === String(wanted));
    if (bill) openPay(bill);
}, { immediate: true });
</script>
