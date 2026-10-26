<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true">
                <!-- Backdrop -->
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="emit('close')" />

                <!-- Panel: a bottom sheet on a phone, a centred box from sm up -->
                <Transition
                    appear
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="translate-y-6 opacity-0 sm:translate-y-2"
                    leave-active-class="transition duration-150 ease-in"
                    leave-to-class="translate-y-6 opacity-0 sm:translate-y-2"
                >
                    <div
                        v-if="open"
                        class="card card-sheen relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-[28px] border border-slate-200/80 bg-white/95 shadow-2xl backdrop-blur-2xl sm:rounded-[28px] dark:border-white/10 dark:bg-slate-900/95"
                        :class="widths[size]"
                    >
                        <header v-if="title || $slots.header" class="flex items-start justify-between gap-4 border-b border-slate-100/90 px-6 py-4.5 dark:border-white/[0.06] bg-slate-50/40 dark:bg-white/[0.02]">
                            <div class="min-w-0">
                                <slot name="header">
                                    <h2 class="truncate text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-white">{{ title }}</h2>
                                    <p v-if="subtitle" class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ subtitle }}</p>
                                </slot>
                            </div>
                            <button type="button" class="btn btn-ghost btn-icon -mt-1 -mr-1 shrink-0" aria-label="Close" @click="emit('close')">
                                <X class="h-4.5 w-4.5" />
                            </button>
                        </header>

                        <div class="scrollbar-thin min-h-0 flex-1 overflow-y-auto px-6 py-5">
                            <slot />
                        </div>

                        <footer v-if="$slots.footer" class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-100/90 bg-slate-50/70 px-6 py-4 safe-bottom dark:border-white/[0.06] dark:bg-white/[0.03]">
                            <slot name="footer" />
                        </footer>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { onBeforeUnmount, watch } from 'vue';
import { X } from '@lucide/vue';

/*
| One dialog for the whole app: bottom sheet on a phone, centred box on a
| desktop, Escape and the backdrop close it, and the page behind cannot scroll
| while it is open.
*/
const props = defineProps({
    open: { type: Boolean, default: true },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    size: { type: String, default: 'md' },
});

const emit = defineEmits(['close']);

const widths = {
    sm: 'sm:max-w-md',
    md: 'sm:max-w-xl',
    lg: 'sm:max-w-3xl',
    xl: 'sm:max-w-5xl',
};

function onKeydown(event) {
    if (event.key === 'Escape') emit('close');
}

/** Lock the page behind the dialog, and listen for Escape while it is open. */
function bind(open) {
    if (!import.meta.client) return;

    document.body.classList.toggle('overflow-hidden', open);

    if (open) window.addEventListener('keydown', onKeydown);
    else window.removeEventListener('keydown', onKeydown);
}

watch(() => props.open, bind, { immediate: true });

onBeforeUnmount(() => {
    if (!import.meta.client) return;
    window.removeEventListener('keydown', onKeydown);
    document.body.classList.remove('overflow-hidden');
});
</script>
