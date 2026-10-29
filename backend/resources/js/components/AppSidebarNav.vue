<template>
    <div class="flex h-full min-h-0 flex-col" :class="collapsed ? 'items-center' : ''">
        <!-- Brand -->
        <div
            class="flex items-center gap-2.5 px-4 py-4 transition-all duration-300"
            :class="collapsed ? 'justify-center px-2' : ''"
        >
            <img
                src="/Logo/gsc-mark.png"
                alt="GSCDorm"
                class="h-9 w-9 shrink-0 rounded-xl bg-white object-contain p-0.5 ring-1 ring-white/10"
            />
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0 -translate-x-2"
                leave-active-class="transition duration-150 ease-in"
                leave-to-class="opacity-0 -translate-x-2"
            >
                <div v-if="!collapsed" class="min-w-0">
                    <p class="truncate text-sm font-extrabold tracking-tight text-white">GSCDorm</p>
                    <p class="truncate text-[11px] text-slate-400">{{ dormName }}</p>
                </div>
            </Transition>
        </div>

        <!-- Divider -->
        <div class="mx-3 border-t border-white/10" />

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto overflow-x-hidden py-3" style="scrollbar-width: none; -ms-overflow-style: none;">
            <!-- MAIN section -->
            <div v-if="!collapsed" class="px-4 pt-1 pb-1">
                <p class="text-[10px] font-bold tracking-[0.16em] text-slate-500 uppercase">{{ tc('Main') }}</p>
            </div>
            <ul class="space-y-0.5 px-2">
                <li v-for="item in mainItems" :key="item.to">
                    <component
                        :is="'NuxtLink'"
                        :to="item.to"
                        class="nav-link group relative"
                        :class="[
                            collapsed ? 'justify-center px-0 py-2.5' : '',
                            isActive(item.to)
                                ? 'bg-gradient-to-r from-brand-600/90 to-violet-600/80 text-white shadow-glow'
                                : 'text-slate-300 hover:bg-white/8 hover:text-white',
                        ]"
                        @click="emit('navigate')"
                    >
                        <component :is="icon(item.icon)" class="h-[18px] w-[18px] shrink-0" />
                        <Transition
                            enter-active-class="transition duration-200 ease-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition duration-100 ease-in"
                            leave-to-class="opacity-0"
                        >
                            <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                        </Transition>

                        <!-- Tooltip when collapsed -->
                        <span
                            v-if="collapsed"
                            class="pointer-events-none absolute left-full ml-3 z-50 whitespace-nowrap rounded-lg bg-slate-800 px-2.5 py-1.5 text-[12px] font-medium text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100"
                        >
                            {{ item.label }}
                        </span>
                    </component>
                </li>
            </ul>

            <!-- MANAGEMENT section -->
            <template v-if="managementItems.length">
                <div class="px-4 pt-4 pb-1">
                    <p v-if="!collapsed" class="text-[10px] font-bold tracking-[0.16em] text-slate-500 uppercase">{{ tc('Management') }}</p>
                    <div v-else class="mx-auto h-px w-5 bg-white/15" />
                </div>
                <ul class="space-y-0.5 px-2">
                    <li v-for="item in managementItems" :key="item.to">
                        <component
                            :is="'NuxtLink'"
                            :to="item.to"
                            class="nav-link group relative"
                            :class="[
                                collapsed ? 'justify-center px-0 py-2.5' : '',
                                isActive(item.to)
                                    ? 'bg-gradient-to-r from-brand-600/90 to-violet-600/80 text-white shadow-glow'
                                    : 'text-slate-300 hover:bg-white/8 hover:text-white',
                            ]"
                            @click="emit('navigate')"
                        >
                            <component :is="icon(item.icon)" class="h-[18px] w-[18px] shrink-0" />
                            <Transition
                                enter-active-class="transition duration-200 ease-out"
                                enter-from-class="opacity-0"
                                leave-active-class="transition duration-100 ease-in"
                                leave-to-class="opacity-0"
                            >
                                <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                            </Transition>
                            <span
                                v-if="collapsed"
                                class="pointer-events-none absolute left-full ml-3 z-50 whitespace-nowrap rounded-lg bg-slate-800 px-2.5 py-1.5 text-[12px] font-medium text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100"
                            >
                                {{ item.label }}
                            </span>
                        </component>
                    </li>
                </ul>
            </template>

            <!-- COMMUNICATION section -->
            <template v-if="communicationItems.length">
                <div class="px-4 pt-4 pb-1">
                    <p v-if="!collapsed" class="text-[10px] font-bold tracking-[0.16em] text-slate-500 uppercase">{{ tc('Communication') }}</p>
                    <div v-else class="mx-auto h-px w-5 bg-white/15" />
                </div>
                <ul class="space-y-0.5 px-2">
                    <li v-for="item in communicationItems" :key="item.to">
                        <component
                            :is="'NuxtLink'"
                            :to="item.to"
                            class="nav-link group relative"
                            :class="[
                                collapsed ? 'justify-center px-0 py-2.5' : '',
                                isActive(item.to)
                                    ? 'bg-gradient-to-r from-brand-600/90 to-violet-600/80 text-white shadow-glow'
                                    : 'text-slate-300 hover:bg-white/8 hover:text-white',
                            ]"
                            @click="emit('navigate')"
                        >
                            <component :is="icon(item.icon)" class="h-[18px] w-[18px] shrink-0" />
                            <Transition
                                enter-active-class="transition duration-200 ease-out"
                                enter-from-class="opacity-0"
                                leave-active-class="transition duration-100 ease-in"
                                leave-to-class="opacity-0"
                            >
                                <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                            </Transition>
                            <span
                                v-if="collapsed"
                                class="pointer-events-none absolute left-full ml-3 z-50 whitespace-nowrap rounded-lg bg-slate-800 px-2.5 py-1.5 text-[12px] font-medium text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100"
                            >
                                {{ item.label }}
                            </span>
                        </component>
                    </li>
                </ul>
            </template>

            <!-- ACCOUNT section -->
            <div class="px-4 pt-4 pb-1">
                <p v-if="!collapsed" class="text-[10px] font-bold tracking-[0.16em] text-slate-500 uppercase">{{ tc('Account') }}</p>
                <div v-else class="mx-auto h-px w-5 bg-white/15" />
            </div>
            <ul class="space-y-0.5 px-2">
                <li v-for="item in accountItems" :key="item.to">
                    <component
                        :is="'NuxtLink'"
                        :to="item.to"
                        class="nav-link group relative"
                        :class="[
                            collapsed ? 'justify-center px-0 py-2.5' : '',
                            isActive(item.to)
                                ? 'bg-white/15 text-white'
                                : 'text-slate-300 hover:bg-white/8 hover:text-white',
                        ]"
                        @click="emit('navigate')"
                    >
                        <component :is="icon(item.icon)" class="h-[18px] w-[18px] shrink-0" />
                        <Transition
                            enter-active-class="transition duration-200 ease-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition duration-100 ease-in"
                            leave-to-class="opacity-0"
                        >
                            <span v-if="!collapsed" class="flex-1 truncate">{{ item.label }}</span>
                        </Transition>
                        <span
                            v-if="item.badge && !collapsed"
                            class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] font-bold text-white"
                        >
                            {{ item.badge > 99 ? '99+' : item.badge }}
                        </span>
                        <!-- Badge dot when collapsed -->
                        <span
                            v-if="item.badge && collapsed"
                            class="absolute top-1 right-1 h-2 w-2 rounded-full bg-rose-500"
                        />
                        <span
                            v-if="collapsed"
                            class="pointer-events-none absolute left-full ml-3 z-50 whitespace-nowrap rounded-lg bg-slate-800 px-2.5 py-1.5 text-[12px] font-medium text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100"
                        >
                            {{ item.label }}
                        </span>
                    </component>
                </li>
            </ul>
        </nav>

        <!-- Collapse toggle button (desktop only) -->
        <div class="border-t border-white/10 px-2 py-2">
            <button
                type="button"
                class="flex w-full items-center gap-2.5 rounded-xl p-2 text-slate-400 transition-colors hover:bg-white/8 hover:text-white"
                :class="collapsed ? 'justify-center' : ''"
                :title="collapsed ? tc('Expand sidebar') : tc('Collapse sidebar')"
                @click="toggleCollapsed"
            >
                <component :is="icon(collapsed ? 'PanelLeftOpen' : 'PanelLeftClose')" class="h-4.5 w-4.5 shrink-0" />
                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition duration-100 ease-in"
                    leave-to-class="opacity-0"
                >
                    <span v-if="!collapsed" class="text-[13px] font-medium">{{ tc('Collapse') }}</span>
                </Transition>
            </button>
        </div>

        <!-- Who is signed in -->
        <div class="border-t border-white/10 p-2">
            <NuxtLink
                to="/dashboard/profile"
                class="flex items-center gap-3 rounded-xl p-2 transition-colors hover:bg-white/8"
                :class="collapsed ? 'justify-center' : ''"
                @click="emit('navigate')"
            >
                <AppAvatar :name="auth.displayName" :photo="auth.user?.photo" size="sm" class="shrink-0" />
                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition duration-100 ease-in"
                    leave-to-class="opacity-0"
                >
                    <div v-if="!collapsed" class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-semibold text-white">
                            {{ auth.displayName || tc('Signed in') }}
                        </p>
                        <p class="truncate text-[11px] text-slate-400">{{ auth.user?.email }}</p>
                    </div>
                </Transition>
            </NuxtLink>
        </div>
    </div>
