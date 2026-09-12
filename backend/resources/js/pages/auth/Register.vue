<template>
  <form class="space-y-5" @submit.prevent="submit">
    <div>
      <h2 class="text-xl font-bold text-slate-800 tracking-tight">Create your account</h2>
      <p class="text-sm text-slate-400 mt-0.5">Join DormPay student housing</p>
    </div>

    <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
      <AppIcon name="CircleExclamation" :size="14" class="mt-0.5 flex-shrink-0" />
      <span>{{ error }}</span>
    </div>

    <section class="space-y-3">
      <h3 class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="CircleUser" :size="12" /> Account
      </h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <AppInput v-model="form.full_name" label="Full name" icon="User" placeholder="Dara Sok" :error="errors.full_name" required />
        <AppInput v-model="form.student_id" label="Student ID" icon="IdCard" placeholder="STU001" :error="errors.student_id" required />
        <AppInput v-model="form.email" type="email" label="Email" icon="Envelope" placeholder="you@example.com" :error="errors.email" autocomplete="email" required />
        <AppInput v-model="form.password" type="password" label="Password" icon="Lock" placeholder="At least 6 characters" :error="errors.password" autocomplete="new-password" required />
      </div>
    </section>

    <section class="space-y-3 border-t border-slate-100 pt-4">
      <h3 class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="User" :size="12" /> Personal
      </h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <AppInput v-model="form.phone" label="Phone" icon="Phone" placeholder="+855 12 345 678" />
        <AppSelect v-model="form.gender" label="Gender" :options="genders" required />
      </div>
    </section>

    <section class="space-y-3 border-t border-slate-100 pt-4">
      <h3 class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="GraduationCap" :size="12" /> Academic
      </h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <AppInput v-model="form.university" label="University" icon="School" placeholder="RUPP" />
        <AppInput v-model="form.faculty" label="Faculty" placeholder="Engineering" />
        <AppInput v-model="form.major" label="Major" placeholder="Computer Science" />
        <AppInput v-model="form.year_of_study" label="Year of study" placeholder="Year 2" />
        <AppSelect v-model="form.study_type" label="Study status" :options="studyTypes" />
        <AppInput v-model="form.workplace" label="Workplace" placeholder="Optional" />
      </div>
    </section>

    <section class="space-y-3 border-t border-slate-100 pt-4">
      <h3 class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
        <AppIcon name="Phone" :size="12" /> Emergency contact
      </h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <AppInput v-model="form.emergency_contact_name" label="Contact name" placeholder="Parent name" />
        <AppInput v-model="form.emergency_contact_phone" label="Contact phone" placeholder="+855 99 000 000" />
      </div>
    </section>

    <div class="border-t border-slate-100 pt-4">
      <AppButton native-type="submit" :loading="loading" block>
        <AppIcon v-if="!loading" name="UserPlus" :size="14" />
        {{ loading ? 'Creating account...' : 'Create Account' }}
      </AppButton>
      <p class="mt-3 text-center text-sm text-slate-500">
        Already have an account?
        <router-link to="/login" class="font-semibold text-indigo-600 hover:text-indigo-700">Sign in</router-link>
      </p>
    </div>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppInput from '../../components/ui/AppInput.vue';
import AppSelect from '../../components/ui/AppSelect.vue';
import AppButton from '../../components/ui/AppButton.vue';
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