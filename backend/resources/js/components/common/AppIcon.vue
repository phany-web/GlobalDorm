<template>
  <FontAwesomeIcon :icon="comp" :spin="spin" :style="style" />
</template>

<script setup>
import { computed } from 'vue';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import { icons } from '../../utils/icons';

const props = defineProps({
  name: { type: String, required: true },
  size: { type: [Number, String], default: 16 },
  spin: { type: Boolean, default: false },
  strokeWidth: { type: [Number, String], default: 2 },
});

const comp = computed(() => icons[props.name] || icons.Info);
const style = computed(() => ({ fontSize: typeof props.size === 'number' ? props.size + 'px' : props.size }));
</script>