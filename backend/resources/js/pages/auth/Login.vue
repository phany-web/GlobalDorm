<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div class="text-center mb-2">
      <h2 class="text-xl font-bold text-slate-800">Welcome back</h2>
      <p class="text-sm text-slate-400">Sign in to your DormPay account</p>
    </div>

    <div v-if="error" class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl p-3">{{ error }}</div>

    <AppInput v-model="form.email" type="email" label="Email" placeholder="you@example.com" :error="errors.email" required />

    <div>
      <label class="label" for="password">Password</label>
      <div class="relative">
        <input id="password" v-model="form.password" :type="show ? 'text' : 'password'" class="input pr-10" placeholder="********" />
        <button type="button" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" @click="show = !show">
          <AppIcon :name="show ? 'EyeOff' : 'Eye'" :size="18" />
        </button>
      </div>
      <p v-if="errors.password" class="text-xs text-rose-600 mt-1">{{ errors.password }}</p>
    </div>

    <div class="flex items-center justify-between text-sm">
      <label class="flex items-center gap-2 text-slate-600"><input v-model="form.remember" type="checkbox" class="rounded border-slate-300" /> Remember me</label>
      <router-link to="/forgot-password" class="text-indigo-600 font-medium hover:text-indigo-700">Forgot password?</router-link>
    </div>

    <AppButton native-type="submit" :loading="loading" block size="lg">{{ loading ? 'Signing in...' : 'Sign In' }}</AppButton>

    <p class="text-center text-sm text-slate-500">No account? <router-link to="/register" class="text-indigo-600 font-semibold">Register</router-link></p>

    <div class="pt-3 border-t border-slate-100 text-xs text-slate-400">
      <p class="font-semibold text-slate-500 mb-1">Demo accounts (password: password)</p>
      <p class="font-mono">admin@dormpay.com<br />leader1@dormpay.com<br />dara@dormpay.com</p>
    </div>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppInput from '../../components/ui/AppInput.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';

const router = useRouter();
const auth = useAuthStore();
const toast = useToast();
const loading = ref(false);
const error = ref('');
const show = ref(false);
const form = reactive({ email: '', password: '', remember: false });
const errors = reactive({ email: '', password: '' });

function validate() {
  errors.email = !form.email ? 'Please enter your email address.' : !/^[^@]+@[^@]+\.[^@]+$/.test(form.email) ? 'Please enter a valid email address.' : '';
  errors.password = !form.password ? 'Please enter your password.' : '';
  return !errors.email && !errors.password;
}

async function submit() {
  error.value = '';
  if (!validate()) return;
  loading.value = true;
  try {
    const user = await auth.login(form.email, form.password);
    toast.success('Welcome back, ' + user.name + '!');
    router.push(user.role === 'admin' ? '/admin/dashboard' : user.role === 'leader' ? '/leader/dashboard' : '/student/dashboard');
  } catch (e) {
    error.value = apiError(e, 'Invalid credentials. Please try again.');
  } finally {
    loading.value = false;
  }
}
</script>