<template>
  <div class="space-y-5">
    <Transition name="fade" mode="out-in">
      <!-- Success state -->
      <div v-if="sent" key="done" class="text-center py-3">
        <div class="w-16 h-16 rounded-2xl bg-emerald-500/15 ring-1 ring-emerald-400/30 text-emerald-400 flex items-center justify-center mx-auto mb-4 glow-emerald">
          <AppIcon name="EnvelopeOpenText" :size="24" />
        </div>
        <h2 class="text-xl font-bold text-white tracking-tight">Check your inbox</h2>
        <p class="text-sm text-slate-400 mt-2 leading-relaxed">
          If an account exists for<br />
          <span class="font-semibold text-indigo-300">{{ form.email }}</span><br />
          a password reset link has been sent.
        </p>
        <div class="mt-6 space-y-2.5">
          <AppButton block size="lg" to="/login">
            <AppIcon name="ArrowLeft" :size="15" /> Back to sign in
          </AppButton>
          <button
            type="button"
            class="w-full text-xs font-semibold text-slate-500 hover:text-indigo-400 transition-colors py-1"
            @click="reset"
          >
            Didn&apos;t receive it? Try again
          </button>
        </div>
      </div>

      <!-- Form state -->
      <form v-else key="form" class="space-y-5" @submit.prevent="submit">
        <div class="text-center">
          <div class="w-14 h-14 rounded-2xl bg-indigo-500/15 ring-1 ring-indigo-400/30 text-indigo-300 flex items-center justify-center mx-auto mb-4 glow">
            <AppIcon name="KeyRound" :size="20" />
          </div>
          <h2 class="text-xl font-bold text-white tracking-tight">Forgot your password?</h2>
          <p class="text-sm text-slate-400 mt-1.5">No worries — enter your email and we&apos;ll send you a reset link.</p>
        </div>

        <div v-if="error" class="flex items-start gap-2.5 bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm rounded-xl p-3.5">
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
          <router-link to="/login" class="inline-flex items-center gap-1.5 text-slate-400 hover:text-indigo-400 font-medium transition-colors">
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
.fade-enter-active, .fade-leave-active { transition: opacity .25s ease, transform .25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(5px); }
.glow { animation: glow-indigo 3s ease-in-out infinite; }
@keyframes glow-indigo {
  0%,100% { box-shadow: 0 0 22px -6px rgba(99,102,241,.7); }
  50%     { box-shadow: 0 0 42px -4px rgba(129,140,248,.95); }
}
.glow-emerald { animation: glow-em 3s ease-in-out infinite; }
@keyframes glow-em {
  0%,100% { box-shadow: 0 0 22px -6px rgba(16,185,129,.6); }
  50%     { box-shadow: 0 0 42px -4px rgba(52,211,153,.9); }
}
</style>