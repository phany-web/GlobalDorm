<template>
  <div class="py-2 text-center">
    <!-- Waiting for admin approval -->
    <template v-if="pending">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-50 text-amber-500">
        <AppIcon name="UserClock" :size="20" />
      </div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.pendingTitle') }}</h2>
      <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
        {{ $t('auth.pendingGoogleSubtitle') }}
      </p>

      <div v-if="pendingEmail" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-800">
        <span class="font-semibold break-all">{{ pendingEmail }}</span>
      </div>

      <div class="mt-4 grid grid-cols-2 gap-2">
        <button
          type="button"
          class="flex h-11 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 transition-all hover:bg-slate-50"
          @click="$router.replace('/login')"
        >
          <AppIcon name="SignIn" :size="13" /> {{ $t('auth.pendingSignIn') }}
        </button>
        <button
          type="button"
          class="flex h-11 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all hover:shadow-lg hover:shadow-indigo-600/40"
          @click="$router.replace('/register')"
        >
          <AppIcon name="UserPlus" :size="13" /> {{ $t('auth.pendingRegister') }}
        </button>
      </div>
    </template>

    <!-- Failure -->
    <template v-else-if="error">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-500">
        <AppIcon name="CircleExclamation" :size="19" />
      </div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.googleFailed') }}</h2>
      <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ error }}</p>

      <div class="mt-4 space-y-2">
        <button
          type="button"
          class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all hover:shadow-lg hover:shadow-indigo-600/40"
          @click="$router.replace('/register')"
        >
          <AppIcon name="UserPlus" :size="13" /> {{ $t('auth.googleTryAgain') }}
        </button>
        <button
          type="button"
          class="w-full py-1 text-[11px] font-semibold text-slate-400 transition-colors hover:text-indigo-600"
          @click="$router.replace('/login')"
        >
          {{ $t('auth.backToSignIn') }}
        </button>
      </div>
    </template>

    <!-- Working -->
    <template v-else>
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
        <AppIcon name="Spinner" :size="20" spin />
      </div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.signingIn') }}&hellip;</h2>
      <p class="mt-1.5 text-xs text-slate-500">{{ $t('auth.verifyingGoogle') }}</p>
    </template>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '../../components/common/AppIcon.vue';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { t } from '../../i18n';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const toast = useToast();
const error = ref('');
const pending = ref(false);
const pendingEmail = ref('');

function dashboardFor(user) {
  if (!user) return '/login';
  return user.role === 'admin' ? '/admin/dashboard' : user.role === 'leader' ? '/leader/dashboard' : '/student/dashboard';
}

onMounted(async () => {
  // The backend appends ?error=... when anything goes wrong.
  if (route.query.error) {
    error.value = String(route.query.error);
    return;
  }

  // A brand-new Google student still needs an admin to confirm the account.
  if (route.query.pending === '1') {
    pending.value = true;
    pendingEmail.value = route.query.email ? String(route.query.email) : '';
    return;
  }

  const token = route.query.token;

  if (!token) {
    error.value = t('auth.errGoogleNoToken');
    return;
  }

  const isNew = route.query.new === '1';

  try {
    const user = await auth.loginWithToken(String(token));

    toast.success(isNew ? t('auth.toastAccountCreated') : t('auth.toastWelcomeBack') + ', ' + user.name + '!');

    // Brand-new Google students have no study details yet - send them to
    // their profile so they can complete it.
    router.replace(isNew ? '/student/profile' : dashboardFor(user));
  } catch (e) {
    error.value = t('auth.errGoogleFinish');
  }
});
</script>
