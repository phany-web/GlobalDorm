<template>
  <div class="space-y-5">
    <Transition name="fade" mode="out-in">
      <!-- Success state -->
      <div v-if="sent" key="done" class="text-center py-2">
        <div class="w-16 h-16 rounded-2xl bg-emerald-50 text-emerald-500 flex items-center justify-center mx-auto mb-4">
          <AppIcon name="EnvelopeOpenText" :size="26" />
        </div>
        <h2 class="text-xl font-bold text-slate-800 tracking-tight">Check your inbox</h2>
        <p class="text-sm text-slate-500 mt-2 leading-relaxed">
          If an account exists for<br />
          <span class="font-semibold text-slate-700">{{ form.email }}</span><br />
          a password reset link has been sent.
        </p>
        <div class="mt-6 space-y-2.5">
          <AppButton block size="lg" to="/login">
            <AppIcon name="ArrowLeft" :size="15" /> Back to sign in
          </AppButton>
          <button type="button" class="w-full text-xs font-semibold text-slate-400 hover:text-indigo-600 transition-colors py-1" @click="reset">
            Didn&apos;t receive it? Try again
          </button>
        </div>
      </div>

      <!-- Form state -->
      <form v-else key="form" class="space-y-5" @submit.prevent="submit">
        <div class="text-center">
          <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center mx-auto mb-4">
            <AppIcon name="KeyRound" :size="22" />
          </div>
          <h2 class="text-xl font-bold text-slate-800 tracking-tight">Forgot your password?</h2>
          <p class="text-sm text-slate-400 mt-1.5">No worries — enter your email and we&apos;ll send you a reset link.</p>
        </div>

        <div v-if="error" class="flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl p-3.5">
          <AppIcon name="CircleExclamation" :size="15" class="mt-0.5 flex-shrink-0" />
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

        <AppButton native-type="submit" :loading="loading" block size="lg">
          <AppIcon v-if="!loading" name="PaperPlane" :size="15" />
          {{ loading ? 'Sending link...' : 'Send Reset Link' }}
        </AppButton>

        <p class="text-center text-sm">
          <router-link to="/login" class="inline-flex items-center gap-1.5 text-slate-500 hover:text-indigo-600 font-medium transition-colors">
            <AppIcon name="ArrowLeft" :size="12" /> Back to sign in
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

function reset() {
  sent.value = false;
  error.value = '';
}

function submit() {
  error.value = '';
  if (!form.email) { error.value = 'Please enter your email address.'; return; }
  if (!/^[^@]+@[^@]+\.[^@]+$/.test(form.email)) { error.value = 'Please enter a valid email address.'; return; }
  loading.value = true;
  setTimeout(() => {
    loading.value = false;
    sent.value = true;
  }, 700);
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .2s ease, transform .2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(4px); }
</style>