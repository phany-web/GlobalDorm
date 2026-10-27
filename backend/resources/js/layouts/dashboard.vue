<template>
    <div class="min-h-dvh">
        <AppSidebar />

        <!-- Main content shifts with sidebar width -->
        <div
            class="flex min-h-dvh flex-col transition-all duration-300 ease-in-out print:pl-0"
            :class="sidebarCollapsed ? 'lg:pl-[4.5rem]' : 'lg:pl-[17rem]'"
        >
            <AppTopbar />

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <slot />
            </main>

            <footer class="px-4 pt-2 pb-8 text-center text-[11px] text-slate-400 print:hidden sm:px-6 lg:px-8">
                GSCDorm · {{ dormName }} · money shown in {{ displayCurrency }}
                <span v-if="displayCurrency === 'KHR'">at {{ number(khrRate) }}៛ to the dollar</span>
            </footer>
        </div>

        <!-- Behind the scenes of every page: the keyboard palette, the one
             confirmation dialog, and where toasts are drawn. -->
        <AppCommandPalette />
        <AppConfirm />
        <AppToaster />
    </div>
</template>

<script setup>
/*
| The signed-in shell: the sidebar, the top bar, and the page in between.
|
| This is the only layout that mounts the command palette, the confirmation
| dialog and the toaster - one of each per page, for the whole dashboard.
|
| The sidebar can be collapsed to icon-only mode on desktop; the main content
| area transitions its left padding in sync with the sidebar width change.
*/
const { pageTitle } = usePageTitle();
const { dormName, displayCurrency, khrRate } = useSettings();
const { number } = useFormat();
const { sidebarCollapsed } = useLayout();

useHead({
    title: () => `${pageTitle.value} · GSCDorm`,
    meta: [{ name: 'robots', content: 'noindex, nofollow' }],
});
</script>
