<template>
  <Teleport to="body">
    <div class="fixed z-[60] top-4 right-4 left-4 sm:left-auto sm:w-96 space-y-2 pointer-events-none">
      <div
        v-for="t in toasts"
        :key="t.id"
        class="pointer-events-auto flex items-start gap-3 px-4 py-3 rounded-xl shadow-lg border bg-white"
        :class="toneClass(t.type)"
      >
        <span class="text-lg leading-none">{{ icon(t.type) }}</span>
        <p class="text-sm flex-1 text-slate-700">{{ t.message }}</p>
        <button class="text-slate-400 hover:text-slate-600" @click="remove(t.id)">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { useToast } from '../../composables/useToast';

const { toasts, remove } = useToast();

function toneClass(type) {
  return {
    success: 'border-emerald-200',
    error: 'border-rose-200',
    warning: 'border-amber-200',
    info: 'border-sky-200',
  }[type] || 'border-slate-200';
}
function icon(type) {
  return { success: '\u2705', error: '\u26D4', warning: '\u26A0\uFE0F', info: '\u2139\uFE0F' }[type] || '\u2139\uFE0F';
}
</script>