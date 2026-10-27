<template>
    <div>
        <!-- ------------------------------------------------------------ hero -->
        <section class="relative overflow-hidden">
            <div class="aurora" />
            <div class="grid-lines absolute inset-0 opacity-50" />

            <div class="relative mx-auto w-full max-w-6xl px-4 py-16 sm:px-6 sm:py-24">
                <p class="badge badge-violet">
                    <Sparkles class="h-3.5 w-3.5" />
                    Built for a dormitory in Phnom Penh
                </p>

                <h1 class="mt-5 max-w-3xl text-4xl font-extrabold tracking-tight text-pretty sm:text-5xl">
                    {{ dormName }}, run from
                    <span class="gradient-text">one screen</span>
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-600 dark:text-slate-300">
                    GSCDorm keeps the whole house in step: dorms, floors, rooms and beds, the monthly
                    invoice, cash and KHQR payments, maintenance requests and the announcements
                    students need to see - with a dashboard for the office, the floor leader and the
                    student alike.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <NuxtLink to="/login" class="btn btn-primary">
                        Sign in to the dashboard
                        <ArrowRight class="h-4 w-4" />
                    </NuxtLink>
                    <a href="#features" class="btn btn-secondary">See what it does</a>
                </div>

                <dl class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    <div v-for="stat in stats" :key="stat.label" class="card card-hover card-sheen p-4.5 transition-all">
                        <dt class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">{{ stat.label }}</dt>
                        <dd class="mt-1.5 text-base font-black tracking-tight text-slate-900 dark:text-white">{{ stat.value }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <!-- -------------------------------------------------------- features -->
        <section id="features" class="relative border-t border-slate-200/70 bg-white/60 py-16 dark:border-white/10 dark:bg-white/5 sm:py-20">
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Everything the office and the students touch</h2>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    One API, one ledger. A number entered in the office appears on the student's own
                    screen without anybody copying it anywhere.
                </p>

                <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <article v-for="feature in features" :key="feature.title" class="card card-hover card-sheen group flex flex-col justify-between p-6 transition-all duration-300">
                        <div>
                            <span class="icon-chip bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300 transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3">
                                <component :is="feature.icon" class="h-5 w-5" />
                            </span>
                            <h3 class="mt-4 text-[15px] font-bold text-slate-900 dark:text-white">{{ feature.title }}</h3>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ feature.text }}</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- ------------------------------------------------------------- how -->
        <section id="how" class="py-16 sm:py-20">
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">From an empty bed to a settled month</h2>

                <ol class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <li v-for="(step, index) in steps" :key="step.title" class="card card-hover card-sheen p-6 transition-all">
                        <span class="badge badge-slate">Step {{ index + 1 }}</span>
                        <h3 class="mt-3.5 text-[15px] font-bold text-slate-900 dark:text-white">{{ step.title }}</h3>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ step.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- ----------------------------------------------------------- roles -->
        <section id="roles" class="border-y border-slate-200/70 bg-white/60 py-16 dark:border-white/10 dark:bg-white/5 sm:py-20">
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Three roles, one house</h2>
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Everybody signs in to the same dashboard, and sees exactly what their role is
                    allowed to see.
                </p>

                <div class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <article v-for="role in roles" :key="role.name" class="card card-hover card-sheen group flex flex-col p-6 transition-all duration-300">
                        <span class="badge w-fit" :class="role.tone">{{ role.name }}</span>
                        <span class="icon-chip mt-4 bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300 transition-transform duration-300 group-hover:scale-105 group-hover:-rotate-3">
                            <component :is="role.icon" class="h-5 w-5" />
                        </span>
                        <h3 class="mt-3.5 text-[15px] font-bold text-slate-900 dark:text-white">{{ role.headline }}</h3>
                        <ul class="mt-3 space-y-2">
                            <li v-for="line in role.points" :key="line" class="flex items-start gap-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                <CircleCheckBig class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500" />
                                <span>{{ line }}</span>
                            </li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <!-- ----------------------------------------------------------- rules -->
        <section id="rules" class="scroll-mt-24 py-16 sm:py-20">
            <div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="max-w-2xl">
                        <p class="badge badge-violet" lang="km">
                            <ListChecks class="h-3.5 w-3.5" />
                            ច្បាប់របស់អាគារ
                        </p>
                        <h2 class="mt-4 text-2xl font-extrabold tracking-tight sm:text-3xl">
                            Sixteen rules, agreed before the key
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            Every member reads the same list before a bed is handed over. The red amounts are
                            the fine that follows a broken rule - charged by the office like any other bill.
                        </p>
                    </div>

                    <p class="badge badge-slate" lang="km">
                        <ScrollText class="h-3.5 w-3.5" />
                        ១៦ ច្បាប់
                    </p>
                </div>

                <!-- The consent sits above the list, so the sentence keeps its own wording. -->
                <div
                    class="mt-8 flex flex-col gap-4 rounded-2xl border border-amber-300/70 bg-amber-50/80 p-4 dark:border-amber-400/25 dark:bg-amber-500/10 sm:flex-row sm:items-center sm:justify-between"
                >
                    <label for="rules-agreed" class="flex cursor-pointer items-start gap-3 select-none">
                        <input
                            id="rules-agreed"
                            v-model="agreed"
                            type="checkbox"
                            class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer rounded-md border-slate-300 text-brand-600 focus:ring-2 focus:ring-brand-500/40 dark:border-white/20 dark:bg-white/5"
                        />
                        <span class="min-w-0">
                            <span lang="km" class="block text-[13px] font-bold text-amber-900 dark:text-amber-100">
                                ខ្ញុំយល់ព្រមចំពោះច្បាប់ខាងក្រោម៖
                            </span>
                            <span class="mt-1 block text-xs leading-relaxed text-amber-800/80 dark:text-amber-200/80">
                                I have read the sixteen rules below, and I accept them - fines included.
                            </span>
                        </span>
                    </label>

                    <Transition
                        enter-active-class="transition duration-200 ease-out"
                        enter-from-class="opacity-0 -translate-y-1"
                        leave-active-class="transition duration-100 ease-in"
                        leave-to-class="opacity-0"
                    >
                        <span v-if="agreed" class="badge badge-emerald w-fit shrink-0" lang="km">
                            <CircleCheckBig class="h-3.5 w-3.5" />
                            យល់ព្រមហើយ
                        </span>
                    </Transition>
                </div>

                <ol class="mt-4 grid grid-cols-1 gap-3 lg:grid-cols-2">
                    <li
                        v-for="rule in rules"
                        :key="rule.number"
                        class="card card-hover card-sheen flex gap-3.5 p-4 transition-all"
                    >
                        <span
                            class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-violet-500 text-[12px] font-black text-white"
                            lang="km"
                            aria-hidden="true"
                        >
                            {{ rule.number }}
                        </span>

                        <div class="min-w-0">
                            <p lang="km" class="text-[13px] leading-7 text-slate-700 dark:text-slate-200">
                                {{ rule.text }}
                            </p>
                            <p v-if="rule.fine" class="badge badge-rose mt-2" lang="km">
                                <TriangleAlert class="h-3 w-3" />
                                ផាកពិន័យ {{ rule.fine }}
                            </p>
                        </div>
                    </li>
                </ol>

                <div class="mt-5 flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                    <p lang="km" class="text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                        សូមអានច្បាប់ទាំង ១៦ មុនពេលចុះឈ្មោះ។ បើមានសំណួរ សួរអ្នកគ្រប់គ្រងជាន់របស់អ្នក។
                    </p>

                    <NuxtLink v-if="agreed" to="/register" class="btn btn-primary btn-sm shrink-0">
                        <span lang="km">បន្តទៅចុះឈ្មោះ</span>
                        <ArrowRight class="h-4 w-4" />
                    </NuxtLink>
                    <span
                        v-else
                        class="btn btn-secondary btn-sm shrink-0 cursor-default text-slate-400"
                        aria-disabled="true"
                    >
                        <Lock class="h-3.5 w-3.5" />
                        <span lang="km">ត្រូវយល់ព្រមជាមុន</span>
                    </span>
                </div>
            </div>
        </section>

        <!-- ------------------------------------------------------------- faq -->
        <section id="faq" class="py-16 sm:py-20">
            <div class="mx-auto w-full max-w-3xl px-4 sm:px-6">
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Questions the office is asked</h2>

                <div class="mt-8 space-y-3">
                    <details v-for="item in faqs" :key="item.q" class="card card-hover card-sheen p-5 transition-all">
                        <summary class="cursor-pointer list-none text-sm font-bold text-slate-800 dark:text-slate-100">
                            {{ item.q }}
                        </summary>
                        <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ item.a }}</p>
                    </details>
                </div>
            </div>
        </section>

        <!-- ------------------------------------------------------------- cta -->
        <section class="relative overflow-hidden bg-ink-900 py-16">
            <div class="aurora" />
            <div class="relative mx-auto flex w-full max-w-6xl flex-col items-start gap-6 px-4 sm:px-6 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-white">Already staying here?</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-300">
                        Sign in to see your room, this month's invoice and what is still outstanding -
                        or pay it in one tap with KHQR.
                    </p>
                </div>

                <NuxtLink to="/login" class="btn btn-primary shrink-0">
                    Open the dashboard
                    <ArrowRight class="h-4 w-4" />
                </NuxtLink>
            </div>
        </section>
    </div>
