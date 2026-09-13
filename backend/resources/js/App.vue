<template>
  <router-view />
  <AppToast />
</template>

<script setup>
import { onMounted, watch } from 'vue';
import AppToast from './components/notifications/AppToast.vue';
import { useAuthStore } from './stores/auth';
import { loadCurrency } from './composables/useCurrency';

const auth = useAuthStore();

// Currency + exchange rate come from the server settings; load them as soon as
// there is a session so every page renders money in the right currency.
onMounted(() => {
  if (auth.token) loadCurrency();
});

watch(
  () => auth.token,
  (token, previous) => {
    if (token && token !== previous) loadCurrency(true);
  }
);
</script>