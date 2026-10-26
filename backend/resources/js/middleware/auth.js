import { STORAGE } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| The door to the dashboard
|--------------------------------------------------------------------------
| `definePageMeta({ middleware: 'auth' })` on every signed-in page.
|
| The token lives in localStorage, which the server does not have, so this
| runs in the browser only - the dashboard is client-rendered anyway
| (routeRules '/dashboard/**': { ssr: false } in nuxt.config.ts).
|
| Where the visitor was heading is remembered, so the sign-in page can send
| them back there once they are in.
*/
export default defineNuxtRouteMiddleware(async (to) => {
    if (import.meta.server) return;

    const auth = useAuthStore();
    auth.hydrate();

    if (!auth.isAuthenticated) {
        return signIn(to);
    }

    // A token alone is not enough to draw a dashboard: the pages need the
    // name, the role and (for a student) the room. If the cached user is
    // missing - first load after signing in on another tab, or a cleared
    // cache - it is read back from /me.
    if (!auth.user) {
        try {
            await auth.fetchMe();
        } catch (error) {
            auth.clear();
            return signIn(to);
        }
    }
});

function signIn(to) {
    try {
        sessionStorage.setItem(STORAGE.redirect, to.fullPath);
    } catch (error) {
        /* storage unavailable */
    }

    return navigateTo('/login');
}
