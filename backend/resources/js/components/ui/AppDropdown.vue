<template>
  <div class="relative" v-click-outside="() => (open = false)">
    <button type="button" class="btn btn-secondary btn-sm" @click="open = !open">
      <slot name="trigger">Menu</slot>
      <AppIcon name="ChevronDown" :size="14" />
    </button>
    <div v-if="open" class="absolute right-0 mt-1 w-44 bg-white rounded-xl shadow-lg border border-slate-200 py-1 z-40">
      <slot />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import AppIcon from '../common/AppIcon.vue';
const open = ref(false);

const vClickOutside = {
  mounted(el, binding) {
    el.__clickOutside = (e) => { if (!el.contains(e.target)) binding.value(e); };
    document.addEventListener('click', el.__clickOutside);
  },
  unmounted(el) { document.removeEventListener('click', el.__clickOutside); },
};
</script>