<template>
  <div class="flex flex-col items-center justify-center py-14 text-center px-6">
    <div class="w-14 h-14 rounded-2xl bg-rose-50 flex items-center justify-center mb-4 text-rose-500">
      <AppIcon name="AlertTriangle" :size="28" />
    </div>
    <h3 class="font-semibold text-slate-700">{{ title }}</h3>
    <p v-if="message" class="text-sm text-slate-400 mt-1 max-w-sm">{{ message }}</p>
    <button v-if="retry" class="btn btn-secondary btn-sm mt-5" @click="$emit('retry')">Try Again</button>
  </div>
</template>

<script setup>
import AppIcon from '../common/AppIcon.vue';

defineProps({
  title: { type: String, default: 'Unable to load data' },
  message: { type: String, default: 'Please check your connection and try again.' },
  retry: { type: Boolean, default: true },
});
defineEmits(['retry']);
</script>