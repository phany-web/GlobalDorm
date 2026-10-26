<template>
    <div
        class="pointer-events-none fixed top-4 right-4 z-[9999] flex flex-col items-end gap-2.5 max-w-[calc(100vw-2rem)] sm:max-w-md"
        aria-live="polite"
    >
        <TransitionGroup
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-x-12 opacity-0 scale-95"
            enter-to-class="translate-x-0 opacity-100 scale-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 translate-x-0 scale-100"
            leave-to-class="translate-x-12 opacity-0 scale-95"
            move-class="transition duration-200"
        >
            <div
                v-for="item in items"
                :key="item.id"
                class="pointer-events-auto relative w-full sm:w-96 overflow-hidden rounded-2xl border bg-white/95 dark:bg-ink-900/95 backdrop-blur-md p-4 shadow-xl transition-all"
                :class="tones[item.type] || tones.info"
            >
                <div class="flex items-start gap-3">
                    <component
                        :is="icons[item.type] || icons.info"
                        class="mt-0.5 h-5 w-5 shrink-0"
                        :class="iconColors[item.type] || iconColors.info"
                    />

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-bold text-slate-900 dark:text-white">{{ item.title }}</p>
                        <p v-if="item.message" class="mt-0.5 text-xs leading-relaxed break-words text-slate-600 dark:text-slate-300">
                            {{ item.message }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="btn btn-ghost btn-sm -mt-1 -mr-1 text-slate-400 hover:text-slate-700 dark:hover:text-white"
                        aria-label="Dismiss"
                        @click="dismiss(item.id)"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>

                <!-- 2-Second Visual Countdown Progress Bar -->
                <div class="absolute bottom-0 left-0 right-0 h-0.5 bg-slate-100 dark:bg-white/5 overflow-hidden">
                    <div
                        class="h-full toast-progress"
                        :class="progressColors[item.type] || progressColors.info"
                        :style="{ animationDuration: `${item.timeout || 2000}ms` }"
                    />
                </div>
            </div>
        </TransitionGroup>
    </div>
</template>

<script setup>
import { CheckCircle2, Info, TriangleAlert, X } from '@lucide/vue';

/*
| Where toasts are drawn: positioned at top-right corner with 2s auto-dismiss.
*/
const { items, dismiss } = useToast();

const icons = {
    success: CheckCircle2,
    error: TriangleAlert,
    warning: TriangleAlert,
    info: Info,
};

const iconColors = {
    success: 'text-emerald-500',
    error: 'text-rose-500',
    warning: 'text-amber-500',
    info: 'text-brand-500',
};

const tones = {
    success: 'border-emerald-500/30 shadow-emerald-500/10',
    error: 'border-rose-500/30 shadow-rose-500/10',
    warning: 'border-amber-500/30 shadow-amber-500/10',
    info: 'border-brand-500/30 shadow-brand-500/10',
};

const progressColors = {
    success: 'bg-emerald-500',
    error: 'bg-rose-500',
    warning: 'bg-amber-500',
    info: 'bg-brand-500',
};
</script>

<style scoped>
@keyframes toastProgress {
    from {
        width: 100%;
    }
    to {
        width: 0%;
    }
}
.toast-progress {
    animation-name: toastProgress;
    animation-timing-function: linear;
    animation-fill-mode: forwards;
}
</style>
