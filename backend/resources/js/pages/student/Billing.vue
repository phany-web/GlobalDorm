<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <template v-else>
      <div class="card p-5 text-center">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $t('profile.balance') }}</p>
          <AppCurrencySwitch />
        </div>
        <p class="mt-1 text-3xl font-bold text-slate-800">{{ formatMoney(balance) }}</p>
        <p class="text-sm text-slate-400">{{ formatAlternate(balance) }}</p>
        <p v-if="currentBill" class="text-xs text-slate-400 mt-1">Due Date: {{ formatDate(currentBill.due_date) }}</p>
        <AppButton class="mt-4 w-full" size="lg" :disabled="balance <= 0" @click="openPay"><AppIcon name="CreditCard" :size="18" /> Pay Now</AppButton>
      </div>

      <AppCard v-if="currentBill" title="Monthly Charges">
        <div class="divide-y divide-slate-100 -mt-1">
          <div v-for="row in items" :key="row.label" class="flex justify-between py-2 text-sm"><span class="text-slate-500">{{ row.label }}</span><span class="font-medium">{{ row.negative ? '-' : '' }}{{ formatMoney(row.value) }}</span></div>
          <div class="flex justify-between py-3 font-bold border-t border-slate-200"><span>Total</span><span>{{ formatMoney(currentBill.total_due) }}</span></div>
        </div>
      </AppCard>

      <AppCard title="Invoice History" no-body>
        <div v-if="bills.length" class="divide-y divide-slate-100">
          <div v-for="b in bills" :key="b.id" class="px-5 py-3 flex items-center justify-between">
            <div><div class="text-sm font-medium">{{ b.month }} {{ b.year }}</div><div class="text-xs text-slate-400">{{ b.bill_number }}</div></div>
            <div class="text-right"><div class="text-sm font-semibold">{{ formatMoney(b.total_due) }}</div><AppBadge :label="b.status" :tone="b.status === 'paid' ? 'green' : b.status === 'unpaid' ? 'red' : 'amber'" /></div>
          </div>
        </div>
        <AppEmptyState v-else title="No invoices yet" />
      </AppCard>
    </template>

    <AppModal v-model="showPay" title="Make a Payment">
      <div class="space-y-4">
        <div class="p-3 bg-slate-50 rounded-xl text-center">
          <div class="text-xs text-slate-400">{{ $t('profile.balance') }}</div>
          <div class="text-xl font-bold">{{ formatMoney(balance) }}</div>
          <div class="text-xs text-slate-400">{{ formatAlternate(balance) }}</div>
        </div>
        <AppInput v-model="pay.amount" type="number" step="0.01" :label="'Amount (' + currency + ')'" />
        <AppSelect v-model="pay.payment_method" label="Payment Method" :options="methods" />
        <p v-if="payError" class="text-sm text-rose-600">{{ payError }}</p>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="showPay = false">Cancel</AppButton>
        <AppButton :loading="paying" @click="submitPay">Confirm</AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppInput from '../../components/ui/AppInput.vue';
import AppSelect from '../../components/ui/AppSelect.vue';
import AppModal from '../../components/modals/AppModal.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppCurrencySwitch from '../../components/common/AppCurrencySwitch.vue';
import { dashboardService } from '../../services/dashboardService';
import { paymentService } from '../../services/paymentService';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';
import { formatMoney, formatAlternate, formatDate, usdToKhr } from '../../utils/format';
import { PAYMENT_METHODS } from '../../utils/constants';
import { useCurrency } from '../../composables/useCurrency';

const toast = useToast();
const loading = ref(true);
const error = ref('');
const data = ref({});
const showPay = ref(false);
const paying = ref(false);
const payError = ref('');
const pay = reactive({ amount: 0, payment_method: 'aba' });
const methods = PAYMENT_METHODS;
const { currency, rate } = useCurrency();

const currentBill = computed(() => data.value.current_bill);
const balance = computed(() => parseFloat((currentBill.value && currentBill.value.remaining_balance) || 0));
const bills = computed(() => data.value.bills || []);
const items = computed(() => {
  const b = currentBill.value || {};
  return [
    { label: 'Rent', value: b.monthly_rent }, { label: 'Electricity', value: b.electricity }, { label: 'Water', value: b.water },
    { label: 'Internet', value: b.internet }, { label: 'Cleaning', value: b.cleaning_fee }, { label: 'Other', value: b.other_charges },
    { label: 'Late Fees', value: b.late_fees }, { label: 'Discounts', value: b.discounts, negative: true },
  ].filter((r) => parseFloat(r.value || 0) > 0);
});

function openPay() {
  payError.value = '';
  // the amount the student types is in whatever currency they are viewing in
  pay.amount = currency.value === 'KHR' ? usdToKhr(balance.value) : balance.value;
  showPay.value = true;
}

async function submitPay() {
  if (!pay.amount || pay.amount <= 0) { payError.value = 'Please enter a valid amount.'; return; }
  paying.value = true; payError.value = '';
  try {
    const payload = { bill_id: currentBill.value.id, amount: pay.amount, payment_method: pay.payment_method };
    // A KHR amount is converted to USD for storage using the exchange rate.
    if (currency.value === 'KHR') {
      payload.currency = 'KHR';
      payload.exchange_rate = rate.value;
    }
    await paymentService.create(payload);
    toast.success('Payment successful'); showPay.value = false; await load();
  }
  catch (e) { payError.value = apiError(e, 'Payment failed.'); } finally { paying.value = false; }
}
async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.student(); data.value = r.data; } catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>