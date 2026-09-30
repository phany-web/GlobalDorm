import { createRouter, createWebHistory } from 'vue-router';

// One editable profile page, shared by every role.
const ProfilePage = () => import('../pages/profile/Profile.vue');

// One notifications page, shared by every role - the API is scoped to the
// signed-in user, so admins, leaders and students all see their own.
const NotificationsPage = () => import('../pages/Notifications.vue');

// One chat page, shared by every role. Any role can message any other role.
const ChatPage = () => import('../pages/Chat.vue');

// Meetings + QR attendance, shared by every role (the API decides what each
// person is allowed to see).
const MeetingsIndex = () => import('../pages/meetings/Index.vue');
const MeetingShow = () => import('../pages/meetings/Show.vue');

const adminPages = {
  Dashboard: () => import('../pages/admin/Dashboard.vue'),
  Approvals: () => import('../pages/admin/approvals/Index.vue'),
  StudentsIndex: () => import('../pages/admin/students/Index.vue'),
  StudentForm: () => import('../pages/admin/students/Form.vue'),
  StudentShow: () => import('../pages/admin/students/Show.vue'),
  Leaders: () => import('../pages/admin/leaders/Index.vue'),
  Dormitories: () => import('../pages/admin/dormitories/Index.vue'),
  Buildings: () => import('../pages/admin/buildings/Index.vue'),
  Floors: () => import('../pages/admin/floors/Index.vue'),
  Rooms: () => import('../pages/admin/rooms/Index.vue'),
  Beds: () => import('../pages/admin/beds/Index.vue'),
  Assignments: () => import('../pages/admin/assignments/Index.vue'),
  Billing: () => import('../pages/admin/billing/Index.vue'),
  BillingCreate: () => import('../pages/admin/billing/Create.vue'),
  BillingDiscount: () => import('../pages/admin/billing/Discount.vue'),
  BillingShow: () => import('../pages/admin/billing/Show.vue'),
  Payments: () => import('../pages/admin/payments/Index.vue'),
  PaymentShow: () => import('../pages/admin/payments/Show.vue'),
  Maintenance: () => import('../pages/admin/maintenance/Index.vue'),
  Announcements: () => import('../pages/admin/announcements/Index.vue'),
  Documents: () => import('../pages/admin/documents/Index.vue'),
  Reports: () => import('../pages/admin/reports/Index.vue'),
  Settings: () => import('../pages/admin/settings/Index.vue'),
};

const studentPages = {
  Dashboard: () => import('../pages/student/Dashboard.vue'),
  MyRoom: () => import('../pages/student/MyRoom.vue'),
  Billing: () => import('../pages/student/Billing.vue'),
  Payments: () => import('../pages/student/Payments.vue'),
  Maintenance: () => import('../pages/student/Maintenance.vue'),
  Documents: () => import('../pages/student/Documents.vue'),
  Profile: ProfilePage,
};

