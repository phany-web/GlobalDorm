<template>
  <div v-if="lastPage > 1" class="flex items-center justify-between gap-3 pt-4">
    <p class="text-xs text-slate-400">Page {{ page }} of {{ lastPage }} ({{ total }} total)</p>
    <div class="flex items-center gap-1">
      <button class="btn btn-secondary btn-sm" :disabled="page <= 1" @click="$emit('update:page', page - 1)">Prev</button>
      <button class="btn btn-secondary btn-sm" :disabled="page >= lastPage" @click="$emit('update:page', page + 1)">Next</button>
    </div>
  </div>
</template>

<script setup>
defineProps({ page: { type: Number, default: 1 }, lastPage: { type: Number, default: 1 }, total: { type: Number, default: 0 } });
defineEmits(['update:page']);
</script>