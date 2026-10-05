<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <template v-else>
      <div class="grid grid-cols-2 gap-3">
        <div class="card p-4">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
            <AppIcon name="CircleCheck" :size="16" />
          </div>
          <p class="mt-2.5 text-xs text-slate-400">{{ $t('pay.totalPaid') }}</p>
          <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400">{{ formatMoney(totalPaid) }}</p>
          <p class="text-[11px] text-slate-400">{{ formatAlternate(totalPaid) }}</p>
        </div>
        <div class="card p-4">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400">
            <AppIcon name="AlertTriangle" :size="16" />
          </div>
          <p class="mt-2.5 text-xs text-slate-400">{{ $t('pay.outstanding') }}</p>
          <p class="text-lg font-bold text-rose-600 dark:text-rose-400">{{ formatMoney(outstanding) }}</p>
          <p class="text-[11px] text-slate-400">{{ formatAlternate(outstanding) }}</p>
        </div>
      </div>

      <AppCard :title="$t('pay.history')" no-body>
        <div v-if="payments.length" class="divide-y divide-slate-100 dark:divide-slate-700">
          <div v-for="p in payments" :key="p.id" class="flex items-center justify-between gap-3 px-5 py-3.5">
            <div class="flex min-w-0 items-center gap-3">
              <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                <AppIcon :name="methodIcon(p.payment_method)" :size="15" />
              </span>
              <div class="min-w-0">
                <div class="truncate text-sm font-medium">{{ p.payment_number }}</div>
                <div class="truncate text-xs text-slate-400">{{ methodLabel(p) }} - {{ formatDate(p.paid_at || p.created_at) }}</div>
              </div>
            </div>
            <div class="shrink-0 text-right">
              <div class="text-sm font-semibold">{{ formatMoney(p.amount) }}</div>
              <div class="mt-1 flex items-center justify-end gap-2">
                <span class="text-[11px] text-slate-400">{{ formatAlternate(p.amount) }}</span>
                <AppBadge :label="statusLabel(p.status)" :tone="statusTone(p.status)" />
              </div>
            </div>
          </div>
        </div>
        <AppEmptyState v-else :title="$t('dashboard.noPaymentsYet')" />
      </AppCard>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { dashboardService } from '../../services/dashboardService';
import { apiError } from '../../services/api';
import { formatMoney, formatAlternate, formatDate } from '../../utils/format';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const loading = ref(true);
const error = ref('');
const payments = ref([]);
const bills = ref([]);

const totalPaid = computed(() => payments.value.reduce((s, p) => s + parseFloat(p.amount || 0), 0));
const outstanding = computed(() => bills.value.reduce((s, b) => s + parseFloat(b.remaining_balance || 0), 0));

// Mirrors the tiles in the payment sheet, so a method looks the same everywhere.
const METHOD_ICONS = {
  aba: 'Wallet',
  wing: 'PaperPlane',
  piay: 'Phone',
  cash: 'MoneyBillWave',
  bank_transfer: 'Building2',
  credit_card: 'CreditCard',
};
const STATUS = {
  completed: { tone: 'green', key: 'pay.statusCompleted' },
  pending: { tone: 'amber', key: 'pay.statusPending' },
  failed: { tone: 'red', key: 'pay.statusFailed' },
  refunded: { tone: 'slate', key: 'pay.statusRefunded' },
};

const methodIcon = (method) => METHOD_ICONS[method] || 'CreditCard';
// method.<key> exists in both languages, so the raw database value never shows.
const methodLabel = (p) => t('method.' + p.payment_method, p.payment_method);
const statusLabel = (status) => t((STATUS[status] || STATUS.completed).key);
const statusTone = (status) => (STATUS[status] || STATUS.completed).tone;

async function load() {
  loading.value = true; error.value = '';
  try {
    const r = await dashboardService.student();
    payments.value = r.data.payments || [];
    bills.value = r.data.bills || [];
  } catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>
