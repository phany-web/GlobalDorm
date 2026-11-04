<template>
    <AppSelect
        :model-value="locale"
        class="input input-sm select h-9 w-auto max-w-[10rem] min-w-[6.5rem] py-0 text-xs font-semibold"
        :title="t('locale.switch')"
        :aria-label="`${t('locale.label')}: ${current.name}`"
        @change="choose"
    >
        <option v-for="option in options" :key="option.code" :value="option.code">
            {{ option.name }}
        </option>
    </AppSelect>
</template>

<script setup>
import { computed } from 'vue';

/*
| Which language the console is read in: English / ខ្មែរ
|
| The console is read in English by the developer and in Khmer by the office,
| and nobody should have to sign out or hunt for a settings page to say which.
| The choice is remembered by useLocale() in localStorage, applied to <html
| lang>, and it re-renders every string that goes through t() or tc() without a
| reload.
|
| It was a segmented pair, then a popover menu with a flag on each row, and now
| it is the app's own select (AppSelect.vue): a field in the corner of the page
| that opens the two languages and keeps the one in force ticked. That is what
| the rest of the console asks its visitors to do - the filters, the register
| form - and a field that opens a list is the one control every thumb and every
| screen reader already knows.
|
| Each language is named in the language currently being read - "English" /
| "Khmer" in English, "អង់គ្លេស" / "ខ្មែរ" in Khmer - so a reader who cannot read
| Latin script still sees a word they recognise.
|
| It sits in the top bar from xl up and in the user menu below that, beside the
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
        name: t(`locale.${option.code}`),
    })),
);

const current = computed(() => options.value.find((option) => option.code === locale.value) || options.value[0]);

function choose(code) {
    setLocale(code);
}
</script>
