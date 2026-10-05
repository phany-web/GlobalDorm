<template>
  <div>
    <AppPageHeader title="Payments" subtitle="All payments received">
      <template #actions><AppButton variant="secondary" @click="load"><AppIcon name="RefreshCw" :size="15" /> Refresh</AppButton></template>
    </AppPageHeader>

    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
      <div class="relative w-full sm:min-w-[200px] sm:max-w-xs">
        <AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="search" class="input pl-9" placeholder="Search payments..." />
      </div>
      <select v-model="method" class="input w-full sm:max-w-[170px]"><option value="">All methods</option><option v-for="m in methods" :key="m" :value="m">{{ m }}</option></select>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-5">
      <StatCard label="Total Received" :value="formatMoney(totalAmount)" icon="MoneyBillWave" tone="emerald" />
      <StatCard label="Payments" :value="payments.length" icon="Receipt" tone="indigo" />
      <StatCard label="This Month" :value="formatMoney(monthAmount)" icon="Calendar" tone="sky" />
    </div>

    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Payment #</th><th>Student</th><th>Invoice</th><th>Date</th><th>Method</th><th class="text-right">Amount</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <tr v-for="p in paged" :key="p.id">
              <td class="font-mono text-xs">{{ p.payment_number }}</td>
              <td class="font-medium">{{ studentName(p) }}</td>
              <td class="font-mono text-xs">{{ p.bill && p.bill.bill_number }}</td>
              <td>{{ formatDate(p.paid_at || p.created_at) }}</td>
              <td class="capitalize">{{ p.payment_method }}</td>
              <td class="text-right font-semibold">{{ formatMoney(p.amount) }}</td>
              <td><AppBadge :label="p.status" :tone="p.status === 'completed' ? 'green' : 'amber'" /></td>
              <td class="text-right"><AppButton variant="secondary" size="sm" :to="'/admin/payments/' + p.id">Receipt</AppButton></td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" title="No payments found" />
      <div v-else class="px-5 pb-4"><AppPagination :page="page" :last-page="lastPage" :total="filtered.length" @update:page="page = $event" /></div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppSkeleton from '../../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import AppPagination from '../../../components/tables/AppPagination.vue';
import StatCard from '../../../components/dashboard/StatCard.vue';
import { paymentService } from '../../../services/paymentService';
import { studentService } from '../../../services/studentService';
import { formatMoney, formatDate } from '../../../utils/format';

const methods = ['aba', 'wing', 'piay', 'cash', 'bank_transfer', 'credit_card'];
const payments = ref([]);
const students = ref([]);
const loading = ref(false);
const error = ref('');
const search = ref('');
const method = ref('');
const page = ref(1);
const perPage = 10;

const totalAmount = computed(() => payments.value.reduce((s, p) => s + parseFloat(p.amount || 0), 0));
const monthAmount = computed(() => { const now = new Date(); return payments.value.filter((p) => { const d = new Date(p.paid_at || p.created_at); return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear(); }).reduce((s, p) => s + parseFloat(p.amount || 0), 0); });
const filtered = computed(() => payments.value.filter((p) => {
  const q = search.value.trim().toLowerCase();
  const okQ = !q || p.payment_number.toLowerCase().includes(q) || studentName(p).toLowerCase().includes(q);
  return okQ && (!method.value || p.payment_method === method.value);
}));
const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage)));
const paged = computed(() => { const s = (page.value - 1) * perPage; return filtered.value.slice(s, s + perPage); });
watch([search, method], () => (page.value = 1));

function studentName(p) { const s = students.value.find((x) => x.id === p.student_id); return (s && s.full_name) || (p.student && p.student.full_name) || 'Student #' + p.student_id; }

async function load() {
  loading.value = true; error.value = '';
  try {
    const [p, s] = await Promise.all([paymentService.list(), studentService.list()]);
    payments.value = p.data.data || p.data || [];
    students.value = s.data.data || s.data || [];
  } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>