<template>
    <div>
        <!-- ------------------------------------------------------------------
             One page, three audiences: the office writes and publishes, the
             floor leader writes to their own floors, the student reads what
             reached them. The heading is the only part written once.
        ------------------------------------------------------------------- -->
        <AppPageHeader
            title="Announcements"
            :subtitle="
                isStudent
                    ? 'What the dorm office has published for you'
                    : 'Notes the dorm publishes, and who they reach'
            "
            :currency="false"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <button v-if="canManage" type="button" class="btn btn-primary btn-sm" @click="openCompose()">
                    <Plus class="h-4 w-4" />
                    New announcement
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
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">The board could not be loaded</p>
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
            <!-- What the board holds, at a glance (the office). -->
            <div v-if="!isStudent" class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <AppStat
                    label="Published"
                    :value="number(totals.published)"
                    hint="On the board now"
                    :icon="Megaphone"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />
                <AppStat
                    label="Drafts"
                    :value="number(totals.drafts)"
                    hint="Written, not sent"
                    :icon="FileText"
                    tone="bg-slate-100 text-slate-500 dark:bg-white/10 dark:text-slate-300"
                />
                <AppStat
                    label="Sent this month"
                    :value="number(totals.thisMonth)"
                    :hint="monthName"
                    :icon="CalendarDays"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                />
                <AppStat
                    label="Floors reached"
                    :value="number(totals.floors)"
                    hint="Floors with their own note"
                    :icon="Building2"
                    tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                />
            </div>

            <AppTable
                :columns="columns"
                :table="table"
                :loading="loading"
                title="The board"
                singular="announcement"
                plural="announcements"
                :search-placeholder="isStudent ? 'Search announcements…' : 'Search by title or message…'"
                :empty-title="isStudent ? 'Nothing has been published yet' : 'No announcements yet'"
                :empty-message="
                    isStudent
                        ? 'When the office publishes something for you, it lands here.'
                        : 'Write the first note, then choose who it reaches.'
                "
                :empty-icon="Megaphone"
            >
                <template #filters>
                    <select v-model="audience" class="input w-full py-2 sm:w-auto" aria-label="Filter by target">
                        <option value="">All targets</option>
                        <option v-for="option in targetOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>

                    <!-- A student is never handed a draft, so the switch is the office's. -->
                    <select v-if="canManage" v-model="state" class="input w-full py-2 sm:w-auto" aria-label="Filter by state">
                        <option value="">Published and drafts</option>
                        <option value="published">Published only</option>
                        <option value="draft">Drafts only</option>
                    </select>
                </template>

                <template #cell-title="{ row }">
                    <button type="button" class="block max-w-md min-w-0 text-left" @click="reading = row">
                        <span class="block truncate font-semibold text-slate-800 dark:text-slate-100">{{ row.title }}</span>
                        <span class="mt-0.5 block truncate text-xs text-slate-400">{{ row.content }}</span>
                    </button>
                </template>

                <template #cell-audience="{ row }">
                    <AppBadge :status="row.audience" />
                    <span v-if="row.audience === 'specific_floor' && row.floor" class="mt-1 block text-[11px] text-slate-400">
                        {{ floorLabel(row.floor) }}
                    </span>
                </template>

                <template #cell-creator.name="{ row }">
                    <span class="text-slate-600 dark:text-slate-300">{{ row.creator?.name || 'The office' }}</span>
                </template>
                <template #cell-published_at="{ row }">
                    <span class="block text-slate-600 dark:text-slate-300">
                        {{ formatDate(row.published_at || row.created_at) }}
                    </span>
                    <span class="block text-[11px] text-slate-400">{{ timeAgo(row.published_at || row.created_at) }}</span>
                </template>

                <template #cell-is_published="{ row }">
                    <AppBadge :status="row.is_published ? 'published' : 'draft'" />
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-0.5">
                        <button
                            type="button"
                            class="btn btn-ghost btn-icon"
                            :aria-label="`Read ${row.title}`"
                            :title="`Read ${row.title}`"
                            @click="reading = row"
                        >
                            <Eye class="h-4 w-4" />
                        </button>

                        <template v-if="canManage">
                            <button type="button" class="btn btn-ghost btn-icon" aria-label="Edit" title="Edit" @click="openCompose(row)">
                                <Pencil class="h-4 w-4" />
                            </button>

                            <button
                                type="button"
                                class="btn btn-ghost btn-icon"
                                :aria-label="row.is_published ? 'Move back to drafts' : 'Publish'"
                                :title="row.is_published ? 'Move back to drafts' : 'Publish'"
                                :disabled="busyId === row.id"
                                @click="togglePublished(row)"
                            >
                                <component :is="row.is_published ? EyeOff : Send" class="h-4 w-4" />
                            </button>

                            <button
                                type="button"
                                class="btn btn-ghost btn-icon text-rose-600"
                                aria-label="Delete"
                                title="Delete"
                                :disabled="busyId === row.id"
                                @click="remove(row)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </template>
                    </div>
                </template>

                <template #empty-action>
                    <button v-if="canManage" type="button" class="btn btn-primary btn-sm" @click="openCompose()">
                        <Plus class="h-4 w-4" />
                        Write the first one
                    </button>
                </template>
            </AppTable>
        </template>

        <!-- ------------------------------------------------- Reading one note -->
        <AppModal :open="Boolean(reading)" title="Announcement" size="lg" @close="reading = null">
            <div v-if="reading" class="space-y-5">
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">{{ reading.title }}</h2>

                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <AppBadge :status="reading.audience" />
                        <span v-if="reading.audience === 'specific_floor' && reading.floor" class="text-[11px] text-slate-400">
                            {{ floorLabel(reading.floor) }}
                        </span>
                        <AppBadge v-if="canManage" :status="reading.is_published ? 'published' : 'draft'" />
                    </div>
                </div>

                <p class="text-xs text-slate-400">
                    {{ reading.creator?.name || 'The dorm office' }}
                    <span v-if="reading.published_at">· {{ formatDateTime(reading.published_at) }}</span>
                </p>

                <p
                    class="border-t border-slate-100 pt-4 text-sm leading-relaxed whitespace-pre-line text-slate-700 dark:border-white/5 dark:text-slate-200"
                >
                    {{ reading.content }}
                </p>
            </div>

            <template #footer>
                <button v-if="canManage" type="button" class="btn btn-secondary btn-sm" @click="openCompose(reading)">
                    <Pencil class="h-4 w-4" />
                    Edit
                </button>
                <button type="button" class="btn btn-ghost btn-sm" @click="reading = null">Close</button>
            </template>
        </AppModal>

        <!-- ---------------------------------------------- Writing a new note -->
        <AppModal
            :open="composing"
            :title="editing ? 'Edit announcement' : 'New announcement'"
            :subtitle="
                editing
                    ? 'Saving does not send the notification again.'
                    : 'Choose who it reaches, then publish it.'
            "
            size="lg"
            @close="closeCompose"
        >
            <div class="space-y-5">
                <div>
                    <label class="label" for="announcement-title">Title</label>
                    <input
                        id="announcement-title"
                        v-model="form.title"
                        class="input"
                        maxlength="255"
                        placeholder="Water cut on Saturday morning"
                    />
                </div>

                <div>
                    <label class="label" for="announcement-content">Announcement</label>
                    <textarea
                        id="announcement-content"
                        v-model="form.content"
                        class="input"
                        rows="6"
                        placeholder="What is happening, when, and what a student should do about it."
                    />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="label" for="announcement-target">Who it is for</label>
                        <select id="announcement-target" v-model="form.audience" class="input">
                            <option v-for="option in targetOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>

                    <!-- Only asked for when one floor is the audience. -->
                    <div v-if="form.audience === 'specific_floor'">
                        <label class="label" for="announcement-floor">Floor</label>
                        <select id="announcement-floor" v-model="form.floor_id" class="input">
                            <option value="">Choose a floor</option>
                            <option v-for="floor in pickableFloors" :key="floor.id" :value="String(floor.id)">
                                {{ floorLabel(floor) }}
                            </option>
                        </select>
                    </div>
                </div>

                <div>
                    <span class="label">State</span>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-white/10">
                        <button
                            v-for="option in stateOptions"
                            :key="String(option.value)"
                            type="button"
                            class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition-colors"
                            :class="
                                form.is_published === option.value
                                    ? 'bg-white text-brand-600 shadow-sm dark:bg-slate-900 dark:text-brand-300'
                                    : 'text-slate-500 dark:text-slate-400'
                            "
                            @click="form.is_published = option.value"
                        >
                            {{ option.label }}
                        </button>
                    </div>

                    <p class="mt-2 text-[11px] leading-relaxed text-slate-400">{{ stateHint }}</p>
                </div>
            </div>

            <template #footer>
                <p v-if="formError" class="mr-auto text-xs font-medium text-rose-600">{{ formError }}</p>

                <button type="button" class="btn btn-secondary" @click="closeCompose">Cancel</button>
                <button type="button" class="btn btn-primary" :disabled="saving" @click="save">
                    <RefreshCw v-if="saving" class="h-4 w-4 animate-spin" />
                    {{ submitLabel }}
                </button>
            </template>
        </AppModal>
    </div>
