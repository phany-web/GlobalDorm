<template>
  <form class="space-y-5" @submit.prevent="submit">
    <!-- Header -->
    <div class="text-center">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/30">
        <AppIcon name="SignIn" :size="19" />
      </div>
      <h2 class="text-xl font-bold tracking-tight text-slate-800">Sign in to DormPay</h2>
      <p class="mt-1 text-sm text-slate-400">Welcome back — enter your details to continue</p>
    </div>

    <!-- Quick role switcher -->
    <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1">
      <button
        v-for="d in demos"
        :key="d.role"
        type="button"
        class="flex items-center justify-center gap-1.5 rounded-lg py-2 text-[11px] font-semibold transition-all duration-200"
        :class="form.email === d.email
          ? 'bg-white text-indigo-600 shadow-sm ring-1 ring-slate-200'
          : 'text-slate-500 hover:text-slate-800'"
        @click="fillDemo(d)"
      >
        <AppIcon :name="d.icon" :size="12" />
        {{ d.role }}
      </button>
    </div>

    <Transition name="fade">
      <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
        <AppIcon name="CircleExclamation" :size="14" class="mt-0.5 flex-shrink-0" />
        <span>{{ error }}</span>
      </div>
    </Transition>

    <!-- Floating-label fields -->
    <div class="space-y-3.5">
      <AppFloatInput
        v-model="form.email"
        type="email"
        icon="Envelope"
        label="Email address"
        autocomplete="email"
        :error="errors.email"
      />

      <AppFloatInput
        v-model="form.password"
        type="password"
        icon="Lock"
        label="Password"
        autocomplete="current-password"
        :error="errors.password"
      />
    </div>

    <div class="flex items-center justify-between">
      <label class="flex cursor-pointer select-none items-center gap-2 text-sm text-slate-600">
        <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500/40" />
        Remember me
      </label>
      <router-link to="/forgot-password" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">Forgot password?</router-link>
    </div>

    <!-- CTA -->
    <button
      type="submit"
      :disabled="loading"
      class="group relative flex h-[52px] w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-lg shadow-indigo-600/25 transition-all duration-200 hover:shadow-xl hover:shadow-indigo-600/40 disabled:cursor-not-allowed disabled:opacity-60"
    >
      <span class="pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/25 to-transparent transition-transform duration-700 group-hover:translate-x-full"></span>
      <AppIcon v-if="loading" name="Spinner" :size="16" spin />
      <template v-else>
        Sign In
        <AppIcon name="SignIn" :size="14" class="transition-transform duration-200 group-hover:translate-x-0.5" />
      </template>
    </button>

    <p class="text-center text-sm text-slate-500">
      Don&apos;t have an account?
      <router-link to="/register" class="font-semibold text-indigo-600 hover:text-indigo-700">Create one</router-link>
    </p>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppFloatInput from '../../components/forms/AppFloatInput.vue';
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