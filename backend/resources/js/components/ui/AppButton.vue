<template>
  <component
    :is="to ? 'router-link' : 'button'"
    :to="to"
    :type="to ? undefined : nativeType"
    :disabled="to ? undefined : (disabled || loading)"
    :class="['btn', variantClass, sizeClass, block ? 'w-full' : '']"
  >
    <svg v-if="loading" class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
      <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25" />
      <path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
    </svg>
    <slot />
  </component>
</template>

<script setup>
import { computed } from 'vue';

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