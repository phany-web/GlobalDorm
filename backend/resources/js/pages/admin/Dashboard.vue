<template>
  <div>
    <AppPageHeader title="Dashboard" subtitle="Overview of your dormitory operation">
      <template #actions>
        <AppButton variant="secondary" size="sm" @click="load"><AppIcon name="RefreshCw" :size="15" /> Refresh</AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" @retry="load" />

    <template v-else>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <StatCard label="Students" :value="stats.total_students || 0" icon="GraduationCap" tone="indigo" hint="actively enrolled" />
        <StatCard label="Occupied Beds" :value="stats.occupied_beds || 0" icon="BedDouble" tone="emerald" hint="currently in use" />
        <StatCard label="Available Beds" :value="stats.available_beds || 0" icon="Sparkles" tone="sky" hint="ready to assign" />
        <StatCard label="Unpaid Bills" :value="stats.unpaid_bills || 0" icon="AlertTriangle" tone="rose" hint="outstanding" />
        <StatCard label="Dormitories" :value="dorms.length" icon="Building2" tone="violet" />
        <StatCard label="Occupancy Rate" :value="occupancyRate + '%'" icon="ArrowTrendUp" tone="emerald" />
        <StatCard label="Monthly Revenue" :value="formatMoney(stats.monthly_revenue || 0)" icon="MoneyBillWave" tone="indigo" />
        <StatCard label="Pending Maintenance" :value="stats.pending_maintenance || 0" icon="Wrench" tone="amber" />
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
        <AppCard title="Monthly Revenue (USD)" class="lg:col-span-2"><BarChart :data="revenueChart" /></AppCard>
        <AppCard title="Payment Status"><DoughnutChart :data="statusChart" /></AppCard>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <AppCard title="Bed Occupancy"><DoughnutChart :data="occupancyChart" /></AppCard>
        <AppCard title="Maintenance Requests"><BarChart :data="maintenanceChart" /></AppCard>
        <AppCard title="Recent Payments" no-body>
          <div class="divide-y divide-slate-100">
            <div v-for="p in recentPayments" :key="p.id" class="px-5 py-3 flex items-center justify-between gap-3">
              <div class="min-w-0">
                <div class="text-sm font-medium text-slate-700 truncate">{{ (p.student && (p.student.full_name || (p.student.user && p.student.user.name))) || 'Student' }}</div>
                <div class="text-xs text-slate-400">{{ p.payment_method }} - {{ formatDate(p.paid_at || p.created_at) }}</div>
              </div>
              <span class="text-sm font-semibold text-emerald-600">{{ formatMoney(p.amount) }}</span>
            </div>
            <AppEmptyState v-if="!recentPayments.length" title="No payments yet" />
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
import AppIcon from '../../components/common/AppIcon.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import StatCard from '../../components/dashboard/StatCard.vue';
import BarChart from '../../components/dashboard/BarChart.vue';
import DoughnutChart from '../../components/dashboard/DoughnutChart.vue';
import StudentDetailsTable from '../../components/dashboard/StudentDetailsTable.vue';
import { dashboardService } from '../../services/dashboardService';
import { billingService } from '../../services/billingService';
import { paymentService } from '../../services/paymentService';
import { maintenanceService } from '../../services/maintenanceService';
import { formatMoney, formatDate } from '../../utils/format';

const stats = ref({});
const dorms = ref([]);
const students = ref([]);
const recentPayments = ref([]);
const bills = ref([]);
const payments = ref([]);
const maintenance = ref([]);
const error = ref('');

const occupancyRate = computed(() => {
  const o = Number(stats.value.occupied_beds || 0);
  const a = Number(stats.value.available_beds || 0);
  const total = o + a;
  return total ? Math.round((o / total) * 100) : 0;
});

const revenueChart = computed(() => {
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const totals = new Array(12).fill(0);
  payments.value.forEach((p) => { const d = new Date(p.paid_at || p.created_at); if (!isNaN(d)) totals[d.getMonth()] += parseFloat(p.amount || 0); });
  return { labels: months, datasets: [{ label: 'Revenue', data: totals, backgroundColor: '#6366f1', borderRadius: 6 }] };
});

const statusChart = computed(() => {
  const c = { paid: 0, partial: 0, unpaid: 0, overdue: 0 };
  bills.value.forEach((b) => { if (c[b.status] !== undefined) c[b.status]++; });
  return { labels: ['Paid', 'Partial', 'Unpaid', 'Overdue'], datasets: [{ data: [c.paid, c.partial, c.unpaid, c.overdue], backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#f97316'] }] };
});

const occupancyChart = computed(() => ({
  labels: ['Occupied', 'Available'],
  datasets: [{ data: [Number(stats.value.occupied_beds || 0), Number(stats.value.available_beds || 0)], backgroundColor: ['#6366f1', '#22d3ee'] }],
}));

const maintenanceChart = computed(() => {
  const c = { submitted: 0, in_progress: 0, fixed: 0, rejected: 0 };
  maintenance.value.forEach((m) => { if (c[m.status] !== undefined) c[m.status]++; });
  return { labels: ['Submitted', 'In Progress', 'Fixed', 'Rejected'], datasets: [{ data: [c.submitted, c.in_progress, c.fixed, c.rejected], backgroundColor: ['#0ea5e9', '#f59e0b', '#10b981', '#ef4444'], borderRadius: 6 }] };
});

async function load() {
  error.value = '';
  try {
    const { data } = await dashboardService.admin();
    stats.value = data.stats || {};
    dorms.value = data.dorms || [];
    students.value = data.students || [];
    recentPayments.value = data.recent_payments || [];
    const [b, p, m] = await Promise.all([billingService.list(), paymentService.list(), maintenanceService.list()]);
    bills.value = b.data.data || b.data || [];
    payments.value = p.data.data || p.data || [];
    maintenance.value = m.data.data || m.data || [];
  } catch (e) { error.value = e; }
}

onMounted(load);
</script>