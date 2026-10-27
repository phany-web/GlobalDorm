<template>
    <div>
        <AppPageHeader
            eyebrow="Invoice"
            :title="bill?.bill_number || 'Invoice'"
            :subtitle="subtitle"
            refresh
            :busy="loading"
            class="print:hidden"
            @refresh="load"
        >
            <template #actions>
                <NuxtLink to="/dashboard/billing" class="btn btn-secondary btn-sm print:hidden">
                    <ArrowLeft class="h-4 w-4" />
                    <span>Register</span>
                </NuxtLink>

                <button
                    v-if="bill"
                    type="button"
                    class="btn btn-secondary btn-sm print:hidden"
                    @click="printInvoice"
                >
                    <Printer class="h-4 w-4" />
                    <span>Print</span>
                </button>

                <button
                    v-if="payable"
                    type="button"
                    class="btn btn-primary btn-sm print:hidden"
                    @click="openPay"
                >
                    <CreditCard class="h-4 w-4" />
                    <span>{{ isStudent ? 'Pay now' : 'Record payment' }}</span>
                </button>

                <button
                    v-if="canDelete"
                    type="button"
                    class="btn btn-ghost btn-sm text-rose-600 print:hidden"
                    :disabled="deleting"
                    @click="remove"
                >
                    <Trash2 class="h-4 w-4" />
                    <span>{{ deleting ? 'Deleting…' : 'Delete' }}</span>
                </button>
            </template>
        </AppPageHeader>

        <!-- Error state -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">This invoice could not be loaded</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- Skeleton Loading -->
        <div v-else-if="loading && !bill" class="mx-auto max-w-5xl space-y-5">
            <div class="card p-8">
                <div class="flex items-center justify-between">
                    <span class="skeleton h-14 w-48 rounded-xl" />
                    <span class="skeleton h-10 w-32 rounded-xl" />
                </div>
                <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <span class="skeleton h-24 rounded-xl" />
                    <span class="skeleton h-24 rounded-xl" />
                    <span class="skeleton h-24 rounded-xl" />
                </div>
                <span class="skeleton mt-8 h-48 w-full rounded-xl" />
            </div>
        </div>

        <!-- Master Modern 2026 Invoice Document -->
        <div v-else-if="bill" class="mx-auto max-w-5xl space-y-6">
            <!-- Official Invoice Paper Document -->
            <div class="card overflow-hidden border border-slate-200/90 bg-white shadow-xl dark:border-white/10 dark:bg-slate-900/90 print:border-none print:bg-white print:p-0 print:shadow-none">
                <!-- Top Accent Gradient Stripe (Hidden on print) -->
                <div class="h-2 w-full bg-gradient-to-r from-teal-500 via-brand-600 to-indigo-600 print:hidden" />

                <div class="p-6 sm:p-10 space-y-8 print:p-0">
                    <!-- Brand Header Section -->
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:justify-between border-b border-slate-100 pb-8 dark:border-white/5">
                        <div class="flex items-start gap-4">
                            <img
                                src="/Logo/GlobalLogo.png"
                                alt="Global Student Centre"
                                class="h-16 w-auto shrink-0 object-contain drop-shadow-xs"
                            />
                            <div>
                                <h1 class="text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                                    Global Student Centre
                                </h1>
                                <p class="text-xs font-semibold text-teal-700 dark:text-teal-400">
                                    Student Accommodation &amp; Housing Services · អន្តេវាសិកដ្ឋាននិស្សិត
                                </p>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    Building 1, Campus Dormitory · Phnom Penh, Cambodia
                                </p>
                                <p class="text-[11px] text-slate-400">
                                    Tel: +855 12 100 000 · Email: billing@globalstudentcentre.com
                                </p>
                            </div>
                        </div>

                        <div class="text-left sm:text-right space-y-2">
                            <div class="inline-flex items-center gap-1.5 rounded-lg bg-teal-50 px-2.5 py-1 text-[11px] font-bold text-teal-800 dark:bg-teal-500/10 dark:text-teal-300">
                                <FileText class="h-3.5 w-3.5" />
                                <span>OFFICIAL INVOICE · វិក្កយបត្រ</span>
                            </div>

                            <div class="flex items-center gap-2 sm:justify-end">
                                <p class="font-mono text-xl sm:text-2xl font-black tracking-tight text-slate-900 dark:text-white">
                                    #{{ bill.bill_number }}
                                </p>
                                <button
                                    type="button"
                                    class="btn btn-ghost btn-xs text-slate-400 hover:text-slate-600 print:hidden"
                                    title="Copy invoice number"
                                    @click="copyBillNumber"
                                >
                                    <Check v-if="copied" class="h-3.5 w-3.5 text-emerald-500" />
                                    <Copy v-else class="h-3.5 w-3.5" />
                                </button>
                            </div>

                            <!-- Modern Status Badge -->
                            <div>
                                <span
                                    v-if="bill.status === 'paid'"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 ring-1 ring-emerald-600/30 dark:bg-emerald-500/10 dark:text-emerald-300"
                                >
                                    <CheckCircle2 class="h-3.5 w-3.5" />
                                    <span>PAID IN FULL · បានទូទាត់រួចរាល់</span>
                                </span>
                                <span
                                    v-else-if="isOverdue"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-bold text-rose-700 ring-1 ring-rose-600/30 dark:bg-rose-500/10 dark:text-rose-300"
                                >
                                    <AlertTriangle class="h-3.5 w-3.5" />
                                    <span>OVERDUE · ហួសកាលកំណត់</span>
                                </span>
                                <span
                                    v-else-if="paid > 0 && balance > 0"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700 ring-1 ring-sky-600/30 dark:bg-sky-500/10 dark:text-sky-300"
                                >
                                    <Clock class="h-3.5 w-3.5" />
                                    <span>PARTIALLY PAID · បង់មួយផ្នែក</span>
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 ring-1 ring-amber-600/30 dark:bg-amber-500/10 dark:text-amber-300"
                                >
                                    <Clock class="h-3.5 w-3.5" />
                                    <span>UNPAID · រង់ចាំការទូទាត់</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- 3-Column Information Grid (Bill To / Room / Dates) -->
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <!-- Billed To -->
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 dark:border-white/5 dark:bg-white/[0.02]">
                            <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                Billed To (ចេញជូនសិស្ស)
                            </p>
                            <div class="mt-2.5 flex items-center gap-3">
                                <AppAvatar :name="studentName" :photo="student?.user?.photo" class="h-10 w-10 ring-2 ring-white dark:ring-slate-800" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-slate-900 dark:text-white">
                                        {{ studentName }}
                                    </p>
                                    <span v-if="student?.student_id" class="badge badge-brand text-[10px] font-mono font-semibold">
                                        ID: {{ student.student_id }}
                                    </span>
                                </div>
                            </div>
                            <dl class="mt-3 space-y-1 text-xs text-slate-500 dark:text-slate-400">
                                <p v-if="student?.university" class="truncate">
                                    <span class="text-slate-400">Uni:</span> {{ student.university }} {{ student.faculty ? `· ${student.faculty}` : '' }}
                                </p>
                                <p v-if="student?.user?.phone" class="truncate">
                                    <span class="text-slate-400">Tel:</span> {{ student.user.phone }}
                                </p>
                                <p v-if="student?.user?.email" class="truncate">
                                    <span class="text-slate-400">Email:</span> {{ student.user.email }}
                                </p>
                            </dl>
                        </div>

                        <!-- Accommodation Details -->
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 dark:border-white/5 dark:bg-white/[0.02]">
                            <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                Accommodation (បន្ទប់ &amp; គ្រែ)
                            </p>
                            <div class="mt-2.5 flex items-center gap-2">
                                <DoorOpen class="h-5 w-5 text-teal-600 dark:text-teal-400" />
                                <p class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ roomLabel }}
                                </p>
                            </div>
                            <dl class="mt-3 space-y-1 text-xs text-slate-500 dark:text-slate-400">
                                <p v-if="roomData?.floor" class="truncate">
                                    <span class="text-slate-400">Floor:</span> {{ roomData.floor?.name || roomData.floor || 'Floor —' }}
                                </p>
                                <p v-if="roomData?.capacity" class="truncate">
                                    <span class="text-slate-400">Type:</span> {{ roomData.capacity > 1 ? `Shared (${roomData.capacity} beds)` : 'Private Room' }}
                                </p>
                                <p v-if="roomData?.monthly_rent" class="truncate">
                                    <span class="text-slate-400">Standard Room Rate:</span> {{ money(roomData.monthly_rent) }}/mo
                                </p>
                            </dl>
                        </div>

                        <!-- Invoice Timeline -->
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4 dark:border-white/5 dark:bg-white/[0.02]">
                            <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                                Invoice Period (កាលបរិច្ឆេទ)
                            </p>
                            <p class="mt-2.5 text-sm font-bold text-slate-900 dark:text-white">
                                {{ monthLabel(bill.month, bill.year) }}
                            </p>
                            <dl class="mt-3 space-y-1 text-xs text-slate-500 dark:text-slate-400">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-400">Issued Date:</span>
                                    <span class="font-medium text-slate-700 dark:text-slate-300">{{ formatDate(bill.created_at) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-400">Payment Due:</span>
                                    <span class="font-bold text-slate-900 dark:text-white">{{ formatDate(bill.due_date) }}</span>
                                </div>
                                <div v-if="paidDate" class="flex items-center justify-between">
                                    <span class="text-slate-400">Settled On:</span>
                                    <span class="font-semibold text-emerald-600">{{ formatDate(paidDate) }}</span>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Itemized Charges & Discounts Table. On a phone the two
                         middle columns step aside: rate and discount are both
                         in the totals card underneath, and leaving them in
                         squeezes the four lines of a Khmer description into
                         one word per line. -->
                    <div class="overflow-x-auto rounded-2xl border border-slate-200/90 dark:border-white/10">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-200/80 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-slate-400">
                                <tr>
                                    <th class="w-8 py-3.5 pl-3 text-slate-400 sm:w-12 sm:pl-6">#</th>
                                    <th class="py-3.5 px-3">Charge / Description (ការពិពណ៌នា)</th>
                                    <th class="hidden py-3.5 px-3 text-right sm:table-cell">Standard Rate</th>
                                    <th class="hidden py-3.5 px-3 text-right sm:table-cell">Discount (បញ្ចុះតម្លៃ)</th>
                                    <th class="py-3.5 pr-3 text-right sm:pr-6">Net Amount (ត្រូវបង់)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                <tr
                                    v-for="(row, idx) in lines.rows"
                                    :key="row.key"
                                    class="transition-colors hover:bg-slate-50/50 dark:hover:bg-white/[0.02]"
                                >
                                    <td class="py-3.5 pl-3 font-mono text-slate-400 sm:pl-6">{{ idx + 1 }}</td>
                                    <td class="py-3.5 px-3 font-semibold text-slate-800 dark:text-slate-200">
                                        <div class="flex items-center gap-2">
                                            <span>{{ row.label }}</span>
                                            <span v-if="row.key === 'electricity' && bill.electricity_units" class="text-[10px] font-normal text-slate-400">
                                                ({{ bill.electricity_units }} kWh)
                                            </span>
                                        </div>
                                    </td>
                                    <td class="hidden py-3.5 px-3 text-right font-medium text-slate-600 tabular-nums sm:table-cell dark:text-slate-300">
                                        {{ money(row.amount) }}
                                    </td>
                                    <td class="hidden py-3.5 px-3 text-right tabular-nums sm:table-cell">
                                        <span v-if="row.off > 0" class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            − {{ money(row.off) }}
                                        </span>
                                        <span v-else class="text-slate-300 dark:text-slate-600">—</span>
                                    </td>
                                    <td class="py-3.5 pr-3 text-right font-extrabold text-slate-900 tabular-nums sm:pr-6 dark:text-white">
                                        {{ money(row.net) }}
                                    </td>
                                </tr>

                                <tr v-if="lines.rows.length === 0">
                                    <td colspan="5" class="py-6 text-center text-slate-400">
                                        No itemized charges found for this invoice.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Totals & Payment Instructions Grid -->
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Left: Notes, Bank Details & Official Stamp -->
                        <div class="space-y-4">
                            <!-- Office note -->
                            <div v-if="bill.notes" class="rounded-2xl border border-slate-100 bg-slate-50 p-4 dark:border-white/5 dark:bg-white/[0.02]">
                                <p class="text-[10px] font-bold tracking-wider text-slate-400 uppercase">Office Note</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600 whitespace-pre-line dark:text-slate-300">
                                    {{ bill.notes }}
                                </p>
                            </div>

                            <!-- Payment Instructions -->
                            <div class="rounded-2xl border border-teal-100 bg-teal-50/50 p-4 dark:border-teal-500/20 dark:bg-teal-500/5">
                                <p class="text-[10px] font-bold tracking-wider text-teal-800 uppercase dark:text-teal-300">
                                    Payment Methods (ការទូទាត់ប្រាក់)
                                </p>
                                <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                    • Bakong KHQR / ABA Bank Transfer (Scan QR or Pay Sheet)<br />
                                    • Cash payment at Dorm Administration Office (Room 100)
                                </p>
                            </div>

                            <!-- Official Seal / Verified Stamp -->
                            <div class="flex items-center gap-3 rounded-2xl border border-slate-200/60 bg-white p-3 dark:border-white/10 dark:bg-slate-800/40">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                                    <CheckCircle2 class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-white">
                                        Global Student Centre · Official Verification
                                    </p>
                                    <p class="text-[10px] text-slate-400">
                                        Generated by GSCDorm Student Housing System
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Financial Breakdown Card -->
                        <div class="rounded-2xl border border-slate-200/90 bg-slate-50/70 p-5 dark:border-white/10 dark:bg-white/[0.02]">
                            <dl class="space-y-2.5 text-xs">
                                <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                                    <span>Subtotal (សរុបរង)</span>
                                    <span class="font-semibold text-slate-800 tabular-nums dark:text-slate-200">{{ money(subtotal) }}</span>
                                </div>

                                <div v-if="totalDiscounts > 0" class="flex items-center justify-between text-emerald-600">
                                    <span>Total Discounts (ការបញ្ចុះតម្លៃសរុប)</span>
                                    <span class="font-bold tabular-nums">− {{ money(totalDiscounts) }}</span>
                                </div>

                                <div v-if="parseFloat(bill.late_fees) > 0" class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                                    <span>Late Fee (ប្រាក់ពិន័យ)</span>
                                    <span class="font-semibold text-slate-800 tabular-nums dark:text-slate-200">{{ money(bill.late_fees) }}</span>
                                </div>

                                <div v-if="parseFloat(bill.previous_balance) > 0" class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                                    <span>Previous Arrears (សមតុល្យចាស់)</span>
                                    <span class="font-semibold text-slate-800 tabular-nums dark:text-slate-200">{{ money(bill.previous_balance) }}</span>
                                </div>

                                <div class="flex items-center justify-between border-t border-slate-200/80 pt-3 text-sm font-bold text-slate-800 dark:border-white/10 dark:text-white">
                                    <span>Total Invoice (សរុបវិក្កយបត្រ)</span>
                                    <span class="text-base font-black tabular-nums">{{ money(bill.total_due) }}</span>
                                </div>

                                <div class="flex items-center justify-between text-xs text-emerald-600">
                                    <span>Amount Paid (បានទូទាត់រួច)</span>
                                    <span class="font-bold tabular-nums">{{ money(bill.amount_paid) }}</span>
                                </div>

                                <!-- Big Balance Due Callout -->
                                <div class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs dark:border-white/10 dark:bg-slate-900">
                                    <div class="flex items-baseline justify-between">
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                            Balance Due (នៅសល់)
                                        </span>
                                        <div class="text-right">
                                            <p
                                                class="text-2xl font-black tabular-nums"
                                                :class="balance > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                                            >
                                                {{ money(balance) }}
                                            </p>
                                            <p class="text-[11px] font-medium text-slate-400">
                                                {{ moneyBoth(balance) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <!-- Payment Transaction History -->
                    <div v-if="payments.length" class="border-t border-slate-100 pt-6 dark:border-white/5">
                        <div class="mb-3 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <Wallet class="h-4 w-4 text-teal-600 dark:text-teal-400" />
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    Payment Receipts (ប្រវត្តិការបង់ប្រាក់)
                                </h3>
                            </div>
                            <span class="text-xs text-slate-400 font-medium">
                                {{ number(payments.length) }} transaction(s)
                            </span>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200/80 dark:border-white/10">
                            <table class="table w-full text-xs">
                                <thead>
                                    <tr>
                                        <th>Receipt #</th>
                                        <th>Date &amp; Time</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th class="text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="p in payments" :key="p.id">
                                        <td class="font-mono font-bold text-brand-600 dark:text-brand-400">{{ p.payment_number }}</td>
                                        <td class="whitespace-nowrap text-slate-600 dark:text-slate-300">{{ formatDateTime(p.paid_at || p.created_at) }}</td>
                                        <td>
                                            <span class="badge badge-slate text-[10px]">{{ methodLabel(p.payment_method) }}</span>
                                        </td>
                                        <td class="font-mono text-[11px] text-slate-400">{{ p.reference_number || '—' }}</td>
                                        <td class="text-right font-bold text-emerald-600 tabular-nums">
                                            {{ money(p.amount) }}
                                            <span v-if="riel(p)" class="block text-[10px] font-normal text-slate-400">
                                                {{ riel(p) }}
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Invoice Card Footer with Print Date (Visible on print & screen) -->
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-4 py-4 text-[11px] text-slate-400 sm:px-10 dark:border-white/5 dark:bg-white/[0.01]">
                    <p>Thank you for staying with Global Student Centre.</p>
                    <p class="font-mono">Printed on {{ formatDate(new Date()) }} · Global Student Centre Housing</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Sheet Modal -->
    <PaySheet
        :open="payOpen"
        :bill="bill"
        :student-name="studentName"
        @close="payOpen = false"
        @paid="onPaid"
    />
</template>

<script setup>
import {
    AlertTriangle,
    ArrowLeft,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    CreditCard,
    DoorOpen,
    FileText,
    Plus,
    Printer,
    Trash2,
    Wallet,
} from '@lucide/vue';
import { invoiceLines, round2 } from '~/utils/discount';
import { PAYMENT_METHODS } from '~/utils/constants';

definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Invoice' });

const api = useApi();
const route = useRoute();
const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();
const { money, moneyBoth, number, formatDate, formatDateTime, monthLabel, humanise } = useFormat();

const isStudent = computed(() => auth.isStudent);
const copied = ref(false);

const { data, loading, error, load } = useResource(() => api.get(`/bills/${route.params.id}`), {
    message: 'This invoice could not be loaded.',
});

watch(
    () => route.params.id,
    (id) => {
        if (id) load();
    },
);

const bill = computed(() => data.value || null);
const student = computed(() => bill.value?.student || null);
const bedData = computed(() => student.value?.bed || null);
const roomData = computed(() => bedData.value?.room || null);

const studentName = computed(() => student.value?.full_name || student.value?.user?.name || bill.value?.user?.name || '—');

const roomLabel = computed(() => {
    if (bill.value?.title) return bill.value.title;
    const bed = bedData.value;
    const room = roomData.value;

    if (room) return `Room ${room.room_number}${bed?.bed_number ? ` · Bed ${bed.bed_number}` : ''}`;
    if (bill.value?.user) return `Role: ${humanise(bill.value.user.role)}`;
    return 'No bed assigned';
});

const subtitle = computed(() => {
    if (!bill.value) return 'Invoice';
    return [bill.value.title || monthLabel(bill.value.month, bill.value.year), studentName.value]
        .filter((part) => part && part !== '—')
        .join(' · ');
});

const balance = computed(() => parseFloat(bill.value?.remaining_balance) || 0);
const paid = computed(() => parseFloat(bill.value?.amount_paid) || 0);
const payable = computed(() => Boolean(bill.value) && balance.value > 0 && bill.value.status !== 'cancelled');

const isOverdue = computed(() => {
    if (!payable.value || !bill.value?.due_date) return false;
    const due = new Date(bill.value.due_date);
    if (Number.isNaN(due.getTime())) return false;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    due.setHours(0, 0, 0, 0);
    return due < today;
});

const lines = computed(() => invoiceLines(bill.value));

const subtotal = computed(() => {
    return round2(lines.value.rows.reduce((sum, r) => sum + (r.amount || 0), 0));
});

const totalDiscounts = computed(() => {
    const fromLines = round2(lines.value.rows.reduce((sum, r) => sum + (r.off || 0), 0));
    const billDisc = parseFloat(bill.value?.discounts) || 0;
    return Math.max(fromLines, billDisc);
});

function when(payment) {
    return new Date(payment?.paid_at || payment?.created_at || 0).getTime() || 0;
}

const payments = computed(() =>
    (Array.isArray(bill.value?.payments) ? [...bill.value.payments] : []).sort((a, b) => when(b) - when(a)),
);

const paidDate = computed(() => {
    if (bill.value?.status !== 'paid' || !payments.value.length) return null;
    return payments.value[0]?.paid_at || payments.value[0]?.created_at || null;
});

function methodLabel(method) {
    return PAYMENT_METHODS.find((option) => option.value === method)?.label || humanise(method);
}

function riel(payment) {
    const rate = parseFloat(payment?.exchange_rate) || 0;
    const usd = parseFloat(payment?.amount) || 0;
    if (!rate || !usd) return '';
    return money(usd * rate, 'KHR');
}

function copyBillNumber() {
    if (!bill.value?.bill_number) return;
    navigator.clipboard?.writeText(bill.value.bill_number);
    copied.value = true;
    setTimeout(() => {
        copied.value = false;
    }, 2000);
}

const payOpen = ref(false);

function openPay() {
    if (!payable.value) return;
    payOpen.value = true;
}

async function onPaid(payment) {
    await load();
    toast.success(
        'Payment recorded',
        payment?.payment_number ? `Receipt ${payment.payment_number}` : 'The invoice has been updated.',
    );
}

const deleting = ref(false);
const canDelete = computed(() => auth.isAdmin && Boolean(bill.value) && paid.value <= 0);

async function remove() {
    const current = bill.value;
    if (!current) return;

    const yes = await confirm.ask({
        title: `Delete ${current.bill_number}?`,
        message: 'The invoice comes out of the register for good. This cannot be undone.',
        confirmLabel: 'Delete invoice',
        tone: 'danger',
    });
    if (!yes) return;

    deleting.value = true;
    try {
        await api.del(`/bills/${current.id}`);
        toast.success('Invoice deleted', `${current.bill_number} has been removed from the register.`);
        await navigateTo('/dashboard/billing');
    } catch (issue) {
        toast.fromError(issue, 'The invoice could not be deleted');
    } finally {
        deleting.value = false;
    }
}

function printInvoice() {
    window.print();
}
</script>

<style scoped>
@media print {
    :deep(aside),
    :deep(nav),
    :deep(header),
    .print\:hidden {
        display: none !important;
    }

    body {
        background: white !important;
        color: black !important;
    }

    .card {
        box-shadow: none !important;
        border: none !important;
    }
}
</style>