</template>

<script setup>
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Announcements' });

import { AlertTriangle, Building2, CalendarDays, Eye, EyeOff, FileText, Megaphone, Pencil, Plus, RefreshCw, Send, Trash2 } from '@lucide/vue';

const api = useApi();
const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();
const { number, formatDate, formatDateTime, timeAgo } = useFormat();

const isStudent = computed(() => auth.isStudent);

/*
| Both staff roles write: the office to the whole dorm, a floor leader to the
| floors they are responsible for. A student only ever reads.
*/
const canManage = computed(() => auth.isStaff);

/* ---------------------------------------------------------------- the board */

/** The API hands back a bare array; `{ data: [...] }` is unwrapped too. */
function listOf(answer) {
    return Array.isArray(answer) ? answer : answer?.data ?? [];
}

/*
| One request for the notes, and - for an admin - one for the estate's floors,
| so a note can be pinned to a single one of them. `/floors` belongs to the
| office, which is why a leader is never sent there: they already carry their
| own floors on the account (see `User::toAuthArray()`), and those are the only
| ones they may write to.
*/
const { data, loading, error, load } = useResource(
    async () => {
        const [announcements, floors] = await Promise.all([
            api.get('/announcements'),
            auth.isAdmin ? api.get('/floors') : Promise.resolve([]),
        ]);

        return { announcements: listOf(announcements), floors: listOf(floors) };
    },
    {
        initial: { announcements: [], floors: [] },
        message: 'The board could not be loaded.',
    },
);

