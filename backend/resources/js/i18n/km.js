/*
|--------------------------------------------------------------------------
| Khmer
|--------------------------------------------------------------------------
| The same keys as en.js, in the same order, so the two read side by side.
|
| Write the Khmer here as UTF-8 Khmer script, never transliterated and never
| pasted through a Windows-1252 round trip: the page would still load, every
| key would still match, and the screen would show `áž€áž¶ážš...` instead of
| words. npm run check:i18n looks for exactly that.
*/
export default {
    /* The switch itself. */
    locale: {
        label: 'ភាសា',
        switch: 'ភាសាដែល Console នេះបង្ហាញ',
        en: 'អង់គ្លេស',
        km: 'ខ្មែរ',
        short: {
            en: 'EN',
            km: 'ខ្មែរ',
        },
    },

    /* Words more than one page uses. */
    common: {
        refresh: 'ផ្ទុកឡើងវិញ',
        cancel: 'បោះបង់',
        save: 'រក្សាទុក',
        close: 'បិទ',
    },

    /* AppTable: the toolbar, the batch bar and the empty state. */
    table: {
        search: 'ស្វែងរក...',
        selectedOf: 'បានជ្រើសពី {total} ជួរ',
        selectAll: 'ជ្រើសទាំងអស់ ({total})',
        clear: 'ជម្រះ',
        exportExcel: 'នាំចេញ Excel',
        exportSelected: 'នាំចេញ Excel ({count})',
        exportHint: 'នាំចេញទិន្នន័យតារាងទៅ Excel (.xlsx)',
        exportSelectedHint: 'នាំចេញជួរដែលបានជ្រើសទៅ Excel (.xlsx)',
        compact: 'បង្រួម',
        normal: 'ធម្មតា',
        toCompact: 'ប្តូរទៅចន្លោះបង្រួម',
        toComfortable: 'ប្តូរទៅចន្លោះធម្មតា',
        selectAllRows: 'ជ្រើសគ្រប់ជួរនៅទំព័រនេះ',
        actions: 'សកម្មភាព',
        yes: 'បាទ/ចាស',
        no: 'ទេ',
    },

    /* AppPagination: the row count line under every table. */
    pagination: {
        show: 'បង្ហាញ',
        perPage: 'ក្នុងមួយទំព័រ',
        showing: 'កំពុងបង្ហាញ',
        of: 'ក្នុងចំណោម',
        entries: 'ជួរ',
        rowsPerPage: 'ជួរក្នុងមួយទំព័រ',
        first: 'ទំព័រដំបូង',
        previous: 'ទំព័រមុន',
        next: 'ទំព័របន្ទាប់',
        last: 'ទំព័រចុងក្រោយ',
    },


    /* AppTopbar: where you are, said under the page name. */
    topbar: {
        dashboard: 'ផ្ទាំងគ្រប់គ្រង',
        workspace: '{role}',
        unread: '{count} ការជូនដំណឹងមិនទាន់អាន',
    },

    /* AppComingSoon: a section of the dashboard with no screen behind it yet. */
    comingSoon: {
        title: '{title} មិនទាន់បានបង្កើតនៅឡើយទេ',
    },

    /* layouts/default.vue - the public header and footer. */
    public: {
        footer: '© {year} GSCDorm - អន្តេវាសិកដ្ឋាន វិក្កយបត្រ និងការជួសជុល នៅកន្លែងតែមួយ។',
    },

    /* layouts/auth.vue - the card behind /login and /register. */
    authShell: {
        heading: '{name} ចូលប្រើតែម្តង។',
        body: 'បន្ទប់ និងគ្រែ វិក្កយបត្រប្រចាំខែ ការទូទាត់សាច់ប្រាក់ និង KHQR ការជួសជុល និងសេចក្តីជូនដំណឹងទាំងអស់ នៅកន្លែងតែមួយសម្រាប់ការិយាល័យ និងនិស្សិត។',
    },

    /* pages/login.vue */
    login: {
        title: 'ចូលប្រើ',
        subtitle: '{name}។ បន្ទប់ វិក្កយបត្រ និងការទូទាត់ទាំងអស់ នៅចម្ងាយការចូលប្រើតែមួយ។',
        password: 'ពាក្យសម្ងាត់',
        passwordPlaceholder: 'ពាក្យសម្ងាត់របស់អ្នក',
        showPassword: 'បង្ហាញពាក្យសម្ងាត់',
        hidePassword: 'លាក់ពាក្យសម្ងាត់',
        submit: 'ចូលប្រើ',
        submitting: 'កំពុងចូល...',
        google: 'បន្តដោយ Google',
        or: 'ឬ',
        noAccount: 'មិនទាន់មានគណនី? ការិយាល័យអន្តេវាសិកដ្ឋានអនុម័តគណនីថ្មីគ្រប់រូប។',
        register: 'ចុះឈ្មោះជានិស្សិត',
        welcome: 'សូមស្វាគមន៍ការត្រឡប់មកវិញ {name}',
        badCredentials: 'ព័ត៌មានចូលប្រើមិនត្រូវនឹងគណនីណាមួយទេ។',
        noReason: 'មិនបានផ្តល់មូលហេតុ',
        furtherNotice: 'ដល់ការជូនដំណឹងបន្ទាប់',
    },

    /* pages/register.vue */
    register: {
        sentBody: '{name} បានទទួលព័ត៌មានរបស់អ្នក។ គណនីរបស់អ្នកនៅបិទ រហូតដល់មានអ្នកនៅការិយាល័យបញ្ជាក់។',
        idBody: 'លេខដែលបោះពុម្ពលើវា និងរូបថតម្ខាងៗ - ការិយាល័យពិនិត្យមុនពេលបើកគណនី។ ពាក្យសម្ងាត់គឺចុងក្រោយ។',
        idHint: 'សរសេរដូចនៅលើកាត ទាំងលេខ និងអក្សរ។',
        yearsOld: 'អាយុ {age} ឆ្នាំ',
    },

    /* pages/dashboard/system/index.vue - the developer console. */
    system: {
        eyebrow: 'អ្នកគ្រប់គ្រងប្រព័ន្ធជាន់ខ្ពស់',
        title: 'ប្រព័ន្ធ និងអ្នកប្រើប្រាស់',
        subtitle: 'ឧបករណ៍គ្រប់គ្រងសម្រាប់អ្នកអភិវឌ្ឍន៍៖ តួនាទី ព័ត៌មានចូលប្រើ ទិន្នន័យ និងប្រតិបត្តិការប្រព័ន្ធ។',
        actions: {
            save: 'រក្សាទុកទិន្នន័យទាំងអស់',
            saving: 'កំពុងរៀបចំ...',
            cache: 'សម្អាត Cache',
            billing: 'វិក្កយបត្រតួនាទីរហ័ស',
            account: 'គណនីថ្មី',
        },
        banner: {
            title: 'សិទ្ធិពេញលេញលើប្រព័ន្ធត្រូវបានបើក',
            body: 'អ្នកមានការគ្រប់គ្រងគ្មានដែនកំណត់លើទិន្នន័យ សិទ្ធិអ្នកប្រើប្រាស់ និង Cache។',
        },
        tabs: {
            users: 'អ្នកប្រើប្រាស់ និងតួនាទី',
            system: 'រោគវិនិច្ឆ័យ និងទិន្នន័យ',
            cache: 'Terminal សម្រាប់ Cache',
            features: 'បិទមុខងារ និង Route',
            audit: 'សវនកម្ម និងការវាយប្រហារ',
            defense: 'ជញ្ជាំងភ្លើង និងការការពារ',
            off: '{count} បិទ',
            threats: '{count} គ្រោះថ្នាក់',
            jailed: '{count} ជាប់ឃុំ',
        },
    },
};
