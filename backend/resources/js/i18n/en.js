/*
|--------------------------------------------------------------------------
| English
|--------------------------------------------------------------------------
| The strings the app reads through `useLocale().t('key')`, grouped by the
| page that owns them. `scripts/check-i18n.mjs` (npm run check:i18n) holds
| this file and km.js to the same keys, the same {placeholders}, and no
| mojibake in the Khmer, so a half-translated screen cannot ship.
|
| Adding a language is one file beside this one and one line in useLocale.js;
| adding a screen's copy is one namespace here and in km.js.
*/
export default {
    /* The switch itself. */
    locale: {
        label: 'Language',
        switch: 'The language this console is read in',
        en: 'English',
        km: 'Khmer',
        short: {
            en: 'EN',
            km: 'ខ្មែរ',
        },
    },

    /* Words more than one page uses. */
    common: {
        refresh: 'Refresh',
        cancel: 'Cancel',
        save: 'Save',
        close: 'Close',
    },

    /* AppTable: the toolbar, the batch bar and the empty state. */
    table: {
        search: 'Search…',
        selectedOf: 'selected of {total}',
        selectAll: 'Select all ({total})',
        clear: 'Clear',
        exportExcel: 'Export Excel',
        exportSelected: 'Export Excel ({count})',
        exportHint: 'Export table data to Excel (.xlsx)',
        exportSelectedHint: 'Export selected rows to Excel (.xlsx)',
        compact: 'Compact',
        normal: 'Normal',
        toCompact: 'Switch to compact spacing',
        toComfortable: 'Switch to comfortable spacing',
        selectAllRows: 'Select all rows on this page',
        actions: 'Actions',
        yes: 'Yes',
        no: 'No',
    },

    /* AppPagination: the row count line under every table. */
    pagination: {
        show: 'Show',
        perPage: 'per page',
        showing: 'Showing',
        of: 'of',
        entries: 'entries',
        rowsPerPage: 'Rows per page',
        first: 'First page',
        previous: 'Previous page',
        next: 'Next page',
        last: 'Last page',
    },


    /* AppTopbar: where you are, said under the page name. */
    topbar: {
        dashboard: 'Dashboard',
        workspace: '{role} workspace',
        unread: '{count} unread notifications',
    },

    /* AppComingSoon: a section of the dashboard with no screen behind it yet. */
    comingSoon: {
        title: '{title} is not built yet',
    },

    /* layouts/default.vue - the public header and footer. */
    public: {
        footer: '© {year} GSCDorm. Student housing, bills and maintenance in one place.',
    },

    /* layouts/auth.vue - the card behind /login and /register. */
    authShell: {
        heading: '{name}, in one sign-in.',
        body: 'Rooms and beds, the monthly invoice, cash and KHQR payments, maintenance and every announcement - right where the office and the students both look.',
    },

    /* pages/login.vue */
    login: {
        title: 'Sign in',
        subtitle: '{name}. Your room, your invoice and every payment, one sign-in away.',
        password: 'Password',
        passwordPlaceholder: 'Your password',
        showPassword: 'Show the password',
        hidePassword: 'Hide the password',
        submit: 'Sign in',
        submitting: 'Signing in…',
        google: 'Continue with Google',
        or: 'or',
        noAccount: 'No account yet? The dorm office approves every new one.',
        register: 'Register as a student',
        welcome: 'Welcome back, {name}',
        badCredentials: 'Those credentials did not match an account.',
        noReason: 'No specific reason provided',
        furtherNotice: 'Further notice',
    },

    /* pages/register.vue */
    register: {
        sentBody: '{name} has your details. Your account stays closed until somebody in the office confirms it.',
        idBody: 'The number printed on it and a photo of each side - the office checks them before the account opens. The password comes last.',
        idHint: 'Exactly as it is written on the card, digits and letters.',
        yearsOld: '{age} years old',
    },

    /* pages/dashboard/system/index.vue - the developer console. */
    system: {
        eyebrow: 'Developer Super Admin',
        title: 'System & Users Console',
        subtitle: 'Developer master controller: roles, credentials, database breakdown, and system operations.',
        actions: {
            save: 'Save All Data',
            saving: 'Preparing…',
            cache: 'Clear Cache',
            billing: 'Quick Role Billing',
            account: 'New Account',
        },
        banner: {
            title: 'Full System Access Active',
            body: 'You have unrestricted control across database records, user permissions, and cache memory.',
        },
        tabs: {
            users: 'Users & Roles',
            system: 'Diagnostics & Entities',
            cache: 'Cache Terminal',
            features: 'Function & Route Kill-Switch',
            audit: 'Audit & Attack Intelligence',
            defense: 'Firewall & Defense',
            off: '{count} OFF',
            threats: '{count} THREATS',
            jailed: '{count} JAILED',
        },
    },
};
