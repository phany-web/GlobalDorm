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

const form = reactive({
  full_name: '', student_id: '', email: '', password: '', phone: '', gender: 'male',
  university: '', faculty: '', major: '', year_of_study: '', study_type: 'study', workplace: '',
  emergency_contact_name: '', emergency_contact_phone: '',
});
const errors = reactive({ full_name: '', student_id: '', email: '', password: '' });

function validate() {
  errors.full_name = form.full_name ? '' : t('auth.errFullName');
  errors.student_id = form.student_id ? '' : t('auth.errStudentId');
  errors.email = /^[^@]+@[^@]+\.[^@]+$/.test(form.email) ? '' : t('auth.errEmail');
  errors.password = (form.password || '').length >= 6 ? '' : t('auth.errPassword');
  return !errors.full_name && !errors.student_id && !errors.email && !errors.password;
}

async function submit() {
  error.value = '';
  if (!validate()) return;
  loading.value = true;
  try {
    const payload = { ...form, name: form.full_name };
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
  Object.assign(errors, { full_name: '', student_id: '', email: '', password: '' });
  Object.keys(form).forEach((key) => { form[key] = key === 'gender' ? 'male' : key === 'study_type' ? 'study' : ''; });
}
</script>