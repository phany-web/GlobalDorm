<template>
    <div class="card card-hover card-sheen group relative overflow-hidden p-5 sm:p-5.5">
        <!-- 2026 Ambient glow aura behind the card's accent corner -->
        <div
            class="pointer-events-none absolute -right-6 -top-6 h-28 w-28 rounded-full blur-2xl opacity-40 transition-opacity duration-500 group-hover:opacity-80 dark:opacity-20 dark:group-hover:opacity-45"
            :class="glowClass"
        />

        <div class="relative z-10 flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400">
                    {{ tc(label) }}
                </p>

                <p class="mt-2.5 truncate text-2xl font-black tracking-tight text-slate-900 tabular-nums dark:text-white sm:text-[28px]">
                    {{ value }}
                </p>

                <p v-if="hint" class="mt-1.5 truncate text-xs font-medium text-slate-500 dark:text-slate-400">
                    {{ tc(hint) }}
                </p>
            </div>

            <div class="relative shrink-0">
                <!-- Subtle backlight halo behind icon chip -->
                <div
                    class="absolute inset-0 rounded-2xl blur-md opacity-25 transition-all duration-300 group-hover:scale-125 group-hover:opacity-60"
                    :class="glowClass"
                />
                <span
                    class="icon-chip shadow-xs transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3"
                    :class="tone"
                >
                    <component :is="icon" class="h-5 w-5" />
                </span>
            </div>
        </div>

        <div v-if="$slots.footer" class="relative z-10 mt-4 border-t border-slate-100/80 pt-3 dark:border-white/5">
            <slot name="footer" />
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { Sparkles } from '@lucide/vue';

/*
| One number on the overview: what it is, what it comes to, and a coloured
| chip with 2026 premium ambient radiance.
*/
const props = defineProps({
    label: { type: String, default: '' },
    value: { type: [String, Number], default: '—' },
    hint: { type: String, default: '' },
    icon: { type: [Object, Function], default: () => Sparkles },
    tone: { type: String, default: 'bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300' },
});

const label = computed(() => props.label);
const value = computed(() => props.value);

/** 'Still owed' arrives from the page; the dictionary turns it into Khmer. */
const { tc } = useLocale();

const glowClass = computed(() => {
    const t = props.tone || '';
    if (t.includes('emerald')) return 'bg-emerald-500';
    if (t.includes('rose')) return 'bg-rose-500';
    if (t.includes('amber')) return 'bg-amber-500';
    if (t.includes('sky')) return 'bg-sky-500';
    if (t.includes('violet')) return 'bg-violet-500';
    return 'bg-brand-500';
});
</script>
