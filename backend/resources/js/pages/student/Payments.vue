<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <template v-else>
      <div class="grid grid-cols-2 gap-3">
        <div class="card p-4"><div class="text-xs text-slate-400">Total Paid</div><div class="text-xl font-bold text-emerald-600 mt-0.5">{{ formatMoney(totalPaid) }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-400">Outstanding</div><div class="text-xl font-bold text-rose-600 mt-0.5">{{ formatMoney(outstanding) }}</div></div>
      </div>

      <AppCard title="Payment History" no-body>
        <div v-if="payments.length" class="divide-y divide-slate-100">
          <div v-for="p in payments" :key="p.id" class="px-5 py-3.5 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <div class="text-sm font-medium truncate">{{ p.payment_number }}</div>
              <div class="text-xs text-slate-400 capitalize">{{ p.payment_method.replace('_', ' ') }} - {{ formatDate(p.paid_at || p.created_at) }}</div>
            </div>
            <div class="text-right">
              <div class="text-sm font-semibold">{{ formatMoney(p.amount) }}</div>
              <AppBadge :label="p.status" :tone="p.status === 'completed' ? 'green' : 'amber'" />
            </div>
          </div>
        </div>
        <AppEmptyState v-else title="No payments yet" />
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
import { dashboardService } from '../../services/dashboardService';
import { formatMoney, formatDate } from '../../utils/format';

const loading = ref(true);
const error = ref('');
const payments = ref([]);
const bills = ref([]);
const totalPaid = computed(() => payments.value.reduce((s, p) => s + parseFloat(p.amount || 0), 0));
const outstanding = computed(() => bills.value.reduce((s, b) => s + parseFloat(b.remaining_balance || 0), 0));
async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.student(); payments.value = r.data.payments || []; bills.value = r.data.bills || []; }
  catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>