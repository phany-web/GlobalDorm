<template>
    <div class="text-center">
        <!-- The account exists, but the office has not approved it yet. -->
        <template v-if="pending">
            <span class="icon-chip mx-auto mb-4 bg-amber-50 text-amber-500 dark:bg-amber-500/10 dark:text-amber-300">
                <Hourglass class="h-6 w-6" />
            </span>
            <h1 class="text-xl font-extrabold tracking-tight">Waiting for approval</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                Your Google account signed in fine, but a new student is only let into the dashboard
                once the dorm office has confirmed the registration.
            </p>

            <p
                v-if="email"
                class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-semibold break-all text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
            >
                {{ email }}
            </p>

            <div class="mt-6 space-y-2">
                <NuxtLink to="/login" class="btn btn-secondary w-full">
                    <LogIn class="h-4 w-4" />
                    Back to sign in
                </NuxtLink>
                <AppGoogleButton label="Try another Google account" />
            </div>
        </template>

        <!-- Something went wrong, and the API said what. -->
        <template v-else-if="error">
            <span class="icon-chip mx-auto mb-4 bg-rose-50 text-rose-500 dark:bg-rose-500/10 dark:text-rose-300">
                <CircleAlert class="h-6 w-6" />
            </span>
            <h1 class="text-xl font-extrabold tracking-tight">Google sign-in did not finish</h1>
            <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>

            <div class="mt-6 space-y-2">
                <AppGoogleButton label="Try Google again" />
                <NuxtLink to="/login" class="block py-1 text-[11px] font-semibold text-slate-400 hover:text-brand-600">
                    Back to sign in
                </NuxtLink>
            </div>
        </template>

        <!-- Handing the token to the store. -->
        <template v-else>
            <span class="icon-chip mx-auto mb-4 bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300">
                <Loader2 class="h-6 w-6 animate-spin" />
            </span>
            <h1 class="text-xl font-extrabold tracking-tight">Signing you in…</h1>
            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Reading your account from Google.</p>
        </template>
    </div>
</template>

<script setup>
import { CircleAlert, Hourglass, Loader2, LogIn } from '@lucide/vue';
import { STORAGE, ADMIN_BASE, adminPath, isAppPath } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| Where Google hands the browser back
|--------------------------------------------------------------------------
| The API (see backend GoogleAuthController) runs the whole OAuth flow and
| returns the browser here with the result in the query string:
|
|   ?token=...&new=1&next=...   signed in (a token to keep)
|   ?pending=1&email=...        a new student, still waiting for the office
|   ?error=...                  anything that went wrong, in words
|
| The token is not read by any component: it goes straight into
| localStorage in the same place the sign-in form puts it, and /me is asked
| who it belongs to before anything is drawn.
*/
definePageMeta({ layout: 'auth', title: 'Signing in' });

useSeoMeta({ title: 'Signing in · GSCDorm', robots: 'noindex, nofollow' });

const route = useRoute();
const auth = useAuthStore();
const toast = useToast();

const error = ref('');
const pending = ref(false);
const email = ref('');

/**
 * Only addresses this app answers on are honoured, so ?next= cannot be abused:
 * the scrambled ones (isAppPath), and the spellings a session started before a
 * rename may still be holding. `//evil.example` and every other string falls
 * back to the dashboard.
 */
function safeNext(value) {
    const path = String(value || '');

    if (isAppPath(path) || path.startsWith('/dashboard')) return adminPath(path);
    if (/^\/(checkin|scan)\//.test(path)) return adminPath(path);

    return ADMIN_BASE;
}

onMounted(async () => {
    const query = route.query;

    // The user pressed "Cancel", or the exchange failed on the API's side.
    if (query.error) {
        error.value = String(query.error);
        return;
    }

    if (query.pending === '1') {
        pending.value = true;
        email.value = query.email ? String(query.email) : '';
        return;
    }

    const token = query.token ? String(query.token) : '';

    if (!token) {
        error.value = 'Google did not hand back a sign-in token. Please try again.';
        return;
    }

    const isNew = query.new === '1';

    try {
        // The same two writes the sign-in form makes: the token in storage
        // (where useApi() picks it up) and the token in the store.
        localStorage.setItem(STORAGE.token, token);
        auth.$patch({ token, ready: true });

        const user = await auth.fetchMe();

        toast.success(
            isNew ? 'Your account was created' : `Welcome back, ${user.name || 'there'}`,
            isNew ? 'An administrator still has to approve it before it opens fully.' : '',
        );

        // A brand-new Google student has no study details yet: send them to
        // their own profile so they can fill it in, then complete the trip.
        await navigateTo(isNew ? '/dashboard/profile' : safeNext(query.next));
    } catch (e) {
        auth.clear();
        error.value = apiErrorMessage(e, 'The Google account could not be signed in.');
    }
});
</script>
