<template>
  <div class="flex flex-col items-center justify-center py-14 text-center px-6">
    <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center mb-4 text-slate-400">
      <slot name="icon">
        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2h7m5-5v6m3-3h-6" /></svg>
      </slot>
    </div>
    <h3 class="font-semibold text-slate-700">{{ title }}</h3>
    <p v-if="description" class="text-sm text-slate-400 mt-1 max-w-sm">{{ description }}</p>
    <div v-if="$slots.action" class="mt-5"><slot name="action" /></div>
  </div>
</template>

<script setup>
defineProps({ title: { type: String, default: 'Nothing here yet' }, description: { type: String, default: '' } });
</script>