import { DASHBOARD_PAGES, buildRouteCodes } from '~/utils/route-codes';

/*
|--------------------------------------------------------------------------
| Constants shared by every page
|--------------------------------------------------------------------------
| The role names, the menu each role is given, and the colour every status is
| painted in. They mirror the Laravel side (app/Models) so a status is written
| once here and looks the same on every page.
*/

/*
|--------------------------------------------------------------------------
| Where the app lives
|--------------------------------------------------------------------------
| Nothing is mounted where you would look for it. Laravel hands the browser one
| random-looking segment (config/app.php, ADMIN_PATH) and every page hangs off
| it - and the page's own word is scrambled too (utils/route-codes.js):
|
|   https://gscdorm.com/x7k2mq9/1whbbf8          Students
|   https://gscdorm.com/x7k2mq9/0noosku/12       invoice 12
|   https://gscdorm.com/x7k2mq9/<login>          the sign-in page
|   https://gscdorm.com/x7k2mq9/<checkin>/abc    a meeting QR code
|
| The pages still write `/dashboard/students` or `/login` - that is what the
| route table and the menus read like - and `adminPath()` turns that into the
| address that is really used, once, before anything is rendered (see
| nuxt-compat.js, where NuxtLink does it for links, and useNuxtCompat.js, where
| navigateTo does it for code). The PHP side builds the same addresses from the
| same sum (app/Support/RouteCodes.php), because the QR codes and the Google
| landing are made there. A link, a redirect or a bookmark therefore never
| shows a word that says what the page is, and changing ADMIN_PATH moves the
| whole app to new addresses at once.
*/

/** Used when the page was not rendered by Blade (a unit test, a stray build). */
const FALLBACK_ADMIN_PATH = 'x7k2mq9';

function readAdminPath() {
    const injected = typeof window !== 'undefined' ? window.__GSCDORM__?.adminPath : '';
    const value = String(injected || import.meta.env.VITE_ADMIN_PATH || FALLBACK_ADMIN_PATH);

    return value.replace(/^\/+|\/+$/g, '') || FALLBACK_ADMIN_PATH;
}

/** The one segment the dashboard answers on, without slashes. */
export const ADMIN_SEGMENT = readAdminPath();

/** The same segment with its leading slash: what URLs actually start with. */
export const ADMIN_BASE = `/${ADMIN_SEGMENT}`;

/** What the route table and the menus call the dashboard. */
export const DASHBOARD_ROOT = '/dashboard';

/**
 * The word every page answers on here: `Map { 'students' => '1whbbf8', ... }`.
 * Built from ADMIN_SEGMENT itself, so the map differs on every deployment and
 * rotating ADMIN_PATH rotates all of it (utils/route-codes.js).
 */
const PAGE_CODES = buildRouteCodes(ADMIN_SEGMENT);

/**
 * '/dashboard/billing/12' -> '/x7k2mq9/0noosku/12'
 * '/dashboard/billing/12?pay=1' -> '/x7k2mq9/0noosku/12?pay=1'
 * '/login' -> '/x7k2mq9/<seven characters>'
 * '/checkin/:token' -> '/x7k2mq9/<seven characters>/:token'
 *
 * Every page of the app is answered under the one segment, so the way in is as
 * hard to guess as the pages behind it. A path whose first word is not a page
 * (`/api/...`, a file, a URL that is already the real one) is handed back
 * untouched, which is what lets this one helper sit in front of every link. A
 * segment that is not a word - `:id` in the route table, an invoice number, a
 * check-in token - is left as it is, so only the page's own word is scrambled.
 */
