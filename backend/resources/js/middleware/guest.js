/*
|--------------------------------------------------------------------------
| Keeping signed-in visitors off the sign-in page
|--------------------------------------------------------------------------
| Somebody who is already signed in and opens /login is sent to their
| dashboard rather than being asked for a password they have already given.
| A half-finished session (a token with no user) still counts: the dashboard
| middleware reads /me back for exactly that case.
*/
export default defineNuxtRouteMiddleware(() => {
    if (import.meta.server) return;

    const auth = useAuthStore();
    auth.hydrate();

    if (auth.isAuthenticated) return navigateTo('/dashboard');
});
