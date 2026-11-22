<template>
    <div class="student-billing mx-auto max-w-4xl">
        <!-- What is owed now: the one big number on the page. -->
        <section
            class="relative overflow-hidden rounded-3xl border bg-white px-5 py-6 sm:px-8 sm:py-8 dark:bg-slate-900"
            :class="heroBorder"
            aria-labelledby="owed-heading"
        >
            <template v-if="owing.length">
                <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-5">
                    <div class="min-w-0">
                        <h2 id="owed-heading" class="text-[15px] font-semibold text-slate-700 dark:text-slate-200">
                            {{ titleFor(primary) }}
                        </h2>

                        <p class="mt-3 text-[44px] leading-none font-semibold tracking-tight text-slate-900 tabular-nums sm:text-[56px] dark:text-white">
                            {{ money(primary.remaining_balance) }}
                        </p>

                        <p class="mt-3 flex items-center gap-1.5 text-sm font-medium" :class="dueTone(primary)">
                            <component :is="isOverdue(primary) ? AlertCircle : CalendarClock" class="h-4 w-4 shrink-0" />
                            {{ dueText(primary) }}
                        </p>
                    </div>

                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:items-end">
                        <button type="button" class="btn btn-primary w-full justify-center px-6 py-3 text-[15px] sm:w-auto" @click="emit('pay', primary)">
                            <QrCode class="h-5 w-5" />
                            <span>Pay {{ money(primary.remaining_balance) }}</span>
                        </button>
                        <NuxtLink
                            :to="`/dashboard/billing/${primary.id}`"
                            class="btn btn-ghost w-full justify-center text-sm text-slate-600 sm:w-auto dark:text-slate-300"
                        >
                            See what's on this invoice
                        </NuxtLink>
                    </div>
                </div>

                <!-- Part-paid: how far along, only when it means something. -->
                <div v-if="Number(primary.amount_paid) > 0" class="mt-6">
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-white/10">
                        <div
                            class="h-full origin-left rounded-full bg-emerald-500 motion-safe:animate-grow-x"
                            :style="{ width: `${paidShare(primary)}%` }"
                        />
                    </div>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                        You've paid {{ money(primary.amount_paid) }} of {{ money(primary.total_due) }}.
                    </p>
                </div>

                <p
                    v-if="owing.length > 1"
                    class="mt-6 rounded-2xl bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200"
                >
                    You have {{ owing.length }} open invoices, {{ money(totalOwed) }} in all.
                    Paying starts with the oldest one.
                </p>
            </template>

            <!-- Nothing owed. -->
            <div v-else class="flex items-center gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                    <CheckCircle2 class="h-6 w-6" />
                </span>
                <div class="min-w-0">
                    <h2 id="owed-heading" class="text-lg font-semibold text-slate-900 dark:text-white">You're all paid up</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                        {{ bills.length ? 'Your next invoice will show up here as soon as the office sends it.' : 'You have no invoices yet. When the office sends one, it will show up here.' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- The year at a glance: one cell per month. -->
        <section v-if="years.length" class="mt-8" aria-labelledby="year-heading">
            <div class="flex items-center justify-between gap-3">
                <h2 id="year-heading" class="text-[15px] font-semibold text-slate-800 dark:text-slate-100">Your {{ year }}</h2>

                <div v-if="years.length > 1" class="flex items-center gap-1">
                    <button
                        type="button"
                        class="btn btn-ghost btn-xs"
                        :disabled="!olderYear"
                        aria-label="Previous year"
                        @click="year = olderYear"
                    >
                        <ChevronLeft class="h-4 w-4" />
                    </button>
                    <button
                        type="button"
                        class="btn btn-ghost btn-xs"
                        :disabled="!newerYear"
                        aria-label="Next year"
                        @click="year = newerYear"
                    >
                        <ChevronRight class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <ol class="mt-3 grid grid-cols-4 gap-1.5 sm:grid-cols-6 lg:grid-cols-12">
                <li v-for="cell in monthCells" :key="cell.index">
                    <button
                        type="button"
                        class="month-cell group flex h-full w-full flex-col items-start rounded-2xl border px-2.5 pt-2 pb-2.5 text-left transition-colors focus-visible:ring-2 focus-visible:ring-brand-500/70"
                        :class="[cellStyle(cell), selectedMonth === cell.index ? 'ring-2 ring-brand-500/60' : '']"
                        :disabled="!cell.bills.length"
                        :aria-pressed="selectedMonth === cell.index"
                        :aria-label="`${cell.name} ${year}: ${cellStatusText(cell)}`"
                        @click="toggleMonth(cell.index)"
                    >
                        <span class="flex w-full items-center justify-between text-xs font-semibold">
                            {{ cell.short }}
                            <span v-if="cell.isThisMonth" class="h-1.5 w-1.5 rounded-full bg-brand-500" title="This month" />
                        </span>
                        <span class="mt-3 text-[13px] font-semibold tabular-nums">
                            {{ cell.bills.length ? shortMoney(cell.owed > 0 ? cell.owed : cell.total) : '' }}
                        </span>
                        <span class="text-[11px] opacity-80">{{ cellStatusText(cell) }}</span>
                    </button>
                </li>
            </ol>

            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                <li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500" /> Paid</li>
                <li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-400" /> Open</li>
                <li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-rose-500" /> Overdue</li>
            </ul>
        </section>

        <!-- Every invoice, newest first. -->
        <section v-if="bills.length" class="mt-8" aria-labelledby="invoices-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="invoices-heading" class="text-[15px] font-semibold text-slate-800 dark:text-slate-100">
                    {{ selectedMonth ? `Invoices for ${monthName(selectedMonth)} ${year}` : 'Invoices' }}
                </h2>

                <div class="flex items-center gap-2">
                    <button v-if="selectedMonth" type="button" class="btn btn-ghost btn-xs" @click="selectedMonth = 0">
                        <X class="h-3.5 w-3.5" />
                        Show every month
                    </button>

                    <div v-else class="inline-flex rounded-xl bg-slate-100 p-0.5 dark:bg-white/5" role="group" aria-label="Filter invoices">
                        <button
                            v-for="option in filters"
                            :key="option.value"
                            type="button"
                            class="rounded-[10px] px-3 py-1 text-xs font-semibold transition-colors"
                            :class="filter === option.value
                                ? 'bg-white text-slate-900 shadow-xs dark:bg-slate-700 dark:text-white'
                                : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                            :aria-pressed="filter === option.value"
                            @click="filter = option.value"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                </div>
            </div>

            <ul v-if="visible.length" class="mt-3 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200/80 bg-white dark:divide-white/5 dark:border-white/10 dark:bg-slate-900">
                <li v-for="bill in shown" :key="bill.id" class="flex items-center gap-3 px-4 py-3.5 sm:px-5">
                    <span class="h-9 w-1 shrink-0 rounded-full" :class="barTone(bill)" aria-hidden="true" />

                    <NuxtLink :to="`/dashboard/billing/${bill.id}`" class="min-w-0 flex-1 rounded-lg focus-visible:ring-2 focus-visible:ring-brand-500/70">
                        <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ titleFor(bill) }}</p>
                        <p class="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                            <span>{{ statusText(bill) }}</span>
                            <span class="text-slate-300 dark:text-slate-600"> / </span>
                            <span class="tabular-nums">{{ bill.bill_number }}</span>
                        </p>
                    </NuxtLink>

                    <div class="shrink-0 text-right">
                        <p class="text-sm font-semibold text-slate-900 tabular-nums dark:text-white">
                            {{ money(owes(bill) ? bill.remaining_balance : bill.total_due) }}
                        </p>
                        <p v-if="owes(bill) && Number(bill.amount_paid) > 0" class="text-[11px] text-slate-500 dark:text-slate-400">
                            left of {{ money(bill.total_due) }}
                        </p>
                    </div>

                    <button v-if="owes(bill)" type="button" class="btn btn-primary btn-xs shrink-0" @click="emit('pay', bill)">
                        Pay
                    </button>
                    <NuxtLink v-else :to="`/dashboard/billing/${bill.id}`" class="shrink-0 text-slate-300 dark:text-slate-600" aria-hidden="true" tabindex="-1">
                        <ChevronRight class="h-4 w-4" />
                    </NuxtLink>
                </li>
            </ul>

            <p v-else class="mt-3 rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500 dark:border-white/10 dark:text-slate-400">
                {{ filter === 'open' ? 'Nothing is open. Every invoice is paid.' : 'No paid invoices yet.' }}
            </p>

            <button
                v-if="visible.length > shown.length"
                type="button"
                class="btn btn-ghost btn-sm mt-2 w-full justify-center"
                @click="showAll = true"
            >
                Show all {{ visible.length }} invoices
            </button>

            <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
                Looking for a receipt?
                <NuxtLink to="/dashboard/payments" class="font-semibold text-brand-600 hover:underline dark:text-brand-300">See your payments</NuxtLink>
            </p>
        </section>
    </div>
