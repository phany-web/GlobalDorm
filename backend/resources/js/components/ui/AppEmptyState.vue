<template>
  <div class="flex flex-col items-center justify-center py-14 text-center px-6">
    <div class="w-14 h-14 rounded-2xl bg-slate-100 flex items-center justify-center mb-4 text-slate-400">
      <slot name="icon">
        <AppIcon name="FileText" :size="28" />
      </slot>
    </div>
    <h3 class="font-semibold text-slate-700">{{ title || $t('common.noData') }}</h3>
    <p v-if="description" class="text-sm text-slate-400 mt-1 max-w-sm">{{ description }}</p>
    <div v-if="$slots.action" class="mt-5"><slot name="action" /></div>
  </div>
</template>

<script setup>
import AppIcon from '../common/AppIcon.vue';

defineProps({ title: { type: String, default: '' }, description: { type: String, default: '' } });
</script>