const announcements = computed(() => data.value?.announcements || []);
const estateFloors = computed(() => data.value?.floors || []);

/** The floors this writer may pin a note to: the whole estate, or their own. */
const pickableFloors = computed(() => (auth.isAdmin ? estateFloors.value : auth.leaderFloors || []));

/* --------------------------------------------------------------- filtering */

const audience = ref('');
const state = ref('');

const filtered = computed(() =>
    announcements.value.filter((entry) => {
        if (audience.value && entry.audience !== audience.value) return false;
        if (state.value === 'published' && !entry.is_published) return false;
        if (state.value === 'draft' && entry.is_published) return false;

        return true;
    }),
);

/*
| Searching, sorting and paging belong to the table; the two filters above
| narrow what it is handed, so the four numbers and the list always agree.
*/
const table = useTable(filtered, {
    fields: ['title', 'content', 'creator.name', 'floor.name'],
    sortKey: 'published_at',
    sortDir: 'desc',
    perPage: 10,
});

/* -------------------------------------------------------- the four numbers */

/** When a note went out; a draft that was never sent still carries a stamp. */
function whenOf(entry) {
    const when = new Date(entry.published_at || entry.created_at);

    return Number.isNaN(when.getTime()) ? new Date(0) : when;
}

const totals = computed(() => {
    const now = new Date();

    return {
        published: announcements.value.filter((entry) => entry.is_published).length,
        drafts: announcements.value.filter((entry) => !entry.is_published).length,
        thisMonth: announcements.value.filter((entry) => {
            const when = whenOf(entry);

            return when.getMonth() === now.getMonth() && when.getFullYear() === now.getFullYear();
        }).length,
        floors: new Set(
            announcements.value
                .filter((entry) => entry.audience === 'specific_floor' && entry.floor_id)
                .map((entry) => entry.floor_id),
        ).size,
    };
});

const monthName = computed(() => new Date().toLocaleDateString('en-US', { month: 'long', year: 'numeric' }));

/* ------------------------------------------------------------- the columns */

const columns = computed(() => {
    const all = [
        { key: 'title', label: 'Announcement' },
        { key: 'audience', label: 'Target', width: '10rem' },
        { key: 'creator.name', label: 'Written by', width: '10rem' },
        { key: 'published_at', label: 'Sent', width: '9rem' },
        { key: 'is_published', label: 'State', width: '7rem' },
        { key: 'actions', label: 'Actions', sortable: false, class: 'text-right', width: '9.5rem' },
    ];

    // A student is never handed a draft, so there is no state to read.
    return isStudent.value ? all.filter((column) => column.key !== 'is_published') : all;
});

/*
| What a writer may aim a note at.
|
| All four audiences the API knows are offered to the office. A leader is
| offered the three their own board can show back to them - everything, leader
| notes, and their own floors - because a note addressed to "students" would
| never appear on the board of the person who wrote it.
*/
const targetOptions = computed(() => {
    const options = [{ value: 'all', label: 'Everyone' }];

    if (auth.isAdmin) options.push({ value: 'students', label: 'Students' });
    options.push({ value: 'leaders', label: 'Leaders' });

    if (pickableFloors.value.length) {
        options.push({ value: 'specific_floor', label: auth.isAdmin ? 'One floor' : 'One of my floors' });
    }

    return options;
});

/** 'Floor 2 · Boys Dorm', so two floors of the same name never look alike. */
function floorLabel(floor) {
    const dorm = floor?.building?.dorm?.name || '';

    return dorm ? `${floor.name} · ${dorm}` : floor?.name || 'Floor';
}

/* -------------------------------------------------------------- the editor */

