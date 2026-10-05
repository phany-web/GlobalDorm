<template>
  <div class="flex flex-col gap-3 mb-5 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
      <h1 class="truncate text-lg font-bold tracking-tight text-slate-800 sm:text-xl">{{ title }}</h1>
      <p v-if="subtitle" class="mt-0.5 text-[13px] text-slate-400 sm:text-sm">{{ subtitle }}</p>
    </div>
    <!-- Buttons share the width on a phone, and return to their own size from sm up. -->
    <div class="flex flex-wrap items-center gap-2 [&>*]:flex-1 sm:justify-end sm:[&>*]:flex-none">
      <slot name="actions" />
    </div>
  </div>
</template>

<script setup>
defineProps({ title: { type: String, required: true }, subtitle: { type: String, default: '' } });
</script>