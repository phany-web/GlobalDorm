<!--
|--------------------------------------------------------------------------
| Approvals
|--------------------------------------------------------------------------
| The queue of students who registered themselves and cannot sign in yet.
|
| A registration is not a booking: the office has to look at the person - the
| identity card and the two photos of it, the phone number, the vehicle they
| keep here - and decide. The API is
| `StudentController::pending/approve/reject`; approving writes
| `users.approval_status = 'approved'` (with who and when), rejecting leaves
| the record in place so the office can change its mind later.
|
| The same queue is summarised on the Students page. This page is where it is
| worked through: one application per card, with everything the office needs
| to say yes or no without leaving it.
-->
<template>
    <div>
        <AppPageHeader
            title="Approvals"
            subtitle="Students who registered themselves and are waiting for the office"
            :currency="false"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <NuxtLink to="/dashboard/students" class="btn btn-secondary btn-sm">
                    <Users class="h-4 w-4" />
                    The register
                </NuxtLink>
            </template>
        </AppPageHeader>

        <!-- The API refused or the network failed. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        The queue could not be loaded
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>

            <button type="button" class="btn btn-secondary btn-sm" :disabled="loading" @click="load">
                <RefreshCw class="h-4 w-4" :class="loading ? 'animate-spin' : ''" />
                Try again
            </button>
        </div>

        <template v-else>
            <!-- What the queue comes to, at a glance. -->
            <div class="mb-5 grid gap-4 sm:grid-cols-3">
                <AppStat
                    label="Waiting"
                    :value="number(waiting.length)"
                    :hint="waiting.length === 1 ? 'account cannot sign in' : 'accounts cannot sign in'"
                    :icon="UserCheck"
                    tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
                />
                <AppStat
                    label="Oldest"
                    :value="oldestLabel"
                    hint="registered, and still waiting"
                    :icon="Clock"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                />
                <AppStat
                    label="With a vehicle"
                    :value="number(withVehicle)"
                    hint="bikes to check against the photos"
                    :icon="Bike"
                    tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                />
            </div>

            <!-- Working through the queue in order is the point; finding one person is the shortcut. -->
            <div class="card mb-4 flex flex-wrap items-center gap-3 p-3">
                <div class="relative min-w-0 flex-1">
                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="search"
                        class="input pl-9"
                        type="search"
                        placeholder="Name, email, identity card or phone"
                        aria-label="Search the approval queue"
                    />
                </div>
                <p class="text-xs text-slate-400">
                    {{ number(filtered.length) }} of {{ number(waiting.length) }} shown
                </p>
            </div>

            <!-- First read of the page, before there is anything to draw -->
            <div
                v-if="loading && !waiting.length"
                class="card card-body flex items-center justify-center gap-2 py-14 text-sm text-slate-500 dark:text-slate-400"
            >
                <Loader2 class="h-4 w-4 animate-spin" />
                Reading the queue…
            </div>

            <!-- Nothing waiting -->
            <div v-else-if="!waiting.length" class="card">
                <AppEmpty
                    title="Nobody is waiting"
                    message="Every student who registered has been confirmed or turned away. New applications show up here."
                    :icon="ShieldCheck"
                />
            </div>

            <!-- Nothing matches the search -->
            <div v-else-if="!filtered.length" class="card">
                <AppEmpty
                    title="No application matches"
                    :message="`Nothing in the queue matches “${search}”. Clear the search to see everybody.`"
                    :icon="Search"
                >
                    <template #action>
                        <button type="button" class="btn btn-secondary btn-sm" @click="search = ''">
                            Clear the search
                        </button>
                    </template>
                </AppEmpty>
            </div>

            <!-- The queue itself, oldest first -->
            <div v-else class="space-y-3">
                <article v-for="entry in filtered" :key="entry.id" class="card p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-start gap-3">
                            <AppAvatar :name="entry.full_name" :photo="entry.user?.photo" />

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">
                                        {{ entry.full_name }}
                                    </h2>
                                    <AppBadge status="pending" />
                                    <AppBadge v-if="entry.user?.uses_google" label="Google" tone="sky" />
                                </div>

                                <p class="mt-0.5 truncate text-xs text-slate-400">
                                    {{ entry.user?.email }}
                                    <span v-if="entry.student_id">· {{ entry.student_id }}</span>
                                </p>

                                <p class="mt-0.5 text-[11px] text-slate-400">
                                    Registered {{ timeAgo(entry.created_at) || 'recently' }}
                                    <span v-if="entry.user?.phone">· {{ entry.user.phone }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" class="btn btn-secondary btn-sm" @click="reading = entry">
                                <Eye class="h-3.5 w-3.5" />
                                Application
                            </button>
                            <button
                                type="button"
                                class="btn btn-danger btn-sm"
                                :disabled="busyId === entry.id"
                                @click="reject(entry)"
                            >
                                <UserX class="h-3.5 w-3.5" />
                                Reject
                            </button>
                            <button
                                type="button"
                                class="btn btn-success btn-sm"
                                :disabled="busyId === entry.id"
                                @click="approve(entry)"
                            >
                                <Loader2 v-if="busyId === entry.id" class="h-3.5 w-3.5 animate-spin" />
                                <UserCheck v-else class="h-3.5 w-3.5" />
                                Approve
                            </button>
                        </div>
                    </div>

                    <dl class="mt-3 grid gap-x-6 gap-y-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2 lg:grid-cols-3 dark:border-white/5">
                        <div v-for="row in summary(entry)" :key="row.label" class="flex min-w-0 gap-1.5">
                            <dt class="shrink-0 text-slate-400">{{ row.label }}:</dt>
                            <dd class="min-w-0 truncate font-medium text-slate-700 dark:text-slate-200">{{ row.value }}</dd>
                        </div>
                    </dl>
                </article>
            </div>
        </template>

        <!-- ---------------------------------------------------- One application -->
        <AppModal
            :open="Boolean(reading)"
            size="lg"
            :title="reading?.full_name || 'Application'"
            :subtitle="reading?.student_id ? `Register no. ${reading.student_id}` : 'Self-registered student'"
            @close="reading = null"
        >
            <div v-if="reading" class="space-y-4">
                <div class="flex items-center gap-3">
                    <AppAvatar size="lg" :name="reading.full_name" :photo="reading.user?.photo" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ reading.user?.email }}
                        </p>
                        <p class="text-xs text-slate-400">{{ reading.user?.phone || 'No phone given' }}</p>
                        <div class="mt-1.5 flex flex-wrap gap-2">
                            <AppBadge status="pending" />
                            <AppBadge v-if="reading.user?.uses_google" label="Google" tone="sky" />
                        </div>
                    </div>
                </div>

                <section
                    v-for="block in application(reading)"
                    :key="block.title"
                    class="rounded-xl border border-slate-100 p-3 dark:border-white/10"
                >
                    <p class="text-[10px] font-bold tracking-[0.16em] text-slate-400 uppercase">{{ block.title }}</p>
                    <dl class="mt-2 grid gap-x-4 gap-y-1.5 text-xs sm:grid-cols-2">
                        <div v-for="row in block.rows" :key="row.label" class="flex min-w-0 gap-1.5">
                            <dt class="shrink-0 text-slate-400">{{ row.label }}:</dt>
                            <dd class="min-w-0 font-medium break-words text-slate-700 dark:text-slate-200">{{ row.value }}</dd>
                        </div>
                    </dl>
                </section>

                <div v-if="photos(reading).length" class="grid gap-3 sm:grid-cols-2">
                    <a
                        v-for="photo in photos(reading)"
                        :key="photo.label"
                        :href="photo.url"
                        target="_blank"
                        rel="noopener"
                        class="group overflow-hidden rounded-xl border border-slate-100 dark:border-white/10"
                    >
                        <img
                            :src="photo.url"
                            :alt="photo.label"
                            class="h-36 w-full object-cover transition-transform duration-300 group-hover:scale-105"
                        />
                        <p class="px-3 py-2 text-[11px] font-semibold text-slate-500 dark:text-slate-400">{{ photo.label }}</p>
                    </a>
                </div>
            </div>

            <template #footer>
                <button type="button" class="btn btn-ghost btn-sm" @click="reading = null">Close</button>
                <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    :disabled="busyId === reading?.id"
                    @click="reject(reading)"
                >
                    <UserX class="h-3.5 w-3.5" />
                    Reject
                </button>
                <button
                    type="button"
                    class="btn btn-success btn-sm"
                    :disabled="busyId === reading?.id"
                    @click="approve(reading)"
                >
                    <Loader2 v-if="busyId === reading?.id" class="h-3.5 w-3.5 animate-spin" />
                    <UserCheck v-else class="h-3.5 w-3.5" />
                    Approve
                </button>
            </template>
        </AppModal>
    </div>