</template>

<script setup>
import {
    ArrowRight,
    Building2,
    CircleCheckBig,
    FileText,
    GraduationCap,
    ListChecks,
    Lock,
    Megaphone,
    QrCode,
    ScrollText,
    ShieldCheck,
    Sparkles,
    TriangleAlert,
    UserCog,
    Wallet,
    Wrench,
} from '@lucide/vue';

/*
|--------------------------------------------------------------------------
| The public front door
|--------------------------------------------------------------------------
| Prerendered at build time (see the `routeRules` in nuxt.config.ts), so this
| page must not touch the API: everything below is written in the file. The
| dorm name comes from useSettings(), which carries the same fallback the
| Laravel app ships with.
*/
definePageMeta({ layout: 'default' });

const { dormName } = useSettings();

useSeoMeta({
    title: 'GSCDorm - dormitory life, one screen',
    description:
        'GSCDorm runs a student dormitory end to end: rooms, beds, monthly invoices, cash and KHQR payments, maintenance, announcements and documents.',
    ogTitle: 'GSCDorm - dormitory life, one screen',
    ogDescription:
        'Rooms and beds, the monthly invoice, payments, maintenance and announcements - for the office, the floor leader and the student.',
    ogType: 'website',
});

const stats = [
    { label: 'Rooms & beds', value: 'Live occupancy' },
    { label: 'Invoicing', value: 'One bill per month' },
    { label: 'Payments', value: 'Cash, ABA, KHQR' },
    { label: 'Roles', value: 'Admin, leader, student' },
];