const routes = [
  // ---- Guest / auth pages: wrapped in the centered AuthLayout card ----
  {
    path: '/',
    component: () => import('../layouts/AuthLayout.vue'),
    children: [
      { path: '', name: 'root', redirect: () => { const r = localStorage.getItem('dormpay_role'); return r === 'admin' ? '/admin/dashboard' : r === 'leader' ? '/leader/dashboard' : '/student/dashboard'; } },
      { path: 'login', name: 'login', component: () => import('../pages/auth/Login.vue'), meta: { guest: true } },
      { path: 'register', name: 'register', component: () => import('../pages/auth/Register.vue'), meta: { guest: true } },
      { path: 'forgot-password', name: 'forgot', component: () => import('../pages/auth/ForgotPassword.vue'), meta: { guest: true } },
      // Landing spot for the "Continue with Google" OAuth redirect
      { path: 'auth/google/callback', name: 'google-callback', component: () => import('../pages/auth/GoogleCallback.vue') },
    ],
  },
  {
    path: '/admin', component: () => import('../layouts/AdminLayout.vue'), meta: { auth: true, role: 'admin' },
    children: [
      { path: '', redirect: '/admin/dashboard' },
      { path: 'dashboard', component: adminPages.Dashboard, meta: { title: 'nav.dashboard' } },
      { path: 'chat', component: ChatPage, meta: { title: 'nav.chat' } },
      { path: 'meetings', component: MeetingsIndex, meta: { title: 'nav.meetings' } },
      { path: 'meetings/:id', component: MeetingShow, meta: { title: 'nav.meetings' } },
      { path: 'approvals', component: adminPages.Approvals, meta: { title: 'approvals.title' } },
      { path: 'students', component: adminPages.StudentsIndex, meta: { title: 'nav.students' } },
      { path: 'students/create', component: adminPages.StudentForm, meta: { title: 'Add Student' } },
      { path: 'students/:id', component: adminPages.StudentShow, meta: { title: 'Student Profile' } },
      { path: 'students/:id/edit', component: adminPages.StudentForm, meta: { title: 'Edit Student' } },
      { path: 'leaders', component: adminPages.Leaders, meta: { title: 'nav.leaders' } },
      { path: 'dormitories', component: adminPages.Dormitories, meta: { title: 'nav.dormitories' } },
      { path: 'buildings', component: adminPages.Buildings, meta: { title: 'nav.buildings' } },
      { path: 'floors', component: adminPages.Floors, meta: { title: 'nav.floors' } },
      { path: 'rooms', component: adminPages.Rooms, meta: { title: 'nav.rooms' } },
      { path: 'beds', component: adminPages.Beds, meta: { title: 'nav.beds' } },
      { path: 'assignments', component: adminPages.Assignments, meta: { title: 'nav.assignments' } },
      { path: 'billing', component: adminPages.Billing, meta: { title: 'nav.billing' } },
      { path: 'billing/create', component: adminPages.BillingCreate, meta: { title: 'Create Invoice' } },
      // A single student's discount. It sits above billing/:id, otherwise the
      // wildcard would read "discount" as the id of an invoice.
      { path: 'billing/discount/:studentId', component: adminPages.BillingDiscount, meta: { title: 'Student Discount' } },
      { path: 'billing/:id', component: adminPages.BillingShow, meta: { title: 'Invoice' } },
      { path: 'payments', component: adminPages.Payments, meta: { title: 'nav.payments' } },
      { path: 'payments/:id', component: adminPages.PaymentShow, meta: { title: 'Receipt' } },
      { path: 'maintenance', component: adminPages.Maintenance, meta: { title: 'nav.maintenance' } },
      { path: 'announcements', component: adminPages.Announcements, meta: { title: 'nav.announcements' } },
      { path: 'documents', component: adminPages.Documents, meta: { title: 'nav.documents' } },
      { path: 'reports', component: adminPages.Reports, meta: { title: 'nav.reports' } },
      { path: 'settings', component: adminPages.Settings, meta: { title: 'nav.settings' } },
      { path: 'notifications', component: NotificationsPage, meta: { title: 'nav.notifications' } },
      { path: 'profile', component: ProfilePage, meta: { title: 'profile.title' } },
    ],
  },
  {
    path: '/leader', component: () => import('../layouts/LeaderLayout.vue'), meta: { auth: true, role: 'leader' },
    children: [
      { path: '', redirect: '/leader/dashboard' },
      { path: 'dashboard', component: () => import('../pages/leader/Dashboard.vue'), meta: { title: 'nav.dashboard' } },
      { path: 'chat', component: ChatPage, meta: { title: 'nav.chat' } },
      { path: 'meetings', component: MeetingsIndex, meta: { title: 'nav.meetings' } },
      { path: 'meetings/:id', component: MeetingShow, meta: { title: 'nav.meetings' } },
      { path: 'students', component: () => import('../pages/leader/Students.vue'), meta: { title: 'nav.students' } },
      { path: 'rooms', component: () => import('../pages/leader/Rooms.vue'), meta: { title: 'nav.rooms' } },
      { path: 'beds', component: () => import('../pages/leader/Beds.vue'), meta: { title: 'nav.beds' } },
      { path: 'billing', component: () => import('../pages/leader/Billing.vue'), meta: { title: 'nav.billing' } },
      { path: 'payments', component: () => import('../pages/leader/Payments.vue'), meta: { title: 'nav.payments' } },
      { path: 'maintenance', component: () => import('../pages/leader/Maintenance.vue'), meta: { title: 'nav.maintenance' } },
      { path: 'announcements', component: () => import('../pages/leader/Announcements.vue'), meta: { title: 'nav.announcements' } },
      { path: 'reports', component: () => import('../pages/leader/Reports.vue'), meta: { title: 'nav.reports' } },
      { path: 'notifications', component: NotificationsPage, meta: { title: 'nav.notifications' } },
      { path: 'profile', component: ProfilePage, meta: { title: 'profile.title' } },
    ],
  },
  {
    path: '/student', component: () => import('../layouts/StudentLayout.vue'), meta: { auth: true, role: 'student' },
    children: [
      { path: '', redirect: '/student/dashboard' },
      { path: 'dashboard', component: studentPages.Dashboard, meta: { title: 'nav.dashboard' } },
      { path: 'chat', component: ChatPage, meta: { title: 'nav.chat' } },
      { path: 'meetings', component: MeetingsIndex, meta: { title: 'nav.meetings' } },
      { path: 'meetings/:id', component: MeetingShow, meta: { title: 'nav.meetings' } },
      { path: 'room', component: studentPages.MyRoom, meta: { title: 'nav.myRoom' } },
      { path: 'billing', component: studentPages.Billing, meta: { title: 'nav.billing' } },
      { path: 'payments', component: studentPages.Payments, meta: { title: 'nav.payments' } },
      { path: 'maintenance', component: studentPages.Maintenance, meta: { title: 'nav.maintenance' } },
      { path: 'documents', component: studentPages.Documents, meta: { title: 'nav.documents' } },
      { path: 'notifications', component: NotificationsPage, meta: { title: 'nav.notifications' } },
      { path: 'profile', component: studentPages.Profile, meta: { title: 'nav.profile' } },
    ],
  },
  // The QR code at a meeting points here. It sits outside the role layouts so
  // one code works for everybody, and is guarded so a signed-out scan is sent
  // to the login page and then straight back to the check-in.
  { path: '/checkin/:token', component: () => import('../pages/meetings/CheckIn.vue'), meta: { auth: true } },

  // Somebody's own QR carries this URL, so a phone's camera app can open it.
  // Staff only in practice - the page itself explains that to anybody else.
  { path: '/scan/:token', component: () => import('../pages/meetings/ScanLanding.vue'), meta: { auth: true } },

  { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({ history: createWebHistory(), routes });

router.beforeEach((to) => {
  const token = localStorage.getItem('dormpay_token');
  const role = localStorage.getItem('dormpay_role');
  const home = role === 'admin' ? '/admin/dashboard' : role === 'leader' ? '/leader/dashboard' : '/student/dashboard';

  // Keep the destination when signing in is required, so scanning a meeting QR
  // while logged out still lands on the check-in afterwards.
  if (to.meta.auth && !token) {
    localStorage.setItem('dormpay_redirect', to.fullPath);
    return '/login';
  }
  if (to.matched.some((r) => r.meta.role) && to.meta.role && to.meta.role !== role) return token ? home : '/login';
  if (to.meta.guest && token) return localStorage.getItem('dormpay_redirect') || home;
  return true;
});

export default router;