</template>

<script setup>
import { MENUS, ACCOUNT_MENU, ROLES, isAtPath } from '~/utils/constants';
import { icon } from '~/utils/icons';
import { useAuthStore } from '~/stores/auth';
import { useNotificationsStore } from '~/stores/notifications';

/*
| What is inside the sidebar: grouped sections (Main / Management / Communication / Account),
| then the user footer with a collapse toggle. Supports icon-only collapsed mode on desktop.
|
| It is the same markup behind a phone drawer and behind the fixed column on a
| wide screen (see AppSidebar.vue), so the two can never drift apart.
*/
const emit = defineEmits(['navigate']);

const auth = useAuthStore();
const notifications = useNotificationsStore();
const { dormName } = useSettings();
const { sidebarCollapsed, toggleCollapsed } = useLayout();

// On mobile drawer, never show in collapsed form - pass a prop override if needed
const props = defineProps({
    forceExpanded: { type: Boolean, default: false },
});
const collapsed = computed(() => props.forceExpanded ? false : sidebarCollapsed.value);

const { unread } = storeToRefs(notifications);

/*
| The menu labels live in utils/constants.js in English ('Occupancy',
| 'Announcements'). They are translated here, once, on the way to the
| template - six `{{ item.label }}` spots would otherwise each need the
| lookup, and the badges compare against the English label before this runs.
*/
const { tc } = useLocale();

