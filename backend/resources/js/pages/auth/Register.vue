<template>
  <!-- Registration received - waiting for an admin to confirm the account -->
  <div v-if="submitted" class="py-1 text-center">
    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-500">
      <AppIcon name="UserClock" :size="20" />
    </div>
    <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.pendingTitle') }}</h2>
    <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
      {{ $t('auth.pendingSubtitle') }}
    </p>

    <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-left">
      <div class="flex items-start gap-2">
        <AppIcon name="Clock" :size="13" class="mt-0.5 flex-shrink-0 text-amber-500" />
        <div class="text-[11px] leading-relaxed text-amber-800">
          <p class="font-semibold">{{ $t('auth.whatHappensNext') }}</p>
          <ol class="mt-1 list-decimal space-y-0.5 pl-3.5">
            <li>{{ $t('auth.pendingStep1') }}</li>
            <li>{{ $t('auth.pendingStep2') }}</li>
            <li>{{ $t('auth.pendingStep3') }} <span class="font-semibold break-all">{{ submittedEmail }}</span>.</li>
          </ol>
        </div>
      </div>
    </div>

    <div class="mt-4 space-y-2">
      <button
        type="button"
        class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all hover:shadow-lg hover:shadow-indigo-600/40"
        @click="$router.push('/login')"
      >
        <AppIcon name="SignIn" :size="13" /> {{ $t('auth.backToSignIn') }}
      </button>
      <button
        type="button"
        class="w-full py-1 text-[11px] font-semibold text-slate-400 transition-colors hover:text-indigo-600"
        @click="registerAnother"
      >
        {{ $t('auth.registerAnother') }}
      </button>
    </div>
  </div>

  <form v-else class="space-y-4" @submit.prevent="submit">
    <div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.createAccount') }}</h2>
      <p class="mt-0.5 text-xs text-slate-400">{{ $t('auth.createAccountSubtitle') }}</p>
    </div>

    <!-- Continue with Google -->
    <AppGoogleButton intent="signup" @blocked="onGoogleBlocked" />

    <div class="relative">
      <div class="absolute inset-0 flex items-center"><span class="w-full border-t border-slate-200"></span></div>
      <div class="relative flex justify-center"><span class="bg-white px-2.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('auth.orRegisterWithEmail') }}</span></div>
    </div>

    <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-700">
      <AppIcon name="CircleExclamation" :size="13" class="mt-0.5 flex-shrink-0" />
      <span>{{ error }}</span>
    </div>

    <!-- Account -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="CircleUser" :size="11" /> {{ $t('auth.account') }}
      </h3>

      <!-- Profile picture -->
      <div class="xl:col-span-2">
        <AppAvatarUpload :name="form.full_name" @change="(f) => (files.photo = f)" />
      </div>

      <AppFloatInput v-model="form.full_name" icon="User" :label="$t('auth.fullName')" :error="errors.full_name" />
      <AppFloatInput v-model="form.student_id" icon="IdCard" :label="$t('auth.studentId')" :error="errors.student_id" />
      <AppFloatInput v-model="form.email" type="email" icon="Envelope" :label="$t('auth.email')" autocomplete="email" :error="errors.email" />
      <AppFloatInput v-model="form.password" type="password" icon="Lock" :label="$t('auth.password')" autocomplete="new-password" :error="errors.password" />
    </section>

    <!-- Personal -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3 border-t border-slate-100 pt-4">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="User" :size="11" /> {{ $t('auth.personal') }}
      </h3>
      <AppFloatInput v-model="form.phone" icon="Phone" :label="$t('auth.phone')" />
      <AppFloatSelect v-model="form.gender" icon="User" :label="$t('auth.gender')" :options="genderOptions" />

      <!-- Date of birth + live age -->
      <div class="xl:col-span-2">
        <AppFloatInput
          v-model="form.date_of_birth"
          type="date"
          icon="CalendarDay"
          float-always
          :label="$t('auth.dateOfBirth')"
          :error="errors.date_of_birth"
        />
        <p class="mt-1.5 flex items-center gap-1.5 text-[11px]" :class="age !== null ? 'text-emerald-600' : 'text-slate-400'">
          <AppIcon :name="age !== null ? 'CircleCheck' : 'Info'" :size="11" />
          <span v-if="age !== null" class="font-semibold">{{ age }} {{ $t('auth.years') }}</span>
          <span v-else>{{ $t('auth.ageHint') }}</span>
        </p>
      </div>
    </section>

    <!-- Academic -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3 border-t border-slate-100 pt-4">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="GraduationCap" :size="11" /> {{ $t('auth.academic') }}
      </h3>
      <AppFloatInput v-model="form.university" icon="School" :label="$t('auth.university')" />
      <AppFloatInput v-model="form.faculty" icon="Building2" :label="$t('auth.faculty')" />
      <AppFloatInput v-model="form.major" icon="FileText" :label="$t('auth.major')" />
      <AppFloatInput v-model="form.year_of_study" icon="CalendarDay" :label="$t('auth.yearOfStudy')" />
      <AppFloatSelect v-model="form.study_type" icon="GraduationCap" :label="$t('auth.studyStatus')" :options="studyTypeOptions" />
      <AppFloatInput v-model="form.workplace" icon="BuildingUser" :label="$t('auth.workplace')" />
    </section>

    <!-- Vehicle -->
    <section class="space-y-3 border-t border-slate-100 pt-4">
      <h3 class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="Motorcycle" :size="11" /> {{ $t('auth.vehicle') }}
      </h3>

      <p class="text-xs text-slate-500">{{ $t('auth.vehicleQuestion') }}</p>

      <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1">
        <button
          v-for="o in vehicleOptions"
          :key="o.value"
          type="button"
          class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 text-[11px] font-semibold transition-all duration-200"
          :class="form.vehicle_type === o.value ? 'bg-white text-indigo-600 shadow-sm ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'"
          @click="setVehicleType(o.value)"
        >
          <AppIcon :name="o.icon" :size="11" />
          {{ $t(o.key) }}
        </button>
      </div>

      <div v-if="hasVehicle" class="grid grid-cols-1 xl:grid-cols-2 gap-3">
        <AppFloatInput
          v-if="form.vehicle_type === 'motorcycle'"
          v-model="form.vehicle_plate"
          icon="IdCard"
          :label="$t('auth.vehiclePlate')"
          :error="errors.vehicle_plate"
        />
        <AppFloatInput
          v-model="form.vehicle_model"
          icon="Wrench"
          :label="$t('auth.vehicleModel') + ' (' + $t('auth.vehicleModelHint') + ')'"
          :error="errors.vehicle_model"
        />

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:col-span-2">
          <AppFileUpload
            :label="$t('auth.vehiclePhoto1')"
            :error="errors.vehicle_photo_1"
            @change="(f) => (files.vehicle_photo_1 = f)"
          />
          <AppFileUpload
            :label="$t('auth.vehiclePhoto2')"
            :error="errors.vehicle_photo_2"
            @change="(f) => (files.vehicle_photo_2 = f)"
          />
        </div>

        <p class="flex items-start gap-1.5 text-[11px] text-slate-400 xl:col-span-2">
          <AppIcon name="Info" :size="11" class="mt-0.5 flex-shrink-0" /> {{ $t('auth.vehicleNote') }}
        </p>
      </div>
    </section>

    <!-- Emergency -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3 border-t border-slate-100 pt-4">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="Phone" :size="11" /> {{ $t('auth.emergency') }}
      </h3>
      <AppFloatInput v-model="form.emergency_contact_name" icon="User" :label="$t('auth.contactName')" />
      <AppFloatInput v-model="form.emergency_contact_phone" icon="Phone" :label="$t('auth.contactPhone')" />
    </section>

    <div class="space-y-3 border-t border-slate-100 pt-4">
      <button
        type="submit"
        :disabled="loading"
        class="group relative flex h-11 w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all duration-200 hover:shadow-lg hover:shadow-indigo-600/40 disabled:cursor-not-allowed disabled:opacity-60"
      >
        <span class="pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/25 to-transparent transition-transform duration-700 group-hover:translate-x-full"></span>
        <AppIcon v-if="loading" name="Spinner" :size="15" spin />
        <template v-else>
          {{ $t('auth.createAccountButton') }}
          <AppIcon name="UserPlus" :size="13" />
        </template>
      </button>

      <p class="text-center text-xs text-slate-500">
        {{ $t('auth.alreadyHave') }}
        <router-link to="/login" class="font-semibold text-indigo-600 hover:text-indigo-700">{{ $t('auth.signIn') }}</router-link>
      </p>
    </div>
  </form>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppFloatInput from '../../components/forms/AppFloatInput.vue';
