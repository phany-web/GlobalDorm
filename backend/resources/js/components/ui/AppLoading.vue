<template>
  <div class="flex flex-col items-center justify-center py-16 text-slate-400">
    <svg class="animate-spin w-8 h-8 text-indigo-500" viewBox="0 0 24 24" fill="none">
      <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25" />
      <path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
    </svg>
    <p class="mt-3 text-sm">{{ text }}</p>
  </div>
</template>

<script setup>
defineProps({ text: { type: String, default: 'Loading...' } });
</script>