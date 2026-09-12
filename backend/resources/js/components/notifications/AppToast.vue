<template>
  <Teleport to="body">
    <div class="fixed z-[60] top-4 right-4 left-4 sm:left-auto sm:w-96 space-y-2 pointer-events-none">
      <div
        v-for="t in toasts"
        :key="t.id"
        class="pointer-events-auto flex items-start gap-3 px-4 py-3 rounded-xl shadow-lg border bg-white"
        :class="toneClass(t.type)"
      >
        <AppIcon :name="icon(t.type)" :size="16" :class="iconColor(t.type)" />
        <p class="text-sm flex-1 text-slate-700">{{ t.message }}</p>
        <button class="text-slate-400 hover:text-slate-600" @click="remove(t.id)">
          <AppIcon name="X" :size="14" />
        </button>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { useToast } from '../../composables/useToast';
import AppIcon from '../common/AppIcon.vue';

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
  return { success: 'CircleCheck', error: 'Ban', warning: 'AlertTriangle', info: 'CircleInfo' }[type] || 'CircleInfo';
}
function iconColor(type) {
  return { success: 'text-emerald-500', error: 'text-rose-500', warning: 'text-amber-500', info: 'text-sky-500' }[type] || 'text-slate-400';
}
</script>