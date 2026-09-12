<template>
  <form class="space-y-4" @submit.prevent="submit">
    <div class="text-center mb-2">
      <h2 class="text-xl font-bold text-slate-800">Reset your password</h2>
      <p class="text-sm text-slate-400">Enter your email and we'll send a reset link</p>
    </div>
    <div v-if="sent" class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-xl p-3">
      If an account exists for {{ form.email }}, a password reset link has been sent. Please check your inbox.
    </div>
    <AppInput v-model="form.email" type="email" label="Email" placeholder="you@example.com" :error="error" required />
    <AppButton native-type="submit" :loading="loading" block size="lg">{{ loading ? 'Sending...' : 'Send Reset Link' }}</AppButton>
    <p class="text-center text-sm"><router-link to="/login" class="text-indigo-600 font-medium">Back to sign in</router-link></p>
  </form>
</template>

<script setup>
import { reactive, ref } from 'vue';
import AppInput from '../../components/ui/AppInput.vue';
import AppButton from '../../components/ui/AppButton.vue';

const loading = ref(false);
const sent = ref(false);
const error = ref('');
const form = reactive({ email: '' });

function submit() {
  error.value = '';
  if (!/^[^@]+@[^@]+\.[^@]+$/.test(form.email)) { error.value = 'Please enter a valid email address.'; return; }
  loading.value = true;
  setTimeout(() => { loading.value = false; sent.value = true; }, 700);
}
</script>