const named = (items) => items.map((item) => ({ ...item, label: tc(item.label) }));

/** The role decides the menu. */
const allItems = computed(() => MENUS[auth.role] || MENUS[ROLES.STUDENT]);

// ── Route groups ─────────────────────────────────────────────────────────────
const MAIN_ROUTES = ['/dashboard', '/dashboard/reports', '/dashboard/system'];
const MANAGEMENT_ROUTES = [
    '/dashboard/students',
    '/dashboard/approvals',
    '/dashboard/leaders',
    '/dashboard/rooms',
    '/dashboard/billing',
    '/dashboard/payments',
    '/dashboard/maintenance',
];
const COMMUNICATION_ROUTES = [
    '/dashboard/meetings',
    '/dashboard/announcements',
    '/dashboard/documents',
    '/dashboard/chat',
    '/dashboard/settings',
];

function filterItems(routes) {
    return allItems.value.filter((item) => routes.includes(item.to));
}

const mainItems = computed(() => named(filterItems(MAIN_ROUTES)));
const managementItems = computed(() => named(filterItems(MANAGEMENT_ROUTES)));
const communicationItems = computed(() => {
    // Any items not in main or management go here (covers settings + future items)
    const known = [...MAIN_ROUTES, ...MANAGEMENT_ROUTES];
    return named(allItems.value.filter((item) => !known.includes(item.to)));
});

/** The bell carries its number. */
const accountItems = computed(() =>
    named(
        ACCOUNT_MENU.map((item) =>
            item.label === 'Notifications' ? { ...item, badge: unread.value } : item,
        ),
    ),
);

/**
 * Is this menu item the page we are on?
 *
 * The menus say `/dashboard/students`; the address bar says
 * `/x7k2mq9/1whbbf8` (utils/constants.js). `isAtPath()` reads the address back
 * into menu terms first, so neither this component nor the item has to know the
 * characters - and a page that lives under another still lights up its parent.
 */
function isActive(to) {
    return isAtPath(useRoute().path, to);
}
</script>
