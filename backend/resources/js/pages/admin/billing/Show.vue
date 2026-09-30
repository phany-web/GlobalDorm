<template>
  <div class="max-w-3xl">
    <AppPageHeader title="Invoice" subtitle="Billing statement">
      <template #actions>
        <AppButton variant="secondary" to="/admin/billing">Back</AppButton>
        <AppButton variant="secondary" @click="window.print()"><AppIcon name="Download" :size="15" /> Print</AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <AppCard v-else-if="bill">
      <div class="flex items-start justify-between mb-5">
        <div>
          <h2 class="text-lg font-bold text-slate-800">{{ bill.bill_number }}</h2>
          <p class="text-sm text-slate-400">{{ bill.month }} {{ bill.year }} - Due {{ formatDate(bill.due_date) }}</p>
        </div>
        <AppBadge :label="bill.status" :tone="tone(bill.status)" />
      </div>

      <div class="mb-5">
        <div class="text-xs text-slate-400 uppercase tracking-wide mb-1">Student</div>
        <div class="font-semibold text-slate-700">{{ (bill.student && (bill.student.full_name || (bill.student.user && bill.student.user.name))) || 'Student' }}</div>
      </div>

      <div class="divide-y divide-slate-100 border-t border-slate-100">
        <div v-for="row in lineItems" :key="row.label" class="flex items-center justify-between py-2.5 text-sm">
          <span class="text-slate-500">{{ row.label }}</span>
          <span :class="row.negative ? 'text-emerald-600' : 'text-slate-700 font-medium'">{{ (row.negative ? '-' : '') + formatMoney(row.value) }}</span>
        </div>
        <div class="flex items-center justify-between py-3 font-bold text-slate-800">
          <span>Total Due</span><span>{{ formatMoney(bill.total_due) }}</span>
        </div>
        <div class="flex items-center justify-between py-2 text-sm"><span class="text-slate-500">Amount Paid</span><span class="text-emerald-600 font-medium">{{ formatMoney(bill.amount_paid) }}</span></div>
        <div class="flex items-center justify-between py-2"><span class="font-semibold text-slate-700">Remaining</span><span class="font-bold text-rose-600">{{ formatMoney(bill.remaining_balance) }}</span></div>
      </div>

      <div v-if="payments.length" class="mt-6">
        <h3 class="text-sm font-semibold text-slate-700 mb-2">Payments</h3>
        <table class="table"><thead><tr><th>Payment #</th><th>Date</th><th>Method</th><th class="text-right">Amount</th></tr></thead>
          <tbody><tr v-for="p in payments" :key="p.id"><td class="font-mono text-xs">{{ p.payment_number }}</td><td>{{ formatDate(p.paid_at || p.created_at) }}</td><td class="capitalize">{{ p.payment_method }}</td><td class="text-right">{{ formatMoney(p.amount) }}</td></tr></tbody></table>
      </div>
    </AppCard>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppCard from '../../../components/ui/AppCard.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { billingService } from '../../../services/billingService';
import { paymentService } from '../../../services/paymentService';
import { formatMoney, formatDate } from '../../../utils/format';

const route = useRoute();
const bill = ref(null);
const payments = ref([]);
const loading = ref(true);
const error = ref('');

const lineItems = computed(() => {
  const b = bill.value || {};
  const monthDiscount = parseFloat(b.month_discounts || 0);
  const personalDiscount = parseFloat(b.personal_discount || 0);
  const wholeDiscount = parseFloat(b.discounts || 0);
  // Invoices written before the discounts were kept apart carry the whole
  // amount in `discounts` alone: for one of those, that single line is it.
  const split = monthDiscount + personalDiscount > 0;

  const rows = [
    { label: 'Monthly Rent', value: b.monthly_rent },
    { label: 'Electricity', value: b.electricity },
    { label: 'Water', value: b.water },
    { label: 'Internet', value: b.internet },
    { label: 'Cleaning Fee', value: b.cleaning_fee },
    { label: 'Other Charges', value: b.other_charges },
    { label: 'Late Fees', value: b.late_fees },
    { label: 'Previous Balance', value: b.previous_balance },
  ];
  if (split) {
    // The room-wide and individual discounts only ever touch the month's own
    // lines; the comprehensive one is the only one that reaches the late fees
    // and the arrears.
    rows.push({ label: 'Discount - this month only', value: monthDiscount, negative: true });
    rows.push({ label: 'Discount - comprehensive (all costs)', value: personalDiscount, negative: true });
  } else {
    rows.push({ label: 'Discounts', value: wholeDiscount, negative: true });
  }
  return rows.filter((r) => parseFloat(r.value || 0) > 0);
});

function tone(s) { return { paid: 'green', partial: 'amber', unpaid: 'red', overdue: 'red' }[s] || 'slate'; }

async function load() {
  loading.value = true; error.value = '';
  try {
    const r = await billingService.show(route.params.id);
    bill.value = r.data.data || r.data;
    const p = await paymentService.list();
    payments.value = (p.data.data || p.data || []).filter((x) => String(x.bill_id) === String(route.params.id));
  } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>