<template>
  <div class="card p-4 sm:p-5 flex flex-col items-start gap-2.5 sm:flex-row sm:gap-4">
    <div class="w-9 h-9 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center flex-shrink-0" :class="iconClass">
      <slot name="icon"><AppIcon :name="icon" :size="20" /></slot>
    </div>
    <div class="min-w-0">
      <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:text-xs">{{ label }}</p>
      <p class="mt-0.5 truncate text-xl font-bold text-slate-800 sm:text-2xl">{{ value }}</p>
      <p v-if="hint" class="text-xs text-slate-400 mt-0.5">{{ hint }}</p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import AppIcon from '../common/AppIcon.vue';

const props = defineProps({
  label: { type: String, required: true },
  value: [String, Number],
  hint: { type: String, default: '' },
  icon: { type: String, default: '📊' },
  tone: { type: String, default: 'indigo' },
});

const iconClass = computed(() => ({
  indigo: 'bg-indigo-50 text-indigo-600',
  emerald: 'bg-emerald-50 text-emerald-600',
  sky: 'bg-sky-50 text-sky-600',
  rose: 'bg-rose-50 text-rose-600',
  amber: 'bg-amber-50 text-amber-600',
  violet: 'bg-violet-50 text-violet-600',
}[props.tone] || 'bg-indigo-50 text-indigo-600'));
</script>