const features = [
    {
        icon: Building2,
        title: 'Dorms, floors, rooms, beds',
        text: 'Draw the building once, then let the bed be the thing that is taken. Occupancy is always the truth about who is where.',
    },
    {
        icon: Wallet,
        title: 'Monthly invoices',
        text: 'Generate a month of bills in one pass, with rent, electricity, water and any arrears carried over from before.',
    },
    {
        icon: QrCode,
        title: 'KHQR payments',
        text: 'A student pays by scanning the Bakong code; the payment is booked against the invoice the moment the bank confirms it.',
    },
    {
        icon: Wrench,
        title: 'Maintenance',
        text: 'A broken tap is reported from the student\'s phone and lands in the leader\'s queue with a status that can be followed.',
    },
    {
        icon: Megaphone,
        title: 'Announcements',
        text: 'Water cut on Thursday, room checks on Sunday - published once, pinned for the people who need to read it.',
    },
    {
        icon: FileText,
        title: 'Documents & exports',
        text: 'The whole register as a spreadsheet, printable invoices and receipts, so the office keeps its own archive.',
    },
];

const steps = [
    {
        title: 'Set up the building',
        text: 'Add the dorm, its floors and its rooms, then the beds inside each room. Rents start here.',
    },
    {
        title: 'Move a student in',
        text: 'Register the student, approve them, and give them a bed. That bed is now taken and their ledger opens.',
    },
    {
        title: 'Run the month',
        text: 'Generate the invoices, take the payments, chase what is outstanding, and answer whatever breaks.',
    },
];

