<template>
  <div>
    <AppPageHeader :title="$t('dashboard.leaderTitle')" :subtitle="floorSubtitle" />
    <AppErrorState v-if="error" @retry="load" />
    <template v-else>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <StatCard :label="$t('dashboard.statStudents')" :value="students.length" icon="GraduationCap" tone="indigo" />
        <StatCard :label="$t('dashboard.statPaid')" :value="stats.paid_count || 0" icon="CircleCheck" tone="emerald" />
        <StatCard :label="$t('dashboard.statUnpaid')" :value="stats.unpaid_count || 0" icon="AlertTriangle" tone="rose" />
        <StatCard :label="$t('dashboard.statCollected')" :value="formatMoney(stats.total_collected || 0)" icon="MoneyBillWave" tone="sky" />
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-5">
        <AppCard :title="$t('dashboard.cardPaidVsUnpaid')"><DoughnutChart :data="paidChart" /></AppCard>
        <AppCard :title="$t('dashboard.cardMaintenance')" class="lg:col-span-2"><BarChart :data="maintenanceChart" /></AppCard>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <AppCard :title="$t('dashboard.cardMyFloors')" no-body>
          <div class="divide-y divide-slate-100">
            <div v-for="f in floors" :key="f.id" class="px-5 py-3 flex items-center justify-between">
              <div><div class="text-sm font-medium">{{ f.name }}</div><div class="text-xs text-slate-400">{{ f.building && f.building.name }}</div></div>
              <AppBadge :label="genderLabel(f.gender)" :tone="f.gender === 'female' ? 'violet' : 'blue'" />
            </div>
            <AppEmptyState v-if="!floors.length" :title="$t('dashboard.noFloorsAssigned')" />
          </div>
        </AppCard>
        <AppCard :title="$t('dashboard.cardPendingMaintenance')" no-body>
          <div class="divide-y divide-slate-100">
            <div v-for="m in pendingMaintenance" :key="m.id" class="px-5 py-3 flex items-center justify-between">
              <div><div class="text-sm font-medium">{{ m.title }}</div><div class="text-xs text-slate-400">{{ m.student && m.student.full_name }}</div></div>
              <AppBadge :label="maintenanceLabel(m.status)" :tone="m.status === 'fixed' ? 'green' : m.status === 'submitted' ? 'blue' : 'amber'" />
            </div>
            <AppEmptyState v-if="!pendingMaintenance.length" :title="$t('dashboard.nothingPending')" />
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
import { apiError } from '../../services/api';
import { formatMoney } from '../../utils/format';
import { useI18n } from '../../i18n';

const { t } = useI18n();

const stats = ref({});
const floors = ref([]);
const students = ref([]);
const bills = ref([]);
const maintenance = ref([]);
const error = ref('');

const pendingMaintenance = computed(() => maintenance.value.filter((m) => m.status === 'submitted' || m.status === 'in_progress'));
const floorSubtitle = computed(() => t('dashboard.managingFloors').replace('{count}', String(floors.value.length)));

const MAINTENANCE_KEYS = { submitted: 'chartSubmitted', in_progress: 'chartInProgress', fixed: 'chartFixed', rejected: 'chartRejected' };

function maintenanceLabel(status) {
  return MAINTENANCE_KEYS[status] ? t('dashboard.' + MAINTENANCE_KEYS[status]) : status;
}

function genderLabel(gender) {
  if (gender === 'male') return t('auth.male');
  if (gender === 'female') return t('auth.female');
  return gender || '-';
}

const paidChart = computed(() => ({
  labels: [t('dashboard.chartPaid'), t('dashboard.chartUnpaid')],
  datasets: [{ data: [Number(stats.value.paid_count || 0), Number(stats.value.unpaid_count || 0)], backgroundColor: ['#10b981', '#ef4444'] }],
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
    const r = await dashboardService.leader();
    stats.value = r.data.stats || {};
    floors.value = r.data.floors || [];
    students.value = r.data.students || [];
    bills.value = r.data.bills || [];
    maintenance.value = r.data.maintenance || [];
  } catch (e) { error.value = apiError(e, t('common.unableToLoad')); }
}
onMounted(load);
</script>