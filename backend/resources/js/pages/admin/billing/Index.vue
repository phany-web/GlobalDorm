<template>
  <div>
    <AppPageHeader title="Billing" subtitle="Invoices and outstanding balances">
      <template #actions>
        <AppButton to="/admin/billing/create"><AppIcon name="Plus" :size="16" /> Create Invoice</AppButton>
      </template>
    </AppPageHeader>

    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
      <div class="relative w-full sm:min-w-[200px] sm:max-w-xs">
        <AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="search" class="input pl-9" placeholder="Search invoice or student..." />
      </div>
      <select v-model="status" class="input w-full sm:max-w-[170px]">
        <option value="">All statuses</option>
        <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
      </select>
    </div>

    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Invoice #</th><th>Student</th><th>Month</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <tr v-for="b in paged" :key="b.id">
              <td class="font-mono text-xs">{{ b.bill_number }}</td>
              <td class="font-medium">{{ studentName(b) }}</td>
              <td>{{ b.month }} {{ b.year }}</td>
              <td class="text-right">{{ formatMoney(b.total_due) }}</td>
              <td class="text-right text-emerald-600">{{ formatMoney(b.amount_paid) }}</td>
              <td class="text-right font-semibold" :class="parseFloat(b.remaining_balance) > 0 ? 'text-rose-600' : 'text-slate-600'">{{ formatMoney(b.remaining_balance) }}</td>
              <td><AppBadge :label="b.status" :tone="tone(b.status)" /></td>
              <td class="text-right"><AppButton variant="secondary" size="sm" :to="'/admin/billing/' + b.id">View</AppButton></td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" title="No invoices found" />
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
import { billingService } from '../../../services/billingService';
import { studentService } from '../../../services/studentService';
import { formatMoney } from '../../../utils/format';

const statuses = ['unpaid', 'partial', 'paid', 'overdue'];
const bills = ref([]);
const students = ref([]);
const loading = ref(false);
const error = ref('');
const search = ref('');
const status = ref('');
const page = ref(1);
const perPage = 10;

const filtered = computed(() => bills.value.filter((b) => {
  const q = search.value.trim().toLowerCase();
  const okQ = !q || b.bill_number.toLowerCase().includes(q) || studentName(b).toLowerCase().includes(q);
  const okS = !status.value || b.status === status.value;
  return okQ && okS;
}));
const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage)));
const paged = computed(() => { const s = (page.value - 1) * perPage; return filtered.value.slice(s, s + perPage); });
watch([search, status], () => (page.value = 1));

function studentName(b) { const s = students.value.find((x) => x.id === b.student_id); return (s && s.full_name) || (b.student && b.student.full_name) || 'Student #' + b.student_id; }
function tone(s) { return { paid: 'green', partial: 'amber', unpaid: 'red', overdue: 'red' }[s] || 'slate'; }

async function load() {
  loading.value = true; error.value = '';
  try {
    const [b, s] = await Promise.all([billingService.list(), studentService.list()]);
    bills.value = b.data.data || b.data || [];
    students.value = s.data.data || s.data || [];
  } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>