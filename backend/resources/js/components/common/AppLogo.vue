<template>
  <div :class="sizeClass" class="rounded-xl bg-gradient-to-br from-indigo-500 via-violet-500 to-fuchsia-600 flex items-center justify-center text-white shadow-lg shadow-indigo-500/30">
    <FontAwesomeIcon :icon="logoIcon" />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { logoIcon } from '../../utils/icons';

const props = defineProps({ size: { type: String, default: 'md' } });
const sizeClass = computed(() => ({ sm: 'w-8 h-8 text-sm', md: 'w-9 h-9 text-base', lg: 'w-14 h-14 text-2xl', xl: 'w-16 h-16 text-3xl' }[props.size] || 'w-9 h-9 text-base'));
</script>