<template>
    <div class="relative" @focusout="onFocusOut">
        <button
            type="button"
            class="flex items-center gap-2 rounded-xl p-1 pr-2 transition-colors hover:bg-slate-100 dark:hover:bg-white/10"
            aria-haspopup="menu"
            :aria-expanded="open"
            @click="open = !open"
        >
            <AppAvatar :name="auth.displayName" :photo="auth.user?.photo" size="sm" />
            <ChevronDown class="hidden h-4 w-4 text-slate-400 sm:block" />
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0 -translate-y-1"
        >
            <div
                v-if="open"
                class="absolute right-0 z-50 mt-2 w-64 origin-top-right rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-card-hover dark:border-white/10 dark:bg-surface-dark"
                role="menu"
            >
                <div class="flex items-center gap-3 border-b border-slate-100 px-2.5 py-2.5 dark:border-white/5">
                    <AppAvatar :name="auth.displayName" :photo="auth.user?.photo" size="sm" />
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-semibold text-slate-800 dark:text-slate-100">
                            {{ auth.displayName }}
                        </p>
                        <p class="truncate text-[11px] text-slate-400">{{ auth.user?.email }}</p>
                    </div>
                    <AppBadge :status="auth.role" />
                </div>

                <NuxtLink
                    v-for="item in items"
                    :key="item.to"
                    :to="item.to"
                    class="nav-link text-slate-600 dark:text-slate-300"
                    role="menuitem"
                    @click="open = false"
                >
                    <component :is="item.icon" class="h-4 w-4 text-slate-400" />
                    {{ tc(item.label) }}
                </NuxtLink>

                <!-- The three switches the top bar cannot afford below md. -->
                <div class="mt-1.5 space-y-1 border-t border-slate-100 pt-2 md:hidden dark:border-white/5">
                    <div class="flex items-center justify-between gap-2 px-2">
                        <span class="text-[11px] font-semibold text-slate-400">{{ t('locale.label') }}</span>
                        <AppLocaleSwitch />
                    </div>
                    <div class="flex items-center justify-between gap-2 px-2">
                        <span class="text-[11px] font-semibold text-slate-400">{{ tc('Display') }}</span>
                        <div class="flex items-center gap-1">
                            <AppCurrencyToggle />
                            <AppThemeSelect />
                        </div>
                    </div>
                </div>

                <button
                    type="button"
                    class="nav-link w-full text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                    role="menuitem"
                    @click="signOut"
                >
                    <LogOut class="h-4 w-4" />
                    {{ tc('Sign out') }}
                </button>
            </div>
        </Transition>
    </div>
</template>

<script setup>
import { ChevronDown, CircleUser, LayoutDashboard, LogOut, Settings } from '@lucide/vue';

/*
| The visitor's own menu in the corner: who they are, the two pages every role
| has, the settings page an admin also has, and the way out.
*/
const auth = useAuthStore();
const notifications = useNotificationsStore();

const open = ref(false);
const { t, tc } = useLocale();

const items = computed(() => {
    const list = [
        { label: 'Overview', to: '/dashboard', icon: LayoutDashboard },
        { label: 'My profile', to: '/dashboard/profile', icon: CircleUser },
    ];

    if (auth.isAdmin) list.push({ label: 'Settings', to: '/dashboard/settings', icon: Settings });

    return list;
});

/** Keep the menu open while focus moves between its own items. */
function onFocusOut(event) {
    // The language and theme fields open their list in a panel teleported to
    // <body>, which is outside this menu: focus landing there is still the
    // visitor using the menu, and closing it here would take the open list
    // with it before the row was ever clicked.
    if (event.relatedTarget?.closest?.('[role="listbox"]')) return;

    if (!event.currentTarget.contains(event.relatedTarget)) open.value = false;
}

async function signOut() {
    open.value = false;
    await auth.logout();
    notifications.stopPolling();
    await navigateTo('/login');
}
</script>
