<template>
  <div class="relative" v-click-outside="() => (open = false)">
    <button type="button" class="btn btn-secondary btn-sm" @click="open = !open">
      <slot name="trigger">Menu</slot>
      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
    </button>
    <div v-if="open" class="absolute right-0 mt-1 w-44 bg-white rounded-xl shadow-lg border border-slate-200 py-1 z-40">
      <slot />
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
const open = ref(false);

const vClickOutside = {
  mounted(el, binding) {
    el.__clickOutside = (e) => { if (!el.contains(e.target)) binding.value(e); };
    document.addEventListener('click', el.__clickOutside);
  },
  unmounted(el) { document.removeEventListener('click', el.__clickOutside); },
};
</script>