<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div class="text-center">
      <h2 class="text-xl font-bold text-slate-800">Create your student account</h2>
      <p class="text-sm text-slate-400">Join DormPay student housing</p>
    </div>

    <div v-if="error" class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl p-3">{{ error }}</div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <AppInput v-model="form.full_name" label="Full Name" :error="errors.full_name" required placeholder="Dara Sok" />
      <AppInput v-model="form.student_id" label="Student ID" :error="errors.student_id" required placeholder="STU001" />
      <AppInput v-model="form.email" type="email" label="Email" :error="errors.email" required placeholder="you@example.com" />
      <AppInput v-model="form.password" type="password" label="Password" :error="errors.password" required placeholder="Min 6 characters" />
      <AppInput v-model="form.phone" label="Phone" placeholder="+855 12 345 678" />
      <AppSelect v-model="form.gender" label="Gender" :options="genders" required />
      <AppInput v-model="form.university" label="University" placeholder="RUPP" />
      <AppInput v-model="form.faculty" label="Faculty" placeholder="Engineering" />
      <AppInput v-model="form.major" label="Major" placeholder="Computer Science" />
      <AppInput v-model="form.year_of_study" label="Year of Study" placeholder="Year 2" />
      <AppSelect v-model="form.study_type" label="Study Status" :options="studyTypes" />
      <AppInput v-model="form.workplace" label="Workplace" placeholder="Optional" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <AppInput v-model="form.emergency_contact_name" label="Emergency Contact" placeholder="Parent name" />
      <AppInput v-model="form.emergency_contact_phone" label="Emergency Phone" placeholder="+855 99 000 000" />
    </div>

    <AppButton native-type="submit" :loading="loading" block size="lg">{{ loading ? 'Creating...' : 'Create Account' }}</AppButton>
    <p class="text-center text-sm text-slate-500">Already have an account? <router-link to="/login" class="text-indigo-600 font-semibold">Sign in</router-link></p>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppInput from '../../components/ui/AppInput.vue';
import AppSelect from '../../components/ui/AppSelect.vue';
import AppButton from '../../components/ui/AppButton.vue';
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