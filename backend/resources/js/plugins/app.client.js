/*
|--------------------------------------------------------------------------
| Start-up, in the browser
|--------------------------------------------------------------------------
| Runs once, before the first page is shown:
|
|   1. the session is read out of localStorage, so a reload keeps the visitor
|      signed in and the very first request already carries the token;
|   2. the currency they last chose comes back;
|   3. the theme starts following the operating system;
|   4. a signed-in visitor gets the dorm's settings and their unread count.
|
| Order matters: the token has to be in place before anything calls the API.
*/
export default defineNuxtPlugin(() => {
    const auth = useAuthStore();
    auth.hydrate();

    useSettings().restoreCurrency();
    useTheme().watchSystem();

    if (!auth.isAuthenticated) return;

    const settings = useSettings();
    const notifications = useNotificationsStore();

    // Deliberately not awaited: the page renders straight away and fills in as
    // these arrive.
    settings.load();
    notifications.refreshCount();
    notifications.startPolling();
});
