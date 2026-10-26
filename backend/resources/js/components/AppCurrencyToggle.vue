<template>
    <button
        type="button"
        class="btn btn-secondary btn-sm"
        :title="`Money is shown in ${displayCurrency === 'KHR' ? 'Cambodian riel' : 'US dollars'} — click for the other (1 USD = ${number(khrRate)}៛)`"
        @click="toggleCurrency"
    >
        <Coins class="h-4 w-4 text-slate-400" />
        <span class="tabular-nums">{{ displayCurrency }}</span>
    </button>
</template>

<script setup>
import { Coins } from '@lucide/vue';

/*
| USD <-> KHR.
|
| Everything is stored in dollars; this switches what the pages *read*, and it
| is the visitor's own preference (remembered in localStorage, see
| useSettings), not a setting for the whole dorm.
*/
const { displayCurrency, toggleCurrency, khrRate } = useSettings();
const { number } = useFormat();
</script>
