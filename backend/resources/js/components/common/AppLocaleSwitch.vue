<template>
    <div
        class="inline-flex items-center gap-0.5 rounded-xl border border-slate-200/80 bg-slate-100/80 p-0.5 dark:border-white/10 dark:bg-white/5"
        role="group"
        :aria-label="t('locale.label')"
        :title="t('locale.switch')"
    >
        <button
            v-for="option in locales"
            :key="option.code"
            type="button"
            class="flex h-8 items-center gap-1.5 rounded-[10px] px-1.5 text-[11px] font-bold transition-colors sm:px-2"
            :class="
                locale === option.code
                    ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white'
                    : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'
            "
            :aria-pressed="locale === option.code ? 'true' : 'false'"
            :aria-label="t(`locale.${option.code}`)"
            :lang="option.code"
            :title="t(`locale.${option.code}`)"
            @click="setLocale(option.code)"
        >
            <AppFlag :code="option.code" />

            <!-- The flag is the sign; the word is for whoever does not read the
                 flag, and it steps aside at 320px so the row still fits. -->
            <span class="hidden sm:inline">{{ option.short }}</span>
        </button>
    </div>
</template>

<script setup>
/*
| The flag and the two letters: EN / ខ្មែរ
|
| Two languages, in the corner of every page: the console is read in English by
| the developer and in Khmer by the office, and nobody should have to sign out
| or hunt for a settings page to say which. The choice is remembered by
| useLocale() in localStorage, applied to <html lang>, and it re-renders every
| string that goes through t() without a reload.
|
| A segmented pair rather than a menu: there are two languages, so both are
| always on screen and the current one is the lit one - one tap to change, no
| menu to open first. Each half carries its flag (AppFlag), because the flag is
| recognised before the word is by a student who reads Khmer and by a visitor
| who does not; the letters stay from sm up and drop on a phone, where the
| header row has to keep its width.
|
| It sits in the top bar from md up and in the user menu on a phone, beside the
| currency and theme controls - the same two places those live, for the same
| reason (see the note in AppTopbar.vue).
*/
const { locale, locales, setLocale, t } = useLocale();
</script>

