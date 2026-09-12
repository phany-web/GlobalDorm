<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.signIn') }}</h2>
      <p class="mt-0.5 text-xs text-slate-400">{{ $t('auth.signInSubtitle') }}</p>
    </div>

    <!-- Continue with Google -->
    <AppGoogleButton intent="login" @blocked="onGoogleBlocked" />

    <div class="relative">
      <div class="absolute inset-0 flex items-center"><span class="w-full border-t border-slate-200"></span></div>
      <div class="relative flex justify-center"><span class="bg-white px-2.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('auth.orSignInWithEmail') }}</span></div>
    </div>

    <!-- Quick role switcher -->
    <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1">
      <button
        v-for="d in demos"
        :key="d.role"
        type="button"
        class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 text-[11px] font-semibold transition-all duration-200"
        :class="form.email === d.email ? 'bg-white text-indigo-600 shadow-sm ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'"
        @click="fillDemo(d)"
      >
        <AppIcon :name="d.icon" :size="11" />
        {{ $t(d.key, d.role) }}
      </button>
    </div>

    <Transition name="fade">
      <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-700">
        <AppIcon name="CircleExclamation" :size="13" class="mt-0.5 flex-shrink-0" />
        <span>{{ error }}</span>
      </div>
    </Transition>

    <div class="space-y-3">
      <AppFloatInput v-model="form.email" type="email" icon="Envelope" :label="$t('auth.email')" autocomplete="email" :error="errors.email" />
      <AppFloatInput v-model="form.password" type="password" icon="Lock" :label="$t('auth.password')" autocomplete="current-password" :error="errors.password" />
    </div>

    <div class="flex items-center justify-between">
      <label class="flex cursor-pointer select-none items-center gap-2 text-xs text-slate-600">
        <input v-model="form.remember" type="checkbox" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500/40" />
        {{ $t('auth.rememberMe') }}
      </label>
      <router-link to="/forgot-password" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">{{ $t('auth.forgotPassword') }}</router-link>
    </div>

    <button
      type="submit"
      :disabled="loading"
      class="group relative flex h-11 w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all duration-200 hover:shadow-lg hover:shadow-indigo-600/40 disabled:cursor-not-allowed disabled:opacity-60"
    >
      <span class="pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/25 to-transparent transition-transform duration-700 group-hover:translate-x-full"></span>
      <AppIcon v-if="loading" name="Spinner" :size="15" spin />
      <template v-else>
        {{ $t('auth.signInButton') }}
        <AppIcon name="SignIn" :size="13" class="transition-transform duration-200 group-hover:translate-x-0.5" />
      </template>
    </button>

    <p class="text-center text-xs text-slate-500">
      {{ $t('auth.noAccount') }}
      <router-link to="/register" class="font-semibold text-indigo-600 hover:text-indigo-700">{{ $t('auth.createOne') }}</router-link>
    </p>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppFloatInput from '../../components/forms/AppFloatInput.vue';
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
const form = reactive({ email: '', password: '', remember: false });
const errors = reactive({ email: '', password: '' });

function onGoogleBlocked(message) {
  toast.warning(message);
}

const demos = [
  { key: 'role.admin', role: 'Admin', icon: 'ShieldCheck', email: 'admin@dormpay.com' },
  { key: 'role.leader', role: 'Leader', icon: 'UserCog', email: 'leader1@dormpay.com' },
  { key: 'role.student', role: 'Student', icon: 'GraduationCap', email: 'dara@dormpay.com' },
];

function fillDemo(d) {
  form.email = d.email;
  form.password = 'password';
  errors.email = '';
  errors.password = '';
  error.value = '';
}

function validate() {
  errors.email = !form.email ? t('auth.errEmailRequired') : !/^[^@]+@[^@]+\.[^@]+$/.test(form.email) ? t('auth.errEmail') : '';
  errors.password = !form.password ? t('auth.errPasswordRequired') : '';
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
    error.value = apiError(e, t('auth.errCredentials'));
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>