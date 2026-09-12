<template>
  <component :is="comp" :size="size" :stroke-width="strokeWidth" v-bind="$attrs" />
</template>

<script setup>
import { computed } from 'vue';
import { icons } from '../../utils/icons';

const props = defineProps({
  name: { type: String, required: true },
  size: { type: [Number, String], default: 18 },
  strokeWidth: { type: [Number, String], default: 1.9 },
});

const comp = computed(() => icons[props.name] || icons.Info);
</script>