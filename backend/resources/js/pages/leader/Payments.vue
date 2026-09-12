<template>
  <div>
    <AppPageHeader title="Payments" subtitle="Payments collected from your students" />
    <div class="grid grid-cols-2 gap-4 mb-5">
      <StatCard label="Total Collected" :value="formatMoney(total)" icon="MoneyBillWave" tone="emerald" />
      <StatCard label="Payments" :value="payments.length" icon="Receipt" tone="indigo" />
    </div>
    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Payment #</th><th>Student</th><th>Date</th><th>Method</th><th class="text-right">Amount</th><th>Status</th></tr></thead>
          <tbody><tr v-for="p in payments" :key="p.id"><td class="font-mono text-xs">{{ p.payment_number }}</td><td>{{ name(p) }}</td><td>{{ formatDate(p.paid_at || p.created_at) }}</td><td class="capitalize">{{ p.payment_method }}</td><td class="text-right font-semibold">{{ formatMoney(p.amount) }}</td><td><AppBadge :label="p.status" tone="green" /></td></tr></tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!payments.length" title="No payments" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import StatCard from '../../components/dashboard/StatCard.vue';
import { dashboardService } from '../../services/dashboardService';
import { paymentService } from '../../services/paymentService';
import { formatMoney, formatDate } from '../../utils/format';

const payments = ref([]);
const students = ref([]);
const loading = ref(true);
const error = ref('');
const total = computed(() => payments.value.reduce((s, p) => s + parseFloat(p.amount || 0), 0));
function name(p) { const s = students.value.find((x) => x.id === p.student_id); return (s && s.full_name) || 'Student #' + p.student_id; }
async function load() {
  loading.value = true; error.value = '';
  try {
    const r = await dashboardService.leader();
    students.value = r.data.students || [];
    const ids = students.value.map((s) => s.id);
    const p = await paymentService.list();
    payments.value = (p.data.data || p.data || []).filter((x) => ids.includes(x.student_id));
  } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>