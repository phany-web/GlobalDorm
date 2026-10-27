import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '~/stores/auth';
import { ADMIN_BASE, STORAGE, adminPath } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| The route table
|--------------------------------------------------------------------------
| Every page is written the way it reads - `/dashboard/students`, `/login`,
| `/checkin/:token` - and `adminPath()` gives each one the address it is really
| served from: the admin segment, then a scrambled word per segment -
| `/x7k2mq9/1whbbf8`, never `/x7k2mq9/students`, and never `/login` for the way
| in either (see utils/route-codes.js). Nothing else in the tree has to know:
| NuxtLink and navigateTo translate on the way out, and the PHP side builds the
| same addresses for the QR codes it mints (app/Support/RouteCodes.php).
*/
const routes = [
    {
        path: '/',
        name: 'home',
        component: () => import('~/pages/index.vue'),
        meta: { layout: 'default' },
    },
    {
        path: adminPath('/login'),
        name: 'login',
        component: () => import('~/pages/login.vue'),
        meta: { layout: 'auth', middleware: 'guest', title: 'Sign in' },
    },
    {
        path: adminPath('/register'),
        name: 'register',
        component: () => import('~/pages/register.vue'),
        // A student registers themselves; the account waits for the office.
        // Three steps, in the same card as /login (see layouts/auth.vue).
        meta: { layout: 'auth', middleware: 'guest', title: 'Create an account' },
    },
    {
        path: adminPath('/auth/google/callback'),
        name: 'google-callback',
        component: () => import('~/pages/auth/google/callback.vue'),
        meta: { layout: 'auth', title: 'Signing in' },
    },
    {
        path: adminPath('/dashboard'),
        name: 'dashboard',
        component: () => import('~/pages/dashboard/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Overview' },
    },
    {
        path: adminPath('/dashboard/students'),
        name: 'dashboard-students',
        component: () => import('~/pages/dashboard/students/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Students' },
    },
    {
        path: adminPath('/dashboard/approvals'),
        name: 'dashboard-approvals',
        component: () => import('~/pages/dashboard/approvals/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Approvals' },
    },
    {
        path: adminPath('/dashboard/rooms'),
        name: 'dashboard-rooms',
        component: () => import('~/pages/dashboard/rooms/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Occupancy' },
    },
    {
        path: adminPath('/dashboard/billing'),
        name: 'dashboard-billing',
        component: () => import('~/pages/dashboard/billing/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Billing' },
    },
    {
        path: adminPath('/dashboard/billing/create'),
        name: 'dashboard-billing-create',
        component: () => import('~/pages/dashboard/billing/create.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Create invoices' },
    },
    {
        path: adminPath('/dashboard/billing/:id'),
        name: 'dashboard-billing-show',
        component: () => import('~/pages/dashboard/billing/[id].vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Invoice' },
    },
    {
        path: adminPath('/dashboard/payments'),
        name: 'dashboard-payments',
        component: () => import('~/pages/dashboard/payments/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Payments' },
    },
    {
        path: adminPath('/dashboard/payments/:id'),
        name: 'dashboard-payments-show',
        component: () => import('~/pages/dashboard/payments/[id].vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Receipt' },
    },
    {
        path: adminPath('/dashboard/maintenance'),
        name: 'dashboard-maintenance',
        component: () => import('~/pages/dashboard/maintenance/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Maintenance' },
    },
    {
        path: adminPath('/dashboard/announcements'),
        name: 'dashboard-announcements',
        component: () => import('~/pages/dashboard/announcements/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Announcements' },
    },
    {
        path: adminPath('/dashboard/documents'),
        name: 'dashboard-documents',
        component: () => import('~/pages/dashboard/documents/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Documents' },
    },
    {
        path: adminPath('/dashboard/notifications'),
        name: 'dashboard-notifications',
        component: () => import('~/pages/dashboard/notifications/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Notifications' },
    },
    {
        path: adminPath('/dashboard/profile'),
        name: 'dashboard-profile',
        component: () => import('~/pages/dashboard/profile/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Profile' },
    },
    {
        path: adminPath('/dashboard/settings'),
        name: 'dashboard-settings',
        component: () => import('~/pages/dashboard/settings/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Settings' },
    },
    {
        path: adminPath('/dashboard/chat'),
        name: 'dashboard-chat',
        component: () => import('~/pages/dashboard/chat/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Chat' },
    },
    {
        path: adminPath('/dashboard/meetings'),
        name: 'dashboard-meetings',
        component: () => import('~/pages/dashboard/meetings/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Meetings' },
    },
    {
        path: adminPath('/dashboard/leaders'),
        name: 'dashboard-leaders',
        component: () => import('~/pages/dashboard/leaders/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Leaders' },
    },
    {
        path: adminPath('/dashboard/system'),
        name: 'dashboard-system',
        component: () => import('~/pages/dashboard/system/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'System & Users' },
    },
    {
        path: adminPath('/dashboard/reports'),
        name: 'dashboard-reports',
        component: () => import('~/pages/dashboard/reports/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Reports & Analytics' },
    },
    {
        path: adminPath('/checkin/:token'),
        name: 'meeting-checkin',
        component: () => import('~/pages/checkin/[token].vue'),
        meta: { layout: 'default', title: 'Check In' },
    },
    {
        path: adminPath('/scan/:token'),
        name: 'meeting-scan',
        component: () => import('~/pages/scan/[token].vue'),
        meta: { layout: 'default', middleware: 'auth', title: 'Scan Attendee' },
    },
    {
        /*
         * Nothing else is a page - and after the scramble that includes the
         * words themselves. `/x7k2mq9/students`, `/x7k2mq9/login` and the
         * `/dashboard/...` spelling from before the move are exactly the
         * guesses the scrambled addresses exist to defeat: all of them go home
         * rather than confirming which word would have been right.
         */
        path: '/:pathMatch(.*)*',
        redirect: '/',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();
    auth.hydrate();

    if (to.meta?.middleware === 'auth') {
        if (!auth.isAuthenticated) {
            try {
                sessionStorage.setItem(STORAGE.redirect, to.fullPath);
            } catch (e) { /* storage error */ }
            return adminPath('/login');
        }

        try {
            if (!auth.user) {
                await auth.fetchMe();
            }
        } catch (error) {
            auth.clear();
            try {
                sessionStorage.setItem(STORAGE.redirect, to.fullPath);
            } catch (e) { /* storage error */ }
            return adminPath('/login');
        }
    }

    if (to.meta?.middleware === 'guest') {
        if (auth.isAuthenticated) {
            try {
                if (!auth.user) {
                    await auth.fetchMe();
                }
                return ADMIN_BASE;
            } catch (error) {
                // Token is stale or invalid; clear it so user sees login page
                auth.clear();
            }
        }
    }

    if (to.meta?.title) {
        document.title = `${to.meta.title} · GSCDorm`;
    }
});

export default router;
