<template>
    <div class="relative flex min-h-dvh flex-col">
        <!-- Marketing / public chrome: the landing page and the sign-up note. -->
        <header class="sticky top-0 z-40 border-b border-slate-200/70 glass dark:border-white/10">
            <div class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <NuxtLink to="/" class="flex items-center gap-2.5" aria-label="GSCDorm home">
                    <img src="/Logo/gsc-mark.png" alt="" class="h-9 w-9 rounded-lg bg-white object-contain p-0.5" />
                    <span class="text-base font-extrabold tracking-tight text-slate-900 dark:text-white">
                        GSC<span class="gradient-text">Dorm</span>
                    </span>
                </NuxtLink>

                <nav class="hidden items-center gap-1 md:flex" :aria-label="tc('Sections')">
                    <a v-for="item in sections" :key="item.href" :href="item.href" class="btn btn-ghost btn-sm">
                        {{ tc(item.label) }}
                    </a>
                </nav>

                <div class="flex items-center gap-2">
                    <!-- On a phone the row has the logo, the language and the way in:
                         the theme switch is a desktop nicety, the language is not. -->
                    <AppThemeToggle class="hidden sm:inline-flex" />
                    <AppLocaleSwitch />

                    <NuxtLink to="/login" class="btn btn-primary btn-sm px-2.5 sm:px-3">
                        {{ tc('Sign in') }}
                        <ArrowRight class="hidden h-4 w-4 sm:block" />
                    </NuxtLink>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-slate-200/70 bg-white/70 py-10 dark:border-white/10 dark:bg-white/5">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 sm:px-6 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="/Logo/gsc-mark.png" alt="" class="h-8 w-8 rounded-md bg-white object-contain p-0.5" />
                    <div>
                        <p class="text-sm font-bold text-slate-900 dark:text-white">
                            GSC<span class="gradient-text">Dorm</span>
                        </p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ dormName }} · Phnom Penh, Cambodia
                        </p>
                    </div>
                </div>

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ t('public.footer', { year }) }}
                </p>
            </div>
        </footer>

        <AppToaster />
    </div>
</template>

<script setup>
import { ArrowRight } from '@lucide/vue';

/*
| The public layout: a glass header, the page, a quiet footer. Used by the
| landing page and anything else a crawler or a stranger may reach, so it
| carries no state and no API call of its own.
*/
const year = new Date().getFullYear();
const { dormName } = useSettings();
const { t, tc } = useLocale();

const sections = [
    { label: 'Features', href: '/#features' },
    { label: 'How it works', href: '/#how' },
    { label: 'Roles', href: '/#roles' },
    { label: 'Rules', href: '/#rules' },
    { label: 'FAQ', href: '/#faq' },
];
</script>
