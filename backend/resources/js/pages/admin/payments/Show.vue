<template>
  <div class="max-w-xl mx-auto">
    <AppPageHeader title="Payment Receipt" subtitle="Official payment confirmation">
      <template #actions>
        <AppButton variant="secondary" to="/admin/payments">Back</AppButton>
        <AppButton variant="secondary" @click="print"><AppIcon name="Download" :size="15" /> Print</AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <AppCard v-else-if="payment">
      <div class="text-center border-b border-dashed border-slate-200 pb-4 mb-4">
        <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center font-bold mx-auto mb-2">DP</div>
        <h2 class="font-bold text-slate-800">DormPay</h2>
        <p class="text-xs text-slate-400">Student Housing & Payment Management</p>
        <span class="badge bg-emerald-100 text-emerald-700 mt-2">{{ payment.status }}</span>
      </div>
      <dl class="space-y-2.5 text-sm">
        <div class="flex justify-between"><dt class="text-slate-400">Receipt No</dt><dd class="font-mono">{{ payment.payment_number }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-400">Student</dt><dd class="font-medium">{{ (payment.student && payment.student.full_name) || 'Student' }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-400">Invoice</dt><dd class="font-mono">{{ payment.bill && payment.bill.bill_number }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-400">Date</dt><dd>{{ formatDateTime(payment.paid_at || payment.created_at) }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-400">Method</dt><dd class="capitalize">{{ payment.payment_method }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-400">Reference</dt><dd>{{ payment.reference_number || '-' }}</dd></div>
      </dl>
      <div class="mt-5 pt-4 border-t border-dashed border-slate-200 flex justify-between items-end">
        <span class="text-slate-500">Amount Paid</span>
        <div class="text-right">
          <div class="text-2xl font-bold text-slate-800">{{ formatMoney(payment.amount) }}</div>
          <div class="text-xs text-slate-400">{{ formatMoney(usdToKhr(payment.amount), 'KHR') }}</div>
        </div>
      </div>
      <p class="text-center text-xs text-slate-400 mt-5">Thank you for your payment.</p>
    </AppCard>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppCard from '../../../components/ui/AppCard.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { paymentService } from '../../../services/paymentService';
import { formatMoney, formatDateTime, usdToKhr } from '../../../utils/format';

const route = useRoute();
const payment = ref(null);
const loading = ref(true);
const error = ref('');
function print() { window.print(); }
async function load() {
  loading.value = true; error.value = '';
  try { const r = await paymentService.show(route.params.id); payment.value = r.data.data || r.data; }
  catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>