import AppFloatSelect from '../../components/forms/AppFloatSelect.vue';
import AppGoogleButton from '../../components/forms/AppGoogleButton.vue';
import AppAvatarUpload from '../../components/forms/AppAvatarUpload.vue';
import AppFileUpload from '../../components/forms/AppFileUpload.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';
import { t } from '../../i18n';

const router = useRouter();
const auth = useAuthStore();
const toast = useToast();
const loading = ref(false);
const error = ref('');

// Set once the form is submitted - the account is now waiting for an admin.
const submitted = ref(false);
const submittedEmail = ref('');

function onGoogleBlocked(message) {
  toast.warning(message);
}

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

const form = reactive({
  full_name: '', student_id: '', email: '', password: '', phone: '', gender: 'male',
  date_of_birth: '',
  university: '', faculty: '', major: '', year_of_study: '', study_type: 'study', workplace: '',
  vehicle_type: 'none', vehicle_plate: '', vehicle_model: '',
  emergency_contact_name: '', emergency_contact_phone: '',
});

// Uploaded files are sent as multipart/form-data, not JSON.
const files = reactive({ photo: null, vehicle_photo_1: null, vehicle_photo_2: null });

const errors = reactive({
  full_name: '', student_id: '', email: '', password: '', date_of_birth: '',
  vehicle_plate: '', vehicle_model: '', vehicle_photo_1: '', vehicle_photo_2: '',
});