</template>

<script setup>
import { AlertCircle, CalendarClock, CheckCircle2, ChevronLeft, ChevronRight, QrCode, X } from '@lucide/vue';
import { MONTHS } from '~/utils/constants';

/*
| A resident's billing page: what is owed now and by when (with one button
| to pay it), the year as twelve months, and the invoices behind it.
| The office keeps its register; this is only the student's view.
*/
const props = defineProps({
    bills: { type: Array, default: () => [] },
});

const emit = defineEmits(['pay']);

const { money, monthLabel, monthIndex } = useFormat();

const DAY = 24 * 60 * 60 * 1000;

/* ------------------------------------------------------------ what is owed */

function owes(bill) {
    return (parseFloat(bill?.remaining_balance) || 0) > 0;
}

function period(bill) {
    return Number(bill.year) * 12 + monthIndex(bill.month);
}

/** Open invoices, oldest first - the order they get paid in. */
const owing = computed(() => props.bills.filter(owes).sort((a, b) => period(a) - period(b)));
const primary = computed(() => owing.value[0] || null);
const totalOwed = computed(() => owing.value.reduce((sum, bill) => sum + (parseFloat(bill.remaining_balance) || 0), 0));

/** Whole days from today to the due date: negative once it has passed. */
function daysLeft(bill) {
    if (!bill?.due_date) return null;
    const due = new Date(bill.due_date);
    if (Number.isNaN(due.getTime())) return null;

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    due.setHours(0, 0, 0, 0);

    return Math.round((due - today) / DAY);
}

