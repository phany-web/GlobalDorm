<template>
  <div class="max-w-5xl">
    <AppPageHeader :title="student ? student.full_name : $t('profile.studentDetails')" :subtitle="student ? student.student_id : ''">
      <template #actions>
        <AppButton variant="secondary" to="/admin/students">{{ $t('common.back') }}</AppButton>
        <AppButton :to="'/admin/students/' + id + '/edit'">{{ $t('common.edit') }}</AppButton>
        <AppButton variant="secondary" :to="'/admin/billing/discount/' + id">{{ hasDiscount ? 'Change discount' : 'Discount' }}</AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <template v-else-if="student">
      <!-- identity -->
      <div class="card mb-5 p-5">
        <div class="flex flex-wrap items-center gap-4">
          <img v-if="avatar" :src="avatar" class="h-16 w-16 flex-shrink-0 rounded-2xl object-cover" alt="" />
          <div v-else class="flex h-16 w-16 flex-shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl font-bold text-white">
            {{ initials(student.full_name) }}
          </div>
          <div class="min-w-0 flex-1">
            <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ student.full_name }}</h2>
            <p class="truncate text-sm text-slate-400">
              {{ student.student_id }}<span v-if="email"> &middot; {{ email }}</span>
            </p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
              <AppBadge :label="student.status" :tone="student.status === 'active' ? 'green' : 'slate'" />
              <AppBadge v-if="age !== null" :label="age + ' ' + $t('auth.years')" tone="indigo" />
              <AppBadge :label="student.gender" :tone="student.gender === 'female' ? 'violet' : 'blue'" />
              <AppBadge v-if="approvalStatus" :label="approvalStatus" :tone="approvalTone" />
              <AppBadge v-if="isGoogle" label="Google" tone="sky" />
              <AppBadge v-if="hasDiscount" :label="'Comprehensive: ' + discountLabel" tone="green" />
            </div>
          </div>
        </div>
      </div>

      <!-- tabs -->
      <div class="scrollbar-hide mb-4 flex gap-1 overflow-x-auto">
        <button
          v-for="tb in tabs"
          :key="tb.key"
          type="button"
          class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-medium transition-colors"
          :class="tab === tb.key ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:bg-white'"
          @click="tab = tb.key"
        >
          {{ tb.label }}
        </button>
      </div>

      <!-- PROFILE -->
      <div v-if="tab === 'profile'" class="space-y-5">
        <AppCard :title="$t('profile.account')">
          <dl class="grid grid-cols-1 gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
            <div v-for="f in accountFields" :key="f.label" class="flex justify-between border-b border-slate-100 pb-2">
              <dt class="text-slate-400">{{ f.label }}</dt>
              <dd class="text-right font-medium text-slate-700">{{ f.value || '-' }}</dd>
            </div>
          </dl>
        </AppCard>

        <AppCard :title="$t('auth.personal')">
          <dl class="grid grid-cols-1 gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
            <div v-for="f in personalFields" :key="f.label" class="flex justify-between border-b border-slate-100 pb-2">
              <dt class="text-slate-400">{{ f.label }}</dt>
              <dd class="text-right font-medium text-slate-700">{{ f.value || '-' }}</dd>
            </div>
          </dl>
        </AppCard>

        <AppCard :title="$t('auth.academic')">
          <dl class="grid grid-cols-1 gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
            <div v-for="f in studyFields" :key="f.label" class="flex justify-between border-b border-slate-100 pb-2">
              <dt class="text-slate-400">{{ f.label }}</dt>
              <dd class="text-right font-medium text-slate-700">{{ f.value || '-' }}</dd>
            </div>
          </dl>
        </AppCard>

        <AppCard :title="$t('auth.emergency')">
          <dl class="grid grid-cols-1 gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
            <div v-for="f in emergencyFields" :key="f.label" class="flex justify-between border-b border-slate-100 pb-2">
              <dt class="text-slate-400">{{ f.label }}</dt>
              <dd class="text-right font-medium text-slate-700">{{ f.value || '-' }}</dd>
            </div>
          </dl>
        </AppCard>

        <AppCard :title="$t('auth.vehicle')">
          <dl class="grid grid-cols-1 gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
            <div v-for="f in vehicleFields" :key="f.label" class="flex justify-between border-b border-slate-100 pb-2">
              <dt class="text-slate-400">{{ f.label }}</dt>
              <dd class="text-right font-medium text-slate-700">{{ f.value || '-' }}</dd>
            </div>
          </dl>

          <div v-if="vehiclePhotos.length" class="mt-4 border-t border-slate-100 pt-4">
            <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
              {{ $t('auth.vehiclePhotos') }}
            </p>
            <div class="flex flex-wrap gap-2">
              <a
                v-for="(src, i) in vehiclePhotos"
                :key="i"
                :href="src"
                target="_blank"
                rel="noopener"
                class="block h-24 w-36 overflow-hidden rounded-xl border border-slate-200 transition-transform hover:scale-[1.03]"
              >
                <img :src="src" class="h-full w-full object-cover" alt="" />
              </a>
            </div>
          </div>
        </AppCard>
      </div>

      <!-- HOUSING -->
      <AppCard v-else-if="tab === 'housing'" :title="$t('profile.dormitory')">
        <div class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-5">
          <div><div class="text-xs text-slate-400">{{ $t('profile.dormitory') }}</div><div class="font-semibold">{{ housing.dorm || '-' }}</div></div>
          <div><div class="text-xs text-slate-400">{{ $t('profile.building') }}</div><div class="font-semibold">{{ housing.building || '-' }}</div></div>
          <div><div class="text-xs text-slate-400">{{ $t('profile.floor') }}</div><div class="font-semibold">{{ housing.floor || '-' }}</div></div>
          <div><div class="text-xs text-slate-400">{{ $t('profile.room') }}</div><div class="font-semibold">{{ housing.room || '-' }}</div></div>
          <div><div class="text-xs text-slate-400">{{ $t('profile.bed') }}</div><div class="font-semibold">{{ housing.bed || '-' }}</div></div>
        </div>
        <dl class="mt-5 grid grid-cols-1 gap-x-8 gap-y-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-2">
          <div v-for="f in housingDates" :key="f.label" class="flex justify-between border-b border-slate-100 pb-2">
            <dt class="text-slate-400">{{ f.label }}</dt>
            <dd class="text-right font-medium text-slate-700">{{ f.value || '-' }}</dd>
          </div>
        </dl>
      </AppCard>

      <AppCard v-else-if="tab === 'billing'" :title="$t('nav.billing')" no-body>
        <div class="table-wrap">
          <table class="table">
          <thead><tr><th>Invoice</th><th>Month</th><th>Total</th><th>Balance</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="b in bills" :key="b.id">
              <td class="font-mono text-xs">{{ b.bill_number }}</td>
              <td>{{ b.month }} {{ b.year }}</td>
              <td>{{ formatMoney(b.total_due) }}</td>
              <td>{{ formatMoney(b.remaining_balance) }}</td>
              <td><AppBadge :label="b.status" :tone="b.status === 'paid' ? 'green' : b.status === 'unpaid' ? 'red' : 'amber'" /></td>
            </tr>
          </tbody>
          </table>
        </div>
        <AppEmptyState v-if="!bills.length" title="No invoices" />
      </AppCard>

      <AppCard v-else-if="tab === 'payments'" :title="$t('nav.payments')" no-body>
        <div class="table-wrap">
          <table class="table">
          <thead><tr><th>Payment #</th><th>Date</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="p in payments" :key="p.id">
              <td class="font-mono text-xs">{{ p.payment_number }}</td>
              <td>{{ formatDate(p.paid_at || p.created_at) }}</td>
              <td class="capitalize">{{ p.payment_method }}</td>
              <td>{{ formatMoney(p.amount) }}</td>
              <td><AppBadge :label="p.status" :tone="p.status === 'completed' ? 'green' : 'amber'" /></td>
            </tr>
          </tbody>
          </table>
        </div>
        <AppEmptyState v-if="!payments.length" title="No payments" />
      </AppCard>

      <AppCard v-else-if="tab === 'maintenance'" :title="$t('nav.maintenance')" no-body>
        <div class="table-wrap">
          <table class="table">
          <thead><tr><th>Title</th><th>Category</th><th>Priority</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            <tr v-for="m in maintenance" :key="m.id">
              <td class="font-medium">{{ m.title }}</td>
              <td class="capitalize">{{ m.category }}</td>
              <td class="capitalize">{{ m.priority }}</td>
              <td><AppBadge :label="String(m.status).replace('_', ' ')" :tone="m.status === 'fixed' ? 'green' : m.status === 'submitted' ? 'blue' : 'amber'" /></td>
              <td>{{ formatDate(m.created_at) }}</td>
            </tr>
          </tbody>
          </table>
        </div>
        <AppEmptyState v-if="!maintenance.length" title="No maintenance requests" />
      </AppCard>

      <AppCard v-else-if="tab === 'documents'" :title="$t('nav.documents')" no-body>
        <div class="divide-y divide-slate-100">
          <div v-for="d in documents" :key="d.id" class="flex items-center justify-between gap-3 px-5 py-3">
            <div class="min-w-0">
              <div class="truncate text-sm font-medium">{{ d.title }}</div>
              <div class="text-xs text-slate-400">{{ d.category }}</div>
            </div>
            <a :href="documentService.downloadUrl(d.id)" target="_blank" class="btn btn-secondary btn-sm">{{ $t('common.download') }}</a>
          </div>
        </div>
        <AppEmptyState v-if="!documents.length" title="No documents" />
      </AppCard>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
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
import { formatMoney, formatDate, initials, capitalize } from '../../../utils/format';
import { discountLabel as discountText, hasDiscount as carriesDiscount } from '../../../utils/discount';
import { t } from '../../../i18n';

