<template>
  <div class="animate-pulse space-y-3">
    <div v-for="i in rows" :key="i" class="h-4 bg-slate-200 rounded" :class="i === 1 ? 'w-3/4' : i % 3 === 0 ? 'w-1/2' : 'w-full'"></div>
  </div>
</template>

<script setup>
defineProps({ rows: { type: Number, default: 5 } });
</script>