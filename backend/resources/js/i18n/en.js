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
