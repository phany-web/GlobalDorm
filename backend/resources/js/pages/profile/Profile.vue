<template>
  <div class="space-y-4">
    <AppPageHeader :title="$t('profile.title')" :subtitle="$t('profile.subtitle')">
      <template #actions>
        <AppButton variant="secondary" size="sm" :loading="loading" @click="load">
          <AppIcon name="RefreshCw" :size="14" /> {{ $t('common.refresh') }}
        </AppButton>
        <AppButton size="sm" :loading="saving" @click="save">
          <AppIcon name="Check" :size="14" /> {{ $t('common.saveChanges') }}
        </AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <template v-else>
      <!-- identity -->
      <div class="card p-4 sm:p-5">
        <div class="flex flex-wrap items-center gap-4">
          <AppAvatarUpload :name="form.name" :current="userPhoto" @change="(f) => (files.photo = f)" />
          <div class="min-w-0 flex-1">
            <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ form.name || '-' }}</h2>
            <p class="truncate text-sm text-slate-400">{{ form.email }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
              <AppBadge :label="$t('role.' + role, role)" :tone="roleTone" />
              <AppBadge v-if="student" :label="student.student_id" tone="slate" />
              <AppBadge v-if="age !== null" :label="age + ' ' + $t('auth.years')" tone="indigo" />
              <AppBadge v-if="isGoogle" label="Google" tone="blue" />
            </div>
          </div>
        </div>
      </div>

      <!-- The code this person carries, which the office scans at a meeting. -->
      <AttendanceIdCard />

      <!-- account -->
      <AppCard :title="$t('profile.account')">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <AppFloatInput v-model="form.name" icon="User" :label="$t('auth.fullName')" :error="errors.name" />
          <AppFloatInput v-model="form.email" type="email" icon="Envelope" :label="$t('auth.email')" :error="errors.email" />
          <AppFloatInput v-model="form.phone" icon="Phone" :label="$t('auth.phone')" :error="errors.phone" />
        </div>
      </AppCard>

      <!-- student details -->
      <template v-if="student">
        <AppCard :title="$t('profile.studentDetails')">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <AppFloatInput v-model="studentForm.date_of_birth" type="date" icon="CalendarDay" float-always :label="$t('auth.dateOfBirth')" />
            <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-2.5">
              <span class="text-xs font-semibold text-slate-500">{{ $t('auth.age') }}</span>
              <span class="text-lg font-bold" :class="age !== null ? 'text-emerald-600' : 'text-slate-300'">
                {{ age !== null ? age + ' ' + $t('auth.years') : '-' }}
              </span>
            </div>
            <AppFloatSelect v-model="studentForm.gender" icon="User" :label="$t('auth.gender')" :options="genderOptions" />
            <AppFloatInput v-model="studentForm.university" icon="School" :label="$t('auth.university')" />
            <AppFloatInput v-model="studentForm.faculty" icon="Building2" :label="$t('auth.faculty')" />
            <AppFloatInput v-model="studentForm.major" icon="FileText" :label="$t('auth.major')" />
            <AppFloatInput v-model="studentForm.year_of_study" icon="CalendarDay" :label="$t('auth.yearOfStudy')" />
            <AppFloatSelect v-model="studentForm.study_type" icon="GraduationCap" :label="$t('auth.studyStatus')" :options="studyTypeOptions" />
            <AppFloatInput v-model="studentForm.workplace" icon="BuildingUser" :label="$t('auth.workplace')" />
            <AppFloatInput v-model="studentForm.position" icon="UserTie" :label="$t('profile.position')" />
          </div>
        </AppCard>

        <AppCard :title="$t('auth.emergency')">
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <AppFloatInput v-model="studentForm.emergency_contact_name" icon="User" :label="$t('auth.contactName')" />
            <AppFloatInput v-model="studentForm.emergency_contact_phone" icon="Phone" :label="$t('auth.contactPhone')" />
          </div>
        </AppCard>

        <AppCard :title="$t('auth.vehicle')">
          <div class="space-y-3">
            <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1">
              <button
                v-for="o in vehicleOptions"
                :key="o.value"
                type="button"
                class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 text-[11px] font-semibold transition-all duration-200"
                :class="studentForm.vehicle_type === o.value ? 'bg-white text-indigo-600 shadow-sm ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'"
                @click="setVehicleType(o.value)"
              >
                <AppIcon :name="o.icon" :size="11" />
                {{ $t(o.key) }}
              </button>
            </div>

            <div v-if="hasVehicle" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <AppFloatInput
                v-if="studentForm.vehicle_type === 'motorcycle'"
                v-model="studentForm.vehicle_plate"
                icon="IdCard"
                :label="$t('auth.vehiclePlate')"
              />
              <AppFloatInput v-model="studentForm.vehicle_model" icon="Wrench" :label="$t('auth.vehicleModel')" />
              <div class="grid grid-cols-1 gap-3 sm:col-span-2 sm:grid-cols-2">
                <AppFileUpload :label="$t('auth.vehiclePhoto1')" :current="student.vehicle_photo_1" @change="(f) => (files.vehicle_photo_1 = f)" />
                <AppFileUpload :label="$t('auth.vehiclePhoto2')" :current="student.vehicle_photo_2" @change="(f) => (files.vehicle_photo_2 = f)" />
              </div>
            </div>
          </div>
        </AppCard>

        <!-- room (read only) -->
        <AppCard :title="$t('nav.myRoom')">
          <div v-if="roomInfo.length" class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm sm:grid-cols-3">
            <div v-for="f in roomInfo" :key="f.label">
              <p class="text-xs text-slate-400">{{ f.label }}</p>
              <p class="font-medium text-slate-700">{{ f.value || '-' }}</p>
            </div>
          </div>
          <p v-else class="text-sm text-slate-400">{{ $t('profile.noRoom') }}</p>
        </AppCard>
      </template>

      <!-- leader floors (read only) -->
      <AppCard v-if="role === 'leader'" :title="$t('profile.myFloors')">
        <div v-if="floors.length" class="divide-y divide-slate-100">
          <div v-for="f in floors" :key="f.id" class="flex items-center justify-between py-2.5">
            <div>
              <p class="text-sm font-medium text-slate-700">{{ f.name }}</p>
              <p class="text-xs text-slate-400">{{ f.building && f.building.name }}</p>
            </div>
            <AppBadge :label="f.gender" :tone="f.gender === 'female' ? 'violet' : 'blue'" />
          </div>
        </div>
        <p v-else class="text-sm text-slate-400">{{ $t('common.noData') }}</p>
      </AppCard>

      <!-- password -->
      <AppCard :title="$t('profile.changePassword')">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
          <AppFloatInput v-model="passwordForm.current_password" type="password" icon="Lock" :label="$t('profile.currentPassword')" autocomplete="current-password" :error="errors.current_password" />
          <AppFloatInput v-model="passwordForm.password" type="password" icon="Lock" :label="$t('profile.newPassword')" autocomplete="new-password" :error="errors.password" />
          <AppFloatInput v-model="passwordForm.password_confirmation" type="password" icon="Lock" :label="$t('profile.confirmPassword')" autocomplete="new-password" />
        </div>
        <div class="mt-3 flex justify-end">
          <AppButton variant="secondary" :loading="savingPassword" @click="savePassword">
            <AppIcon name="KeyRound" :size="14" /> {{ $t('profile.updatePassword') }}
          </AppButton>
        </div>
      </AppCard>

      <div class="flex justify-end gap-2 pb-2">
        <AppButton variant="secondary" @click="load">{{ $t('common.cancel') }}</AppButton>
        <AppButton :loading="saving" @click="save"><AppIcon name="Check" :size="15" /> {{ $t('common.saveChanges') }}</AppButton>
      </div>

      <!-- On a phone a student has no drawer to sign out from (their layout is
           bottom-bar only, see StudentLayout) and this profile screen is what
           the "Profile" tab opens, so the button lives here too. -->
      <AppButton v-if="role === 'student'" variant="secondary" block @click="logout">
        <AppIcon name="LogOut" :size="15" /> {{ $t('common.logout') }}
      </AppButton>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AttendanceIdCard from '../../components/meetings/AttendanceIdCard.vue';
import AppFloatInput from '../../components/forms/AppFloatInput.vue';
import AppFloatSelect from '../../components/forms/AppFloatSelect.vue';
import AppAvatarUpload from '../../components/forms/AppAvatarUpload.vue';
import AppFileUpload from '../../components/forms/AppFileUpload.vue';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { profileService } from '../../services/profileService';
import { apiError } from '../../services/api';
import { formatDate } from '../../utils/format';
import { t } from '../../i18n';

const auth = useAuthStore();
const router = useRouter();
const toast = useToast();

const loading = ref(true);
const saving = ref(false);
const savingPassword = ref(false);
const error = ref('');

const form = reactive({ name: '', email: '', phone: '' });
const studentForm = reactive({
  gender: 'male', date_of_birth: '', university: '', faculty: '', major: '',
  year_of_study: '', study_type: 'study', workplace: '', position: '',
  emergency_contact_name: '', emergency_contact_phone: '',
  vehicle_type: 'none', vehicle_plate: '', vehicle_model: '',
});
const passwordForm = reactive({ current_password: '', password: '', password_confirmation: '' });
const files = reactive({ photo: null, vehicle_photo_1: null, vehicle_photo_2: null });
const errors = reactive({ name: '', email: '', phone: '', current_password: '', password: '' });

const role = computed(() => (auth.user && auth.user.role) || 'student');
const student = computed(() => (auth.user && auth.user.student) || null);
const floors = computed(() => (auth.user && auth.user.floors) || []);
const userPhoto = computed(() => (auth.user && auth.user.photo) || '');
const isGoogle = computed(() => !!(auth.user && auth.user.uses_google));
const roleTone = computed(() => ({ admin: 'indigo', leader: 'violet', student: 'blue' }[role.value] || 'slate'));

const genderOptions = computed(() => [
  { value: 'male', label: t('auth.male') },
  { value: 'female', label: t('auth.female') },
]);
const studyTypeOptions = computed(() => [
  { value: 'study', label: t('studyType.study') },
  { value: 'work', label: t('studyType.work') },
  { value: 'work_study', label: t('studyType.work_study') },
]);
const vehicleOptions = [
  { value: 'none', key: 'auth.vehicleNone', icon: 'Ban' },
  { value: 'motorcycle', key: 'auth.vehicleMotorcycle', icon: 'Motorcycle' },
  { value: 'bicycle', key: 'auth.vehicleBicycle', icon: 'Bicycle' },
];

const hasVehicle = computed(() => studentForm.vehicle_type !== 'none');

const age = computed(() => {
  if (!studentForm.date_of_birth) return null;
  const dob = new Date(studentForm.date_of_birth);
  if (Number.isNaN(dob.getTime())) return null;
  const today = new Date();
  let years = today.getFullYear() - dob.getFullYear();
  const months = today.getMonth() - dob.getMonth();
  if (months < 0 || (months === 0 && today.getDate() < dob.getDate())) years -= 1;
  return years >= 0 && years < 130 ? years : null;
});

const roomInfo = computed(() => {
  const s = student.value;
  const bed = s && s.bed;
  if (!bed || !bed.room) return [];
  const room = bed.room;
  const floor = room.floor || {};
  const building = floor.building || {};
  const dorm = building.dorm || {};
  return [
    { label: t('profile.dormitory'), value: dorm.name },
    { label: t('profile.building'), value: building.name },
    { label: t('profile.floor'), value: floor.name },
    { label: t('profile.room'), value: room.room_number },
    { label: t('profile.bed'), value: bed.bed_number },
    { label: t('profile.checkIn'), value: s.check_in_date ? formatDate(s.check_in_date) : '' },
  ];
});

function setVehicleType(value) {
  studentForm.vehicle_type = value;
  if (value !== 'motorcycle') studentForm.vehicle_plate = '';
  if (value === 'none') {
    studentForm.vehicle_model = '';
    files.vehicle_photo_1 = null;
    files.vehicle_photo_2 = null;
  }
}

function hydrate(user) {
  form.name = user.name || '';
  form.email = user.email || '';
  form.phone = user.phone || '';

  const s = user.student;
  if (!s) return;
  studentForm.gender = s.gender || 'male';
  studentForm.university = s.university || '';
  studentForm.faculty = s.faculty || '';
  studentForm.major = s.major || '';
  studentForm.year_of_study = s.year_of_study || '';
  studentForm.study_type = s.study_type || 'study';
  studentForm.workplace = s.workplace || '';
  studentForm.position = s.position || '';
  studentForm.emergency_contact_name = s.emergency_contact_name || '';
  studentForm.emergency_contact_phone = s.emergency_contact_phone || '';
  studentForm.vehicle_type = s.vehicle_type || 'none';
  studentForm.vehicle_plate = s.vehicle_plate || '';
  studentForm.vehicle_model = s.vehicle_model || '';
  studentForm.date_of_birth = s.date_of_birth ? String(s.date_of_birth).slice(0, 10) : '';
}

async function load() {
  loading.value = true;
  error.value = '';
  try {
    hydrate(await auth.fetchMe());
  } catch (e) {
    error.value = apiError(e, t('common.connectionError'));
  } finally {
    loading.value = false;
  }
}

function validate() {
  errors.name = form.name.trim() ? '' : t('profile.errName');
  errors.email = /^[^@]+@[^@]+\.[^@]+$/.test(form.email) ? '' : t('profile.errEmail');
  return !errors.name && !errors.email;
}

async function save() {
  if (!validate()) return;
  saving.value = true;
  try {
    // A profile save only needs multipart when a file actually rides along.
    // Without one, a plain JSON body is smaller and - the real reason - it
    // survives the proxies, VPNs and browser extensions that quietly drop a
    // multipart POST. When that happens no response ever arrives, so the SPA
    // can only show the generic "could not save" toast even though the fields
    // themselves are fine.
    const hasFiles = !!(files.photo || files.vehicle_photo_1 || files.vehicle_photo_2);

    let payload;

    if (hasFiles) {
      payload = new FormData();
      payload.append('name', form.name);
      payload.append('email', form.email);
      payload.append('phone', form.phone ?? '');
      if (files.photo) payload.append('photo', files.photo);

      if (student.value) {
        Object.entries(studentForm).forEach(([key, value]) => payload.append(key, value ?? ''));
        if (hasVehicle.value) {
          if (files.vehicle_photo_1) payload.append('vehicle_photo_1', files.vehicle_photo_1);
          if (files.vehicle_photo_2) payload.append('vehicle_photo_2', files.vehicle_photo_2);
        }
      }
    } else {
      payload = { name: form.name, email: form.email, phone: form.phone ?? '' };
      if (student.value) Object.assign(payload, studentForm);
    }

    const { data } = await profileService.update(payload);
    if (!data || !data.user) {
      throw new Error('Unexpected response from the profile endpoint.');
    }
    auth.setUser(data.user);
    hydrate(data.user);
    files.photo = null;
    files.vehicle_photo_1 = null;
    files.vehicle_photo_2 = null;
    toast.success(data.message || t('profile.saved'));
  } catch (e) {
    toast.error(apiError(e, t('profile.errSave')));
  } finally {
    saving.value = false;
  }
}

async function savePassword() {
  errors.current_password = '';
  errors.password = '';

  if ((passwordForm.password || '').length < 6) {
    errors.password = t('profile.errPasswordMin');
    return;
  }
  if (passwordForm.password !== passwordForm.password_confirmation) {
    errors.password = t('profile.errPasswordConfirm');
    return;
  }

  savingPassword.value = true;
  try {
    const { data } = await profileService.password({ ...passwordForm });
    passwordForm.current_password = '';
    passwordForm.password = '';
    passwordForm.password_confirmation = '';
    toast.success(data.message || t('profile.passwordSaved'));
  } catch (e) {
    const message = apiError(e, t('profile.errPassword'));
    errors.current_password = message;
    toast.error(message);
  } finally {
    savingPassword.value = false;
  }
}

async function logout() { await auth.logout(); router.push('/login'); }

onMounted(load);
</script>