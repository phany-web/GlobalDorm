<template>
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
      <h1 class="text-xl font-bold text-slate-800 tracking-tight">{{ title }}</h1>
      <p v-if="subtitle" class="text-sm text-slate-400 mt-0.5">{{ subtitle }}</p>
    </div>
    <div class="flex items-center gap-2"><slot name="actions" /></div>
  </div>
</template>

<script setup>
defineProps({ title: { type: String, required: true }, subtitle: { type: String, default: '' } });
</script>