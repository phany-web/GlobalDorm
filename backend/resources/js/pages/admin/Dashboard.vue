<template>
  <div>
    <AppPageHeader :title="$t('dashboard.title')" :subtitle="$t('dashboard.subtitle')">
      <template #actions>
        <AppButton variant="secondary" size="sm" @click="load"><AppIcon name="RefreshCw" :size="15" /> {{ $t('common.refresh') }}</AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" @retry="load" />

    <template v-else>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <StatCard :label="$t('dashboard.statStudents')" :value="stats.total_students || 0" icon="GraduationCap" tone="indigo" :hint="$t('dashboard.hintActivelyEnrolled')" />
        <StatCard :label="$t('dashboard.statOccupiedBeds')" :value="stats.occupied_beds || 0" icon="BedDouble" tone="emerald" :hint="$t('dashboard.hintCurrentlyInUse')" />
        <StatCard :label="$t('dashboard.statAvailableBeds')" :value="stats.available_beds || 0" icon="Sparkles" tone="sky" :hint="$t('dashboard.hintReadyToAssign')" />
        <StatCard :label="$t('dashboard.statUnpaidBills')" :value="stats.unpaid_bills || 0" icon="AlertTriangle" tone="rose" :hint="$t('dashboard.hintOutstanding')" />
        <StatCard :label="$t('dashboard.statDormitories')" :value="dorms.length" icon="Building2" tone="violet" />
        <StatCard :label="$t('dashboard.statOccupancyRate')" :value="occupancyRate + '%'" icon="ArrowTrendUp" tone="emerald" />
        <StatCard :label="$t('dashboard.statMonthlyRevenue')" :value="formatMoney(stats.monthly_revenue || 0)" icon="MoneyBillWave" tone="indigo" />
        <StatCard :label="$t('dashboard.statPendingMaintenance')" :value="stats.pending_maintenance || 0" icon="Wrench" tone="amber" />
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
        <AppCard :title="$t('dashboard.cardRevenue')" class="lg:col-span-2"><BarChart :data="revenueChart" /></AppCard>
        <AppCard :title="$t('dashboard.cardPaymentStatus')"><DoughnutChart :data="statusChart" /></AppCard>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <AppCard :title="$t('dashboard.cardBedOccupancy')"><DoughnutChart :data="occupancyChart" /></AppCard>
        <AppCard :title="$t('dashboard.cardMaintenanceRequests')"><BarChart :data="maintenanceChart" /></AppCard>
        <AppCard :title="$t('dashboard.cardRecentPayments')" no-body>
          <div class="divide-y divide-slate-100">
            <div v-for="p in recentPayments" :key="p.id" class="px-5 py-3 flex items-center justify-between gap-3">
              <div class="min-w-0">
                <div class="text-sm font-medium text-slate-700 truncate">{{ (p.student && (p.student.full_name || (p.student.user && p.student.user.name))) || $t('dashboard.studentFallback') }}</div>
                <div class="text-xs text-slate-400">{{ $t('method.' + p.payment_method, p.payment_method) }} - {{ formatDate(p.paid_at || p.created_at) }}</div>
              </div>
              <span class="text-sm font-semibold text-emerald-600">{{ formatMoney(p.amount) }}</span>
            </div>
            <AppEmptyState v-if="!recentPayments.length" :title="$t('dashboard.noPaymentsYet')" />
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
import { apiError } from '../../services/api';
import { formatMoney, formatDate } from '../../utils/format';
import { useI18n } from '../../i18n';

const { t } = useI18n();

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
  const months = t('dashboard.months');
  const totals = new Array(12).fill(0);
  payments.value.forEach((p) => { const d = new Date(p.paid_at || p.created_at); if (!isNaN(d)) totals[d.getMonth()] += parseFloat(p.amount || 0); });
  return { labels: months, datasets: [{ label: t('dashboard.chartRevenue'), data: totals, backgroundColor: '#6366f1', borderRadius: 6 }] };
});

const statusChart = computed(() => {
  const c = { paid: 0, partial: 0, unpaid: 0, overdue: 0 };
  bills.value.forEach((b) => { if (c[b.status] !== undefined) c[b.status]++; });
  return {
    labels: [t('dashboard.chartPaid'), t('dashboard.chartPartial'), t('dashboard.chartUnpaid'), t('dashboard.chartOverdue')],
    datasets: [{ data: [c.paid, c.partial, c.unpaid, c.overdue], backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#f97316'] }],
  };
});

const occupancyChart = computed(() => ({
  labels: [t('dashboard.chartOccupied'), t('dashboard.chartAvailable')],
  datasets: [{ data: [Number(stats.value.occupied_beds || 0), Number(stats.value.available_beds || 0)], backgroundColor: ['#6366f1', '#22d3ee'] }],
}));

const maintenanceChart = computed(() => {
  const c = { submitted: 0, in_progress: 0, fixed: 0, rejected: 0 };
  maintenance.value.forEach((m) => { if (c[m.status] !== undefined) c[m.status]++; });
  return {
    labels: [t('dashboard.chartSubmitted'), t('dashboard.chartInProgress'), t('dashboard.chartFixed'), t('dashboard.chartRejected')],
    datasets: [{ data: [c.submitted, c.in_progress, c.fixed, c.rejected], backgroundColor: ['#0ea5e9', '#f59e0b', '#10b981', '#ef4444'], borderRadius: 6 }],
  };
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
  } catch (e) { error.value = apiError(e, t('common.unableToLoad')); }
}

onMounted(load);
</script>