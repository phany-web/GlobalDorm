<template>
    <div class="relative" @focusout="onFocusOut" @keydown.esc="close(true)">
        <button
            ref="triggerRef"
            type="button"
            class="btn btn-ghost h-8 gap-1.5 rounded-xl border border-slate-200/80 bg-slate-100/80 px-1.5 text-[11px] font-bold text-slate-700 sm:px-2 dark:border-white/10 dark:bg-white/5 dark:text-slate-200"
            :title="t('locale.switch')"
            :aria-label="`${t('locale.label')}: ${current.name}`"
            aria-haspopup="listbox"
            :aria-expanded="open ? 'true' : 'false'"
            @click="open = !open"
            @keydown.down.prevent="openAt(0)"
            @keydown.up.prevent="openAt(-1)"
        >
            <AppFlag :code="locale" />
            <span :lang="locale">{{ current.short }}</span>
            <ChevronDown class="h-3.5 w-3.5 shrink-0 text-slate-400" />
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
                :aria-label="t('locale.label')"
                @keydown.down.prevent="moveFocus(1)"
                @keydown.up.prevent="moveFocus(-1)"
                @keydown.home.prevent="focusRow(0)"
                @keydown.end.prevent="focusRow(-1)"
            >
                <button
                    v-for="option in options"
                    :key="option.code"
                    type="button"
                    role="option"
                    :aria-selected="locale === option.code ? 'true' : 'false'"
                    :lang="option.code"
                    class="nav-link w-full text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10"
                    @click="choose(option.code)"
                >
                    <AppFlag :code="option.code" />
                    {{ option.name }}
                    <Check
                        v-if="locale === option.code"
                        class="ml-auto h-4 w-4 shrink-0 text-brand-600 dark:text-brand-300"
                    />
                </button>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { Check, ChevronDown } from '@lucide/vue';

/*
| Which language the console is read in: EN / ខ្មែរ
|
| The console is read in English by the developer and in Khmer by the office,
| and nobody should have to sign out or hunt for a settings page to say which.
| The choice is remembered by useLocale() in localStorage, applied to <html
| lang>, and it re-renders every string that goes through t() without a reload.
|
| It was a segmented pair - both languages always on screen, one tap to change.
| It is now the same kind of menu as the theme switch beside it: the button
| carries the flag and the letters of the language in force, and the list holds
| both, each with its flag and a tick on the one in force.
|
| Why a menu: the pair had to hold two halves, Khmer and English, in a header
| row that is 320px wide on the narrowest phone, and one of the two buttons was
| always dead weight. One button and a list is smaller, and the rows say the
| language in words - 'English' / 'អង់គ្លេស' - where the pair only had room
| for 'EN'. The flag is recognised before the word is, by a student who reads
| Khmer and by a visitor who does not, so it stays on both the button and the
| rows (AppFlag draws them; the emoji for these two fall back to the letters
| "GB" and "KH" on Windows).
|
| Opening, ticking, the keyboard and closing are useDropdown()'s, the same
| behaviour the theme switch uses - so the two menus in the corner of a phone
| screen answer the same keys.
|
| It sits in the top bar from md up and in the user menu on a phone, beside the
| currency and theme controls - the same two places those live, for the same
| reason (see the note in AppTopbar.vue).
*/
const { locale, locales, setLocale, t } = useLocale();
const { open, triggerRef, panelRef, onFocusOut, close, focusRow, moveFocus, openAt } = useDropdown();

/** The languages, each named in the language currently being read. */
const options = computed(() =>
    locales.map((option) => ({
        code: option.code,
        short: option.short,
        name: t(`locale.${option.code}`),
    })),
);

const current = computed(() => options.value.find((option) => option.code === locale.value) || options.value[0]);

function choose(code) {
    setLocale(code);
    close(true);
}
</script>
