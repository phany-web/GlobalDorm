import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '~/stores/auth';
import { STORAGE } from '~/utils/constants';

const routes = [
    {
        path: '/',
        name: 'home',
        component: () => import('~/pages/index.vue'),
        meta: { layout: 'default' },
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('~/pages/login.vue'),
        meta: { layout: 'auth', middleware: 'guest', title: 'Sign in' },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('~/pages/register.vue'),
        // A student registers themselves; the account waits for the office.
        // Three steps, in the same card as /login (see layouts/auth.vue).
        meta: { layout: 'auth', middleware: 'guest', title: 'Create an account' },
    },
    {
        path: '/auth/google/callback',
        name: 'google-callback',
        component: () => import('~/pages/auth/google/callback.vue'),
        meta: { layout: 'auth', title: 'Signing in' },
    },
    {
        path: '/dashboard',
        name: 'dashboard',
        component: () => import('~/pages/dashboard/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Overview' },
    },
    {
        path: '/dashboard/students',
        name: 'dashboard-students',
        component: () => import('~/pages/dashboard/students/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Students' },
    },
    {
        path: '/dashboard/approvals',
        name: 'dashboard-approvals',
        component: () => import('~/pages/dashboard/approvals/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Approvals' },
    },
    {
        path: '/dashboard/rooms',
        name: 'dashboard-rooms',
        component: () => import('~/pages/dashboard/rooms/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Occupancy' },
    },
    {
        path: '/dashboard/billing',
        name: 'dashboard-billing',
        component: () => import('~/pages/dashboard/billing/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Billing' },
    },
    {
        path: '/dashboard/billing/create',
        name: 'dashboard-billing-create',
        component: () => import('~/pages/dashboard/billing/create.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Create invoices' },
    },
    {
        path: '/dashboard/billing/:id',
        name: 'dashboard-billing-show',
        component: () => import('~/pages/dashboard/billing/[id].vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Invoice' },
    },
    {
        path: '/dashboard/payments',
        name: 'dashboard-payments',
        component: () => import('~/pages/dashboard/payments/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Payments' },
    },
    {
        path: '/dashboard/payments/:id',
        name: 'dashboard-payments-show',
        component: () => import('~/pages/dashboard/payments/[id].vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Receipt' },
    },
    {
        path: '/dashboard/maintenance',
        name: 'dashboard-maintenance',
        component: () => import('~/pages/dashboard/maintenance/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Maintenance' },
    },
    {
        path: '/dashboard/announcements',
        name: 'dashboard-announcements',
        component: () => import('~/pages/dashboard/announcements/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Announcements' },
    },
    {
        path: '/dashboard/documents',
        name: 'dashboard-documents',
        component: () => import('~/pages/dashboard/documents/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Documents' },
    },
    {
        path: '/dashboard/notifications',
        name: 'dashboard-notifications',
        component: () => import('~/pages/dashboard/notifications/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Notifications' },
    },
    {
        path: '/dashboard/profile',
        name: 'dashboard-profile',
        component: () => import('~/pages/dashboard/profile/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Profile' },
    },
    {
        path: '/dashboard/settings',
        name: 'dashboard-settings',
        component: () => import('~/pages/dashboard/settings/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Settings' },
    },
    {
        path: '/dashboard/chat',
        name: 'dashboard-chat',
        component: () => import('~/pages/dashboard/chat/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Chat' },
    },
    {
        path: '/dashboard/meetings',
        name: 'dashboard-meetings',
        component: () => import('~/pages/dashboard/meetings/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Meetings' },
    },
    {
        path: '/dashboard/leaders',
        name: 'dashboard-leaders',
        component: () => import('~/pages/dashboard/leaders/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Leaders' },
    },
    {
        path: '/dashboard/system',
        name: 'dashboard-system',
        component: () => import('~/pages/dashboard/system/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'System & Users' },
    },
    {
        path: '/dashboard/reports',
        name: 'dashboard-reports',
        component: () => import('~/pages/dashboard/reports/index.vue'),
        meta: { layout: 'dashboard', middleware: 'auth', title: 'Reports & Analytics' },
    },
    {
        path: '/checkin/:token',
        name: 'meeting-checkin',
        component: () => import('~/pages/checkin/[token].vue'),
        meta: { layout: 'default', title: 'Check In' },
    },
    {
        path: '/scan/:token',
        name: 'meeting-scan',
        component: () => import('~/pages/scan/[token].vue'),
        meta: { layout: 'default', middleware: 'auth', title: 'Scan Attendee' },
    },
    {
        path: '/:pathMatch(.*)*',
        redirect: '/dashboard',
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
            return '/login';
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
            return '/login';
        }
    }

    if (to.meta?.middleware === 'guest') {
        if (auth.isAuthenticated) {
            try {
                if (!auth.user) {
                    await auth.fetchMe();
                }
                return '/dashboard';
            } catch (error) {
                // Token is stale or invalid; clear it so user sees login page
                auth.clear();
            }
        }
    }

    if (to.meta?.title) {
        document.title = `${to.meta.title} · DormPay`;
    }
});

export default router;
