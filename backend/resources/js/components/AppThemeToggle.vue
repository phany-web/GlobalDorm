<template>
    <button
        type="button"
        class="btn btn-ghost btn-icon"
        :title="label"
        :aria-label="label"
        @click="cycle"
    >
        <component :is="icon" class="h-4.5 w-4.5" />
    </button>
</template>

<script setup>
import { computed } from 'vue';
import { Monitor, Moon, Sun } from '@lucide/vue';

/*
| Light -> dark -> system -> light, the same three-way switch the operating
| systems use. The chosen mode is remembered by useTheme() and applied before
| the first paint (see the inline script in nuxt.config.ts).
*/
const { mode, cycle } = useTheme();

const parts = {
    light: { icon: Sun, label: 'Light — click for dark' },
    dark: { icon: Moon, label: 'Dark — click for the system setting' },
    system: { icon: Monitor, label: 'Following your system — click for light' },
};

const icon = computed(() => (parts[mode.value] || parts.system).icon);
const label = computed(() => (parts[mode.value] || parts.system).label);
</script>
