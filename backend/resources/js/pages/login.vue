<template>
    <div>
        <span
            class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
        >
            <LogIn class="h-4 w-4" />
        </span>

        <h1 class="mt-3 text-2xl font-extrabold tracking-tight">{{ t('login.title') }}</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-slate-500 dark:text-slate-400">
            {{ t('login.subtitle', { name: dormName }) }}
        </p>

        <!-- Account Suspended Warning Card -->
        <div
            v-if="suspensionData"
            class="mt-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs leading-relaxed text-amber-900 shadow-sm dark:border-amber-500/40 dark:bg-amber-950/40 dark:text-amber-200"
            role="alert"
        >
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400">
                    <ShieldAlert class="h-5 w-5" />
                </span>
                <div class="flex-1 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-amber-950 dark:text-amber-100">
                            គណនីត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន
                        </span>
                        <span class="badge badge-amber text-[10px] font-bold tracking-wider uppercase">{{ tc('Suspended') }}</span>
                    </div>
                    <p class="text-slate-600 dark:text-slate-300">
                        គណនីរបស់អ្នកត្រូវបានផ្អាកការចូលប្រើប្រាស់ជាបណ្ដោះអាសន្នដោយ Super Admin។
                    </p>
                    <div class="space-y-1.5 rounded-xl bg-white/80 p-3 shadow-sm dark:bg-black/30">
                        <div class="flex items-start gap-2">
                            <span class="font-bold text-slate-700 dark:text-slate-300 shrink-0">មូលហេតុ (Reason):</span>
                            <span class="font-semibold text-rose-600 dark:text-rose-400">{{ suspensionData.reason }}</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <span class="font-bold text-slate-700 dark:text-slate-300 shrink-0">បើកវិញ (Reopens):</span>
                            <span class="font-semibold text-emerald-700 dark:text-emerald-400">
                                {{ suspensionData.until }}
                                <span v-if="suspensionData.diff" class="text-xs font-normal text-slate-500 dark:text-slate-400">
                                    ({{ suspensionData.diff }})
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- The message the API sent back, in its own words. -->
        <div
            v-else-if="error"
            class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs leading-relaxed text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
            role="alert"
        >
            <CircleAlert class="mt-px h-4 w-4 shrink-0" />
            <span class="whitespace-pre-line">{{ error }}</span>
        </div>

        <form class="mt-6 space-y-4" novalidate @submit.prevent="submit">
            <div>
                <label class="label" for="email">{{ tc('Email') }}</label>
                <div class="relative">
                    <Mail class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="email"
                        v-model="form.email"
                        class="input input-lg pl-10"
                        type="email"
                        name="email"
                        autocomplete="email"
                        inputmode="email"
                        placeholder="you@example.com"
                        required
                        :disabled="busy"
                    />
                </div>
            </div>

            <div>
                <label class="label" for="password">{{ t('login.password') }}</label>
                <div class="relative">
                    <Lock class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        id="password"
                        v-model="form.password"
                        class="input input-lg pr-11 pl-10"
                        :type="showPassword ? 'text' : 'password'"
                        name="password"
                        autocomplete="current-password"
                        :placeholder="t('login.passwordPlaceholder')"
                        required
                        :disabled="busy"
                    />
                    <button
                        type="button"
                        class="btn btn-ghost btn-icon !absolute top-1/2 right-1 !h-9 !w-9 -translate-y-1/2"
                        :aria-label="showPassword ? t('login.hidePassword') : t('login.showPassword')"
                        @click="showPassword = !showPassword"
                    >
                        <EyeOff v-if="showPassword" class="h-4 w-4" />
                        <Eye v-else class="h-4 w-4" />
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-full" :disabled="busy || !canSubmit">
                <Loader2 v-if="busy" class="h-4 w-4 animate-spin" />
                <LogIn v-else class="h-4 w-4" />
                {{ busy ? t('login.submitting') : t('login.submit') }}
            </button>
        </form>

        <div class="my-6 flex items-center gap-3">
            <span class="h-px flex-1 bg-slate-200 dark:bg-white/10" />
            <span class="text-[11px] font-semibold tracking-wide text-slate-400 uppercase">{{ t('login.or') }}</span>
            <span class="h-px flex-1 bg-slate-200 dark:bg-white/10" />
        </div>

        <AppGoogleButton :next="next" :label="t('login.google')" />

        <div
            class="mt-5 flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/5"
        >
            <p class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                {{ t('login.noAccount') }}
            </p>
            <NuxtLink to="/register" class="btn btn-secondary btn-sm shrink-0">{{ t('login.register') }}</NuxtLink>
        </div>
    </div>