const route = useRoute();
const id = route.params.id;

const tabs = computed(() => [
  { key: 'profile', label: t('profile.studentDetails') },
  { key: 'housing', label: t('profile.dormitory') },
  { key: 'billing', label: t('nav.billing') },
  { key: 'payments', label: t('nav.payments') },
  { key: 'maintenance', label: t('nav.maintenance') },
  { key: 'documents', label: t('nav.documents') },
]);
const tab = ref('profile');

const student = ref(null);
const bills = ref([]);
const payments = ref([]);
const maintenance = ref([]);
const documents = ref([]);
const loading = ref(true);
const error = ref('');

const avatar = computed(() => (student.value && student.value.user && student.value.user.photo) || '');
const email = computed(() => (student.value && student.value.user && student.value.user.email) || '');
const isGoogle = computed(() => !!(student.value && student.value.user && student.value.user.uses_google));
// The comprehensive discount of this student: the costs it was given on, and the
// late fees and the arrears it also reaches, on every invoice from now on. The
// room-wide and individual discounts last one month and are set from the Create
// Invoice page, on the discount page itself.
const hasDiscount = computed(() => carriesDiscount(student.value));
const discountLabel = computed(() => discountText(student.value) || '');
const approvalStatus = computed(() => (student.value && student.value.user && student.value.user.approval_status) || '');
const approvalTone = computed(() => ({ approved: 'green', pending: 'amber', rejected: 'red' }[approvalStatus.value] || 'slate'));
const age = computed(() => {
  const value = student.value && student.value.age;
  return value === undefined || value === null ? null : value;
});
const vehiclePhotos = computed(() => {
  const s = student.value || {};
  return [s.vehicle_photo_1, s.vehicle_photo_2].filter(Boolean);
});

