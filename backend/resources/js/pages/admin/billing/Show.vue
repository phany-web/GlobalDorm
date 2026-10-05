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
        <!-- Cost by cost: what each cost came to, and what came off it -->
        <div v-for="row in items.rows" :key="row.key" class="py-2.5 text-sm">
          <div class="flex items-center justify-between">
            <span class="text-slate-500">{{ row.label }}</span>
            <span class="text-slate-700 font-medium">{{ formatMoney(row.amount) }}</span>
          </div>
          <div v-if="row.off > 0" class="mt-0.5 flex items-center justify-between text-xs">
            <span class="text-slate-400">Discount</span>
            <span class="text-emerald-600 font-medium">- {{ formatMoney(row.off) }}</span>
          </div>
        </div>
        <!-- How much each of the discounts came to, for the office's own records -->
        <div v-for="line in discountLines" :key="line.label" class="flex items-center justify-between py-2.5 text-sm">
          <span class="text-slate-500">{{ line.label }}</span>
          <span class="text-emerald-600 font-medium">- {{ formatMoney(line.value) }}</span>
        </div>
        <div class="flex items-center justify-between py-3 font-bold text-slate-800">
          <span>Total Due</span><span>{{ formatMoney(bill.total_due) }}</span>
        </div>
        <div class="flex items-center justify-between py-2 text-sm"><span class="text-slate-500">Amount Paid</span><span class="text-emerald-600 font-medium">{{ formatMoney(bill.amount_paid) }}</span></div>
        <div class="flex items-center justify-between py-2"><span class="font-semibold text-slate-700">Remaining</span><span class="font-bold text-rose-600">{{ formatMoney(bill.remaining_balance) }}</span></div>
      </div>

      <div v-if="payments.length" class="mt-6">
        <h3 class="text-sm font-semibold text-slate-700 mb-2">Payments</h3>
        <div class="table-wrap">
          <table class="table"><thead><tr><th>Payment #</th><th>Date</th><th>Method</th><th class="text-right">Amount</th></tr></thead>
          <tbody><tr v-for="p in payments" :key="p.id"><td class="font-mono text-xs">{{ p.payment_number }}</td><td>{{ formatDate(p.paid_at || p.created_at) }}</td><td class="capitalize">{{ p.payment_method }}</td><td class="text-right">{{ formatMoney(p.amount) }}</td></tr></tbody></table>
        </div>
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
import { invoiceLines, round2 } from '../../../utils/discount';

const route = useRoute();
const bill = ref(null);
const payments = ref([]);
const loading = ref(true);
const error = ref('');

/**
 * The invoice cost by cost, as it was written: every cost it charges, with the
 * discount that came off it and what is left of it (utils/discount.js reads the
 * invoice's own rows, and the columns of an older invoice when it has none).
 */
const items = computed(() => invoiceLines(bill.value));

/** How much each of the three discounts came to on this invoice. */
const discountLines = computed(() => {
  const b = bill.value || {};
  const month = round2(Number(b.month_discounts || 0));
  const personal = round2(Number(b.personal_discount || 0));
  const whole = round2(Number(b.discounts || 0));

  // An invoice written before the discounts were kept apart carries the whole of
  // it in one figure; a newer one says how much each of the two came to.
  if (!(month + personal > 0)) {
    return whole > 0 ? [{ label: 'Discounts', value: whole }] : [];
  }

  return [
    { label: 'Discount - this month only', value: month },
    { label: 'Discount - comprehensive (all costs)', value: personal },
  ].filter((line) => line.value > 0);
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