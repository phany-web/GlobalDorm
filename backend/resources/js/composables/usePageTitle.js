import { MENUS, ACCOUNT_MENU, ADMIN_BASE, adminPath } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| What this page is called
|--------------------------------------------------------------------------
| One answer, used by the top bar (the heading) and by the document itself
| (the tab's title), so a page never has to name itself twice.
|
| The name is looked up in the same menus the sidebar is built from; a page
| that wants something else says so with `definePageMeta({ title: 'Invoice
| 2026-0004' })`.
*/
export function usePageTitle() {
    const auth = useAuthStore();
    const route = useRoute();

    const pageTitle = computed(() => {
        if (route.meta?.title) return route.meta.title;

        const all = [...(MENUS[auth.role] || []), ...ACCOUNT_MENU];

        const match = all.find((item) => {
            const target = adminPath(item.to);
            return target === ADMIN_BASE ? route.path === target : route.path.startsWith(target);
        });

        return match?.label || 'Dashboard';
    });

    return { pageTitle };
}
