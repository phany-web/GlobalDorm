<template>
  <article class="rounded-2xl border border-slate-200 p-4 sm:p-6 dark:border-slate-700">
    <!-- Letterhead: the brand mark on the left, and who the bill is from -->
    <header class="flex items-start gap-3">
      <img v-if="logo" :src="logo" alt="" class="h-12 w-auto shrink-0 sm:h-14" />
      <div class="min-w-0">
        <h3 class="truncate text-base font-bold text-slate-800 dark:text-slate-100">{{ letterheadName }}</h3>
        <p v-if="address" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ address }}</p>
        <p v-if="contact" class="text-xs text-slate-500 dark:text-slate-400">{{ contact }}</p>
      </div>
    </header>

    <!-- Title -->
    <h2 class="mt-6 text-2xl font-light uppercase tracking-[0.35em] text-slate-300 dark:text-slate-600">{{ $t('pay.invoice') }}</h2>

    <!-- Billed to, and the invoice's own figures -->
    <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2">
      <div>
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('pay.billTo') }}</p>
        <p class="mt-1.5 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ studentName || '-' }}</p>
        <p v-if="roomLabel" class="text-sm text-slate-500 dark:text-slate-400">{{ roomLabel }}</p>
        <p v-if="studentCode" class="text-xs text-slate-400">{{ studentCode }}</p>
      </div>
      <dl class="space-y-1 text-sm">
        <div class="flex items-center justify-between gap-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('pay.invoice') }}</dt>
          <dd class="font-medium text-slate-700 dark:text-slate-200">{{ billNo }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('pay.date') }}</dt>
          <dd class="font-medium text-slate-700 dark:text-slate-200">{{ formatDate(billCreated) }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('pay.terms') }}</dt>
          <dd class="font-medium text-slate-700 dark:text-slate-200">{{ termsLabel }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
          <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('pay.dueDate') }}</dt>
          <dd class="font-medium text-slate-700 dark:text-slate-200">{{ formatDate(billDue) }}</dd>
        </div>
      </dl>
    </div>

    <!-- The month's charges, cost by cost -->
    <div class="mt-6 overflow-x-auto">
      <table class="w-full min-w-[34rem] border-collapse text-sm">
        <thead>
          <tr class="bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-400 dark:bg-slate-800/60">
            <th class="py-2 pl-3 text-left">{{ $t('pay.tableDate') }}</th>
            <th class="py-2 text-left">{{ $t('pay.tableService') }}</th>
            <th class="py-2 text-left">{{ $t('pay.tableDescription') }}</th>
            <th class="py-2 text-center">{{ $t('pay.tableQty') }}</th>
            <th class="py-2 text-right">{{ $t('pay.tableRate') }}</th>
            <th class="py-2 pr-3 text-right">{{ $t('pay.tableAmount') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in invoiceRows" :key="row.key" class="border-b border-slate-100 dark:border-slate-800">
            <td class="py-2.5 pl-3 text-xs text-slate-400"></td>
            <td class="py-2.5 pr-2 font-medium text-slate-700 dark:text-slate-200">{{ row.label }}</td>
            <td class="py-2.5 pr-2 text-xs text-emerald-600">
              <span v-if="row.off > 0">{{ $t('pay.less').replace('{amount}', formatMoney(row.off, 'USD')) }}</span>
            </td>
            <td class="py-2.5 text-center text-slate-500">1</td>
            <td class="py-2.5 text-right text-slate-500">{{ money(row.amount) }}</td>
            <td class="py-2.5 pr-3 text-right font-medium text-slate-700 dark:text-slate-200">{{ money(row.net) }}</td>
          </tr>

          <!-- An invoice written before the discounts were kept apart carries
               the whole of it in one figure -->
          <tr v-if="invoiceWhole" class="border-b border-slate-100 dark:border-slate-800">
            <td class="py-2.5 pl-3"></td>
            <td class="py-2.5 pr-2 font-medium text-slate-700 dark:text-slate-200">{{ $t('dashboard.discounts') }}</td>
            <td class="py-2.5 pr-2"></td>
            <td class="py-2.5 text-center text-slate-500">1</td>
            <td class="py-2.5 text-right text-slate-500">{{ money(billDiscounts) }}</td>
            <td class="py-2.5 pr-3 text-right font-medium text-emerald-600">-{{ money(billDiscounts) }}</td>
          </tr>

          <tr v-if="!invoiceRows.length && !invoiceWhole">
            <td colspan="6" class="py-6 text-center text-xs text-slate-400">{{ $t('pay.noInvoices') }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Balance due -->
    <div class="mt-4 flex items-center justify-between gap-4 border-t-2 border-slate-800 pt-3 dark:border-slate-500">
      <span class="text-xs font-bold uppercase tracking-[0.18em] text-slate-700 dark:text-slate-200">{{ $t('pay.balanceDue') }}</span>
      <span class="text-xl font-extrabold text-slate-900 dark:text-white">{{ formatMoney(balanceUsd, 'USD') }}</span>
    </div>

    <p class="mt-4 text-center text-[11px] text-slate-300 dark:text-slate-600">{{ pageOf }}</p>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import { formatDate, formatMoney } from '../../utils/format';
import { invoiceLines, itemI18nKey } from '../../utils/discount';
import { APP_LOGO } from '../../utils/constants';
import { useI18n } from '../../i18n';

const props = defineProps({
  bill: { type: Object, default: null },
  // The student with their room and dorm, when the page has it.
  student: { type: Object, default: null },
  studentName: { type: String, default: '' },
  // The dorm name to fall back on when the student's own record has none.
  dormName: { type: String, default: '' },
  // The brand mark printed on the letterhead (see utils/constants.js).
  logo: { type: String, default: APP_LOGO },
});

const { t } = useI18n();

// The dorm the invoice is addressed from, read off the student's own room.
const dorm = computed(() => {
  const s = props.student;
  const room = s && s.bed && s.bed.room;
  const floor = room && room.floor;
  const building = floor && floor.building;
  return (building && building.dorm) || null;
});
const letterheadName = computed(() => (dorm.value && dorm.value.name) || props.dormName || 'DormPay Student Housing');
const address = computed(() => (dorm.value && dorm.value.address) || '');
const contact = computed(() => {
  const d = dorm.value || {};
  return [d.phone, d.email].filter(Boolean).join('  ·  ');
});

// The month's charges as the invoice prints them, cost by cost. The invoice's
// own rows are used when it has them, and its columns when it does not.
const invoice = computed(() => invoiceLines(props.bill, (key) => {
  const name = itemI18nKey(key);
  return name ? t(name) : '';
}));
const invoiceRows = computed(() => invoice.value.rows);
const invoiceWhole = computed(() => invoice.value.whole);
const billDiscounts = computed(() => parseFloat((props.bill && props.bill.discounts) || 0));

const billNo = computed(() => (props.bill && props.bill.bill_number) || '-');
const billCreated = computed(() => (props.bill && props.bill.created_at) || null);
const billDue = computed(() => (props.bill && props.bill.due_date) || null);
const balanceUsd = computed(() => parseFloat((props.bill && props.bill.remaining_balance) || 0));

// "Net 30" - the days between the invoice and the day it falls due.
const termsLabel = computed(() => {
  const b = props.bill || {};
  if (!b.due_date) return '-';
  const from = b.created_at ? new Date(b.created_at).getTime() : Date.now();
  const days = Math.max(0, Math.round((new Date(b.due_date).getTime() - from) / 86400000));
  return 'Net ' + days;
});

// Where it is billed to, and the student code printed under the name.
const roomLabel = computed(() => {
  const s = props.student;
  const room = s && s.bed && s.bed.room;
  return room && room.room_number ? t('dashboard.room') + ' ' + room.room_number : '';
});
const studentCode = computed(() => (props.student && props.student.student_code) || '');

const pageOf = computed(() => t('pay.pageOf').replace('{current}', '1').replace('{total}', '1'));

// Rate and amount print as plain figures, the way the office's bill shows them.
const money = (value) => (Number(value) || 0).toFixed(2);
</script>

