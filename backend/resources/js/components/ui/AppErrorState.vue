<template>
  <div class="flex flex-col items-center justify-center py-14 text-center px-6">
    <div class="w-14 h-14 rounded-2xl bg-rose-50 flex items-center justify-center mb-4 text-rose-500">
      <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
    </div>
    <h3 class="font-semibold text-slate-700">{{ title }}</h3>
    <p v-if="message" class="text-sm text-slate-400 mt-1 max-w-sm">{{ message }}</p>
    <button v-if="retry" class="btn btn-secondary btn-sm mt-5" @click="$emit('retry')">Try Again</button>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, default: 'Unable to load data' },
  message: { type: String, default: 'Please check your connection and try again.' },
  retry: { type: Boolean, default: true },
});
defineEmits(['retry']);
</script>