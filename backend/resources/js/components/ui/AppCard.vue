<template>
  <div class="card" :class="className">
    <div v-if="title || $slots.header || $slots.actions" class="card-header">
      <slot name="header">
        <h3 class="card-title">{{ title }}</h3>
        <slot name="actions" />
      </slot>
    </div>
    <div :class="noBody ? '' : 'card-body'">
      <slot />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, default: '' },
  noBody: Boolean,
  className: { type: String, default: '' },
});
</script>