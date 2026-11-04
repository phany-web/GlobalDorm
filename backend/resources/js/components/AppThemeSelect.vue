<template>
    <AppSelect
        :model-value="mode"
        class="input input-sm select h-9 w-auto py-0 text-xs font-semibold"
        :title="summary"
        :aria-label="summary"
        @change="choose"
    >
        <option v-for="option in options" :key="option.mode" :value="option.mode">
            {{ option.label }}
        </option>

        <!-- The field is the mode in force, drawn: a sun, a moon, or a screen.
             The list beside it still names all three in words. -->
        <template #value="{ item }">
            <span class="flex items-center justify-center">
                <component :is="iconOf(item?.value)" class="h-4 w-4" />
            </span>
        </template>

        <template #option="{ item }">
            <component :is="iconOf(item.value)" class="h-4 w-4 shrink-0 text-slate-400" />
        </template>
    </AppSelect>
</template>

<script setup>
import { computed } from 'vue';
import { Monitor, Moon, Sun } from '@lucide/vue';

/*
| Light / dark / system, as a list you can read before you pick - opened from one
| icon.
|
| It has been all three things by now. It began as a button that cycled through
| the three: the only way to learn what the next press did was to press it, and
| on a phone "this is dark because I chose dark" and "this is dark because the
| system is dark" looked exactly the same. Then it was a popover menu with a
| tick beside the mode in force, opened from an icon. Then a text field, so the
| corner answered the way the filters do - but the words cost the top bar a
| width it does not have, and "Light" beside "English" read as two labels
| instead of two controls.
|
| So it is a menu again, and the menu is the app's own select (AppSelect.vue) -
| the same dropdown the filters and the Add student form use, with its rows,
| ticks, arrow keys, Home/End, type-ahead and Escape. Only the closed field is
| an icon: the sun for light, the moon for dark, a screen for system. The list
| names all three, translated, each with the same icon, so nothing is guessed
| from a picture alone - and the field's own label for a screen reader is still
| "Theme — Dark".
|
| The mode itself is still useTheme()'s (localStorage, applied before the first
| paint by the inline script in nuxt.config.ts) - this file is only the control.
|
| It sits in the top bar from md up and in the user menu below that, beside the
| language switch (see the note in AppTopbar.vue) - one icon fits where a word
| did not.
*/
const { mode, setMode } = useTheme();
const { tc } = useLocale();

/**
 * One icon per mode, in a plain object rather than in the reactive list below:
 * a component held in state would be walked by Vue's reactivity for no reason.
 */
const ICONS = { light: Sun, dark: Moon, system: Monitor };

const iconOf = (value) => ICONS[value] || Monitor;

const options = computed(() => [
    { mode: 'light', label: tc('Light') },
    { mode: 'dark', label: tc('Dark') },
    { mode: 'system', label: tc('System') },
]);

const current = computed(() => options.value.find((option) => option.mode === mode.value) || options.value[2]);

/** "Theme — Dark": what the field opens, and what is showing now. */
const summary = computed(() => `${tc('Theme')} — ${current.value.label}`);

function choose(next) {
    setMode(next);
}
</script>
