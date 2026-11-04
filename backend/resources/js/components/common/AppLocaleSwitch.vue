<template>
    <AppSelect
        :model-value="locale"
        class="input input-sm select h-9 w-auto py-0 text-xs font-semibold"
        :title="t('locale.switch')"
        :aria-label="`${t('locale.label')}: ${current.name}`"
        @change="choose"
    >
        <option v-for="option in options" :key="option.code" :value="option.code">
            {{ option.name }}
        </option>

        <!-- The flag and the letters of the language in force: the flag is
             recognised before the word is, and "EN" / "ខ្មែរ" says which one. -->
        <template #value="{ item }">
            <span class="flex items-center gap-1.5">
                <AppFlag :code="item?.value ?? locale" />
                <span :lang="item?.value ?? locale">{{ shortOf(item?.value ?? locale) }}</span>
            </span>
        </template>

        <template #option="{ item }">
            <AppFlag :code="item.value" />
        </template>
    </AppSelect>
</template>

<script setup>
import { computed } from 'vue';

/*
| Which language the console is read in: EN / ខ្មែរ
|
| The console is read in English by the developer and in Khmer by the office,
| and nobody should have to sign out or hunt for a settings page to say which.
| The choice is remembered by useLocale() in localStorage, applied to <html
| lang>, and it re-renders every string that goes through t() or tc() without a
| reload.
|
| It was a segmented pair, then a menu opened from the flag, then a text field
| reading "English" - and that last one spent the width of a word on the corner
| of every page while the language it was showing was already legible from a
| flag. So the flag is back on the field, with the two letters of the language
| in force beside it, and the control is still the app's own select
| (AppSelect.vue): a field that opens a list, keeps the chosen row ticked, and
| answers the arrow keys, Home/End, type-ahead and Escape.
|
| Each language is named in the language currently being read - "English" /
| "Khmer" in English, "អង់គ្លេស" / "ខ្មែរ" in Khmer - so a reader who cannot read
| Latin script still sees a word they recognise, on the field (its short form)
| and in the list (its full name).
|
| It sits in the top bar from md up and in the user menu below that, beside the
| theme switch - the same two places the currency lives, for the same reason
| (see the note in AppTopbar.vue). It is also on the sign-in card, the public
| header and the two signed-out links, so a visitor keeps their language on the
| way in and on the way out.
*/
const { locale, locales, setLocale, t } = useLocale();

/** The languages, each named in the language currently being read. */
const options = computed(() =>
    locales.map((option) => ({
        code: option.code,
        short: option.short,
        name: t(`locale.${option.code}`),
    })),
);

const current = computed(() => options.value.find((option) => option.code === locale.value) || options.value[0]);

/** 'EN' / 'ខ្មែរ' - what fits in a field beside a flag. */
const shortOf = (code) => options.value.find((option) => option.code === code)?.short ?? code;

function choose(code) {
    setLocale(code);
}
</script>
