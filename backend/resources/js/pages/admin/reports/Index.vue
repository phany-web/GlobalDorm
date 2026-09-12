<template>
  <div>
    <AppPageHeader title="Reports" subtitle="Revenue, payments, occupancy and maintenance">
      <template #actions>
        <AppButton variant="secondary" size="sm" @click="exportCsv"><AppIcon name="Download" :size="15" /> Export CSV</AppButton>
        <AppButton variant="secondary" size="sm" @click="exportExcel"><AppIcon name="Download" :size="15" /> Export Excel</AppButton>
        <AppButton variant="secondary" size="sm" @click="print"><AppIcon name="Download" :size="15" /> Export PDF</AppButton>
      </template>
    </AppPageHeader>

    <div class="card p-4 mb-5 grid grid-cols-1 sm:grid-cols-4 gap-3">
      <AppInput v-model="filters.from" type="date" label="From" />
      <AppInput v-model="filters.to" type="date" label="To" />
      <AppSelect v-model="filters.status" label="Payment Status" :options="statusOptions" placeholder="All" />
      <AppSelect v-model="filters.currency" label="Currency" :options="currencyOptions" />
    </div>

    <AppErrorState v-if="error" @retry="load" />
    <template v-else>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <StatCard label="Revenue" :value="formatMoney(totalRevenue)" icon="\u{1F4B5}" tone="emerald" />
        <StatCard label="Payments" :value="payments.length" icon="\u{1F9FE}" tone="indigo" />
        <StatCard label="Outstanding" :value="formatMoney(outstanding)" icon="\u26A0\uFE0F" tone="rose" />
        <StatCard label="Occupancy" :value="occupancy + '%'" icon="\u{1F3E0}" tone="sky" />
      </div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <AppCard title="Revenue by Month"><BarChart :data="revenueChart" /></AppCard>
        <AppCard title="Bills by Status"><DoughnutChart :data="statusChart" /></AppCard>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppCard from '../../../components/ui/AppCard.vue';
import AppInput from '../../../components/ui/AppInput.vue';
import AppSelect from '../../../components/ui/AppSelect.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import StatCard from '../../../components/dashboard/StatCard.vue';
import BarChart from '../../../components/dashboard/BarChart.vue';
import DoughnutChart from '../../../components/dashboard/DoughnutChart.vue';
import { billingService } from '../../../services/billingService';
import { paymentService } from '../../../services/paymentService';
import { dashboardService } from '../../../services/dashboardService';
import { formatMoney } from '../../../utils/format';

const statusOptions = [{ value: 'paid', label: 'Paid' }, { value: 'unpaid', label: 'Unpaid' }, { value: 'partial', label: 'Partial' }, { value: 'overdue', label: 'Overdue' }];
const currencyOptions = [{ value: 'USD', label: 'USD' }, { value: 'KHR', label: 'KHR' }];
const filters = reactive({ from: '', to: '', status: '', currency: 'USD' });
const bills = ref([]);
const payments = ref([]);
const stats = ref({});
const error = ref('');

const inRange = (d) => { const t = new Date(d).getTime(); if (filters.from && t < new Date(filters.from).getTime()) return false; if (filters.to && t > new Date(filters.to).getTime() + 86400000) return false; return true; };
const filteredPayments = computed(() => payments.value.filter((p) => inRange(p.paid_at || p.created_at)));
const filteredBills = computed(() => bills.value.filter((b) => !filters.status || b.status === filters.status));
const totalRevenue = computed(() => filteredPayments.value.reduce((s, p) => s + parseFloat(p.amount || 0), 0));
const outstanding = computed(() => bills.value.reduce((s, b) => s + parseFloat(b.remaining_balance || 0), 0));
const occupancy = computed(() => { const o = Number(stats.value.occupied_beds || 0); const a = Number(stats.value.available_beds || 0); return o + a ? Math.round((o / (o + a)) * 100) : 0; });

const revenueChart = computed(() => {
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const t = new Array(12).fill(0);
  filteredPayments.value.forEach((p) => { const d = new Date(p.paid_at || p.created_at); if (!isNaN(d)) t[d.getMonth()] += parseFloat(p.amount || 0); });
  return { labels: months, datasets: [{ label: 'Revenue', data: t, backgroundColor: '#6366f1', borderRadius: 6 }] };
});
const statusChart = computed(() => {
  const c = { paid: 0, partial: 0, unpaid: 0, overdue: 0 };
  filteredBills.value.forEach((b) => { if (c[b.status] !== undefined) c[b.status]++; });
  return { labels: ['Paid', 'Partial', 'Unpaid', 'Overdue'], datasets: [{ data: [c.paid, c.partial, c.unpaid, c.overdue], backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#f97316'] }] };
});

function download(filename, content, type) {
  const blob = new Blob([content], { type });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url; a.download = filename; a.click();
  URL.revokeObjectURL(url);
}
function rows() { return filteredPayments.value.map((p) => [p.payment_number, p.student_id, p.amount, p.currency, p.payment_method, p.status, p.paid_at || p.created_at]); }
function exportCsv() { const header = ['Payment #', 'Student', 'Amount', 'Currency', 'Method', 'Status', 'Date']; download('dormpay-payments.csv', [header, ...rows()].map((r) => r.join(',')).join('\n'), 'text/csv'); }
function exportExcel() { const header = 'Payment\tStudent\tAmount\tCurrency\tMethod\tStatus\tDate'; download('dormpay-payments.xls', header + '\n' + rows().map((r) => r.join('\t')).join('\n'), 'application/vnd.ms-excel'); }
function print() { window.print(); }

async function load() {
  error.value = '';
  try {
    const [b, p, d] = await Promise.all([billingService.list(), paymentService.list(), dashboardService.admin()]);
    bills.value = b.data.data || b.data || [];
    payments.value = p.data.data || p.data || [];
    stats.value = d.data.stats || {};
  } catch (e) { error.value = e; }
}
onMounted(load);
</script>