const hasVehicle = computed(() => form.vehicle_type !== 'none');

/** Age in whole years, or null when the date is missing / invalid. */
const age = computed(() => {
  if (!form.date_of_birth) return null;
  const dob = new Date(form.date_of_birth);
  if (Number.isNaN(dob.getTime())) return null;
  const today = new Date();
  let years = today.getFullYear() - dob.getFullYear();
  const months = today.getMonth() - dob.getMonth();
  if (months < 0 || (months === 0 && today.getDate() < dob.getDate())) years -= 1;
  return years >= 0 && years < 130 ? years : null;
});

function setVehicleType(value) {
  form.vehicle_type = value;
  errors.vehicle_plate = '';
  errors.vehicle_model = '';
  errors.vehicle_photo_1 = '';
  errors.vehicle_photo_2 = '';

  if (value === 'none') {
    form.vehicle_plate = '';
    form.vehicle_model = '';
    files.vehicle_photo_1 = null;
    files.vehicle_photo_2 = null;
  }
  // Only motorcycles carry a plate.
  if (value !== 'motorcycle') form.vehicle_plate = '';
}

function validate() {
  errors.full_name = form.full_name ? '' : t('auth.errFullName');
  errors.student_id = form.student_id ? '' : t('auth.errStudentId');
  errors.email = /^[^@]+@[^@]+\.[^@]+$/.test(form.email) ? '' : t('auth.errEmail');
  errors.password = (form.password || '').length >= 6 ? '' : t('auth.errPassword');
  errors.date_of_birth = !form.date_of_birth || age.value !== null ? '' : t('auth.errDob');

  errors.vehicle_plate = '';
  errors.vehicle_model = '';
  errors.vehicle_photo_1 = '';
  errors.vehicle_photo_2 = '';

  if (hasVehicle.value) {
    if (form.vehicle_type === 'motorcycle' && !form.vehicle_plate) errors.vehicle_plate = t('auth.errVehiclePlate');
    if (!form.vehicle_model) errors.vehicle_model = t('auth.errVehicleModel');
    if (!files.vehicle_photo_1) errors.vehicle_photo_1 = t('auth.errVehiclePhoto1');
    if (!files.vehicle_photo_2) errors.vehicle_photo_2 = t('auth.errVehiclePhoto2');
  }

  return !Object.values(errors).some(Boolean);
}

async function submit() {
  error.value = '';
  if (!validate()) return;
  loading.value = true;
  try {
    const payload = new FormData();
    Object.entries(form).forEach(([key, value]) => payload.append(key, value ?? ''));
    // The API also stores users.name.
    payload.append('name', form.full_name);

    if (files.photo) payload.append('photo', files.photo);
    if (hasVehicle.value) {
      if (files.vehicle_photo_1) payload.append('vehicle_photo_1', files.vehicle_photo_1);
      if (files.vehicle_photo_2) payload.append('vehicle_photo_2', files.vehicle_photo_2);
    }

    const result = await auth.register(payload);

    // New students must be confirmed by an admin before they can sign in.
    if (result.pending) {
      submittedEmail.value = form.email;
      submitted.value = true;
      return;
    }

    toast.success('Account created. Welcome to DormPay!');
    router.push(result.user.role === 'admin' ? '/admin/dashboard' : result.user.role === 'leader' ? '/leader/dashboard' : '/student/dashboard');
  } catch (e) {
    error.value = apiError(e, t('auth.errRegister'));
  } finally {
    loading.value = false;
  }
}

function registerAnother() {
  submitted.value = false;
  submittedEmail.value = '';
  error.value = '';
  Object.assign(errors, {
    full_name: '', student_id: '', email: '', password: '', date_of_birth: '',
    vehicle_plate: '', vehicle_model: '', vehicle_photo_1: '', vehicle_photo_2: '',
  });
  Object.keys(form).forEach((key) => {
    if (key === 'gender') form[key] = 'male';
    else if (key === 'study_type') form[key] = 'study';
    else if (key === 'vehicle_type') form[key] = 'none';
    else form[key] = '';
  });
  Object.assign(files, { photo: null, vehicle_photo_1: null, vehicle_photo_2: null });
}
</script>