function vehicleLabel(type) {
  if (type === 'motorcycle') return t('auth.vehicleMotorcycle');
  if (type === 'bicycle') return t('auth.vehicleBicycle');
  if (type === 'none') return t('auth.vehicleNone');
  return '';
}

const accountFields = computed(() => [
  { label: t('auth.email'), value: email.value },
  { label: t('auth.phone'), value: student.value && student.value.user && student.value.user.phone },
  { label: t('profile.accountStatus'), value: approvalStatus.value ? t('profile.status.' + approvalStatus.value, approvalStatus.value) : '' },
  { label: t('profile.googleAccount'), value: isGoogle.value ? t('profile.connected') : 'No' },
  { label: t('profile.registered'), value: student.value ? formatDate(student.value.created_at) : '' },
  { label: t('profile.lastUpdated'), value: student.value ? formatDate(student.value.updated_at) : '' },
]);

const personalFields = computed(() => [
  { label: t('auth.gender'), value: student.value ? t('auth.' + student.value.gender, capitalize(student.value.gender)) : '' },
  { label: t('auth.dateOfBirth'), value: student.value && student.value.date_of_birth ? formatDate(student.value.date_of_birth) : '' },
  { label: t('auth.age'), value: age.value === null ? '' : age.value + ' ' + t('auth.years') },
]);