</template>

<script setup>
import {
    AlertTriangle,
    Bike,
    Clock,
    Eye,
    Loader2,
    RefreshCw,
    Search,
    ShieldCheck,
    UserCheck,
    UserX,
    Users,
} from '@lucide/vue';
import { ageFromDob } from '~/utils/registration';

/*
|--------------------------------------------------------------------------
| The approval queue
|--------------------------------------------------------------------------
| GET /api/students/pending answers `{ data, count }`, oldest first, because
| the office works through it in the order people applied - the student who
| has been waiting longest is the one who should be looked at first.
|
| Approving is one click: it is a confirmation, not a commitment. Rejecting
| asks first, because that is the answer that keeps somebody out in the cold.
| Both endpoints answer with the sentence to show, so the toast repeats the
| API's own words rather than inventing them.
*/
useSeoMeta({
    title: 'Approvals · DormPay',
    description: 'Confirm the students who registered themselves, or turn an application away.',
    robots: 'noindex, nofollow',
});

const api = useApi();
const toast = useToast();
const confirm = useConfirm();
const auth = useAuthStore();
const { number, formatDate, timeAgo, humanise, mediaUrl } = useFormat();

const waiting = ref([]);
const loading = ref(false);
const error = ref('');
/** The row whose Approve/Reject is in flight - one at a time, never two. */
const busyId = ref(null);
const search = ref('');
/** The application open in the reader, if any. */
const reading = ref(null);

