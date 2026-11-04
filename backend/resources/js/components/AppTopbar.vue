<template>
    <header class="sticky top-0 z-30 border-b border-slate-200/70 glass print:hidden dark:border-white/10">
        <div class="flex h-16 items-center gap-2 px-3 sm:gap-3 sm:px-5">
            <!-- Mobile: open the drawer -->
            <button
                type="button"
                class="btn btn-ghost btn-icon lg:hidden"
                :aria-label="tc('Open the menu')"
                @click="toggleSidebar"
            >
                <Menu class="h-5 w-5" />
            </button>

            <!-- Desktop: collapse / expand the sidebar -->
            <button
                type="button"
                class="btn btn-ghost btn-icon hidden lg:inline-flex"
                :aria-label="sidebarCollapsed ? tc('Expand sidebar') : tc('Collapse sidebar')"
                @click="toggleCollapsed"
            >
                <component :is="sidebarCollapsed ? PanelLeftOpen : PanelLeftClose" class="h-5 w-5" />
            </button>

            <!-- Where we are -->
            <div class="min-w-0 flex-1">
                <p class="truncate text-[15px] font-bold tracking-tight text-slate-900 dark:text-white">{{ tc(title) }}</p>
                <p class="hidden truncate text-[11px] text-slate-500 sm:block dark:text-slate-400">{{ subtitle }}</p>
            </div>

            <!-- Somewhere to jump to: the same thing as Ctrl+K -->
            <button
                type="button"
                class="btn btn-secondary btn-sm hidden md:inline-flex md:w-60 md:justify-start md:gap-2.5"
                @click="openPalette"
            >
                <Search class="h-4 w-4 shrink-0 text-slate-400" />
                <span class="text-slate-400">{{ tc('Jump to…') }}</span>
                <kbd
                    class="ml-auto hidden rounded border border-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 lg:block dark:border-white/10"
                >
                    Ctrl K
                </kbd>
            </button>

            <button
                type="button"
                class="btn btn-ghost btn-icon md:hidden"
                :aria-label="tc('Jump to a page')"
                @click="openPalette"
            >
                <Search class="h-4.5 w-4.5" />
            </button>

            <!-- The currency, the theme and the language live in the user menu
                 below xl: at 320px this row is already carrying the menu, the
                 title, search, the bell and the avatar, and six controls do not
                 fit. From xl up there is room - the theme and the language are
                 selects now, which is wider than the icon buttons they
                 replaced, and the bar still has a page title to show. -->
            <AppCurrencyToggle class="hidden md:inline-flex" />

            <AppThemeSelect class="hidden xl:inline-flex" />

            <AppLocaleSwitch class="hidden xl:inline-flex" />

            <!-- The bell, with its number -->
            <NuxtLink
                to="/dashboard/notifications"
                class="btn btn-ghost btn-icon relative"
                :aria-label="bellLabel"
                :title="bellLabel"
            >
                <Bell class="h-4.5 w-4.5" />
                <span
                    v-if="notifications.hasUnread"
                    class="absolute -top-0.5 -right-0.5 rounded-full bg-rose-500 px-1 text-center text-[10px] leading-4 font-bold text-white"
                >
                    {{ notifications.unreadLabel }}
                </span>
            </NuxtLink>

            <AppUserMenu />
        </div>
    </header>
</template>

<script setup>
import { Bell, Menu, Search, PanelLeftOpen, PanelLeftClose } from '@lucide/vue';
import { MENUS, ACCOUNT_MENU, ADMIN_BASE, isAtPath } from '~/utils/constants';

/*
| The bar across the top of every dashboard page: where you are on the left,
| and on the right everything a signed-in visitor reaches for - search, the
| currency money is read in, the theme, the bell and their own menu.
*/
const auth = useAuthStore();
const notifications = useNotificationsStore();
const { toggleSidebar, toggleCollapsed, sidebarCollapsed, openPalette } = useLayout();
const { greeting } = useFormat();
const { roleLabel } = useRoles();

const route = useRoute();

/* Menu labels, greetings and role names arrive in English; tc() reads them. */
const { t, tc } = useLocale();

/** The page's name, taken from the menus so it is never spelled out twice. */
const title = computed(() => {
    const all = [...(MENUS[auth.role] || []), ...ACCOUNT_MENU];
    const match = all.find((item) => isAtPath(route.path, item.to));

    return route.meta?.title || match?.label || t('topbar.dashboard');
});

const subtitle = computed(() =>
    route.path === ADMIN_BASE
        ? `${tc(greeting())}, ${auth.displayName?.split(' ')[0] || tc('there')}`
        : t('topbar.workspace', { role: tc(roleLabel(auth.role)) }),
);

const bellLabel = computed(() =>
    notifications.hasUnread
        ? t('topbar.unread', { count: notifications.unread })
        : tc('Notifications'),
);
</script>
