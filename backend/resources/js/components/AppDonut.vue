<template>
    <div class="flex flex-col items-center gap-5 sm:flex-row sm:gap-6">
        <!-- The ring itself: one stroked circle per segment, each offset to
             start where the previous one stopped. -->
        <div class="relative shrink-0" :style="{ width: `${size}px`, height: `${size}px` }">
            <svg class="h-full w-full -rotate-90" viewBox="0 0 100 100" role="img" :aria-label="ariaLabel">
                <circle
                    cx="50"
                    cy="50"
                    :r="radius"
                    fill="none"
                    :stroke-width="thickness"
                    class="stroke-slate-100 dark:stroke-white/5"
                />

                <circle
                    v-for="(arc, index) in arcs"
                    :key="`${arc.label}-${index}`"
                    cx="50"
                    cy="50"
                    :r="radius"
                    fill="none"
                    stroke="currentColor"
                    :stroke-width="thickness"
                    class="chart-arc"
                    :class="[arc.tone, dimmed(arc.src)]"
                    :stroke-dasharray="dash(arc)"
                    :stroke-dashoffset="-arc.offset"
                    :style="{ transitionDelay: `${arcDelay(index)}ms` }"
                    @mouseenter="active = arc.src"
                    @mouseleave="active = null"
                >
                    <title>{{ arc.label }}: {{ arc.display }}</title>
                </circle>
            </svg>

            <!-- The middle lands after the ring around it. -->
            <div
                class="absolute inset-0 flex flex-col items-center justify-center px-6 text-center transition duration-500 ease-out"
                :class="drawn ? 'scale-100 opacity-100' : 'scale-90 opacity-0'"
                :style="{ transitionDelay: `${centreDelay}ms` }"
            >
                <p class="text-xl font-extrabold tracking-tight text-slate-900 tabular-nums dark:text-white">
                    {{ centerValue }}
                </p>
                <p v-if="centerLabel" class="mt-0.5 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                    {{ centerLabel }}
                </p>
            </div>
        </div>

        <!-- The key. A segment worth nothing is still listed, so "overdue: 0"
             reads as a fact rather than a missing row. Pointing at a row (or at
             the ring itself) keeps that colour bright and lets the others go
             quiet, so a share is easy to find. -->
        <ul v-if="total" class="w-full min-w-0 space-y-2.5" @mouseleave="active = null">
            <li
                v-for="(arc, index) in legend"
                :key="`${arc.label}-${index}`"
                class="transition-all duration-500 ease-out"
                :class="drawn ? 'translate-x-0 opacity-100' : 'translate-x-3 opacity-0'"
                :style="{ transitionDelay: `${keyDelay(index)}ms` }"
                @mouseenter="active = index"
            >
                <span class="flex items-center gap-2.5 transition-opacity duration-200" :class="dimmed(index)">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-current" :class="arc.tone" />

                    <span class="min-w-0 flex-1 truncate text-sm text-slate-600 dark:text-slate-300">
                        {{ arc.label }}
                    </span>

                    <span class="shrink-0 text-sm font-semibold text-slate-800 tabular-nums dark:text-slate-100">
                        {{ arc.display }}
                    </span>

                    <span class="w-9 shrink-0 text-right text-xs text-slate-400 tabular-nums">
                        {{ percent(arc.share) }}
                    </span>
                </span>
            </li>
        </ul>

        <p v-else class="text-sm text-slate-500 dark:text-slate-400">{{ emptyMessage }}</p>
    </div>
</template>

<script setup>
/*
|--------------------------------------------------------------------------
| A ring, and the key beside it
|--------------------------------------------------------------------------
| "How full is the dorm?", "how many invoices are still open?" - one look, no
| table. A segment's colour is a Tailwind *text* class (`text-emerald-500`)
| painted through `currentColor`, so the arc, the dot in the key and dark mode
| all follow the one token:
|
|   <AppDonut :segments="[{ label: 'Paid', value: 12, tone: 'text-emerald-500' }]" />
|
| The geometry: the circumference is the whole, so a segment's dash is its
| share of it and its `dashoffset` is everything drawn before it. Segments
| worth zero stay in the key but are never stroked.
|
| The ring draws itself on the way in, one slice at a time, unless `animated`
| is turned off - which is what printing a report wants.
*/
const props = defineProps({
    /** [{ label, value, tone }] - `tone` is a text colour class, not a fill. */
    segments: { type: Array, default: () => [] },
    /** How big the ring is drawn, in pixels on screen. */
    size: { type: Number, default: 168 },
    /** How thick the band is, in the 100x100 space the SVG is drawn in. */
    thickness: { type: Number, default: 15 },
    /** The gap between two segments, in that same space. */
    gap: { type: Number, default: 1.4 },
    /** The big line in the middle - the total, or a headline percentage. */
    centerValue: { type: [String, Number], default: '' },
    centerLabel: { type: String, default: '' },
    /** How a value is written, in the middle and in the key. */
    format: { type: Function, default: null },
    /** False draws the ring already complete - for print, and for tests. */
    animated: { type: Boolean, default: true },
    emptyMessage: { type: String, default: 'Nothing recorded yet.' },
});