export function adminPath(to) {
    if (typeof to !== 'string') return to;

    // The query and the hash belong to the page, not to its address.
    const cut = to.search(/[?#]/);
    const path = cut === -1 ? to : to.slice(0, cut);
    const tail = cut === -1 ? '' : to.slice(cut);

    // A URL, an anchor, or the root: none of them is a page we hide.
    if (!path.startsWith('/') || path === '/') return to;

    const clean = path.replace(/\/+$/, '') || '/';

    if (clean === DASHBOARD_ROOT) return ADMIN_BASE + tail;

    // `/dashboard/students` hides `students`; `/login` hides `login`.
    const rest = clean.startsWith(`${DASHBOARD_ROOT}/`)
        ? clean.slice(DASHBOARD_ROOT.length + 1)
        : clean.slice(1);

    const segments = rest.split('/');

    // The dashboard's own pages are known by their map; a page in front of it
    // is only a page if the map says so - `/api/bills` must not be touched.
    if (!clean.startsWith(`${DASHBOARD_ROOT}/`) && !PAGE_CODES.has(segments[0])) return to;

    const hidden = segments.map((segment) => PAGE_CODES.get(segment) || segment).join('/');

    return `${ADMIN_BASE}/${hidden}${tail}`;
}

/**
 * True for an address the app answers on: the dashboard's, a page in front of
 * it, or the check-in / scan page a QR code points at.
 */
export function isAppPath(path) {
    const value = String(path || '');

    if (value !== ADMIN_BASE && !value.startsWith(`${ADMIN_BASE}/`)) return false;

    const rest = value.slice(ADMIN_BASE.length).replace(/^\//, '');

    return !rest || WORDS_BY_CODE.has(rest.split('/')[0]);
}

/** True for the dashboard's own address, and for everything under it. */
export function isAdminPath(path) {
    const value = String(path || '');

    if (!isAppPath(value)) return false;

    const rest = value.slice(ADMIN_BASE.length).replace(/^\//, '');

    return !rest || DASHBOARD_WORDS.has(WORDS_BY_CODE.get(rest.split('/')[0]));
}

/** The word behind each set of characters: `Map { '1whbbf8' => 'students', ... }`. */
const WORDS_BY_CODE = new Map([...PAGE_CODES].map(([word, code]) => [code, word]));

/** Which of those words hang off /dashboard; the rest are pages in front of it. */
const DASHBOARD_WORDS = new Set(DASHBOARD_PAGES);

/**
 * The address read back in the words the app writes: the reverse of adminPath().
 *
 *   '/x7k2mq9/0noosku/12' -> '/dashboard/billing/12'
 *   '/x7k2mq9'            -> '/dashboard'
 *   '/x7k2mq9/<login>'    -> '/login'
 *
 * Anything the app does not answer on is handed back untouched. The menus are
 * what need it: an item asks "is this the page in the address bar?", and
 * `/dashboard/...` is the only spelling the app speaks - so the address is read
 * back into it first, and no component has to know the characters a page hides
 * behind (`billing/create` hides behind two sets of them).
 */
export function appPath(path) {
    const value = String(path || '');

    if (!isAppPath(value)) return value;

    const rest = value.slice(ADMIN_BASE.length).replace(/^\//, '');

    if (!rest) return DASHBOARD_ROOT;

    const words = rest.split('/').map((segment) => WORDS_BY_CODE.get(segment) || segment);

    return DASHBOARD_WORDS.has(words[0]) ? [DASHBOARD_ROOT, ...words].join('/') : `/${words.join('/')}`;
}

/** appPath(), for the dashboard's own pages - what the menus compare against. */
export function dashboardPath(path) {
    return appPath(path);
}

/**
 * Is the page in the address bar the one the menu calls `to`?
 *
 *   isAtPath('/x7k2mq9/0noosku/12', '/dashboard/billing')       -> true
 *   isAtPath('/x7k2mq9/0noosku/1e6z9yi', '/dashboard/billing')  -> true
 *   isAtPath('/x7k2mq9/1whbbf8', '/dashboard/billing')          -> false
 *
 * Both sides are put back in `/dashboard` terms first, so a component never
 * spells out the characters a page answers on - and a page that lives under
 * another (`billing/create`) still lights up its parent.
 */
export function isAtPath(path, to) {
    const here = dashboardPath(path);
    const target = String(to || '');

    if (target === DASHBOARD_ROOT) return here === DASHBOARD_ROOT;

    return here === target || here.startsWith(`${target}/`);
}

export const ROLES = {
    SUPER_ADMIN: 'super_admin',
    ADMIN: 'admin',
    LEADER: 'leader',
    STUDENT: 'student',
};

/** The currency the database stores everything in. */
export const BASE_CURRENCY = 'USD';

export const DEFAULT_KHR_RATE = 4100;

export const TIMEZONE = 'Asia/Phnom_Penh';

/** nav.<role> - the sidebar, per role. `icon` is a @lucide/vue component name. */
export const MENUS = {
    super_admin: [
        { label: 'Overview', to: '/dashboard', icon: 'LayoutDashboard' },
        { label: 'System & Users', to: '/dashboard/system', icon: 'Terminal' },
        { label: 'Reports', to: '/dashboard/reports', icon: 'BarChart3' },
        { label: 'Students', to: '/dashboard/students', icon: 'Users' },
        { label: 'Approvals', to: '/dashboard/approvals', icon: 'UserCheck' },
        { label: 'Leaders', to: '/dashboard/leaders', icon: 'ShieldCheck' },
        { label: 'Occupancy', to: '/dashboard/rooms', icon: 'Building2' },
        { label: 'Billing', to: '/dashboard/billing', icon: 'Receipt' },
        { label: 'Payments', to: '/dashboard/payments', icon: 'CreditCard' },
        { label: 'Maintenance', to: '/dashboard/maintenance', icon: 'Wrench' },
        { label: 'Meetings', to: '/dashboard/meetings', icon: 'CalendarCheck' },
        { label: 'Announcements', to: '/dashboard/announcements', icon: 'Megaphone' },
        { label: 'Documents', to: '/dashboard/documents', icon: 'FileText' },
        { label: 'Chat', to: '/dashboard/chat', icon: 'MessageSquare' },
        { label: 'Settings', to: '/dashboard/settings', icon: 'Settings' },
    ],
    admin: [
        { label: 'Overview', to: '/dashboard', icon: 'LayoutDashboard' },
        { label: 'Reports', to: '/dashboard/reports', icon: 'BarChart3' },
        { label: 'Students', to: '/dashboard/students', icon: 'Users' },
        { label: 'Approvals', to: '/dashboard/approvals', icon: 'UserCheck' },
        { label: 'Leaders', to: '/dashboard/leaders', icon: 'ShieldCheck' },
        { label: 'Occupancy', to: '/dashboard/rooms', icon: 'Building2' },
        { label: 'Billing', to: '/dashboard/billing', icon: 'Receipt' },
        { label: 'Payments', to: '/dashboard/payments', icon: 'CreditCard' },
        { label: 'Maintenance', to: '/dashboard/maintenance', icon: 'Wrench' },
        { label: 'Meetings', to: '/dashboard/meetings', icon: 'CalendarCheck' },
        { label: 'Announcements', to: '/dashboard/announcements', icon: 'Megaphone' },
        { label: 'Documents', to: '/dashboard/documents', icon: 'FileText' },
        { label: 'Chat', to: '/dashboard/chat', icon: 'MessageSquare' },
        { label: 'Settings', to: '/dashboard/settings', icon: 'Settings' },
    ],
    leader: [
        { label: 'Overview', to: '/dashboard', icon: 'LayoutDashboard' },
        { label: 'Students', to: '/dashboard/students', icon: 'Users' },
        { label: 'Occupancy', to: '/dashboard/rooms', icon: 'Building2' },
        { label: 'Billing', to: '/dashboard/billing', icon: 'Receipt' },
        { label: 'Payments', to: '/dashboard/payments', icon: 'CreditCard' },
        { label: 'Maintenance', to: '/dashboard/maintenance', icon: 'Wrench' },
        { label: 'Meetings', to: '/dashboard/meetings', icon: 'CalendarCheck' },
        { label: 'Announcements', to: '/dashboard/announcements', icon: 'Megaphone' },
        { label: 'Documents', to: '/dashboard/documents', icon: 'FileText' },
        { label: 'Chat', to: '/dashboard/chat', icon: 'MessageSquare' },
    ],
    student: [
        { label: 'Overview', to: '/dashboard', icon: 'LayoutDashboard' },
        { label: 'My room', to: '/dashboard/rooms', icon: 'DoorOpen' },
        { label: 'Billing', to: '/dashboard/billing', icon: 'Receipt' },
        { label: 'Payments', to: '/dashboard/payments', icon: 'CreditCard' },
        { label: 'Maintenance', to: '/dashboard/maintenance', icon: 'Wrench' },
        { label: 'Meetings', to: '/dashboard/meetings', icon: 'CalendarCheck' },
        { label: 'Announcements', to: '/dashboard/announcements', icon: 'Megaphone' },
        { label: 'Documents', to: '/dashboard/documents', icon: 'FileText' },
        { label: 'Chat', to: '/dashboard/chat', icon: 'MessageSquare' },
    ],
};

/** Always at the foot of the sidebar / in the top bar, for every role. */
export const ACCOUNT_MENU = [
    { label: 'Notifications', to: '/dashboard/notifications', icon: 'Bell' },
    { label: 'My profile', to: '/dashboard/profile', icon: 'CircleUser' },
];

/* ---------------------------------------------------------------------------
   Colours for a status, a priority, a role or an audience.
   One table, so `paid` is green on the dashboard, in a table and in a filter.
--------------------------------------------------------------------------- */
const TONES = {
    // Meeting & chat attendance
    open: 'emerald',
    present: 'emerald',
    late: 'amber',
    excused: 'sky',
    // Bills and payments
    paid: 'emerald',
    completed: 'emerald',
    approved: 'emerald',
    resolved: 'emerald',
    active: 'emerald',
    published: 'emerald',
    available: 'emerald',
    unpaid: 'amber',
    partial: 'sky',
    pending: 'amber',
    submitted: 'sky',
    in_progress: 'sky',
    occupied: 'violet',
    reserved: 'violet',
    overdue: 'rose',
    rejected: 'rose',
    failed: 'rose',
    cancelled: 'rose',
    inactive: 'slate',
    closed: 'slate',
    maintenance: 'amber',
    draft: 'slate',
    // Priority
    low: 'slate',
    medium: 'sky',
    high: 'amber',
    urgent: 'rose',
    // Roles and audiences
    super_admin: 'rose',
    'super admin': 'rose',
    admin: 'violet',
    leader: 'sky',
    student: 'slate',
    all: 'violet',
    students: 'sky',
    leaders: 'sky',
    specific_floor: 'amber',
};

export function statusTone(status) {
    return TONES[String(status ?? '').toLowerCase()] || 'slate';
}

/** 'in_progress' -> 'In progress' */
export function humanise(value) {
    return String(value ?? '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());
}

export const PAYMENT_METHODS = [
    { value: 'aba', label: 'ABA Bank' },
    { value: 'wing', label: 'Wing' },
    { value: 'piay', label: 'Piay Pay' },
    { value: 'cash', label: 'Cash' },
    { value: 'bank_transfer', label: 'Bank transfer' },
    { value: 'credit_card', label: 'Credit card' },
];

export const MONTHS = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

export const STORAGE = {
    token: 'dormpay_fe_token',
    user: 'dormpay_fe_user',
    theme: 'dormpay_fe_theme',
    currency: 'dormpay_fe_currency',
    locale: 'dormpay_fe_locale',
    redirect: 'dormpay_fe_redirect',
};
