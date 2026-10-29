<template>
    <span class="badge" :class="`badge-${tone}`">
        <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="dotTone" />
        <slot>{{ text }}</slot>
    </span>
</template>

<script setup>
import { computed } from 'vue';
import { humanise, statusTone } from '~/utils/constants';

/*
| A status, a priority or a role, in the colour it is always drawn in.
| The colour table lives in utils/constants.js, so `paid` is the same green
| on the dashboard, in a table and in a filter chip.
*/
const props = defineProps({
    status: { type: [String, Number, Boolean], default: '' },
    /** Override the table when the value is not a status ('admin', 'urgent'). */
    label: { type: String, default: '' },
    tone: { type: String, default: '' },
});

const tone = computed(() => props.tone || statusTone(props.status));
/* 'Paid', 'Pending', 'Super admin' - the words the tables and filters pass in. */
const { tc } = useLocale();
const text = computed(() => tc(props.label || humanise(props.status)));

const dotTone = computed(() => {
    const t = tone.value;
    if (t === 'emerald') return 'bg-emerald-500 shadow-xs shadow-emerald-500/50';
    if (t === 'amber') return 'bg-amber-500 shadow-xs shadow-amber-500/50';
    if (t === 'rose') return 'bg-rose-500 shadow-xs shadow-rose-500/50';
    if (t === 'sky') return 'bg-sky-500 shadow-xs shadow-sky-500/50';
    if (t === 'violet') return 'bg-violet-500 shadow-xs shadow-violet-500/50';
    return 'bg-slate-400';
});
</script>
