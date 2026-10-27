<template>
    <div
        class="relative flex min-h-dvh flex-col items-center justify-center overflow-hidden bg-slate-100 px-4 py-8 sm:px-6 dark:bg-ink-950"
    >
        <!-- Two soft lights and a grid: depth behind the card, not a screen of its own. -->
        <div class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -top-28 left-1/2 h-72 w-[46rem] -translate-x-1/2 rounded-full bg-brand-400/25 blur-3xl dark:bg-brand-600/20" />
            <div class="absolute right-1/4 -bottom-32 h-72 w-72 rounded-full bg-fuchsia-400/20 blur-3xl dark:bg-fuchsia-600/15" />
            <div class="grid-lines absolute inset-0 opacity-60 dark:opacity-20" />
        </div>

        <div class="relative w-full max-w-4xl">
            <!-- One card holding both halves: the brand column lives inside it, so nothing is full-bleed. -->
            <div
                class="overflow-hidden rounded-3xl border border-white/70 bg-white/90 shadow-[0_30px_70px_-30px_rgb(15_23_42/0.35)] backdrop-blur-xl dark:border-white/10 dark:bg-slate-900/85"
            >
                <div class="grid lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1fr)]">
                    <!-- Brand column: desktop only; on a phone the logo moves into the form column. -->
                    <aside class="relative hidden flex-col justify-between overflow-hidden bg-ink-900 p-8 lg:flex">
                        <div class="absolute -top-20 -left-16 h-52 w-52 rounded-full bg-brand-500/30 blur-3xl" />
                        <div class="absolute -right-20 bottom-0 h-60 w-60 rounded-full bg-fuchsia-500/20 blur-3xl" />
                        <div class="grid-lines absolute inset-0 opacity-30" />

                        <NuxtLink to="/" class="relative inline-flex items-center gap-2.5" aria-label="GSCDorm home">
                            <img src="/Logo/gsc-mark.png" alt="" class="h-9 w-9 rounded-xl bg-white object-contain p-1" />
                            <span class="text-base font-extrabold tracking-tight text-white">
                                GSC<span class="text-brand-300">Dorm</span>
                            </span>
                        </NuxtLink>

                        <div class="relative">
                            <h2 class="text-2xl font-extrabold tracking-tight text-white text-pretty">
                                {{ dormName }}, in one sign-in.
                            </h2>
                            <p class="mt-3 text-xs leading-relaxed text-slate-300">
                                Rooms and beds, the monthly invoice, cash and KHQR payments, maintenance and
                                every announcement - right where the office and the students both look.
                            </p>

                            <ul class="mt-6 space-y-2.5">
                                <li
                                    v-for="line in lines"
                                    :key="line"
                                    class="flex items-start gap-2.5 text-[11px] leading-relaxed text-slate-200"
                                >
                                    <CircleCheckBig class="mt-px h-3.5 w-3.5 shrink-0 text-emerald-400" />
                                    <span>{{ line }}</span>
                                </li>
                            </ul>
                        </div>

                        <p class="relative text-[11px] text-slate-400">Asia/Phnom_Penh · USD and KHR</p>
                    </aside>

                    <!-- Form column. -->
                    <div class="relative p-6 sm:p-8">
                        <!-- The row keeps the switch out of the heading's way on every width. -->
                        <div class="mb-5 flex items-center justify-between gap-3">
                            <NuxtLink to="/" class="flex items-center gap-2 lg:hidden" aria-label="GSCDorm home">
                                <img src="/Logo/gsc-mark.png" alt="" class="h-8 w-8 rounded-lg bg-white object-contain p-0.5" />
                                <span class="text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">
                                    GSC<span class="gradient-text">Dorm</span>
                                </span>
                            </NuxtLink>

                            <AppThemeToggle class="ml-auto" />
                        </div>

                        <div class="animate-rise">
                            <slot />
                        </div>
                    </div>
                </div>
            </div>

            <footer class="mt-5 flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-[11px] text-slate-400">
                <span>{{ dormName }}</span>
                <span aria-hidden="true">·</span>
                <NuxtLink to="/" class="font-medium hover:text-slate-600 dark:hover:text-slate-200">
                    Back to the site
                </NuxtLink>
            </footer>
        </div>

        <AppToaster />
    </div>
</template>

<script setup>
import { CircleCheckBig } from '@lucide/vue';

/*
| The shell behind /login and the Google sign-in landing: one contained card
| floating on a soft background - not a screen split down the middle.
|
| The card holds both halves: a dark brand column on the left (desktop only,
| because a phone has no room for it) and the form on the right. The same card
| serves /register, whose three short steps fit the right-hand column.
*/
const { dormName } = useSettings();

const lines = [
    'Every invoice, payment and receipt in one ledger',
    'Maintenance requests straight to the floor leader',
    'Announcements that reach the right floor',
    'Documents, contracts and statements, downloadable',
];
</script>
