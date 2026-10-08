<template>
  <div>
    <ResourceManager
      :title="$t('nav.students')" :singular="$t('dashboard.name')" :create-label="$t('students.add')"
      :columns="columns" :fields="fields" has-show
      :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
      :search-keys="searchKeys"
      @show="openProfile"
    >
      <!-- The whole register in one spreadsheet, headings in the page's language -->
      <template #header-actions>
        <AppButton
          variant="secondary"
          :loading="exporting"
          :title="$t('students.exportHint')"
          @click="exportExcel"
        >
          <AppIcon name="FileExcel" :size="15" /> {{ $t('students.exportExcel') }}
        </AppButton>
      </template>
      <template #cell-full_name="{ row }">
        <div class="flex items-center gap-3">
          <img v-if="row.user && row.user.photo" :src="row.user.photo" class="h-8 w-8 rounded-full object-cover" alt="" />
          <div v-else class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">{{ initials(row.full_name) }}</div>
          <span class="font-medium text-slate-700">{{ row.full_name }}</span>
        </div>
      </template>
      <template #cell-gender="{ row }"><AppBadge :label="$t('auth.' + row.gender, row.gender)" :tone="row.gender === 'female' ? 'violet' : 'blue'" /></template>
      <template #cell-age="{ row }">
        <span v-if="row.age !== null && row.age !== undefined" class="text-slate-700">{{ row.age }}</span>
        <span v-else class="text-slate-400">-</span>
      </template>
      <template #cell-vehicle="{ row }">
        <AppBadge :label="vehicleLabel(row.vehicle_type)" :tone="vehicleTone(row.vehicle_type)" />
      </template>
      <template #cell-vehicle_plate="{ row }">
        <span v-if="row.vehicle_plate" class="font-mono text-xs text-slate-700">{{ row.vehicle_plate }}</span>
        <span v-else class="text-slate-300">-</span>
      </template>
      <template #cell-status="{ row }"><AppBadge :label="$t('status.' + row.status, row.status)" :tone="row.status === 'active' ? 'green' : 'slate'" /></template>
      <template #cell-housing="{ row }">{{ row.bed ? row.bed.room.room_number + ' / ' + row.bed.bed_number : $t('common.notAssigned') }}</template>
    </ResourceManager>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import ResourceManager from '../../../components/common/ResourceManager.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import { studentService } from '../../../services/studentService';
import { apiError } from '../../../services/api';
import { useToast } from '../../../composables/useToast';
import { initials } from '../../../utils/format';
import { useI18n } from '../../../i18n';

const router = useRouter();
const { t, locale } = useI18n();
const toast = useToast();

const VEHICLE_KEYS = { motorcycle: 'vehicleMotorcycle', bicycle: 'vehicleBicycle', none: 'vehicleNone' };
const VEHICLE_TONES = { motorcycle: 'indigo', bicycle: 'green', none: 'slate' };

function vehicleLabel(type) { return VEHICLE_KEYS[type] ? t('auth.' + VEHICLE_KEYS[type]) : (type || '-'); }
function vehicleTone(type) { return VEHICLE_TONES[type] || 'slate'; }

// A student can also be found by the plate of their motorbike / bicycle,
// however the plate happens to be punctuated.
const searchKeys = ['full_name', 'student_id', 'university', 'major', 'vehicle_plate', 'vehicle_model'];

const studyTypes = computed(() => [
  { value: 'study', label: t('studyType.study') },
  { value: 'work', label: t('studyType.work') },
  { value: 'work_study', label: t('studyType.work_study') },
]);

// Computed so the labels follow the language switcher.
const columns = computed(() => [
  { key: 'full_name', label: t('students.name') },
  { key: 'student_id', label: t('auth.studentId') },
  { key: 'gender', label: t('auth.gender') },
  { key: 'age', label: t('auth.age') },
  { key: 'university', label: t('auth.university') },
  { key: 'major', label: t('auth.major') },
  { key: 'vehicle', label: t('students.vehicle') },
  { key: 'vehicle_plate', label: t('auth.vehiclePlate') },
  { key: 'housing', label: t('students.roomBed') },
  { key: 'status', label: t('common.status') },
]);
const fields = computed(() => [
  { key: 'full_name', label: t('auth.fullName'), required: true },
  { key: 'student_id', label: t('auth.studentId'), required: true },
  // The login account: without an email and a password the student cannot
  // sign in, so the office sets both when it creates the account here.
  { key: 'name', label: t('auth.accountName'), hint: t('auth.accountHint') },
  { key: 'email', label: t('auth.email'), type: 'email', required: true },
  { key: 'password', label: t('auth.password'), type: 'password', hint: t('auth.passwordHint') },
  { key: 'phone', label: t('auth.phone') },
  {
    key: 'gender',
    label: t('auth.gender'),
    type: 'select',
    default: 'male',
    options: [{ value: 'male', label: t('auth.male') }, { value: 'female', label: t('auth.female') }],
  },
  { key: 'date_of_birth', label: t('auth.dateOfBirth'), type: 'date' },
  { key: 'university', label: t('auth.university') },
  { key: 'faculty', label: t('auth.faculty') },
  { key: 'major', label: t('auth.major') },
  { key: 'year_of_study', label: t('auth.yearOfStudy') },
  { key: 'study_type', label: t('auth.studyStatus'), type: 'select', default: 'study', options: studyTypes.value },
  { key: 'workplace', label: t('auth.workplace') },
  { key: 'position', label: t('profile.position') },
  {
    key: 'vehicle_type',
    label: t('auth.vehicle'),
    type: 'select',
    default: 'none',
    options: [
      { value: 'none', label: t('auth.vehicleNone') },
      { value: 'motorcycle', label: t('auth.vehicleMotorcycle') },
      { value: 'bicycle', label: t('auth.vehicleBicycle') },
    ],
  },
  { key: 'vehicle_plate', label: t('auth.vehiclePlate') },
  { key: 'vehicle_model', label: t('auth.vehicleModel') },
  { key: 'emergency_contact_name', label: t('auth.contactName') },
  { key: 'emergency_contact_phone', label: t('auth.contactPhone') },
]);
const fetchFn = async () => (await studentService.list()).data;
const createFn = async (d) => (await studentService.create(d)).data;
const updateFn = async (id, d) => (await studentService.update(id, d)).data;
const deleteFn = async (id) => (await studentService.remove(id)).data;
function openProfile(row) { router.push('/admin/students/' + row.id); }

/**
 * Hand the browser the whole register as a spreadsheet. The headings follow
 * the language the page is in, and the file is named the way the office files
 * these things: dormpay-students-<date>.xlsx.
 */
const exporting = ref(false);

async function exportExcel() {
  exporting.value = true;
  try {
    const res = await studentService.exportExcel({ lang: locale.value });
    const url = URL.createObjectURL(new Blob([res.data]));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'dormpay-students-' + new Date().toISOString().slice(0, 10) + '.xlsx';
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
    toast.success(t('students.exported'));
  } catch (e) {
    toast.error(apiError(e, t('students.exportFailed')));
  } finally {
    exporting.value = false;
  }
}
</script>