const radius = computed(() => 50 - props.thickness / 2);
const circumference = computed(() => 2 * Math.PI * radius.value);

/*
 * A ring is drawn, not placed. It renders closed and the segments arrive two
 * frames later: the browser has painted the flat state by then, so it has
 * something to animate *from* - one frame is not always enough when the card
 * is mounted in the same tick. Anyone who asked for less motion sees the ring
 * already whole; main.css cancels the transitions and their delays.
 */
const drawn = ref(!props.animated);

onMounted(() => {
    if (!props.animated) return;

    requestAnimationFrame(() => requestAnimationFrame(() => (drawn.value = true)));
});

watch(
    () => props.animated,
    (on) => {
        if (!on) drawn.value = true;
    },
);

/** The segment being pointed at, whether from the ring or from the key. */
const active = ref(null);

// The same `percent()` every other page writes a share with - taken here rather
// than in the template, where only what `setup` returns can be reached.
const { percent } = useFormat();

/** The caller's formatter, or a plain whole number when none was handed in. */
function write(value) {
    if (props.format) return props.format(value);

    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Number(value) || 0);
}

const total = computed(() => props.segments.reduce((sum, segment) => sum + (Number(segment.value) || 0), 0));

/** Only the segments with something in them take a slice of the ring. */
const drawable = computed(() =>
    props.segments
        .map((segment, index) => ({ segment, index }))
        .filter((entry) => Number(entry.segment.value) > 0),
);

/** The ring: one entry per segment that has a value, in the order handed in. */
const arcs = computed(() => {
    if (!total.value) return [];

    const gap = drawable.value.length > 1 ? props.gap : 0;
    let walked = 0;

    return drawable.value.map(({ segment, index }) => {
        const value = Number(segment.value) || 0;
        const share = value / total.value;
        const full = share * circumference.value;

        // A thin slice must stay visible, so the gap never eats all of it.
        const arc = {
            // Which segment this was handed in as, so the key can point back.
            src: index,
            label: segment.label,
            value,
            tone: segment.tone || 'text-brand-500',
            share: share * 100,
            display: write(value),
            length: Math.max(full - gap, full * 0.35),
            offset: walked,
        };

        walked += full;

        return arc;
    });
});

/**
 * The dash pattern as drawn: the segment, then the rest of the ring. Flat
 * while the ring is still closed, so `stroke-dasharray` has somewhere to
 * travel from - the offset is set at once, so a segment grows out of its own
 * start rather than sliding around the ring.
 */
function dash(arc) {
    const length = drawn.value ? arc.length : 0;

    return `${length} ${circumference.value - length}`;
}

/** A segment's turn: the ring sweeps one slice at a time, it does not flash. */
function arcDelay(index) {
    return index * 90;
}

/** The key follows the ring, a row at a time. */
function keyDelay(index) {
    return 140 + index * 60;
}

/** The middle joins in once the ring that surrounds it has finished. */
const centreDelay = computed(() => drawable.value.length * 90 + 120);

/** Everything but the share being pointed at steps back. */
function dimmed(index) {
    return active.value === null || active.value === index ? '' : 'opacity-40';
}

/** Read out in place of the ring, for anyone who cannot see it. */
const ariaLabel = computed(() => {
    const read = props.segments.map((segment) => `${segment.label} ${write(segment.value)}`);

    return read.length ? `${props.centerLabel || 'Breakdown'}: ${read.join(', ')}` : 'Nothing recorded yet.';
});

/** The same entries - shares and all - whether or not they were drawn. */
const legend = computed(() =>
    props.segments.map((segment) => {
        const value = Number(segment.value) || 0;

        return {
            label: segment.label,
            value,
            tone: segment.tone || 'text-brand-500',
            share: total.value ? (value / total.value) * 100 : 0,
            display: write(value),
        };
    }),
);
</script>
