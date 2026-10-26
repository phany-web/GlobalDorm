<template>
    <div>
        <!-- What the colours mean. Given away when there is nothing to draw. -->
        <div v-if="total" class="mb-4 flex flex-wrap items-center justify-end gap-4">
            <span
                v-for="(serie, serieIndex) in series"
                :key="serie.name"
                class="flex animate-fade items-center gap-2 text-xs text-slate-500 dark:text-slate-400"
                :style="{ animationDelay: `${serieIndex * 60}ms` }"
            >
                <span class="h-2.5 w-2.5 rounded-full" :class="serie.tone" />
                {{ serie.name }}
            </span>
        </div>

        <div class="flex gap-3">
            <!-- The value axis: four steps from zero up to a rounded ceiling. -->
            <div
                class="flex shrink-0 flex-col justify-between text-right text-[11px] text-slate-400 tabular-nums"
                :style="{ height: `${height}px` }"
                aria-hidden="true"
            >
                <span v-for="tick in ticks" :key="tick">{{ axisWrite(tick) }}</span>
            </div>

            <div class="min-w-0 flex-1">
                <div class="relative" :style="{ height: `${height}px` }">
                    <!-- The grid the bars are read against. -->
                    <div class="absolute inset-0 flex flex-col justify-between" aria-hidden="true">
                        <span v-for="tick in ticks" :key="tick" class="h-px w-full bg-slate-100 dark:bg-white/5" />
                    </div>

                    <div class="absolute inset-0 flex items-end gap-1.5 sm:gap-3">
                        <div
                            v-for="(label, index) in labels"
                            :key="`${label}-${index}`"
                            class="group relative flex h-full min-w-0 flex-1 items-end justify-center gap-0.5 rounded-lg transition-colors duration-200 hover:bg-slate-50/70 sm:gap-1 dark:hover:bg-white/[0.04]"
                        >
                            <div
                                v-for="(serie, serieIndex) in series"
                                :key="serie.name"
                                class="chart-bar w-full max-w-4 rounded-t-md"
                                :class="serie.tone"
                                :style="{
                                    height: `${barHeight(serie.values[index])}%`,
                                    transitionDelay: `${barDelay(index, serieIndex)}ms`,
                                }"
                            >
                                <title>{{ `${label} · ${serie.name}: ${write(serie.values[index])}` }}</title>
                            </div>

                            <!-- The numbers, on hover: a short fade, so the exact
                                 figures arrive rather than blink into place. -->
                            <div
                                class="pointer-events-none invisible absolute bottom-full left-1/2 z-10 mb-2 -translate-x-1/2 translate-y-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 opacity-0 shadow-lg transition duration-150 ease-out group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 dark:border-white/10 dark:bg-ink-800"
                            >
                                <p class="text-[11px] font-semibold whitespace-nowrap text-slate-700 dark:text-slate-100">
                                    {{ label }}
                                </p>
                                <p
                                    v-for="serie in series"
                                    :key="serie.name"
                                    class="text-[11px] whitespace-nowrap text-slate-500 dark:text-slate-400"
                                >
                                    {{ serie.name }}: {{ write(serie.values[index]) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <p
                        v-if="!total"
                        class="absolute inset-0 flex items-center justify-center text-sm text-slate-500 dark:text-slate-400"
                    >
                        {{ emptyMessage }}
                    </p>
                </div>

                <!-- The months, under their own bars. -->
                <div class="mt-2 flex gap-1.5 sm:gap-3" aria-hidden="true">
                    <span
                        v-for="(label, index) in labels"
                        :key="`axis-${label}-${index}`"
                        class="min-w-0 flex-1 truncate text-center text-[11px] text-slate-400"
                    >
                        {{ label }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
/*
|--------------------------------------------------------------------------
| A column chart: one group of bars per label
|--------------------------------------------------------------------------
| "What was billed against what came in, month by month." Two series or more,
| drawn as columns over a grid rather than as a list of figures:
|
|   <AppBarChart
|       :labels="['May', 'Jun']"
|       :series="[{ name: 'Collected', values: [120, 340], tone: 'bg-emerald-500' }]"
|       :format="money"
|   />
|
| Bars are sized in plain CSS (a percentage of the plot's own height), so the
| chart stays sharp at any width, needs no measuring and moves in dark mode
| with the token it was handed. The axis is cut into a whole number of recognisable
| steps, and the exact figures appear on hover.
|
| The bars grow out of the axis on the way in, a month at a time, unless
| `animated` is turned off - which is what printing a report wants.
*/
const props = defineProps({
    /** One entry per group, written under its bars. */
    labels: { type: Array, default: () => [] },
    /** [{ name, values: [Number], tone }] - `tone` is a background colour class. */
    series: { type: Array, default: () => [] },
    /** The height of the plot itself, in pixels. */
    height: { type: Number, default: 200 },
    /** How a value is written in the tooltip: the exact figure. */
    format: { type: Function, default: null },
    /** How it is written on the axis, where a short figure reads better. */
    axisFormat: { type: Function, default: null },
    /** False draws the bars already at full height - for print, and for tests. */
    animated: { type: Boolean, default: true },
    emptyMessage: { type: String, default: 'Nothing to show for these months yet.' },
});

/** How many gaps the value axis is divided into. */
const STEPS = 4;

/*
 * Bars are grown, not placed. The chart renders flat, and the heights arrive
 * two frames later: the browser has painted height 0 by then, so it has
 * something to animate *from* - one frame is not always enough when the card
 * is mounted in the same tick. Anyone who asked for less motion sees them
 * already full; main.css cancels the transition and its delay.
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

/** Every value in every series, for the ceiling and the empty check. */
const numbers = computed(() =>
    props.series.flatMap((serie) => (serie.values || []).map((value) => Number(value) || 0)),
);

const total = computed(() => numbers.value.reduce((sum, value) => sum + value, 0));

/**
 * The top of the axis *and* the size of one step, both rounded to a figure a
 * reader recognises - 1, 2, 2.5 or 5 times a power of ten - so the five labels
 * come out as $0 / $1,000 / $2,000 and never as $625 or $1,875.
 */
const scale = computed(() => {
    const largest = numbers.value.reduce((most, value) => Math.max(most, value), 0);
    if (largest <= 0) return { ceiling: 1, step: 1 / STEPS };

    const rough = largest / STEPS;
    const power = 10 ** Math.floor(Math.log10(rough));
    const scaled = rough / power;
    const nice = scaled <= 1 ? 1 : scaled <= 2 ? 2 : scaled <= 2.5 ? 2.5 : scaled <= 5 ? 5 : 10;
    const step = nice * power;

    return { ceiling: step * STEPS, step };
});

const ceiling = computed(() => scale.value.ceiling);

/** Five lines, from the ceiling down to zero - the y axis, top to bottom. */
const ticks = computed(() =>
    Array.from({ length: STEPS + 1 }, (_, index) => ceiling.value - scale.value.step * index),
);

/** How tall one bar is, as a percentage of the plot. */
function share(value) {
    const number = Number(value) || 0;
    if (number <= 0) return 0;

    // Three decimals is well below one pixel at any sane card height, and it
    // keeps the inline style free of 54.754250000000006%.
    return Math.max((number / ceiling.value) * 100, 1.5).toFixed(3);
}

/** The height as drawn: flat on the axis until the chart has been grown. */
function barHeight(value) {
    return drawn.value ? share(value) : 0;
}

/**
 * Each month's bars come in a beat after the month before it, and the second
 * colour a beat after the first, so the six months are read left to right.
 */
function barDelay(index, serieIndex) {
    return index * 70 + serieIndex * 60;
}

/** The caller's formatter, or a plain figure with thousands marks. */
const write = (value) =>
    props.format ? props.format(value) : new Intl.NumberFormat('en-US').format(Number(value) || 0);

/** The axis labels: the caller's short form, or the tooltip's own figure. */
const axisWrite = (value) => (props.axisFormat ? props.axisFormat(value) : write(value));
</script>