const reading = ref(null);
const composing = ref(false);
const editing = ref(null);
const saving = ref(false);
const formError = ref('');
const busyId = ref(null);

const form = reactive({ title: '', content: '', audience: 'all', floor_id: '', is_published: true });

const stateOptions = [
    { value: true, label: 'Published' },
    { value: false, label: 'Draft' },
];

/*
| What the state means, in the words of whoever is reading it: sending a note
| leaves a notification for every recipient, keeping it back tells nobody.
*/
const stateHint = computed(() =>
    form.is_published
        ? 'It goes on the board and a notification is left for everyone it reaches.'
        : 'Kept off the board: only the office sees it until it is published.',
);

const submitLabel = computed(() => {
    if (saving.value) return 'Saving';
    if (editing.value) return 'Save changes';

    return form.is_published ? 'Publish' : 'Save draft';
});

/* ------------------------------------------------------------- the actions */

/**
 * Open the editor - empty for a new note, filled in when an existing one is
 * handed over. The read view closes first: two dialogs would fight over the
 * page behind them.
 */
function openCompose(announcement = null) {
    reading.value = null;
    editing.value = announcement || null;

    form.title = announcement?.title || '';
    form.content = announcement?.content || '';
    form.audience = announcement?.audience || 'all';
    form.floor_id = announcement?.floor_id ? String(announcement.floor_id) : '';
    form.is_published = announcement ? Boolean(announcement.is_published) : true;
    formError.value = '';

    composing.value = true;
}

function closeCompose() {
    composing.value = false;
    editing.value = null;
    formError.value = '';
}

/** Who the note reaches, said the way a receipt would say it. */
function notifySentence(payload) {
    if (!payload.is_published) return 'Kept as a draft: nobody has been told yet.';
    if (payload.audience === 'leaders') return 'Every floor leader has a notification in their feed.';
    if (payload.audience === 'specific_floor') return 'The students on that floor have a notification in their feed.';

    return 'Every student has a notification in their feed.';
}

/*
| Write it, or write over it.
|
| The API fans the notifications out when a note is first stored - everyone,
| students and leaders each get one, and a floor note reaches that floor - and
| an edit afterwards does not send them a second time, which the dialog says
| out loud rather than leaving the writer to wonder.
*/
async function save() {
    formError.value = '';

    if (!form.title.trim()) {
        formError.value = 'Give the announcement a title.';
        return;
    }

    if (!form.content.trim()) {
        formError.value = 'Write what the announcement says.';
        return;
    }

    if (form.audience === 'specific_floor' && !form.floor_id) {
        formError.value = 'Choose the floor this announcement is for.';
        return;
    }

    const payload = {
        title: form.title.trim(),
        content: form.content.trim(),
        audience: form.audience,
        floor_id: form.audience === 'specific_floor' ? Number(form.floor_id) : null,
        is_published: form.is_published,
    };

    const current = editing.value;
    saving.value = true;

    try {
        if (current) await api.put(`/announcements/${current.id}`, payload);
        else await api.post('/announcements', payload);

        toast.success(
            current ? 'Announcement updated' : payload.is_published ? 'Announcement published' : 'Draft saved',
            current ? 'The board has been redrawn.' : notifySentence(payload),
        );

        closeCompose();
        await load();
    } catch (issue) {
        formError.value = apiErrorMessage(issue);
    } finally {
        saving.value = false;
    }
}

/**
 * Take a note off the board, or put it back on.
 *
 * Publishing again sends no notification - the API only fans those out when a
 * note is stored - so this is only about who can see it.
 */
async function togglePublished(row) {
    const publishing = !row.is_published;
    busyId.value = row.id;

    try {
        await api.put(`/announcements/${row.id}`, { is_published: publishing });

        toast.success(
            publishing ? 'Announcement published' : 'Announcement moved back to drafts',
            publishing ? 'It is on the board for everyone it reaches.' : 'Only the office sees it now.',
        );

        await load();
    } catch (issue) {
        toast.fromError(issue, 'The announcement could not be changed');
    } finally {
        busyId.value = null;
    }
}

/** Off the board for good, for everyone it reached. */
async function remove(row) {
    const yes = await confirm.ask({
        title: `Delete “${row.title}”?`,
        message: 'The announcement comes off the board for good, and it stays gone. This cannot be undone.',
        confirmLabel: 'Delete announcement',
        tone: 'danger',
    });
    if (!yes) return;

    busyId.value = row.id;

    try {
        await api.del(`/announcements/${row.id}`);

        if (reading.value?.id === row.id) reading.value = null;

        toast.success('Announcement deleted', `“${row.title}” has been removed.`);
        await load();
    } catch (issue) {
        toast.fromError(issue, 'The announcement could not be deleted');
    } finally {
        busyId.value = null;
    }
}
</script>

