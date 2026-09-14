<template>
  <span class="flex flex-shrink-0 items-center justify-center overflow-hidden rounded-full font-bold" :class="tone" :style="sizeStyle">
    <img v-if="photo" :src="photo" class="h-full w-full object-cover" alt="" />
    <span v-else-if="group"><AppIcon name="Users" :size="size * 0.42" /></span>
    <span v-else :style="{ fontSize: size * 0.36 + 'px' }">{{ initials(name) }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue';
import AppIcon from '../common/AppIcon.vue';
import { initials } from '../../utils/format';

const props = defineProps({
  name: { type: String, default: '' },
  photo: { type: String, default: '' },
  group: { type: Boolean, default: false },
  size: { type: Number, default: 40 },
});

const sizeStyle = computed(() => ({ width: props.size + 'px', height: props.size + 'px' }));

// Groups get their own violet chip, people get a colour derived from the name
// so the same person always looks the same without needing a photo.
const PALETTE = [
  'bg-indigo-100 text-indigo-700',
  'bg-emerald-100 text-emerald-700',
  'bg-amber-100 text-amber-700',
  'bg-sky-100 text-sky-700',
  'bg-rose-100 text-rose-700',
  'bg-fuchsia-100 text-fuchsia-700',
];

const tone = computed(() => {
  if (props.group) return 'bg-violet-100 text-violet-700';
  const source = props.name || '?';
  let hash = 0;
  for (let i = 0; i < source.length; i++) hash = (hash * 31 + source.charCodeAt(i)) % 997;
  return PALETTE[hash % PALETTE.length];
});
</script>
