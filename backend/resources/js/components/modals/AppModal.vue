<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="modelValue" class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" @click.self="close">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
        <div
          class="relative bg-white w-full rounded-t-3xl shadow-xl max-h-[92dvh] sm:max-h-[92vh] overflow-y-auto sm:rounded-2xl sm:max-w-lg"
          :class="sizeClass"
          role="dialog"
          aria-modal="true"
        >
          <!-- Grab handle: makes the mobile sheet feel like a sheet -->
          <div class="mx-auto mt-2 h-1 w-10 rounded-full bg-slate-200 sm:hidden"></div>

          <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-100 bg-white px-4 py-3 sm:px-5 sm:py-4">
            <h3 class="truncate text-[15px] font-semibold text-slate-800 sm:text-base">{{ title }}</h3>
            <button
              type="button"
              class="-mr-1.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
              aria-label="Close"
              @click="close"
            >
              <AppIcon name="X" :size="18" />
            </button>
          </div>

          <div class="p-4 sm:p-5"><slot /></div>

          <div
            v-if="$slots.footer"
            class="sticky bottom-0 flex flex-col-reverse gap-2 border-t border-slate-100 bg-white px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:flex-row sm:justify-end sm:px-5 sm:py-4 [&>*]:w-full [&>*]:justify-center sm:[&>*]:w-auto"
          >
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, watch } from 'vue';
import AppIcon from '../common/AppIcon.vue';

const props = defineProps({ modelValue: Boolean, title: { type: String, default: '' }, size: { type: String, default: 'md' } });
const emit = defineEmits(['update:modelValue']);
const close = () => emit('update:modelValue', false);
const sizeClass = computed(() => ({ sm: 'sm:max-w-sm', lg: 'sm:max-w-2xl', xl: 'sm:max-w-4xl' }[props.size] || 'sm:max-w-lg'));

// A modal on a phone owns the screen, so the page behind it must not scroll.
function lockScroll(locked) {
  document.body.style.overflow = locked ? 'hidden' : '';
}

function onKeydown(event) {
  if (event.key === 'Escape') close();
}

watch(() => props.modelValue, (open) => {
  lockScroll(open);

  if (open) window.addEventListener('keydown', onKeydown);
  else window.removeEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
  lockScroll(false);
  window.removeEventListener('keydown', onKeydown);
});
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .18s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
