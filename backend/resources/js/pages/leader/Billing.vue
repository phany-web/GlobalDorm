<template>
  <div>
    <AppPageHeader title="Billing" subtitle="Invoices for your students" />
    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="p-4 border-b border-slate-100 flex flex-wrap gap-2">
        <div class="relative max-w-xs flex-1"><AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" /><input v-model="search" class="input pl-9" placeholder="Search invoice..." /></div>
      </div>
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Invoice</th><th>Student</th><th>Month</th><th class="text-right">Total</th><th class="text-right">Balance</th><th>Status</th></tr></thead>
          <tbody><tr v-for="b in filtered" :key="b.id"><td class="font-mono text-xs">{{ b.bill_number }}</td><td>{{ name(b) }}</td><td>{{ b.month }} {{ b.year }}</td><td class="text-right">{{ formatMoney(b.total_due) }}</td><td class="text-right">{{ formatMoney(b.remaining_balance) }}</td><td><AppBadge :label="b.status" :tone="b.status === 'paid' ? 'green' : b.status === 'unpaid' ? 'red' : 'amber'" /></td></tr></tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" title="No invoices" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import { dashboardService } from '../../services/dashboardService';
import { formatMoney } from '../../utils/format';

const bills = ref([]);
const students = ref([]);
const loading = ref(true);
const error = ref('');
const search = ref('');
const filtered = computed(() => { const q = search.value.trim().toLowerCase(); return !q ? bills.value : bills.value.filter((b) => b.bill_number.toLowerCase().includes(q) || name(b).toLowerCase().includes(q)); });
function name(b) { const s = students.value.find((x) => x.id === b.student_id); return (s && s.full_name) || 'Student #' + b.student_id; }
async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.leader(); bills.value = r.data.bills || []; students.value = r.data.students || []; } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>