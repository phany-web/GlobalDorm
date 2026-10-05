<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <template v-else>
      <div class="card p-4 sm:p-5 text-center">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $t('profile.balance') }}</p>
          <AppCurrencySwitch />
        </div>
        <p class="mt-1 text-2xl font-bold sm:text-3xl text-slate-800 dark:text-slate-100">{{ formatMoney(balance) }}</p>
        <p class="text-sm text-slate-400">{{ formatAlternate(balance) }}</p>
        <p v-if="currentBill" class="mt-1 text-xs text-slate-400">{{ $t('dashboard.dueDate') }} {{ formatDate(currentBill.due_date) }}</p>
        <AppButton
          class="mt-4 w-full bg-gradient-to-r from-indigo-600 to-violet-600 shadow-lg shadow-indigo-500/25 hover:from-indigo-700 hover:to-violet-700"
          size="lg"
          :disabled="balance <= 0"
          @click="openPay"
        >
          <AppIcon name="CreditCard" :size="18" /> {{ balance > 0 ? $t('dashboard.payNow') : $t('dashboard.allPaid') }}
        </AppButton>
      </div>

      <AppCard v-if="currentBill" :title="$t('pay.monthlyCharges')">
        <div class="divide-y divide-slate-100 -mt-1">
          <!-- Cost by cost: what each cost came to, and what came off it -->
          <div v-for="row in items.rows" :key="row.key" class="py-2 text-sm">
            <div class="flex justify-between">
              <span class="text-slate-500">{{ row.label }}</span>
              <span class="font-medium">{{ formatMoney(row.amount) }}</span>
            </div>
            <div v-if="row.off > 0" class="flex justify-between text-xs">
              <span class="text-slate-400">{{ $t('dashboard.discount') }}</span>
              <span class="font-medium text-emerald-600">- {{ formatMoney(row.off) }}</span>
            </div>
          </div>
          <!-- An invoice written before the discounts were kept apart carries the
               whole of it in one figure -->
          <div v-if="items.whole" class="flex justify-between py-2 text-sm">
            <span class="text-slate-500">{{ $t('dashboard.discounts') }}</span>
            <span class="font-medium text-emerald-600">- {{ formatMoney(currentBill.discounts) }}</span>
          </div>
          <div class="flex justify-between py-3 font-bold border-t border-slate-200">
            <span>{{ $t('dashboard.total') }}</span><span>{{ formatMoney(currentBill.total_due) }}</span>
          </div>
        </div>
      </AppCard>

      <AppCard :title="$t('pay.invoiceHistory')" no-body>
        <div v-if="bills.length" class="divide-y divide-slate-100">
          <div v-for="b in bills" :key="b.id" class="px-5 py-3 flex items-center justify-between">
            <div>
              <div class="text-sm font-medium">{{ b.month }} {{ b.year }}</div>
              <div class="text-xs text-slate-400">{{ b.bill_number }}</div>
            </div>
            <div class="text-right">
              <div class="text-sm font-semibold">{{ formatMoney(b.total_due) }}</div>
              <AppBadge :label="b.status" :tone="b.status === 'paid' ? 'green' : b.status === 'unpaid' ? 'red' : 'amber'" />
            </div>
          </div>
        </div>
        <AppEmptyState v-else :title="$t('pay.noInvoices')" />
      </AppCard>
    </template>

    <PaymentSheet v-model="showPay" :bill="currentBill" :student="data.student" :student-name="studentName" @paid="load" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppCurrencySwitch from '../../components/common/AppCurrencySwitch.vue';
import PaymentSheet from '../../components/payments/PaymentSheet.vue';
import { dashboardService } from '../../services/dashboardService';
import { useAuthStore } from '../../stores/auth';
import { apiError } from '../../services/api';
import { formatMoney, formatAlternate, formatDate } from '../../utils/format';
import { invoiceLines, itemI18nKey } from '../../utils/discount';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const auth = useAuthStore();
const loading = ref(true);
const error = ref('');
const data = ref({});
const showPay = ref(false);

const currentBill = computed(() => data.value.current_bill);
const balance = computed(() => parseFloat((currentBill.value && currentBill.value.remaining_balance) || 0));
const bills = computed(() => data.value.bills || []);
const studentName = computed(() => (data.value.student && data.value.student.full_name) || (auth.user && auth.user.name) || t('dashboard.studentFallback'));

// The same charge lines the student dashboard shows, so both pages agree: every
// cost of the invoice, with the discount that came off it. The invoice's own
// rows are used when it has them, and the columns of an older invoice when it
// has none (utils/discount.js reads either, and names each cost the way this
// page does).
const items = computed(() => invoiceLines(currentBill.value, (key) => {
  const name = itemI18nKey(key);
  return name ? t(name) : '';
}));

function openPay() {
  showPay.value = true;
}

async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.student(); data.value = r.data; }
  catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>