const filtered = computed(() => {
    const needle = search.value.trim().toLowerCase();
    if (!needle) return waiting.value;

    return waiting.value.filter((entry) =>
        [
            entry.full_name,
            entry.student_id,
            entry.identity_card_number,
            entry.facebook,
            entry.user?.email,
            entry.user?.phone,
            entry.university,
            entry.faculty,
            entry.major,
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()
            .includes(needle),
    );
});

const withVehicle = computed(
    () => waiting.value.filter((entry) => entry.vehicle_type && entry.vehicle_type !== 'none').length,
);

/** The application that has been waiting longest. */
const oldest = computed(() =>
    waiting.value.reduce((oldest, entry) => {
        if (!oldest) return entry;
        return new Date(entry.created_at) < new Date(oldest.created_at) ? entry : oldest;
    }, null),
);

const oldestLabel = computed(() => (oldest.value ? timeAgo(oldest.value.created_at) || 'just now' : '—'));

const STUDY_LABELS = {
    study: 'Study',
    work: 'Work',
    work_study: 'Work and study',
};

/** 'Work and study · Teller · Chip Mong Bank', or just 'Study'. */
function studyLabel(entry) {
    const study = STUDY_LABELS[entry.study_type] || 'Study';
    if (study === 'Study') return study;

    const job = [entry.position, entry.workplace].filter(Boolean).join(' · ');

    return job ? `${study} · ${job}` : study;
}

/** 'Motorcycle · 2A-1234 · Honda Dream', or 'None'. */
function vehicleLabel(entry) {
    if (!entry.vehicle_type || entry.vehicle_type === 'none') return 'None';

    const type = entry.vehicle_type === 'motorcycle' ? 'Motorcycle' : 'Bicycle';
    const details = [entry.vehicle_plate, entry.vehicle_model].filter(Boolean);

    return details.length ? `${type} · ${details.join(' · ')}` : type;
}

function ageOf(entry) {
    const age = ageFromDob(entry.date_of_birth);

    return age === null ? '—' : `${age}`;
}

/** The three lines under the name on a card: enough to judge, not the whole file. */
function summary(entry) {
    return [
        { label: 'Gender', value: humanise(entry.gender || '—') },
        { label: 'Age', value: ageOf(entry) },
        { label: 'Identity card', value: entry.identity_card_number || '—' },
        { label: 'Study', value: studyLabel(entry) },
        { label: 'University', value: entry.university || '—' },
        { label: 'Faculty', value: entry.faculty || '—' },
        { label: 'Major', value: entry.major || '—' },
        { label: 'Year', value: entry.year_of_study || '—' },
        { label: 'Vehicle', value: vehicleLabel(entry) },
        { label: 'Emergency', value: entry.emergency_contact_name || '—' },
    ];
}

/** The whole application, in the reader - grouped the way the form asked for it. */
function application(entry) {
    return [
        {
            title: 'Account',
            rows: [
                { label: 'Email', value: entry.user?.email || '—' },
                { label: 'Phone', value: entry.user?.phone || 'Not given' },
                { label: 'Facebook', value: entry.facebook || 'Not given' },
                { label: 'Signed up with', value: entry.user?.uses_google ? 'Google' : 'This form' },
                { label: 'Registered', value: formatDate(entry.created_at) },
            ],
        },
        {
            title: 'Student',
            rows: [
                { label: 'Register no.', value: entry.student_id || '—' },
                { label: 'Identity card no.', value: entry.identity_card_number || '—' },
                { label: 'Gender', value: humanise(entry.gender || '—') },
                { label: 'Date of birth', value: formatDate(entry.date_of_birth) },
                { label: 'Age', value: ageOf(entry) },
            ],
        },
        {
            title: 'Studies and work',
            rows: [
                { label: 'University', value: entry.university || '—' },
                { label: 'Faculty', value: entry.faculty || '—' },
                { label: 'Major', value: entry.major || '—' },
                { label: 'Year', value: entry.year_of_study || '—' },
                { label: 'What they do', value: studyLabel(entry) },
            ],
        },
        {
            title: 'Vehicle',
            rows: [
                { label: 'Type', value: vehicleLabel(entry) },
                { label: 'Plate', value: entry.vehicle_plate || '—' },
                { label: 'Model', value: entry.vehicle_model || '—' },
            ],
        },
        {
            title: 'Emergency contact',
            rows: [
                { label: 'Name', value: entry.emergency_contact_name || '—' },
                { label: 'Phone', value: entry.emergency_contact_phone || '—' },
            ],
        },
    ];
}

/** Every photo the student uploaded: themselves, then both sides of the card. */
function photos(entry) {
    return [
        { label: 'Photo of the student', url: mediaUrl(entry.user?.photo) },
        { label: 'Identity card, front', url: mediaUrl(entry.identity_card_front) },
        { label: 'Identity card, back', url: mediaUrl(entry.identity_card_back) },
        { label: 'The vehicle', url: mediaUrl(entry.vehicle_photo_1) },
        { label: 'The plate', url: mediaUrl(entry.vehicle_photo_2) },
    ].filter((photo) => photo.url);
}

async function load() {
    if (!auth.isAdmin) return;

    loading.value = true;
    error.value = '';

    try {
        const answer = await api.get('/students/pending');
        waiting.value = Array.isArray(answer?.data) ? answer.data : [];
    } catch (issue) {
        error.value = apiErrorMessage(issue, 'The approval queue could not be loaded.');
    } finally {
        loading.value = false;
    }
}

async function approve(entry) {
    if (!entry || busyId.value) return;

    await decide(entry, 'approve');
}

/*
| Rejecting is the answer that keeps somebody out, so it is the one that asks
| first. Approving is a click: it can be undone by rejecting later, and the
| office already knows the person in front of them.
*/
async function reject(entry) {
    if (!entry || busyId.value) return;

    const sure = await confirm.ask({
        title: `Reject ${entry.full_name}?`,
        message: `${entry.full_name} keeps their record but cannot sign in. The account can still be approved later.`,
        confirmLabel: 'Reject the account',
        tone: 'danger',
    });

    if (!sure) return;

    await decide(entry, 'reject');
}

async function decide(entry, verdict) {
    busyId.value = entry.id;

    try {
        const answer = await api.put(`/students/${entry.id}/${verdict}`);

        waiting.value = waiting.value.filter((row) => row.id !== entry.id);
        reading.value = null;

        toast.success(
            verdict === 'approve' ? 'Account approved' : 'Account rejected',
            answer?.message || entry.full_name,
        );
    } catch (issue) {
        toast.fromError(
            issue,
            verdict === 'approve' ? 'The account could not be approved' : 'The account could not be rejected',
        );
    } finally {
        busyId.value = null;
    }
}

onMounted(() => {
    if (!auth.isAdmin) {
        toast.error('Approvals belong to the office', 'Only an administrator can confirm new accounts.');
        navigateTo('/dashboard');
        return;
    }

    load();
});
</script>
