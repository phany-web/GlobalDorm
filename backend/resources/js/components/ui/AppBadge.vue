<template>
  <span class="badge" :class="toneClass"><slot>{{ label }}</slot></span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({ label: { type: String, default: '' }, tone: { type: String, default: 'slate' } });

const map = {
  slate: 'bg-slate-100 text-slate-600',
  green: 'bg-emerald-100 text-emerald-700',
  red: 'bg-rose-100 text-rose-700',
  amber: 'bg-amber-100 text-amber-700',
  blue: 'bg-sky-100 text-sky-700',
  indigo: 'bg-indigo-100 text-indigo-700',
  violet: 'bg-violet-100 text-violet-700',
};
const toneClass = computed(() => map[props.tone] || map.slate);
</script>