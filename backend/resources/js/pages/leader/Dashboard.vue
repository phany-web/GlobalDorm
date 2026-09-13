<template>
  <div>
    <AppPageHeader title="Leader Dashboard" :subtitle="'Managing ' + floors.length + ' assigned floor(s)'" />
    <AppErrorState v-if="error" @retry="load" />
    <template v-else>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <StatCard label="Students" :value="students.length" icon="GraduationCap" tone="indigo" />
        <StatCard label="Paid" :value="stats.paid_count || 0" icon="CircleCheck" tone="emerald" />
        <StatCard label="Unpaid" :value="stats.unpaid_count || 0" icon="AlertTriangle" tone="rose" />
        <StatCard label="Collected" :value="formatMoney(stats.total_collected || 0)" icon="MoneyBillWave" tone="sky" />
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
        <AppCard title="Paid vs Unpaid"><DoughnutChart :data="paidChart" /></AppCard>
        <AppCard title="Maintenance" class="lg:col-span-2"><BarChart :data="maintenanceChart" /></AppCard>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <AppCard title="My Floors" no-body>
          <div class="divide-y divide-slate-100">
            <div v-for="f in floors" :key="f.id" class="px-5 py-3 flex items-center justify-between">
              <div><div class="text-sm font-medium">{{ f.name }}</div><div class="text-xs text-slate-400">{{ f.building && f.building.name }}</div></div>
              <AppBadge :label="f.gender" :tone="f.gender === 'female' ? 'violet' : 'blue'" />
            </div>
            <AppEmptyState v-if="!floors.length" title="No floors assigned" />
          </div>
        </AppCard>
        <AppCard title="Pending Maintenance" no-body>
          <div class="divide-y divide-slate-100">
            <div v-for="m in pendingMaintenance" :key="m.id" class="px-5 py-3 flex items-center justify-between">
              <div><div class="text-sm font-medium">{{ m.title }}</div><div class="text-xs text-slate-400">{{ m.student && m.student.full_name }}</div></div>
              <AppBadge :label="m.status.replace('_', ' ')" :tone="m.status === 'fixed' ? 'green' : m.status === 'submitted' ? 'blue' : 'amber'" />
            </div>
            <AppEmptyState v-if="!pendingMaintenance.length" title="Nothing pending" />
          </div>
        </AppCard>
      </div>

      <div class="mt-5">
        <StudentDetailsTable :students="students" />
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import StatCard from '../../components/dashboard/StatCard.vue';
import DoughnutChart from '../../components/dashboard/DoughnutChart.vue';
import BarChart from '../../components/dashboard/BarChart.vue';
import StudentDetailsTable from '../../components/dashboard/StudentDetailsTable.vue';
import { dashboardService } from '../../services/dashboardService';
import { formatMoney } from '../../utils/format';

const stats = ref({});
const floors = ref([]);
const students = ref([]);
const bills = ref([]);
const maintenance = ref([]);
const error = ref('');

const pendingMaintenance = computed(() => maintenance.value.filter((m) => m.status === 'submitted' || m.status === 'in_progress'));
const paidChart = computed(() => ({
  labels: ['Paid', 'Unpaid'],
  datasets: [{ data: [Number(stats.value.paid_count || 0), Number(stats.value.unpaid_count || 0)], backgroundColor: ['#10b981', '#ef4444'] }],
}));
const maintenanceChart = computed(() => {
  const c = { submitted: 0, in_progress: 0, fixed: 0, rejected: 0 };
  maintenance.value.forEach((m) => { if (c[m.status] !== undefined) c[m.status]++; });
  return { labels: ['Submitted', 'In Progress', 'Fixed', 'Rejected'], datasets: [{ data: [c.submitted, c.in_progress, c.fixed, c.rejected], backgroundColor: ['#0ea5e9', '#f59e0b', '#10b981', '#ef4444'], borderRadius: 6 }] };
});

async function load() {
  error.value = '';
  try {
    const r = await dashboardService.leader();
    stats.value = r.data.stats || {};
    floors.value = r.data.floors || [];
    students.value = r.data.students || [];
    bills.value = r.data.bills || [];
    maintenance.value = r.data.maintenance || [];
  } catch (e) { error.value = e; }
}
onMounted(load);
</script>