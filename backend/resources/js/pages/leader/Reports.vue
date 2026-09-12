<template>
  <div>
    <AppPageHeader title="Reports" subtitle="Summary for your assigned floors" />
    <AppErrorState v-if="error" @retry="load" />
    <template v-else>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <StatCard label="Students" :value="students.length" icon="GraduationCap" tone="indigo" />
        <StatCard label="Collected" :value="formatMoney(stats.total_collected || 0)" icon="MoneyBillWave" tone="emerald" />
        <StatCard label="Paid / Unpaid" :value="(stats.paid_count || 0) + ' / ' + (stats.unpaid_count || 0)" icon="Receipt" tone="sky" />
        <StatCard label="Pending Fixes" :value="stats.pending_maintenance || 0" icon="Wrench" tone="amber" />
      </div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <AppCard title="Students per Floor"><BarChart :data="floorChart" /></AppCard>
        <AppCard title="Maintenance Status"><DoughnutChart :data="maintenanceChart" /></AppCard>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import StatCard from '../../components/dashboard/StatCard.vue';
import BarChart from '../../components/dashboard/BarChart.vue';
import DoughnutChart from '../../components/dashboard/DoughnutChart.vue';
import { dashboardService } from '../../services/dashboardService';
import { formatMoney } from '../../utils/format';

const stats = ref({});
const students = ref([]);
const floors = ref([]);
const maintenance = ref([]);
const error = ref('');
const floorChart = computed(() => ({ labels: floors.value.map((f) => f.name), datasets: [{ label: 'Students', data: floors.value.map((f) => (f.rooms || []).reduce((s, r) => s + (r.beds || []).filter((b) => b.status === 'occupied').length, 0)), backgroundColor: '#6366f1', borderRadius: 6 }] }));
const maintenanceChart = computed(() => { const c = { submitted: 0, in_progress: 0, fixed: 0, rejected: 0 }; maintenance.value.forEach((m) => { if (c[m.status] !== undefined) c[m.status]++; }); return { labels: ['Submitted', 'In Progress', 'Fixed', 'Rejected'], datasets: [{ data: [c.submitted, c.in_progress, c.fixed, c.rejected], backgroundColor: ['#0ea5e9', '#f59e0b', '#10b981', '#ef4444'] }] }; });
async function load() { error.value = ''; try { const r = await dashboardService.leader(); stats.value = r.data.stats || {}; students.value = r.data.students || []; floors.value = r.data.floors || []; maintenance.value = r.data.maintenance || []; } catch (e) { error.value = e; } }
onMounted(load);
</script>