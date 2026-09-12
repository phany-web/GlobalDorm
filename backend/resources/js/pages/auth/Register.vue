<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">Create your account</h2>
      <p class="mt-0.5 text-xs text-slate-400">Join DormPay student housing</p>
    </div>

    <!-- Continue with Google -->
    <AppGoogleButton intent="signup" @blocked="onGoogleBlocked" />

    <div class="relative">
      <div class="absolute inset-0 flex items-center"><span class="w-full border-t border-slate-200"></span></div>
      <div class="relative flex justify-center"><span class="bg-white px-2.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">or register with email</span></div>
    </div>

    <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-700">
      <AppIcon name="CircleExclamation" :size="13" class="mt-0.5 flex-shrink-0" />
      <span>{{ error }}</span>
    </div>

    <!-- Account -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="CircleUser" :size="11" /> Account
      </h3>
      <AppFloatInput v-model="form.full_name" icon="User" label="Full name" :error="errors.full_name" />
      <AppFloatInput v-model="form.student_id" icon="IdCard" label="Student ID" :error="errors.student_id" />
      <AppFloatInput v-model="form.email" type="email" icon="Envelope" label="Email address" autocomplete="email" :error="errors.email" />
      <AppFloatInput v-model="form.password" type="password" icon="Lock" label="Password" autocomplete="new-password" :error="errors.password" />
    </section>

    <!-- Personal -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3 border-t border-slate-100 pt-4">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="User" :size="11" /> Personal
      </h3>
      <AppFloatInput v-model="form.phone" icon="Phone" label="Phone number" />
      <AppFloatSelect v-model="form.gender" icon="User" label="Gender" :options="genders" />
    </section>

    <!-- Academic -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3 border-t border-slate-100 pt-4">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="GraduationCap" :size="11" /> Academic
      </h3>
      <AppFloatInput v-model="form.university" icon="School" label="University" />
      <AppFloatInput v-model="form.faculty" icon="Building2" label="Faculty" />
      <AppFloatInput v-model="form.major" icon="FileText" label="Major" />
      <AppFloatInput v-model="form.year_of_study" icon="CalendarDay" label="Year of study" />
      <AppFloatSelect v-model="form.study_type" icon="GraduationCap" label="Study status" :options="studyTypes" />
      <AppFloatInput v-model="form.workplace" icon="BuildingUser" label="Workplace (optional)" />
    </section>

    <!-- Emergency -->
    <section class="grid grid-cols-1 xl:grid-cols-2 gap-3 border-t border-slate-100 pt-4">
      <h3 class="xl:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="Phone" :size="11" /> Emergency contact
      </h3>
      <AppFloatInput v-model="form.emergency_contact_name" icon="User" label="Contact name" />
      <AppFloatInput v-model="form.emergency_contact_phone" icon="Phone" label="Contact phone" />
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
          Create Account
          <AppIcon name="UserPlus" :size="13" />
        </template>
      </button>

      <p class="text-center text-xs text-slate-500">
        Already have an account?
        <router-link to="/login" class="font-semibold text-indigo-600 hover:text-indigo-700">Sign in</router-link>
      </p>
    </div>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppFloatInput from '../../components/forms/AppFloatInput.vue';
import AppFloatSelect from '../../components/forms/AppFloatSelect.vue';
import AppGoogleButton from '../../components/forms/AppGoogleButton.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';
import { STUDY_TYPES } from '../../types/student';

const router = useRouter();
const auth = useAuthStore();
const toast = useToast();
const loading = ref(false);
const error = ref('');

function onGoogleBlocked(message) {
  toast.warning(message);
}

const genders = [
  { value: 'male', label: 'Male' },
  { value: 'female', label: 'Female' },
];
const studyTypes = STUDY_TYPES;

const form = reactive({
  full_name: '', student_id: '', email: '', password: '', phone: '', gender: 'male',
  university: '', faculty: '', major: '', year_of_study: '', study_type: 'study', workplace: '',
  emergency_contact_name: '', emergency_contact_phone: '',
});
const errors = reactive({ full_name: '', student_id: '', email: '', password: '' });

function validate() {
  errors.full_name = form.full_name ? '' : 'Full name is required.';
  errors.student_id = form.student_id ? '' : 'Student ID is required.';
  errors.email = /^[^@]+@[^@]+\.[^@]+$/.test(form.email) ? '' : 'Please enter a valid email address.';
  errors.password = (form.password || '').length >= 6 ? '' : 'Password must be at least 6 characters.';
  return !errors.full_name && !errors.student_id && !errors.email && !errors.password;
}

async function submit() {
  error.value = '';
  if (!validate()) return;
  loading.value = true;
  try {
    const payload = { ...form, name: form.full_name };
    const user = await auth.register(payload);
    toast.success('Account created. Welcome to DormPay!');
    router.push(user.role === 'admin' ? '/admin/dashboard' : user.role === 'leader' ? '/leader/dashboard' : '/student/dashboard');
  } catch (e) {
    error.value = apiError(e, 'Registration failed. Please try again.');
  } finally {
    loading.value = false;
  }
}
</script>