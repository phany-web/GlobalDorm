<template>
  <div class="flex flex-col items-center justify-center py-16 text-slate-400">
    <AppIcon name="Spinner" :size="32" spin class="text-indigo-500" />
    <p class="mt-3 text-sm">{{ text }}</p>
  </div>
</template>

<script setup>
import AppIcon from '../common/AppIcon.vue';

defineProps({ text: { type: String, default: 'Loading...' } });
</script>