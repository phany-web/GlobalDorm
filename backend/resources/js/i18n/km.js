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
