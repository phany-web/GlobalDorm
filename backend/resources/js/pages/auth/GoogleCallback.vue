<template>
  <div class="py-2 text-center">
    <!-- Failure -->
    <template v-if="error">
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-500">
        <AppIcon name="CircleExclamation" :size="19" />
      </div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">Google sign-in failed</h2>
      <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ error }}</p>

      <div class="mt-4 space-y-2">
        <button
          type="button"
          class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all hover:shadow-lg hover:shadow-indigo-600/40"
          @click="$router.replace('/register')"
        >
          <AppIcon name="UserPlus" :size="13" /> Try again
        </button>
        <button
          type="button"
          class="w-full py-1 text-[11px] font-semibold text-slate-400 transition-colors hover:text-indigo-600"
          @click="$router.replace('/login')"
        >
          Back to sign in
        </button>
      </div>
    </template>

    <!-- Working -->
    <template v-else>
      <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
        <AppIcon name="Spinner" :size="20" spin />
      </div>
      <h2 class="text-lg font-bold tracking-tight text-slate-800">Signing you in&hellip;</h2>
      <p class="mt-1.5 text-xs text-slate-500">Verifying your Google account</p>
    </template>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '../../components/common/AppIcon.vue';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const toast = useToast();
const error = ref('');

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

  const token = route.query.token;

  if (!token) {
    error.value = 'Google did not return a sign-in token. Please try again.';
    return;
  }

  const isNew = route.query.new === '1';

  try {
    const user = await auth.loginWithToken(String(token));

    toast.success(isNew ? 'Account created. Welcome to DormPay!' : 'Welcome back, ' + user.name + '!');

    // Brand-new Google students have no study details yet - send them to
    // their profile so they can complete it.
    router.replace(isNew ? '/student/profile' : dashboardFor(user));
  } catch (e) {
    error.value = 'We could not finish signing you in. Please try again.';
  }
});
</script>
