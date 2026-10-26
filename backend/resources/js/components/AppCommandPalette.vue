<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="paletteOpen" class="fixed inset-0 z-[70] flex items-start justify-center p-4 sm:pt-24" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="closePalette" />

                <div class="relative w-full max-w-lg animate-pop overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card-hover dark:border-white/10 dark:bg-surface-dark">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-4 dark:border-white/5">
                        <Search class="h-4 w-4 shrink-0 text-slate-400" />
                        <input
                            ref="input"
                            v-model="term"
                            type="text"
                            class="w-full border-0 bg-transparent py-3.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none dark:text-slate-100"
                            placeholder="Search the dashboard…"
                            aria-label="Search the dashboard"
                            @keydown.down.prevent="move(1)"
                            @keydown.up.prevent="move(-1)"
                            @keydown.enter.prevent="run(matched[active])"
                            @keydown.esc.prevent="closePalette"
                        />
                        <kbd class="rounded border border-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 dark:border-white/10">Esc</kbd>
                    </div>

                    <ul class="scrollbar-thin max-h-80 overflow-y-auto p-1.5">
                        <li v-for="(item, index) in matched" :key="item.to">
                            <button
                                type="button"
                                class="nav-link w-full text-left"
                                :class="index === active ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-200' : 'text-slate-600 dark:text-slate-300'"
                                @mouseenter="active = index"
                                @click="run(item)"
                            >
                                <component :is="item.icon" class="h-4 w-4 shrink-0 opacity-70" />
                                <span class="flex-1 truncate">{{ item.label }}</span>
                                <span class="text-[11px] text-slate-400">{{ item.group }}</span>
                            </button>
                        </li>

                        <li v-if="!matched.length" class="px-4 py-8 text-center text-xs text-slate-400">
                            Nothing matches “{{ term }}”.
                        </li>
                    </ul>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Search } from '@lucide/vue';
import { MENUS, ACCOUNT_MENU } from '~/utils/constants';
import { icon } from '~/utils/icons';

/*
| Ctrl+K / ⌘K - the keyboard way around the dashboard.
|
| It only ever lists the pages the signed-in role actually has (the same MENUS
| the sidebar reads), so it can never lead a student to the office's settings.
*/
const auth = useAuthStore();
const { paletteOpen, closePalette, togglePalette } = useLayout();

const term = ref('');
const active = ref(0);
const input = ref(null);

/** Everything this role may open, with the icon already resolved. */
const commands = computed(() => [
    ...(MENUS[auth.role] || []).map((item) => ({ ...item, icon: icon(item.icon), group: 'Workspace' })),
    ...ACCOUNT_MENU.map((item) => ({ ...item, icon: icon(item.icon), group: 'Account' })),
]);

const matched = computed(() => {
    const needle = term.value.trim().toLowerCase();
    if (!needle) return commands.value;

    return commands.value.filter((item) => item.label.toLowerCase().includes(needle));
});

// The highlighted row stays inside the list, whatever the search does.
watch(matched, () => {
    active.value = 0;
});

// Opening it starts from a clean slate and puts the cursor where it belongs.
watch(paletteOpen, async (open) => {
    if (!open) return;

    term.value = '';
    active.value = 0;
    await nextTick();
    input.value?.focus();
});

function move(step) {
    const length = matched.value.length;
    if (!length) return;
    active.value = (active.value + step + length) % length;
}

function run(item) {
    if (!item) return;
    closePalette();
    navigateTo(item.to);
}

/** ⌘K / Ctrl+K anywhere in the dashboard; Escape closes it from anywhere. */
function onKeydown(event) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        togglePalette();
        return;
    }

    if (event.key === 'Escape' && paletteOpen.value) closePalette();
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>
