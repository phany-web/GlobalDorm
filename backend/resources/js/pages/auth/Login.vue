<template>
  <form class="space-y-5" @submit.prevent="submit">
    <div>
      <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Welcome back</h2>
      <p class="text-sm text-slate-400 mt-1">Sign in to continue to your dashboard</p>
    </div>

    <Transition name="fade">
      <div v-if="error" class="flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl p-3.5">
        <AppIcon name="CircleExclamation" :size="15" class="mt-0.5 flex-shrink-0" />
        <span>{{ error }}</span>
      </div>
    </Transition>

    <AppInput
      v-model="form.email"
      type="email"
      label="Email address"
      icon="Envelope"
      placeholder="you@dormpay.com"
      autocomplete="email"
      :error="errors.email"
      required
    />

    <div>
      <div class="flex items-center justify-between mb-1.5">
        <label class="label !mb-0" for="login-password">Password</label>
        <router-link to="/forgot-password" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Forgot password?</router-link>
      </div>
      <AppInput
        id="login-password"
        v-model="form.password"
        type="password"
        icon="Lock"
        placeholder="Enter your password"
        autocomplete="current-password"
        :error="errors.password"
        required
      />
    </div>

    <label class="flex items-center gap-2.5 text-sm text-slate-600 cursor-pointer select-none">
      <input v-model="form.remember" type="checkbox" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
      Keep me signed in
    </label>

    <AppButton native-type="submit" :loading="loading" block size="lg">
      <AppIcon v-if="!loading" name="SignIn" :size="15" />
      {{ loading ? 'Signing in...' : 'Sign In' }}
    </AppButton>

    <div class="flex items-center gap-3 pt-1">
      <span class="flex-1 h-px bg-slate-200"></span>
      <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Demo accounts</span>
      <span class="flex-1 h-px bg-slate-200"></span>
    </div>

    <div class="grid grid-cols-3 gap-2">
      <button
        v-for="d in demos"
        :key="d.role"
        type="button"
        class="flex flex-col items-center gap-1.5 rounded-xl border border-slate-200 py-2.5 text-[11px] font-semibold text-slate-500 hover:border-indigo-300 hover:bg-indigo-50/60 hover:text-indigo-600 transition-colors"
        @click="fillDemo(d)"
      >
        <AppIcon :name="d.icon" :size="15" />
        {{ d.role }}
      </button>
    </div>

    <p class="text-center text-sm text-slate-500 pt-1">
      Don&apos;t have an account?
      <router-link to="/register" class="text-indigo-600 font-semibold hover:text-indigo-700">Create one</router-link>
    </p>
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

const form = reactive({ email: '', password: '', remember: false });
const errors = reactive({ email: '', password: '' });

const demos = [
  { role: 'Admin', icon: 'ShieldCheck', email: 'admin@dormpay.com' },
  { role: 'Leader', icon: 'UserCog', email: 'leader1@dormpay.com' },
  { role: 'Student', icon: 'GraduationCap', email: 'dara@dormpay.com' },
];

function fillDemo(d) {
  form.email = d.email;
  form.password = 'password';
  errors.email = '';
  errors.password = '';
  error.value = '';
}

function validate() {
  errors.email = !form.email
    ? 'Please enter your email address.'
    : !/^[^@]+@[^@]+\.[^@]+$/.test(form.email)
      ? 'Please enter a valid email address.'
      : '';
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

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>