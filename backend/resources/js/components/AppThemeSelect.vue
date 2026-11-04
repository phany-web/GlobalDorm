<template>
    <AppSelect
        :model-value="mode"
        class="input input-sm select h-9 w-auto max-w-[10rem] min-w-[6.5rem] py-0 text-xs font-semibold"
        :title="summary"
        :aria-label="summary"
        @change="choose"
    >
        <option v-for="option in options" :key="option.mode" :value="option.mode">
            {{ option.label }}
        </option>
    </AppSelect>
</template>

<script setup>
import { computed } from 'vue';

/*
| Light / dark / system, as a select list.
|
| It has been all three things by now. It began as a button that cycled through
| the three: the only way to learn what the next press did was to press it, and
| on a phone "this is dark because I chose dark" and "this is dark because the
| system is dark" looked exactly the same. Then it was a popover menu with a
| tick beside the mode in force. It is now the app's own select (AppSelect.vue)
| - the same dropdown the filters and the Add student form use - so the corner
| of every page answers the way the rest of the console does: a field that
| opens a list, keeps the chosen row ticked, and can be walked with the arrow
| keys, Home/End and Escape.
|
| The mode itself is still useTheme()'s (localStorage, applied before the first
| paint by the inline script in nuxt.config.ts) - this file is only the control.
| The field shows the mode in force; the list names all three, translated.
|
| It sits in the top bar from xl up and in the user menu below that, beside the
| language switch (see the note in AppTopbar.vue): a select is wider than the
| icon button it replaced, and at 1024px the bar still has a page title to show.
*/
const { mode, setMode } = useTheme();
const { tc } = useLocale();

const options = computed(() => [
    { mode: 'light', label: tc('Light') },
    { mode: 'dark', label: tc('Dark') },
    { mode: 'system', label: tc('System') },
]);

const current = computed(() => options.value.find((option) => option.mode === mode.value) || options.value[2]);

/** "Theme — Dark": what the field is, and what it says now. */
const summary = computed(() => `${tc('Theme')} — ${current.value.label}`);

function choose(next) {
    setMode(next);
}
</script>