const roles = [
    {
        name: 'Admin',
        tone: 'badge-violet',
        icon: ShieldCheck,
        headline: 'The office',
        points: [
            'The whole register: students, leaders, rooms and beds',
            'Generate invoices, take payments, apply discounts',
            'Settings, exports and the audit trail',
        ],
    },
    {
        name: 'Leader',
        tone: 'badge-sky',
        icon: UserCog,
        headline: 'The floor',
        points: [
            'The floors and students they look after',
            'Collect and record payments for their own rooms',
            'Work the maintenance queue for their floor',
        ],
    },
    {
        name: 'Student',
        tone: 'badge-slate',
        icon: GraduationCap,
        headline: 'The room',
        points: [
            'Their room, bed and roommates',
            'This month\'s invoice, and how to pay it',
            'Announcements, maintenance and their own documents',
        ],
    },
];

const faqs = [
    {
        q: 'Who can sign in?',
        a: 'The office, the floor leaders and the students of the dormitory. Students who joined with the office are approved first, then their account opens.',
    },
    {
        q: 'Can I sign in with my Google account?',
        a: 'Yes. Students who signed up with Google are put in the approval queue like everybody else, and land on their profile to finish the details.',
    },
    {
        q: 'How do I pay my invoice?',
        a: 'Open the invoice, tap Pay Now and scan the KHQR code with any Cambodian banking app. The office also records cash and transfer payments by hand.',
    },
    {
        q: 'Is my room visible to other students?',
        a: 'No. A student sees their own room, their own invoice and their own payments, and the announcements the office published.',
    },
];

