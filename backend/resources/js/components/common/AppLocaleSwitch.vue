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
            class="h-8 min-w-9 rounded-[10px] px-2 text-[11px] font-bold transition-colors"
            :class="
                locale === option.code
                    ? 'bg-white text-slate-900 shadow-sm dark:bg-surface-dark dark:text-white'
                    : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'
            "
            :aria-pressed="locale === option.code ? 'true' : 'false'"
            :lang="option.code"
            :title="option.name"
            @click="setLocale(option.code)"
        >
            {{ option.short }}
        </button>
    </div>
</template>

<script setup>
/*
| EN / ខ្មែរ
|
| Two letters, in the corner of every page: the console is read in English by
| the developer and in Khmer by the office, and nobody should have to sign out
| or hunt for a settings page to say which. The choice is remembered by
| useLocale() in localStorage, applied to <html lang>, and it re-renders every
| string that goes through t() without a reload.
|
| A segmented pair rather than a menu: there are two languages, so both are
| always on screen and the current one is the lit one. It sits in the top bar
| from md up and in the user menu on a phone, beside the currency and the theme
| switches - the same two places those live, for the same reason (see the note
| in AppTopbar.vue).
*/
const { locale, locales, setLocale, t } = useLocale();
</script>