const studyFields = computed(() => {
  const s = student.value || {};
  return [
    { label: t('auth.studentId'), value: s.student_id },
    { label: t('auth.university'), value: s.university },
    { label: t('auth.faculty'), value: s.faculty },
    { label: t('auth.major'), value: s.major },
    { label: t('auth.yearOfStudy'), value: s.year_of_study },
    { label: t('auth.studyStatus'), value: s.study_type ? t('studyType.' + s.study_type) : '' },
    { label: t('auth.workplace'), value: s.workplace },
    { label: t('profile.position'), value: s.position },
  ];
});

const emergencyFields = computed(() => {
  const s = student.value || {};
  return [
    { label: t('auth.contactName'), value: s.emergency_contact_name },
    { label: t('auth.contactPhone'), value: s.emergency_contact_phone },
  ];
});

const vehicleFields = computed(() => {
  const s = student.value || {};
  return [
    { label: t('auth.vehicle'), value: vehicleLabel(s.vehicle_type) },
    { label: t('auth.vehiclePlate'), value: s.vehicle_plate },
    { label: t('auth.vehicleModel'), value: s.vehicle_model },
  ];
});

const housing = computed(() => {
  const bed = student.value && student.value.bed;
  const room = bed && bed.room;
  const floor = room && room.floor;
  const building = floor && floor.building;
  const dorm = building && building.dorm;
  return {
    dorm: dorm && dorm.name,
    building: building && building.name,
    floor: floor && floor.name,
    room: room && room.room_number,
    bed: bed && bed.bed_number,
  };
});

const housingDates = computed(() => {
  const s = student.value || {};
  return [
    { label: t('profile.checkIn'), value: s.check_in_date ? formatDate(s.check_in_date) : '' },
    { label: t('profile.checkOut'), value: s.check_out_date ? formatDate(s.check_out_date) : '' },
  ];
});

async function load() {
  loading.value = true;
  error.value = '';
  try {
    const response = await studentService.show(id);
    student.value = response.data.data || response.data;

    const [b, p, m, d] = await Promise.all([
      billingService.list(),
      paymentService.list(),
      maintenanceService.list(),
      documentService.list(),
    ]);
    const arr = (r) => r.data.data || r.data || [];
    bills.value = arr(b).filter((x) => String(x.student_id) === String(id));
    payments.value = arr(p).filter((x) => String(x.student_id) === String(id));
    maintenance.value = arr(m).filter((x) => String(x.student_id) === String(id));
    documents.value = arr(d);
  } catch (e) {
    error.value = e;
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>