<template>
    <div class="relative" @focusout="onFocusOut" @keydown.esc="close(true)">
        <button
            ref="triggerRef"
            type="button"
            class="btn btn-ghost btn-icon"
            :title="summary"
            :aria-label="summary"
            aria-haspopup="listbox"
            :aria-expanded="open ? 'true' : 'false'"
            @click="open = !open"
            @keydown.down.prevent="openAt(0)"
            @keydown.up.prevent="openAt(-1)"
        >
            <component :is="current.icon" class="h-4.5 w-4.5" />
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <div
                v-if="open"
                ref="panelRef"
                class="absolute right-0 z-50 mt-2 w-44 origin-top-right rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-card-hover dark:border-white/10 dark:bg-surface-dark"
                role="listbox"
                :aria-label="tc('Theme')"
                @keydown.down.prevent="moveFocus(1)"
                @keydown.up.prevent="moveFocus(-1)"
                @keydown.home.prevent="focusRow(0)"
                @keydown.end.prevent="focusRow(-1)"
            >
                <button
                    v-for="option in options"
                    :key="option.mode"
                    type="button"
                    role="option"
                    :aria-selected="mode === option.mode ? 'true' : 'false'"
                    class="nav-link w-full text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10"
                    @click="choose(option.mode)"
                >
                    <component :is="option.icon" class="h-4 w-4 shrink-0 text-slate-400" />
                    {{ option.label }}
                    <Check
                        v-if="mode === option.mode"
                        class="ml-auto h-4 w-4 shrink-0 text-brand-600 dark:text-brand-300"
                    />
                </button>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { Check, Monitor, Moon, Sun } from '@lucide/vue';

/*
| Light / dark / system, as a list you can read before you pick.
|
| It used to be a button that cycled through the three: the only way to learn
| what the next press did was to press it, and on a phone "this is dark because
| I chose dark" and "this is dark because the system is dark" looked exactly the
| same. A menu names all three, ticks the one in force, and lets the visitor go
| straight to the one they want.
|
| The mode itself is still useTheme()'s (localStorage, applied before the first
| paint by the inline script in nuxt.config.ts) - this file is only the control.
| The icon on the button shows the mode in force; the menu says it in words.
|
| Opening, ticking, the keyboard and closing are useDropdown()'s, the same
| behaviour the language switch next to it uses.
|
| It sits in the top bar from md up and in the user menu on a phone, beside the
| currency and language switches (see the note in AppTopbar.vue).
*/
const { mode, setMode } = useTheme();
const { tc } = useLocale();
const { open, triggerRef, panelRef, onFocusOut, close, focusRow, moveFocus, openAt } = useDropdown();

const options = computed(() => [
    { mode: 'light', icon: Sun, label: tc('Light') },
    { mode: 'dark', icon: Moon, label: tc('Dark') },
    { mode: 'system', icon: Monitor, label: tc('System') },
]);

const current = computed(() => options.value.find((option) => option.mode === mode.value) || options.value[2]);

/** "Theme — Dark": what the button opens, and what is showing now. */
const summary = computed(() => `${tc('Theme')} — ${current.value.label}`);

function choose(next) {
    setMode(next);
    close(true);
}
</script>
