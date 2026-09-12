<template>
  <component
    :is="to ? 'router-link' : 'button'"
    :to="to"
    :type="to ? undefined : nativeType"
    :disabled="to ? undefined : (disabled || loading)"
    :class="['btn', variantClass, sizeClass, block ? 'w-full' : '']"
  >
    <AppIcon v-if="loading" name="Spinner" :size="16" spin />
    <slot />
  </component>
</template>

<script setup>
import { computed } from 'vue';
import AppIcon from '../common/AppIcon.vue';

const props = defineProps({
  variant: { type: String, default: 'primary' },
  size: { type: String, default: 'md' },
  to: { type: [String, Object], default: null },
  disabled: Boolean,
  loading: Boolean,
  block: Boolean,
  nativeType: { type: String, default: 'button' },
});

const variantClass = computed(() => ({ primary: 'btn-primary', secondary: 'btn-secondary', danger: 'btn-danger', success: 'btn-success', ghost: 'btn-ghost' }[props.variant] || 'btn-primary'));
const sizeClass = computed(() => ({ sm: 'btn-sm', lg: 'btn-lg' }[props.size] || ''));
</script>