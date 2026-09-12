<template>
  <div class="max-w-5xl">
    <AppPageHeader title="Student Profile" subtitle="Complete record">
      <template #actions>
        <AppButton variant="secondary" to="/admin/students">Back</AppButton>
        <AppButton :to="'/admin/students/' + id + '/edit'">Edit</AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <template v-else-if="student">
      <div class="card p-6 mb-5 flex items-center gap-4">
        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center text-xl font-bold">{{ initials(student.full_name) }}</div>
        <div>
          <h2 class="text-lg font-bold text-slate-800">{{ student.full_name }}</h2>
          <p class="text-sm text-slate-400">{{ student.student_id }} - {{ student.university || 'No university' }}</p>
        </div>
        <AppBadge class="ml-auto" :label="student.status" :tone="student.status === 'active' ? 'green' : 'slate'" />
      </div>

      <div class="flex gap-1 overflow-x-auto scrollbar-hide mb-4">
        <button v-for="t in tabs" :key="t" class="px-4 py-2 rounded-xl text-sm font-medium whitespace-nowrap"
          :class="tab === t ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:bg-white'" @click="tab = t">{{ t }}</button>
      </div>

      <AppCard v-if="tab === 'Profile'">
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-3 text-sm">
          <div v-for="f in profileFields" :key="f.label" class="flex justify-between border-b border-slate-100 pb-2">
            <dt class="text-slate-400">{{ f.label }}</dt><dd class="font-medium text-slate-700 text-right">{{ f.value || '-' }}</dd>
          </div>
        </dl>
      </AppCard>

      <AppCard v-else-if="tab === 'Housing'" title="Housing">
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 text-sm">
          <div><div class="text-slate-400 text-xs">Dorm</div><div class="font-semibold">{{ housing.dorm || '-' }}</div></div>
          <div><div class="text-slate-400 text-xs">Building</div><div class="font-semibold">{{ housing.building || '-' }}</div></div>
          <div><div class="text-slate-400 text-xs">Floor</div><div class="font-semibold">{{ housing.floor || '-' }}</div></div>
          <div><div class="text-slate-400 text-xs">Room</div><div class="font-semibold">{{ housing.room || '-' }}</div></div>
          <div><div class="text-slate-400 text-xs">Bed</div><div class="font-semibold">{{ housing.bed || '-' }}</div></div>
        </div>
      </AppCard>

      <AppCard v-else-if="tab === 'Billing'" title="Invoices" no-body>
        <table class="table"><thead><tr><th>Invoice</th><th>Month</th><th>Total</th><th>Balance</th><th>Status</th></tr></thead>
          <tbody><tr v-for="b in bills" :key="b.id"><td class="font-mono text-xs">{{ b.bill_number }}</td><td>{{ b.month }} {{ b.year }}</td><td>{{ formatMoney(b.total_due) }}</td><td>{{ formatMoney(b.remaining_balance) }}</td><td><AppBadge :label="b.status" :tone="b.status === 'paid' ? 'green' : b.status === 'unpaid' ? 'red' : 'amber'" /></td></tr></tbody></table>
        <AppEmptyState v-if="!bills.length" title="No invoices" />
      </AppCard>

      <AppCard v-else-if="tab === 'Payments'" title="Payments" no-body>
        <table class="table"><thead><tr><th>Payment #</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody><tr v-for="p in payments" :key="p.id"><td class="font-mono text-xs">{{ p.payment_number }}</td><td>{{ formatDate(p.paid_at || p.created_at) }}</td><td class="capitalize">{{ p.payment_method }}</td><td>{{ formatMoney(p.amount) }}</td><td><AppBadge :label="p.status" tone="green" /></td></tr></tbody></table>
        <AppEmptyState v-if="!payments.length" title="No payments" />
      </AppCard>

      <AppCard v-else-if="tab === 'Maintenance'" title="Maintenance" no-body>
        <div class="divide-y divide-slate-100">
          <div v-for="m in maintenance" :key="m.id" class="px-5 py-3 flex items-center justify-between">
            <div><div class="text-sm font-medium">{{ m.title }}</div><div class="text-xs text-slate-400">{{ m.room && m.room.room_number }} - {{ m.priority }}</div></div>
            <AppBadge :label="m.status" :tone="m.status === 'fixed' ? 'green' : m.status === 'submitted' ? 'blue' : 'amber'" />
          </div>
          <AppEmptyState v-if="!maintenance.length" title="No maintenance requests" />
        </div>
      </AppCard>

      <AppCard v-else title="Documents" no-body>
        <div class="divide-y divide-slate-100">
          <div v-for="d in documents" :key="d.id" class="px-5 py-3 flex items-center justify-between">
            <div class="text-sm font-medium">{{ d.title }}</div>
            <a :href="documentService.downloadUrl(d.id)" target="_blank" class="btn btn-secondary btn-sm">Download</a>
          </div>
          <AppEmptyState v-if="!documents.length" title="No documents" />
        </div>
      </AppCard>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppCard from '../../../components/ui/AppCard.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppEmptyState from '../../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { studentService } from '../../../services/studentService';
import { billingService } from '../../../services/billingService';
import { paymentService } from '../../../services/paymentService';
import { maintenanceService } from '../../../services/maintenanceService';
import { documentService } from '../../../services/documentService';
import { formatMoney, formatDate, initials } from '../../../utils/format';

const route = useRoute();
const id = route.params.id;
const tabs = ['Profile', 'Housing', 'Billing', 'Payments', 'Maintenance', 'Documents'];
const tab = ref('Profile');
const student = ref(null);
const bills = ref([]);
const payments = ref([]);
const maintenance = ref([]);
const documents = ref([]);
const loading = ref(true);
const error = ref('');

const profileFields = computed(() => {
  const s = student.value || {};
  return [
    { label: 'Student ID', value: s.student_id }, { label: 'Gender', value: s.gender },
    { label: 'University', value: s.university }, { label: 'Faculty', value: s.faculty },
    { label: 'Major', value: s.major }, { label: 'Year', value: s.year_of_study },
    { label: 'Study Status', value: (s.study_type || '').replace('_', ' + ') }, { label: 'Workplace', value: s.workplace },
    { label: 'Position', value: s.position }, { label: 'Phone', value: s.user && s.user.phone },
    { label: 'Emergency Contact', value: s.emergency_contact_name }, { label: 'Emergency Phone', value: s.emergency_contact_phone },
  ];
});

const housing = computed(() => {
  const bed = student.value && student.value.bed;
  const room = bed && bed.room;
  const floor = room && room.floor;
  const building = floor && floor.building;
  const dorm = building && building.dorm;
  return {
    dorm: dorm && dorm.name, building: building && building.name, floor: floor && floor.name,
    room: room && room.room_number, bed: bed && bed.bed_number,
  };
});

async function load() {
  loading.value = true; error.value = '';
  try {
    const s = await studentService.show(id);
    student.value = s.data.data || s.data;
    const [b, p, m, d] = await Promise.all([billingService.list(), paymentService.list(), maintenanceService.list(), documentService.list()]);
    const arr = (r) => r.data.data || r.data || [];
    bills.value = arr(b).filter((x) => String(x.student_id) === String(id));
    payments.value = arr(p).filter((x) => String(x.student_id) === String(id));
    maintenance.value = arr(m).filter((x) => String(x.student_id) === String(id));
    documents.value = arr(d);
  } catch (e) { error.value = e; } finally { loading.value = false; }
}

onMounted(load);
</script>