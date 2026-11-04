<template>
    <div v-if="items.length">
        <!-- The whole set at a glance: every picture the student gave us. -->
        <ul class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
            <li v-for="(photo, position) in items" :key="photo.key">
                <button
                    type="button"
                    class="group block w-full overflow-hidden rounded-xl border border-slate-200/80 bg-slate-50 text-left transition-colors hover:border-brand-300 focus:border-brand-400 focus:ring-4 focus:ring-brand-500/15 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:hover:border-brand-400/60"
                    :aria-label="`${photo.label} — ${tc('Open the photo')}`"
                    @click="show(position)"
                >
                    <img
                        :src="photo.src"
                        :alt="photo.label"
                        loading="lazy"
                        decoding="async"
                        class="h-24 w-full bg-slate-100 object-cover transition-transform duration-300 group-hover:scale-[1.03] sm:h-28 dark:bg-white/5"
                    />
                    <span class="block truncate px-2 py-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                        {{ photo.label }}
                    </span>
                </button>
            </li>
        </ul>

        <!-- One picture, as big as the screen allows, with the rest one tap away. -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="opacity-0"
                leave-active-class="transition duration-100 ease-in"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="current"
                    class="fixed inset-0 z-[80] flex flex-col overscroll-contain bg-slate-950/95 backdrop-blur-sm"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="current.label"
                    @wheel.prevent
                >
                    <div class="flex shrink-0 items-center gap-2 px-3 py-2.5 sm:px-4">
                        <p class="min-w-0 flex-1 truncate text-xs font-semibold text-white/85">
                            {{ current.label }}
                            <span v-if="items.length > 1" class="ml-1 font-mono text-[11px] text-white/50">
                                {{ index + 1 }} / {{ items.length }}
                            </span>
                        </p>

                        <a
                            :href="current.src"
                            target="_blank"
                            rel="noopener"
                            class="btn btn-ghost btn-icon h-11 w-11 text-white/80 hover:bg-white/10 hover:text-white"
                            :aria-label="tc('Open the photo in a new tab')"
                            :title="tc('Open the photo in a new tab')"
                        >
                            <ExternalLink class="h-4.5 w-4.5" />
                        </a>

                        <button
                            type="button"
                            class="btn btn-ghost btn-icon h-11 w-11 text-white/80 hover:bg-white/10 hover:text-white"
                            :aria-label="tc('Close')"
                            :title="tc('Close')"
                            @click="close"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 pb-3 sm:px-4 sm:pb-5" @click.self="close">
                        <img
                            :src="current.src"
                            :alt="current.label"
                            class="max-h-full max-w-full rounded-xl object-contain shadow-2xl"
                        />

                        <button
                            v-if="items.length > 1"
                            type="button"
                            class="btn btn-ghost btn-icon absolute left-1 h-11 w-11 text-white/80 hover:bg-white/10 hover:text-white sm:left-3"
                            :aria-label="tc('Previous')"
                            :title="tc('Previous')"
                            @click.stop="step(-1)"
                        >
                            <ChevronLeft class="h-6 w-6" />
                        </button>

                        <button
                            v-if="items.length > 1"
                            type="button"
                            class="btn btn-ghost btn-icon absolute right-1 h-11 w-11 text-white/80 hover:bg-white/10 hover:text-white sm:right-3"
                            :aria-label="tc('Next')"
                            :title="tc('Next')"
                            @click.stop="step(1)"
                        >
                            <ChevronRight class="h-6 w-6" />
                        </button>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { ChevronLeft, ChevronRight, ExternalLink, X } from '@lucide/vue';

/*
|--------------------------------------------------------------------------
| Every picture on a record, at a size the office can actually read
|--------------------------------------------------------------------------
| A student hands over five photographs when they register - themselves, both
| sides of their identity card, the vehicle they keep in the shed and its
| plate - and the office has to be able to look at them: to say the card is the
| person in front of them, to check the bike at the gate.
|
| A line reading "Two on file" answers nothing. This draws the pictures, and
| one tap opens the one being looked at across the whole screen, with the rest
| a tap or an arrow key away and the original a link away (a 2000px photo
| squeezed into a 96px tile is not evidence of anything).
|
| `photos` is `[{ label, url }]`, in the order they should be read. A url may
| be the API's own value - a Cloudinary address or a path on its public disk -
| because mediaUrl() joins the second and leaves the first alone; a label is a
| sentence, so it goes through tc() and reads in Khmer when the console is read
| in Khmer. An entry with no url is skipped, so a caller can hand over all five
| slots and let the empty ones fall out.
|
| AppModal is not used for the viewer on purpose: that is a card with a header
| and a footer, and a photograph wants the whole screen and nothing else.
*/
const props = defineProps({
    /** `[{ label: 'Identity card, front', url: '…' }]` - empty ones are skipped. */
    photos: { type: Array, default: () => [] },
});

const { tc } = useLocale();
const { mediaUrl } = useFormat();

const items = computed(() =>
    (props.photos || [])
        .filter((photo) => photo && photo.url)
        .map((photo, position) => ({
            key: `${position}-${photo.label}`,
            label: tc(photo.label),
            src: mediaUrl(photo.url),
        })),
);

/** Which picture is open across the screen; -1 when none is. */
const index = ref(-1);

const current = computed(() => (index.value >= 0 ? items.value[index.value] : null));

function show(position) {
    index.value = position;
}

function close() {
    index.value = -1;
}

/** Round the set, so the last picture leads back to the first. */
function step(by) {
    const total = items.value.length;
    if (!total) return;

    index.value = (index.value + by + total) % total;
}

function onKeydown(event) {
    if (event.key === 'Escape') close();
    else if (event.key === 'ArrowRight') step(1);
    else if (event.key === 'ArrowLeft') step(-1);
}

/* The arrows and Escape only belong to the screen while a picture is open. */
watch(index, (open) => {
    if (!import.meta.client) return;

    if (open >= 0) window.addEventListener('keydown', onKeydown);
    else window.removeEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    if (!import.meta.client) return;

    window.removeEventListener('keydown', onKeydown);
});
</script>