/*
| The house rules. They stay in Khmer - this is the copy the office hands to a
| student - and a rule that carries a fine keeps it next to its own sentence
| instead of hiding it in a table nobody reads.
*/
const RULE_COPY = [
    {
        text: 'ប្រុសមិនត្រូវបានអនុញ្ញាតឱ្យនៅក្នុងបន្ទប់ ឬ ជាន់ស្រីទេ ស្រីមិនត្រូវបានអនុញ្ញាតឱ្យនៅក្នុងបន្ទប់ ឬ ជាន់ប្រុសទេ។',
    },
    {
        text: 'ការប្រើប្រាស់គ្រឿងស្រវឹង គ្រឿងញៀន និងបារីត្រូវបានហាមឃាត់យ៉ាងតឹងរ៉ឹង។',
    },
    {
        text: 'ល្បែងស៊ីសងមិនត្រូវបានអនុញ្ញាតអោយលេងនៅក្នុងអាគារឬនៅតាមបន្ទប់។',
    },
    {
        text: 'ការចម្អិនអាហារ និងការបរិភោគមិនត្រូវបានអនុញ្ញាតអោយមាននៅក្នុងបន្ទប់គេងនោះទេ។',
        fine: '៣០,០០០៛',
    },
    {
        text: 'គ្រប់សំភារៈទាំងអស់ដែលបានប្រើប្រាស់ត្រូវលាងសម្អាតភ្លាមៗបន្ទាប់ពីប្រើរួច ហើយត្រូវជូតសម្ងួតយកទៅដាក់នៅកន្លែងដូចដើមដូចជា៖ សំភារៈនៅចង្ក្រានបាយ, សំភារះបន្ទប់ទឹក, សៀវភៅក្នុងបណ្ណាល័យ និងសំភារៈផ្សេងៗទៀត...។',
        fine: '៣០,០០០៛',
    },
    {
        text: 'ទ្វាររបងនឹងបិទរៀងរាល់យប់នៅម៉ោង 11:00 យប់ ហើយបើកនៅម៉ោង 6:00 ព្រឹក ។',
    },
    {
        text: 'សមាជិកគ្រប់រូបត្រូវចូលរួមការប្រជុំផ្ទះនៅរៀងរាល់ដើមខែនីមួយៗ។ នេះជាកាតព្វកិច្ច ប្រសិនបើខកខានការប្រជុំច្រើនជាង៣ដង សមាជិកនោះនឹងត្រូវបានស្នើរសុំឱ្យចាកចេញ។',
    },
    {
        text: 'រៀងរាល់ក្រោយម៉ោង 11:00 យប់ ក្នុងបន្ទប់គេងទាំងអស់ត្រូវកាត់បន្ថយរាល់សំលេងរំខាន និង ភ្លើងបិទរួមផងដែរ។',
    },
    {
        text: 'អ្នកត្រូវតែជូនដំណឹងដល់អ្នកដឹកនាំប្រសិនបើមានភ្ញៀវណាមួយមកលេងដ៏បន្ទប់របស់អ្នក។',
    },
    {
        text: 'គ្រប់បញ្ហាណាមួយកើតឡើងអាចរាយការណ៍បានទៅអ្នកគ្រប់គ្រងជាន់ដែលនឹងជួយដោះស្រាយជម្លោះឬបញ្ហាថែទាំផ្សេងៗ...។',
    },
    {
        text: 'ត្រូវតែចូលរួមធ្វើតាមកាលវិភាគសម្អាតបន្ទប់គេង នឹងបន្ទប់ទឹក។',
        fine: '៤០,០០០៛',
    },
    {
        text: 'គ្រប់ទ្វារទាំងអស់ពេលចេញចូល ត្រូវបិតនឹងដាក់គន្លឹះអោយបានត្រឹមត្រូវមុនពេលចាកចេញ។',
        fine: '២០,០០០៛',
    },
    {
        text: 'ត្រូវទទួលខុសត្រូវរាល់គ្រប់សម្រាមផ្ទាល់ខ្លួន។',
        fine: '២០,០០០៛',
    },
    {
        text: 'ត្រូវមានទំនួលខុសត្រូវលើសំភារៈ នឹងទ្រព្យសម្បត្តិផ្ទាល់ខ្លួន (Global មិនទទួលខុសត្រូវ)។',
    },
    {
        text: 'គ្រប់សំភារៈដែលជាកម្មសិទ្ធិរបស់ Global មិនអាចយកទៅប្រើប្រាស់ ឬយកមកធ្វើជាកម្មសិទ្ធិផ្ទាល់ខ្លួនដោយគ្មានការអនុញ្ញាត។',
    },
    {
        text: 'ត្រូវគោរពគ្នាទៅវិញទៅមក និងអោយតម្លៃដ៏អ្នកសម្របសម្រួល។',
    },
];

/** Khmer digits, so the numbers read like the sheet the office prints. */
const KHMER_DIGITS = ['០', '១', '២', '៣', '៤', '៥', '៦', '៧', '៨', '៩'];

function khmerNumber(value) {
    return String(value)
        .padStart(2, '0')
        .split('')
        .map((digit) => KHMER_DIGITS[Number(digit)] ?? digit)
        .join('');
}

const rules = RULE_COPY.map((rule, index) => ({ ...rule, number: khmerNumber(index + 1) }));

/** Ticking the box is what opens the way into the registration form. */
const agreed = ref(false);

useHead({
    link: [{ rel: 'canonical', href: '/' }],
    script: [
        {
            type: 'application/ld+json',
            innerHTML: JSON.stringify({
                '@context': 'https://schema.org',
                '@type': 'SoftwareApplication',
                name: dormName.value,
                applicationCategory: 'BusinessApplication',
                operatingSystem: 'Web',
                description:
                    'Dormitory management: rooms, beds, invoices, payments, maintenance and announcements.',
                offers: { '@type': 'Offer', price: '0', priceCurrency: 'USD' },
            }),
        },
    ],
});
</script>

