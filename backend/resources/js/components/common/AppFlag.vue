<template>
    <span
        class="inline-flex shrink-0 overflow-hidden rounded-[3px] ring-1 ring-black/10 dark:ring-white/25"
        aria-hidden="true"
    >
        <svg class="block h-3.5 w-5" viewBox="0 0 20 14" focusable="false">
            <!-- The Union Jack: the blue field, the two diagonals, then the two crosses. -->
            <g v-if="code === 'en'">
                <rect width="20" height="14" fill="#012169" />
                <path d="M0 0 20 14M20 0 0 14" stroke="#ffffff" stroke-width="4.4" />
                <path d="M0 0 20 14M20 0 0 14" stroke="#C8102E" stroke-width="1.6" />
                <rect x="7.4" width="5.2" height="14" fill="#ffffff" />
                <rect y="4.4" width="20" height="5.2" fill="#ffffff" />
                <rect x="8.5" width="3" height="14" fill="#C8102E" />
                <rect y="5.5" width="20" height="3" fill="#C8102E" />
            </g>

            <!-- Cambodia: the blue bands over and under a red field, Angkor Wat in white. -->
            <g v-else>
                <rect width="20" height="14" fill="#032EA1" />
                <rect y="3.5" width="20" height="7" fill="#E00025" />
                <g fill="#ffffff">
                    <path d="M10 4.3 11 8.6H9Z" />
                    <path d="M7.9 6 8.7 8.6H7.1Z" />
                    <path d="M12.1 6 12.9 8.6h-1.6Z" />
                    <rect x="6.9" y="8.6" width="6.2" height="0.8" rx="0.2" />
                </g>
            </g>
        </svg>
    </span>
</template>

<script setup>
/*
| The flag that says which language is being read.
|
| Drawn rather than typed. The flag emoji is two regional-indicator letters, and
| Windows - the machine this console is developed on - has no glyph for a pair,
| so it prints "GB" and "KH" beside each other and reads as a bug. Two SVG
| shapes also cost less than a PNG, stay sharp at any size, and pick up the ring
| that keeps a white flag legible in dark mode.
|
| It is drawn twice by AppLocaleSwitch: once in the closed field, beside the
| letters of the language in force, and once on each row of the list - a flag is
| recognised before the word is, by a student who reads Khmer and by a visitor
| who does not.
|
| Decorative on purpose: the field beside it already carries the language name
| for a screen reader, so this is hidden from one.
*/
defineProps({
    /** 'en' or 'km' - the same codes useLocale().LOCALES carries. */
    code: { type: String, required: true },
});
</script>
