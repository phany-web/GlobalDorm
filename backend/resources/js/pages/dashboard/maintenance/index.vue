<template>
    <div>
        <AppPageHeader
            title="Maintenance"
            :subtitle="
                isStudent
                    ? 'Report what is broken in your room, and follow what happens to it'
                    : 'What residents have reported, and what it took to put it right'
            "
            :currency="false"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <button v-if="isStudent" type="button" class="btn btn-primary btn-sm" @click="openReport">
                    <Plus class="h-4 w-4" />
                    Report a problem
                </button>
            </template>
        </AppPageHeader>

        <!-- The API refused or the network failed: one panel, one way out. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        The maintenance queue could not be loaded
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <!-- The first answer, on its way. -->
        <div v-else-if="loading" class="card p-6">
            <span class="skeleton block h-4 w-40" />
            <span class="skeleton mt-4 block h-12 w-full" />
            <span class="skeleton mt-2 block h-12 w-full" />
            <span class="skeleton mt-2 block h-12 w-3/4" />
        </div>

        <template v-else>
            <!-- What the queue comes to, at a glance (the office). -->
            <div v-if="!isStudent" class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    label="Waiting"
                    :value="number(counts.submitted)"
                    :icon="Inbox"
                    hint="Nobody has looked yet"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                />
                <AppStat
                    label="In progress"
                    :value="number(counts.in_progress)"
                    :icon="Hammer"
                    hint="Somebody is on it"
                    tone="bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300"
                />
                <AppStat
                    label="Fixed"
                    :value="number(counts.fixed)"
                    :icon="CheckCircle2"
                    hint="Done and closed"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />
                <AppStat
                    label="Rejected"
                    :value="number(counts.rejected)"
                    :icon="Ban"
                    hint="Not for us, or a duplicate"
                    tone="bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
                />
            </div>

            <!-- Where a student's report is filed: the bed they sleep in. -->
            <div v-if="isStudent" class="card card-sheen mb-5 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all duration-300 hover:shadow-card-hover dark:hover:shadow-card-hover-dark">
                <div class="flex items-center gap-3.5">
                    <span
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl shadow-xs"
                        :class="
                            myRoom
                                ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300'
                                : 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300'
                        "
                    >
                        <component :is="myRoom ? DoorOpen : TriangleAlert" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-bold text-slate-800 dark:text-slate-100">
                                {{ myRoom ? myRoomLabel : 'No Room Assigned' }}
                            </p>
                            <span v-if="myRoom" class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                Active Living Quarters
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            {{
                                myRoom
                                    ? 'Requests are dispatched immediately to your floor leader and dormitory maintenance staff.'
                                    : 'A maintenance request is filed against your assigned room. Please contact administration for bed assignment.'
                            }}
                        </p>
                    </div>
                </div>

                <button v-if="myRoom" type="button" class="btn btn-primary btn-sm shrink-0 shadow-md shadow-brand-500/20" @click="openReport">
                    <Plus class="h-4 w-4" />
                    <span>Report a Problem</span>
                </button>
            </div>
            <AppTable
                :columns="columns"
                :table="table"
                :title="isStudent ? 'Your requests' : 'The queue'"
                singular="request"
                plural="requests"
                search-placeholder="What was reported, or a room…"
                :empty-title="isStudent ? 'You have not reported anything' : 'Nothing to fix'"
                :empty-message="
                    isStudent
                        ? 'Something broken in your room? Use Report a problem, at the top of the page.'
                        : 'Requests filed by residents land here the moment they are sent.'
                "
                :empty-icon="Wrench"
            >
                <template #filters>
                    <select v-model="status" class="input w-full py-2 sm:w-40" aria-label="Filter by status">
                        <option value="">All statuses</option>
                        <option v-for="option in STATUSES" :key="option" :value="option">{{ humanise(option) }}</option>
                    </select>

                    <select v-model="priority" class="input w-full py-2 sm:w-36" aria-label="Filter by priority">
                        <option value="">Any priority</option>
                        <option v-for="option in PRIORITIES" :key="option" :value="option">{{ humanise(option) }}</option>
                    </select>
                </template>

                <template #cell-title="{ row }">
                    <button type="button" class="block min-w-0 max-w-md text-left" @click="reading = row">
                        <span class="block truncate font-semibold text-slate-800 dark:text-slate-100">
                            {{ row.title }}
                        </span>
                        <span class="mt-0.5 block truncate text-xs text-slate-400">{{ row.description }}</span>
                    </button>
                </template>

                <template #cell-student.full_name="{ row }">
                    <span class="text-slate-600 dark:text-slate-300">{{ reporterName(row) }}</span>
                </template>

                <template #cell-room.room_number="{ row }">
                    <span class="text-slate-600 dark:text-slate-300">{{ roomLabel(row) }}</span>
                </template>

                <template #cell-priority="{ row }">
                    <AppBadge :label="humanise(row.priority)" :tone="priorityTone(row.priority)" />
                </template>

                <template #cell-created_at="{ row }">
                    <span class="block text-slate-600 dark:text-slate-300">{{ formatDate(row.created_at) }}</span>
                    <span class="block text-[11px] text-slate-400">{{ timeAgo(row.created_at) }}</span>
                </template>

                <template #cell-status="{ row }">
                    <AppBadge :status="row.status" />
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-0.5">
                        <button
                            type="button"
                            class="btn btn-ghost btn-icon"
                            aria-label="Read the request"
                            title="Read the request"
                            @click="reading = row"
                        >
                            <Eye class="h-4 w-4" />
                        </button>

                        <button
                            v-if="isStaff"
                            type="button"
                            class="btn btn-ghost btn-icon"
                            aria-label="Update the request"
                            title="Update the request"
                            @click="openUpdate(row)"
                        >
                            <Pencil class="h-4 w-4" />
                        </button>

                        <button
                            v-if="isAdmin"
                            type="button"
                            class="btn btn-ghost btn-icon text-rose-600"
                            aria-label="Delete the request"
                            title="Delete the request"
                            :disabled="busyId === row.id"
                            @click="remove(row)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </template>
            </AppTable>
        </template>
        <!-- ------------------------------------------------- reading one request -->
        <AppModal
            :open="Boolean(reading)"
            size="lg"
            :title="reading?.title || 'Maintenance request'"
            :subtitle="reading ? `${roomLabel(reading)} · ${reporterName(reading)}` : ''"
            @close="reading = null"
        >
            <div v-if="reading" class="space-y-6">
                <div class="flex flex-wrap items-center gap-1.5">
                    <AppBadge :status="reading.status" />
                    <AppBadge :label="`${humanise(reading.priority)} priority`" :tone="priorityTone(reading.priority)" />
                    <AppBadge
                        v-if="reading.resolved_at"
                        :label="`Closed ${formatDate(reading.resolved_at)}`"
                        tone="slate"
                    />
                </div>

                <p class="text-sm leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300">
                    {{ reading.description }}
                </p>

                <!-- What the resident photographed, if they sent anything. -->
                <figure v-if="reading.photo" class="overflow-hidden rounded-2xl border border-slate-200/70 dark:border-white/10">
                    <img :src="mediaUrl(reading.photo)" alt="" class="max-h-80 w-full object-cover" />
                    <figcaption class="flex items-center gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-2 text-[11px] text-slate-500 dark:border-white/5 dark:bg-white/5 dark:text-slate-400">
                        <ImageUp class="h-3.5 w-3.5" />
                        Sent with the report
                    </figcaption>
                </figure>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Reported by</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">{{ reporterName(reading) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Where</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">{{ placeLabel(reading) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Filed</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">
                            {{ formatDateTime(reading.created_at) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Last changed</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">
                            {{ formatDateTime(reading.updated_at) }}
                        </dd>
                    </div>
                    <div v-if="reading.assignedTo">
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Given to</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">{{ reading.assignedTo.name }}</dd>
                    </div>
                </dl>

                <!-- What was done about it, once somebody has been round. -->
                <section
                    v-if="reading.resolution_notes"
                    class="rounded-2xl border border-slate-200/70 bg-slate-50/60 p-4 dark:border-white/10 dark:bg-white/5"
                >
                    <h3 class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                        <ClipboardCheck class="h-3.5 w-3.5" />
                        What was done
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300">
                        {{ reading.resolution_notes }}
                    </p>
                </section>
            </div>

            <template #footer>
                <button
                    v-if="isStaff && reading"
                    type="button"
                    class="btn btn-primary btn-sm"
                    @click="openUpdate(reading)"
                >
                    <Pencil class="h-4 w-4" />
                    Update
                </button>

                <button type="button" class="btn btn-secondary btn-sm" @click="reading = null">Close</button>
            </template>
        </AppModal>
        <!-- --------------------------------------------- what the office decided -->
        <AppModal
            :open="Boolean(target)"
            title="Update the request"
            :subtitle="target?.title || ''"
            @close="target = null"
        >
            <form id="maintenance-form" class="space-y-4" @submit.prevent="saveUpdate">
                <div>
                    <label class="label" for="maintenance-status">Status</label>
                    <select id="maintenance-status" v-model="form.status" class="input">
                        <option v-for="option in STATUSES" :key="option" :value="option">
                            {{ humanise(option) }}
                        </option>
                    </select>
                    <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                        Fixed and rejected are final: the request is stamped as closed and the resident is told.
                    </p>
                </div>

                <div>
                    <label class="label" for="maintenance-priority">Priority</label>
                    <select id="maintenance-priority" v-model="form.priority" class="input">
                        <option v-for="option in PRIORITIES" :key="option" :value="option">
                            {{ humanise(option) }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="label" for="maintenance-notes">What was done</label>
                    <textarea
                        id="maintenance-notes"
                        v-model="form.resolution_notes"
                        class="input min-h-28"
                        rows="4"
                        placeholder="Replaced the tap washer; checked the pipe for leaks."
                    />
                    <p class="mt-1 text-[11px] leading-relaxed text-slate-400">
                        The resident reads this in their own list, so write it as you would say it.
                    </p>
                </div>

                <p v-if="formError" class="text-xs font-medium text-rose-600">{{ formError }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="target = null">Cancel</button>
                <button type="submit" form="maintenance-form" class="btn btn-primary" :disabled="saving">
                    <RefreshCw v-if="saving" class="h-4 w-4 animate-spin" />
                    Save the update
                </button>
            </template>
        </AppModal>

        <!-- ------------------------------------------- a resident's own report -->
        <AppModal
            :open="reporting"
            title="Report a problem"
            subtitle="The office and your floor leader are both told."
            @close="closeReport"
        >
            <form id="report-form" class="space-y-4" @submit.prevent="submitReport">
                <div>
                    <label class="label" for="report-title">What is wrong?</label>
                    <input
                        id="report-title"
                        v-model="report.title"
                        class="input"
                        maxlength="255"
                        placeholder="The tap in the bathroom is dripping"
                        required
                    />
                </div>

                <div>
                    <label class="label" for="report-description">Tell us more</label>
                    <textarea
                        id="report-description"
                        v-model="report.description"
                        class="input min-h-32"
                        rows="5"
                        placeholder="It has been dripping for two days and the floor stays wet."
                        required
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="report-priority">How urgent is it?</label>
                        <select id="report-priority" v-model="report.priority" class="input">
                            <option v-for="option in PRIORITIES" :key="option" :value="option">
                                {{ humanise(option) }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="label" for="report-photo">A photo (optional)</label>
                        <input
                            id="report-photo"
                            ref="photoInput"
                            type="file"
                            accept="image/*,.heic,.heif"
                            capture="environment"
                            class="input file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700"
                            @change="pickPhoto"
                        />
                    </div>
                </div>

                <figure v-if="photoName" class="text-[11px] text-slate-500 dark:text-slate-400">
                    <ImageUp class="mr-1 inline h-3.5 w-3.5" />
                    {{ photoName }}
                </figure>

                <p v-if="formError" class="text-xs font-medium text-rose-600">{{ formError }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="closeReport">Cancel</button>
                <button type="submit" form="report-form" class="btn btn-primary" :disabled="saving">
                    <RefreshCw v-if="saving" class="h-4 w-4 animate-spin" />
                    Send the report
                </button>
            </template>
        </AppModal>
    </div>
</template>
<script setup>
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Maintenance' });

import { computed, reactive, ref } from 'vue';
import {
    AlertTriangle,
    Ban,
    CheckCircle2,
    ClipboardCheck,
    Eye,
    Hammer,
    ImageUp,
    Inbox,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
    TriangleAlert,
    Wrench,
    DoorOpen,
} from '@lucide/vue';
import { readablePhoto } from '~/utils/heic';

/*
|--------------------------------------------------------------------------
| Maintenance
|--------------------------------------------------------------------------
| Two audiences, one page. A resident reports what is broken in their room
| and follows it; the office and the floor leader work the same queue from
| the other end. The API draws the line - a student is only ever sent their
| own requests, a leader only the floors they manage - so the page only has
| to decide what it *draws* differently.
|
| The states are the API's own words: submitted, in_progress, fixed,
| rejected. Nothing is invented here, so a badge and a filter always agree
| with the row behind them.
*/

/** The four states a request passes through, and the four weights it can carry. */
const STATUSES = ['submitted', 'in_progress', 'fixed', 'rejected'];
const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

const PRIORITY_TONES = { low: 'slate', normal: 'sky', high: 'amber', urgent: 'rose' };

const api = useApi();
const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();
const { number, formatDate, formatDateTime, timeAgo, humanise, mediaUrl } = useFormat();

const isAdmin = computed(() => auth.isAdmin);
const isStaff = computed(() => auth.isStaff);
const isStudent = computed(() => auth.isStudent);

/* ------------------------------------------------------------------ the list */

const status = ref('');
const priority = ref('');

/*
| Every request the API is willing to show this account. It answers with a
| plain array, but `{ data: [...] }` is accepted too so a future envelope
| does not empty the page.
*/
const { data, loading, error, load } = useResource(
    async () => {
        const answer = await api.get('/maintenance');
        return Array.isArray(answer) ? answer : (answer?.data ?? []);
    },
    { message: 'The maintenance queue could not be loaded.' },
);

const requests = computed(() => data.value ?? []);

/** The two filters are applied here; the API has one, and this needs two. */
const visible = computed(() =>
    requests.value.filter(
        (row) =>
            (!status.value || row.status === status.value) &&
            (!priority.value || row.priority === priority.value),
    ),
);

/** The list, with search, sort and pages, exactly as every other page does it. */
const table = useTable(visible, {
    fields: ['title', 'description', 'student.full_name', 'room.room_number', 'room.floor.name'],
    sortKey: 'created_at',
    sortDir: 'desc',
    perPage: 10,
});

/** How many sit in each state, so the office can see the queue at a glance. */
const counts = computed(() =>
    STATUSES.reduce((carry, state) => {
        carry[state] = requests.value.filter((row) => row.status === state).length;
        return carry;
    }, {}),
);

/* ---------------------------------------------------------------- the wording */

const myRoom = computed(() => auth.studentProfile?.bed?.room ?? null);

/** Where the resident sleeps, said the way the office would say it. */
const myRoomLabel = computed(() => {
    const room = myRoom.value;
    if (!room) return '';

    const floor = room.floor?.name;
    return floor ? `Room ${room.room_number} · ${floor}` : `Room ${room.room_number}`;
});

/** Who filed it: the student's full name, or the account behind it. */
function reporterName(row) {
    return row?.student?.full_name || row?.student?.user?.name || '—';
}

/** A room on its own, for a table cell. */
function roomLabel(row) {
    return row?.room?.room_number ? `Room ${row.room.room_number}` : '—';
}

/** The whole address of the problem: room, floor and the bed itself. */
function placeLabel(row) {
    const parts = [];

    if (row?.room?.room_number) parts.push(`Room ${row.room.room_number}`);
    if (row?.room?.floor?.name) parts.push(row.room.floor.name);
    if (row?.bed?.bed_number) parts.push(`Bed ${row.bed.bed_number}`);

    return parts.length ? parts.join(' · ') : 'No room on the register';
}

function priorityTone(value) {
    return PRIORITY_TONES[value] || 'slate';
}

const columns = [
    { key: 'title', label: 'What was reported' },
    { key: 'student.full_name', label: 'Reporter' },
    { key: 'room.room_number', label: 'Room', width: '8rem' },
    { key: 'priority', label: 'Priority', width: '8.5rem' },
    { key: 'created_at', label: 'Filed', width: '9rem' },
    { key: 'status', label: 'Status', width: '8.5rem' },
    { key: 'actions', label: 'Actions', sortable: false, class: 'text-right', width: '8.5rem', sticky: 'right' },
];

/* ------------------------------------------------------------- the two sheets */

const reading = ref(null);
const target = ref(null);
const reporting = ref(false);

const saving = ref(false);
const busyId = ref(null);
const formError = ref('');

const photo = ref(null);
const photoName = ref('');

/** The office's answer to one request. */
const form = reactive({ status: 'submitted', priority: 'normal', resolution_notes: '' });

/** A resident's new report. */
const report = reactive({ title: '', description: '', priority: 'normal' });

function openUpdate(row) {
    target.value = row;
    reading.value = null;
    form.status = row.status || 'submitted';
    form.priority = row.priority || 'normal';
    form.resolution_notes = row.resolution_notes || '';
    formError.value = '';
}

async function saveUpdate() {
    if (!target.value) return;

    saving.value = true;
    formError.value = '';

    try {
        // Only the three fields the API accepts are sent; `resolution_notes`
        // is cleared as null rather than an empty string.
        await api.put(`/maintenance/${target.value.id}`, {
            status: form.status,
            priority: form.priority,
            resolution_notes: form.resolution_notes.trim() || null,
        });

        toast.success('The request was updated', `It is now ${humanise(form.status).toLowerCase()}.`);
        target.value = null;
        await load();
    } catch (issue) {
        formError.value = apiErrorMessage(issue, 'The request could not be updated.');
    } finally {
        saving.value = false;
    }
}

function openReport() {
    report.title = '';
    report.description = '';
    report.priority = 'normal';
    photo.value = null;
    photoName.value = '';
    formError.value = '';
    reporting.value = true;
}

function closeReport() {
    reporting.value = false;
    photo.value = null;
    photoName.value = '';
}

/**
 * The photo on a report.
 *
 * An iPhone keeps a HEIC, which the office's browser cannot draw either, so it
 * is turned into a WebP on the way in (see utils/heic.js) - the name shown is
 * then the name that will be stored. Anything else travels untouched.
 */
async function pickPhoto(event) {
    const picked = event.target.files?.[0] ?? null;

    const ready = await readablePhoto(picked);

    photo.value = ready.file;
    photoName.value = ready.file?.name || '';
}

/**
 * Send the report.
 *
 * The room is never sent: the API files the request against the bed the
 * student actually sleeps in, so it cannot be pointed at somebody else's
 * room. A photo travels as multipart, which is why this is a FormData body
 * rather than JSON.
 */
async function submitReport() {
    saving.value = true;
    formError.value = '';

    try {
        const body = new FormData();
        body.append('title', report.title);
        body.append('description', report.description);
        body.append('priority', report.priority);
        if (photo.value) body.append('photo', photo.value);

        await api.post('/maintenance', body);

        toast.success('The report is with the office', 'Your floor leader has been told as well.');
        closeReport();
        await load();
    } catch (issue) {
        formError.value = apiErrorMessage(issue, 'The report could not be sent.');
    } finally {
        saving.value = false;
    }
}

/** Only the office removes a request, and only after being asked twice. */
async function remove(row) {
    const sure = await confirm.ask({
        title: 'Delete this request?',
        message: `"${row.title}" is removed, along with the note of what was done about it.`,
        confirmLabel: 'Delete',
        tone: 'danger',
    });

    if (!sure) return;

    busyId.value = row.id;

    try {
        await api.del(`/maintenance/${row.id}`);
        if (reading.value?.id === row.id) reading.value = null;
        toast.success('The request was deleted');
        await load();
    } catch (issue) {
        toast.fromError(issue, 'The request could not be deleted');
    } finally {
        busyId.value = null;
    }
}
</script>
