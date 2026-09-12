<template>
  <div class="space-y-4">
    <Transition name="fade" mode="out-in">
      <div v-if="sent" key="done" class="py-2 text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
          <AppIcon name="EnvelopeOpenText" :size="22" />
        </div>
        <h2 class="text-lg font-bold text-slate-800 tracking-tight">Check your inbox</h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">
          If an account exists for<br />
          <span class="font-semibold text-indigo-600">{{ form.email }}</span><br />
          a password reset link has been sent.
        </p>
        <div class="mt-5 space-y-2">
          <AppButton block to="/login"><AppIcon name="ArrowLeft" :size="14" /> Back to sign in</AppButton>
          <button type="button" class="w-full py-1 text-xs font-semibold text-slate-400 transition-colors hover:text-indigo-600" @click="reset">
            Didn&apos;t receive it? Try again
          </button>
        </div>
      </div>

      <form v-else key="form" class="space-y-4" @submit.prevent="submit">
        <div class="text-center">
          <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
            <AppIcon name="KeyRound" :size="18" />
          </div>
          <h2 class="text-lg font-bold text-slate-800 tracking-tight">Forgot your password?</h2>
          <p class="mt-1 text-sm text-slate-400">Enter your email and we&apos;ll send a reset link.</p>
        </div>

        <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700">
          <AppIcon name="CircleExclamation" :size="14" class="mt-0.5 flex-shrink-0" />
          <span>{{ error }}</span>
        </div>

        <AppInput
          v-model="form.email"
          type="email"
          label="Email address"
          icon="Envelope"
          placeholder="you@dormpay.com"
          autocomplete="email"
          :error="error"
          required
        />

        <AppButton native-type="submit" :loading="loading" block>
          <AppIcon v-if="!loading" name="PaperPlane" :size="14" />
          {{ loading ? 'Sending link...' : 'Send Reset Link' }}
        </AppButton>

        <p class="text-center text-sm">
          <router-link to="/login" class="inline-flex items-center gap-1.5 font-medium text-slate-500 transition-colors hover:text-indigo-600">
            <AppIcon name="ArrowLeft" :size="11" /> Back to sign in
          </router-link>
        </p>
      </form>
    </Transition>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import AppInput from '../../components/ui/AppInput.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppIcon from '../../components/common/AppIcon.vue';

const loading = ref(false);
const sent = ref(false);
const error = ref('');
const form = reactive({ email: '' });

function reset() { sent.value = false; error.value = ''; }

function submit() {
  error.value = '';
  if (!form.email) { error.value = 'Please enter your email address.'; return; }
  if (!/^[^@]+@[^@]+\.[^@]+$/.test(form.email)) { error.value = 'Please enter a valid email address.'; return; }
  loading.value = true;
  setTimeout(() => { loading.value = false; sent.value = true; }, 700);
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .25s ease, transform .25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(5px); }
</style>