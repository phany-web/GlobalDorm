<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="modelValue" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" @click.self="close">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
        <div class="relative bg-white w-full sm:rounded-2xl rounded-t-3xl shadow-xl max-h-[92vh] overflow-y-auto sm:max-w-lg" :class="sizeClass">
          <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 sticky top-0 bg-white z-10">
            <h3 class="font-semibold text-slate-800">{{ title }}</h3>
            <button class="text-slate-400 hover:text-slate-600" @click="close">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
          </div>
          <div class="p-5"><slot /></div>
          <div v-if="$slots.footer" class="px-5 py-4 border-t border-slate-100 flex justify-end gap-2 sticky bottom-0 bg-white"><slot name="footer" /></div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({ modelValue: Boolean, title: { type: String, default: '' }, size: { type: String, default: 'md' } });
const emit = defineEmits(['update:modelValue']);
const close = () => emit('update:modelValue', false);
const sizeClass = computed(() => ({ sm: 'sm:max-w-sm', lg: 'sm:max-w-2xl', xl: 'sm:max-w-4xl' }[props.size] || 'sm:max-w-lg'));
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .18s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>