<template>
  <div class="space-y-4">
    <Transition name="fade" mode="out-in">
      <!-- Success -->
      <div v-if="sent" key="done" class="py-1 text-center">
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-500">
          <AppIcon name="EnvelopeOpenText" :size="19" />
        </div>
        <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.checkInbox') }}</h2>
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">
          {{ $t('auth.resetSentLead') }}<br />
          <span class="font-semibold text-indigo-600">{{ form.email }}</span><br />
          {{ $t('auth.resetSentTail') }}
        </p>
        <div class="mt-4 space-y-2">
          <button
            type="button"
            class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all hover:shadow-lg hover:shadow-indigo-600/40"
            @click="$router.push('/login')"
          >
            <AppIcon name="ArrowLeft" :size="14" /> {{ $t('auth.backToSignIn') }}
          </button>
          <button type="button" class="w-full py-1 text-[11px] font-semibold text-slate-400 transition-colors hover:text-indigo-600" @click="reset">
            {{ $t('auth.didNotReceive') }}
          </button>
        </div>
      </div>

      <!-- Form -->
      <form v-else key="form" class="space-y-4" @submit.prevent="submit">
        <div class="text-center">
          <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
            <AppIcon name="KeyRound" :size="18" />
          </div>
          <h2 class="text-lg font-bold tracking-tight text-slate-800">{{ $t('auth.forgotTitle') }}</h2>
          <p class="mt-1 text-xs text-slate-400">{{ $t('auth.forgotSubtitle') }}</p>
        </div>

        <div v-if="error" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-700">
          <AppIcon name="CircleExclamation" :size="13" class="mt-0.5 flex-shrink-0" />
          <span>{{ error }}</span>
        </div>

        <AppFloatInput v-model="form.email" type="email" icon="Envelope" :label="$t('auth.email')" autocomplete="email" :error="error" />

        <button
          type="submit"
          :disabled="loading"
          class="group relative flex h-11 w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-600/25 transition-all duration-200 hover:shadow-lg hover:shadow-indigo-600/40 disabled:cursor-not-allowed disabled:opacity-60"
        >
          <span class="pointer-events-none absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/25 to-transparent transition-transform duration-700 group-hover:translate-x-full"></span>
          <AppIcon v-if="loading" name="Spinner" :size="15" spin />
          <template v-else>
            {{ $t('auth.sendResetLink') }}
            <AppIcon name="PaperPlane" :size="13" />
          </template>
        </button>

        <p class="text-center text-xs">
          <router-link to="/login" class="inline-flex items-center gap-1.5 font-medium text-slate-500 transition-colors hover:text-indigo-600">
            <AppIcon name="ArrowLeft" :size="10" /> {{ $t('auth.backToSignIn') }}
          </router-link>
        </p>
      </form>
    </Transition>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppFloatInput from '../../components/forms/AppFloatInput.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { t } from '../../i18n';

const router = useRouter();
const loading = ref(false);
const sent = ref(false);
const error = ref('');
const form = reactive({ email: '' });

function reset() { sent.value = false; error.value = ''; }

function submit() {
  error.value = '';
  if (!form.email) { error.value = t('auth.errEmailRequired'); return; }
  if (!/^[^@]+@[^@]+\.[^@]+$/.test(form.email)) { error.value = t('auth.errEmail'); return; }
  loading.value = true;
  setTimeout(() => { loading.value = false; sent.value = true; }, 700);
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .25s ease, transform .25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(5px); }
</style>