function isOverdue(bill) {
    const days = daysLeft(bill);
    return owes(bill) && days !== null && days < 0;
}

function dueDateText(bill) {
    return new Date(bill.due_date).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
}

function dueText(bill) {
    const days = daysLeft(bill);
    if (days === null) return 'No due date set';
    if (days < -1) return `${-days} days overdue (was due ${dueDateText(bill)})`;
    if (days === -1) return `1 day overdue (was due ${dueDateText(bill)})`;
    if (days === 0) return 'Due today';
    if (days === 1) return `Due tomorrow, ${dueDateText(bill)}`;
    return `Due in ${days} days, ${dueDateText(bill)}`;
}

function dueTone(bill) {
    const days = daysLeft(bill);
    if (days !== null && days < 0) return 'text-rose-600 dark:text-rose-400';
    if (days !== null && days <= 3) return 'text-amber-600 dark:text-amber-400';
    return 'text-slate-500 dark:text-slate-400';
}

const heroBorder = computed(() => {
    if (!primary.value) return 'border-emerald-200/70 dark:border-emerald-500/20';
    return isOverdue(primary.value) ? 'border-rose-200 dark:border-rose-500/30' : 'border-slate-200/80 dark:border-white/10';
});

function paidShare(bill) {
    const total = parseFloat(bill?.total_due) || 0;
    if (total <= 0) return 100;
    return Math.min(100, Math.max(0, Math.round(((parseFloat(bill.amount_paid) || 0) / total) * 100)));
}

/** 'November 2026 rent', or what the office called it ('Water fee'). */
function titleFor(bill) {
    const month = monthLabel(bill.month, bill.year);
    return bill.title ? `${bill.title}, ${month}` : `${month} rent`;
}

