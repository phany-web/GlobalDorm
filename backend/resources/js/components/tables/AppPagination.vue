<template>
  <div v-if="lastPage > 1" class="flex flex-col gap-3 pt-4 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-center text-xs text-slate-400 sm:text-left">Page {{ page }} of {{ lastPage }} ({{ total }} total)</p>
    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center sm:gap-1">
      <button class="btn btn-secondary btn-sm justify-center" :disabled="page <= 1" @click="$emit('update:page', page - 1)">Prev</button>
      <button class="btn btn-secondary btn-sm justify-center" :disabled="page >= lastPage" @click="$emit('update:page', page + 1)">Next</button>
    </div>
  </div>
</template>

<script setup>
defineProps({ page: { type: Number, default: 1 }, lastPage: { type: Number, default: 1 }, total: { type: Number, default: 0 } });
defineEmits(['update:page']);
</script>