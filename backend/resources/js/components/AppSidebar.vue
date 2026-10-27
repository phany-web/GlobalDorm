<template>
    <!-- Desktop: fixed column, width animates between full and icon-only -->
    <aside
        class="fixed inset-y-0 left-0 z-40 hidden flex-col bg-ink-900 transition-all duration-300 ease-in-out lg:flex print:hidden"
        :class="sidebarCollapsed ? 'w-[4.5rem]' : 'w-[17rem]'"
        aria-label="Sections"
    >
        <AppSidebarNav />
    </aside>

    <!-- Phone: backdrop -->
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        leave-active-class="transition duration-150 ease-in"
        leave-to-class="opacity-0"
    >
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-sm lg:hidden print:hidden"
            @click="closeSidebar"
        />
    </Transition>

    <!-- Phone: drawer (always fully expanded) -->
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="-translate-x-full"
        leave-active-class="transition duration-200 ease-in"
        leave-to-class="-translate-x-full"
    >
        <aside
            v-if="sidebarOpen"
            class="fixed inset-y-0 left-0 z-50 flex w-[17rem] max-w-[85vw] flex-col overscroll-contain bg-ink-900 lg:hidden print:hidden"
            aria-label="Sections"
        >
            <AppSidebarNav force-expanded @navigate="closeSidebar" />
        </aside>
    </Transition>
</template>

<script setup>
/*
| The frame around the navigation: a fixed column on a wide screen, a drawer
| on a phone. Which of the two is showing is decided by CSS (lg:), and the
| drawer's open/closed state is shared with the hamburger in the top bar
| through useLayout().
|
| The desktop sidebar can be collapsed to icon-only width (4.5rem) via the
| toggle button at the bottom of AppSidebarNav.
|
| The drawer stops at 85vw rather than a flat 17rem: on a 320px phone a 272px
| panel would leave a 48px strip of backdrop to tap, which is a miss waiting to
| happen, and on a 360px one the tap target for "outside" is the only way back.
*/
const { sidebarOpen, sidebarCollapsed, closeSidebar } = useLayout();

// Leaving the dashboard (or opening another page) puts the drawer away.
const route = useRoute();
watch(() => route.fullPath, closeSidebar);

/** Escape closes it, the same as the command palette. */
function onKeydown(event) {
    if (event.key === 'Escape' && sidebarOpen.value) closeSidebar();
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>