</template>

<script setup>
import { CircleAlert, Eye, EyeOff, Loader2, Lock, LogIn, Mail, ShieldAlert } from '@lucide/vue';
import { STORAGE, ADMIN_BASE, isAppPath } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| Sign in
|--------------------------------------------------------------------------
| POST /api/login answers with `{ token, user }`, and the store keeps both.
| Where the visitor was going before the auth middleware stopped them is read
| back out of sessionStorage and takes precedence over the dashboard.
|
| The page is pre-rendered (see routeRules in nuxt.config.ts), so nothing here
| touches the API until the form is submitted.
*/
definePageMeta({ layout: 'auth', middleware: 'guest', title: 'Sign in' });

useSeoMeta({
    title: 'Sign in · GSCDorm',
    description: 'Sign in to GSCDorm to see your room, your invoice and your payments.',
    robots: 'noindex, nofollow',
});

const auth = useAuthStore();
const toast = useToast();
/** The dorm's name, for the line under the heading (falls back to the app name). */
const { dormName } = useSettings();
const { t, tc } = useLocale();

const form = reactive({ email: '', password: '' });
const showPassword = ref(false);
const error = ref('');
const suspensionData = ref(null);
const busy = computed(() => auth.loading);
const canSubmit = computed(() => Boolean(form.email.trim()) && Boolean(form.password));

const route = useRoute();

/** Where to land once the token is in hand. */
const next = ref(ADMIN_BASE);

onMounted(() => {
    try {
        const queryRedir = route.query?.redirect;
        if (queryRedir && typeof queryRedir === 'string' && queryRedir.startsWith('/')) {
            next.value = queryRedir;
            return;
        }
        const saved = sessionStorage.getItem(STORAGE.redirect);
        // Every page answers on the app's own segment (utils/constants.js), so
        // a remembered address is checked against that - and against the old
        // `/dashboard/...`, `/checkin/...` and `/scan/...` spellings a session
        // may still be holding.
        if (
            saved &&
            (isAppPath(saved) ||
                saved.startsWith('/dashboard') ||
                saved.startsWith('/scan/') ||
                saved.startsWith('/checkin/'))
        ) {
            next.value = saved;
        }
    } catch (e) {
        /* storage unavailable */
    }
});

function forgetRedirect() {
    try {
        sessionStorage.removeItem(STORAGE.redirect);
    } catch (e) {
        /* storage unavailable */
    }
}

async function submit() {
    if (busy.value || !canSubmit.value) return;

    error.value = '';
    suspensionData.value = null;

    try {
        const user = await auth.login(form.email.trim(), form.password);
        toast.success(t('login.welcome', { name: user.name || tc('there') }));
        forgetRedirect();
        await navigateTo(next.value || ADMIN_BASE);
    } catch (e) {
        const resData = e?.data ?? e?.response?._data ?? null;
        if (resData?.code === 'account_suspended' || resData?.suspended) {
            suspensionData.value = {
                reason: resData.suspended_reason || t('login.noReason'),
                until: resData.suspended_until_formatted || resData.suspended_until || t('login.furtherNotice'),
                diff: resData.suspended_until_diff || '',
            };
        } else {
            error.value = apiErrorMessage(e, t('login.badCredentials'));
        }
        form.password = '';
    }
}
</script>
