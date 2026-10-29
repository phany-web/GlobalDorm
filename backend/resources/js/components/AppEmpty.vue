<template>
    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
        <span class="icon-chip mb-4 bg-slate-100 text-slate-400 dark:bg-white/5 dark:text-slate-500">
            <component :is="icon" class="h-5 w-5" />
        </span>

        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ tc(title) }}</p>
        <p v-if="message" class="mt-1 max-w-sm text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ tc(message) }}</p>

        <div v-if="$slots.action" class="mt-5">
            <slot name="action" />
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { Info } from '@lucide/vue';

/*
| "Nothing here yet" - with a reason, and a way out when there is one.
*/
const props = defineProps({
    title: { type: String, default: 'Nothing here yet' },
    message: { type: String, default: '' },
    /*
    | A @lucide/vue icon is a *function* (a small functional component), and Vue
    | calls a function default as a factory - `default: Info` would run the icon
    | with no render context and throw. Wrapping it in an arrow function hands
    | the component back instead of calling it.
    */
    icon: { type: [Object, Function], default: () => Info },
});

/** The title and the reason are English props from the page. */
const { tc } = useLocale();
</script>