function statusText(bill) {
    if (!owes(bill)) return 'Paid';
    if (isOverdue(bill)) return 'Overdue';
    if (Number(bill.amount_paid) > 0) return 'Part paid';
    return bill.due_date ? `Due ${new Date(bill.due_date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })}` : 'Open';
}

function barTone(bill) {
    if (!owes(bill)) return 'bg-emerald-500';
    return isOverdue(bill) ? 'bg-rose-500' : 'bg-amber-400';
}

/* ---------------------------------------------------------- the year strip */

const years = computed(() => [...new Set(props.bills.map((bill) => Number(bill.year)).filter(Boolean))].sort((a, b) => a - b));

const year = ref(new Date().getFullYear());

// Start on the year of the invoice that needs attention, else the latest one.
watch(
    () => props.bills,
    () => {
        const wanted = primary.value ? Number(primary.value.year) : years.value[years.value.length - 1];
        if (wanted) year.value = wanted;
    },
    { immediate: true },
);

const olderYear = computed(() => [...years.value].reverse().find((y) => y < year.value) || null);
const newerYear = computed(() => years.value.find((y) => y > year.value) || null);

const monthCells = computed(() => {
    const now = new Date();

    return MONTHS.map((name, i) => {
        const index = i + 1;
        const inMonth = props.bills.filter((bill) => Number(bill.year) === year.value && monthIndex(bill.month) === index);

        return {
            index,
            name,
            short: name.slice(0, 3),
            bills: inMonth,
            total: inMonth.reduce((sum, bill) => sum + (parseFloat(bill.total_due) || 0), 0),
            owed: inMonth.reduce((sum, bill) => sum + (parseFloat(bill.remaining_balance) || 0), 0),
            overdue: inMonth.some(isOverdue),
            isThisMonth: year.value === now.getFullYear() && index === now.getMonth() + 1,
        };
    });
});

function cellStatusText(cell) {
    if (!cell.bills.length) return 'No invoice';
    if (cell.owed <= 0) return 'Paid';
    if (cell.overdue) return 'Overdue';
    return cell.owed < cell.total ? 'Part paid' : 'Open';
}

function cellStyle(cell) {
    if (!cell.bills.length) {
        return 'cursor-default border-dashed border-slate-200 text-slate-400 dark:border-white/10 dark:text-slate-500';
    }
    if (cell.owed <= 0) {
        return 'border-emerald-500 bg-emerald-500 text-white hover:bg-emerald-600 dark:border-emerald-500/80 dark:bg-emerald-600/90';
    }
    if (cell.overdue) {
        return 'border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-300';
    }
    return 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-400/40 dark:bg-amber-400/10 dark:text-amber-200';
}

/** '$120' rather than '$120.00' where the cell is narrow. */
function shortMoney(value) {
    const text = money(value);
    return text.endsWith('.00') ? text.slice(0, -3) : text;
}

function monthName(index) {
    return MONTHS[index - 1] || '';
}

/* ------------------------------------------------------------ the invoices */

const selectedMonth = ref(0);
const filter = ref('all');
const showAll = ref(false);

const filters = [
    { value: 'all', label: 'All' },
    { value: 'open', label: 'Open' },
    { value: 'paid', label: 'Paid' },
];

function toggleMonth(index) {
    selectedMonth.value = selectedMonth.value === index ? 0 : index;
}

watch(year, () => {
    selectedMonth.value = 0;
});

const visible = computed(() => {
    let list = [...props.bills].sort((a, b) => period(b) - period(a) || b.id - a.id);

    if (selectedMonth.value) {
        return list.filter((bill) => Number(bill.year) === year.value && monthIndex(bill.month) === selectedMonth.value);
    }

    if (filter.value === 'open') list = list.filter(owes);
    if (filter.value === 'paid') list = list.filter((bill) => !owes(bill));

    return list;
});

const shown = computed(() => (showAll.value || selectedMonth.value ? visible.value : visible.value.slice(0, 8)));
</script>
