<template>
    <div>
        <AppPageHeader
            title="Documents"
            :subtitle="
                isStudent
                    ? 'The agreements, receipts and notices that concern you'
                    : 'Every paper the dorm has filed, and who each one belongs to'
            "
            :currency="false"
            refresh
            :busy="loading"
            @refresh="load"
        >
            <template #actions>
                <button type="button" class="btn btn-primary btn-sm" @click="openUpload">
                    <Upload class="h-4 w-4" />
                    Upload a document
                </button>
            </template>
        </AppPageHeader>

        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        The filing cabinet could not be opened
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <div v-else-if="loading" class="card p-6">
            <span class="skeleton block h-4 w-40" />
            <span class="skeleton mt-4 block h-12 w-full" />
            <span class="skeleton mt-2 block h-12 w-full" />
            <span class="skeleton mt-2 block h-12 w-3/4" />
        </div>

        <template v-else>
            <div class="mb-5 grid gap-4 sm:grid-cols-3">
                <AppStat
                    label="On file"
                    :value="number(documents.length)"
                    :icon="FolderOpen"
                    hint="Everything this account may read"
                    tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                />
                <AppStat
                    label="Shared with everyone"
                    :value="number(shared.length)"
                    :icon="Users"
                    hint="No student attached to them"
                    tone="bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300"
                />
                <AppStat
                    label="Tied to a student"
                    :value="number(personal.length)"
                    :icon="UserRound"
                    hint="A tenancy agreement, an ID card"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />
            </div>
            <AppTable
                :columns="columns"
                :table="table"
                title="The filing cabinet"
                singular="document"
                plural="documents"
                search-placeholder="A title, a description or a student…"
                empty-title="No documents on file"
                empty-message="Papers the office uploads land here, and a student may add their own."
                :empty-icon="FolderOpen"
            >
                <template #filters>
                    <select v-model="category" class="input w-full py-2 sm:w-48" aria-label="Filter by category">
                        <option value="">Every category</option>
                        <option v-for="option in CATEGORIES" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>

                    <select
                        v-model="owner"
                        class="input w-full py-2 sm:w-44"
                        aria-label="Filter by who it belongs to"
                    >
                        <option value="">Anyone</option>
                        <option value="shared">Shared with everyone</option>
                        <option value="personal">Tied to a student</option>
                    </select>
                </template>

                <template #cell-title="{ row }">
                    <button type="button" class="flex min-w-0 items-center gap-3 text-left" @click="reading = row">
                        <span class="icon-chip shrink-0" :class="typeTone(row)">
                            <component :is="typeIcon(row)" class="h-4.5 w-4.5" />
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-slate-800 dark:text-slate-100">
                                {{ row.title }}
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-slate-400">
                                {{ row.description || `.${row.file_type || 'file'}` }}
                            </span>
                        </span>
                    </button>
                </template>

                <template #cell-category="{ row }">
                    <AppBadge :label="categoryLabel(row.category)" :tone="categoryTone(row.category)" />
                </template>

                <template #cell-student.full_name="{ row }">
                    <span class="text-slate-600 dark:text-slate-300">{{ ownerLabel(row) }}</span>
                </template>

                <template #cell-created_at="{ row }">
                    <span class="block text-slate-600 dark:text-slate-300">{{ formatDate(row.created_at) }}</span>
                    <span class="block text-[11px] text-slate-400">{{ uploaderLabel(row) }}</span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-0.5">
                        <button
                            type="button"
                            class="btn btn-ghost btn-icon"
                            aria-label="Download"
                            title="Download"
                            :disabled="busyId === row.id"
                            @click="download(row)"
                        >
                            <Download class="h-4 w-4" />
                        </button>

                        <button
                            v-if="canEdit(row)"
                            type="button"
                            class="btn btn-ghost btn-icon"
                            aria-label="Edit the document"
                            title="Edit the document"
                            @click="openEdit(row)"
                        >
                            <Pencil class="h-4 w-4" />
                        </button>

                        <button
                            v-if="canEdit(row)"
                            type="button"
                            class="btn btn-ghost btn-icon text-rose-600"
                            aria-label="Delete the document"
                            title="Delete the document"
                            :disabled="busyId === row.id"
                            @click="remove(row)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </template>
            </AppTable>
        </template>
        <!-- ------------------------------------------------- reading one document -->
        <AppModal
            :open="Boolean(reading)"
            size="md"
            :title="reading?.title || 'Document'"
            :subtitle="reading ? categoryLabel(reading.category) : ''"
            @close="reading = null"
        >
            <div v-if="reading" class="space-y-5">
                <div class="flex flex-wrap items-center gap-1.5">
                    <AppBadge :label="categoryLabel(reading.category)" :tone="categoryTone(reading.category)" />
                    <AppBadge :label="fileLabel(reading)" tone="slate" />
                    <AppBadge v-if="!reading.student_id" label="Shared with everyone" tone="violet" />
                </div>

                <p class="text-sm leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300">
                    {{ reading.description || 'No note was filed with this one.' }}
                </p>

                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Belongs to</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">{{ ownerLabel(reading) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Added</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">
                            {{ formatDate(reading.created_at) }}
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">Filed by</dt>
                        <dd class="mt-1 text-sm text-slate-700 dark:text-slate-200">{{ uploaderLabel(reading) }}</dd>
                    </div>
                </dl>
            </div>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="reading = null">Close</button>
                <button
                    type="button"
                    class="btn btn-primary"
                    :disabled="busyId === reading?.id"
                    @click="download(reading)"
                >
                    <Download class="h-4 w-4" />
                    Download
                </button>
            </template>
        </AppModal>
        <!-- ------------------------------------------------ adding a document -->
        <AppModal
            :open="uploading"
            size="md"
            title="Upload a document"
            :subtitle="isStudent ? 'A paper of your own, kept with your record' : 'A paper the office keeps for the dorm'"
            @close="closeUpload"
        >
            <form id="upload-form" class="space-y-4" @submit.prevent="submitUpload">
                <div>
                    <label class="label" for="upload-title">What is it called?</label>
                    <input
                        id="upload-title"
                        v-model="form.title"
                        type="text"
                        class="input"
                        placeholder="October rent agreement"
                        maxlength="255"
                        required
                    />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="upload-category">Category</label>
                        <select id="upload-category" v-model="form.category" class="input">
                            <option v-for="option in CATEGORIES" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="label" for="upload-file">The file</label>
                        <input
                            id="upload-file"
                            ref="fileInput"
                            type="file"
                            class="input file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700"
                            @change="pickFile"
                        />
                    </div>
                </div>

                <div>
                    <label class="label" for="upload-description">A note (optional)</label>
                    <textarea
                        id="upload-description"
                        v-model="form.description"
                        rows="3"
                        class="input"
                        placeholder="What it covers, or who asked for it"
                    />
                </div>

                <p v-if="fileName" class="flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                    <FileText class="h-3.5 w-3.5" />
                    {{ fileName }}
                </p>

                <p class="text-[11px] text-slate-400">
                    A PDF, a photo or a scan, up to 10 MB.
                    {{ isStudent ? 'It is filed against your own record, so no other student sees it.' : 'Leave the student untouched and everyone may read it.' }}
                </p>

                <p v-if="formError" class="text-xs font-medium text-rose-600">{{ formError }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="closeUpload">Cancel</button>
                <button type="submit" form="upload-form" class="btn btn-primary" :disabled="saving">
                    <RefreshCw v-if="saving" class="h-4 w-4 animate-spin" />
                    <Upload v-else class="h-4 w-4" />
                    Upload
                </button>
            </template>
        </AppModal>

        <!-- ---------------------------------------------- correcting the details -->
        <AppModal :open="Boolean(editing)" size="md" title="Edit the document" :subtitle="editing?.title" @close="editing = null">
            <form id="edit-form" class="space-y-4" @submit.prevent="saveEdit">
                <div>
                    <label class="label" for="edit-title">What is it called?</label>
                    <input id="edit-title" v-model="form.title" type="text" class="input" maxlength="255" required />
                </div>

                <div>
                    <label class="label" for="edit-category">Category</label>
                    <select id="edit-category" v-model="form.category" class="input">
                        <option v-for="option in CATEGORIES" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="label" for="edit-description">A note (optional)</label>
                    <textarea id="edit-description" v-model="form.description" rows="3" class="input" />
                </div>

                <p class="text-[11px] text-slate-400">
                    The file itself is not replaced here; delete it and upload the new one instead.
                </p>

                <p v-if="formError" class="text-xs font-medium text-rose-600">{{ formError }}</p>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary" @click="editing = null">Cancel</button>
                <button type="submit" form="edit-form" class="btn btn-primary" :disabled="saving">
                    <RefreshCw v-if="saving" class="h-4 w-4 animate-spin" />
                    Save the changes
                </button>
            </template>
        </AppModal>
    </div>
</template>
<script setup>
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Documents' });

import { computed, reactive, ref } from 'vue';
import {
    AlertTriangle,
    ClipboardList,
    Download,
    FileText,
    FolderOpen,
    ImageUp,
    Pencil,
    RefreshCw,
    Trash2,
    Upload,
    UserRound,
    Users,
} from '@lucide/vue';

/*
|--------------------------------------------------------------------------
| Documents
|--------------------------------------------------------------------------
| The filing cabinet. The office keeps the dorm's papers here - agreements,
| receipts, statements, house rules - and a student keeps their own. The API
| decides who may read what: a student is sent the papers filed against their
| record plus everything shared, and nothing else, which is why the room is
| never asked for anywhere on this page.
|
| The five categories, the file extensions and the labels are the API's own
| words (see DocumentController), so a badge and a filter always agree with
| the row behind them.
*/

/** The five categories, in the colour each is always drawn in. */
const CATEGORIES = [
    { value: 'agreement', label: 'Tenancy agreement', tone: 'violet' },
    { value: 'receipt', label: 'Receipt', tone: 'emerald' },
    { value: 'statement', label: 'Statement', tone: 'sky' },
    { value: 'rules', label: 'House rules', tone: 'amber' },
    { value: 'important', label: 'Important', tone: 'rose' },
];

/** What a camera roll holds, and what a spreadsheet holds. */
const IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif', 'bmp', 'tiff'];
const SHEET_TYPES = ['xls', 'xlsx', 'csv', 'ods'];

const api = useApi();
const auth = useAuthStore();
const confirm = useConfirm();
const toast = useToast();
const { number, formatDate, humanise } = useFormat();

const isStudent = computed(() => auth.isStudent);

/* ------------------------------------------------------------------ the list */

const category = ref('');
const owner = ref('');

/*
| Every document the API is willing to show this account. It answers with a
| plain array, but `{ data: [...] }` is accepted too so a future envelope does
| not empty the page.
*/
const { data, loading, error, load } = useResource(
    async () => {
        const answer = await api.get('/documents');
        return Array.isArray(answer) ? answer : (answer?.data ?? []);
    },
    { initial: [], message: 'The filing cabinet could not be opened.' },
);

const documents = computed(() => data.value ?? []);

const shared = computed(() => documents.value.filter((row) => !row.student_id));
const personal = computed(() => documents.value.filter((row) => Boolean(row.student_id)));

/** Both filters are applied here: the API takes none, and this needs two. */
const visible = computed(() =>
    documents.value.filter((row) => {
        if (category.value && row.category !== category.value) return false;
        if (owner.value === 'shared') return !row.student_id;
        if (owner.value === 'personal') return Boolean(row.student_id);
        return true;
    }),
);

/** The list, with search, sort and pages, exactly as every other page does it. */
const table = useTable(visible, {
    fields: ['title', 'description', 'category', 'file_type', 'student.full_name'],
    sortKey: 'created_at',
    sortDir: 'desc',
    perPage: 12,
});
/* -------------------------------------------------------------- the two sheets */

const reading = ref(null);
const editing = ref(null);
const uploading = ref(false);

const saving = ref(false);
const busyId = ref(null);
const formError = ref('');

/** The chosen file, and the input itself (so it can be emptied again). */
const file = ref(null);
const fileName = ref('');
const fileInput = ref(null);

/** The details of one document, whether it is being added or corrected. */
const form = reactive({ title: '', category: 'important', description: '' });

/* ---------------------------------------------------------------- the wording */

/** The category as it is written on the tab, and the colour it carries. */
function categoryEntry(value) {
    return CATEGORIES.find((option) => option.value === value) || null;
}

function categoryLabel(value) {
    const entry = categoryEntry(value);

    return entry?.label || humanise(value) || 'Unsorted';
}

function categoryTone(value) {
    return categoryEntry(value)?.tone || 'slate';
}

/** The extension, said the way a badge would say it: 'PDF file'. */
function fileLabel(row) {
    return `${String(row?.file_type || 'file').toUpperCase()} file`;
}

/** Pictures and spreadsheets get their own glyph; everything else is paper. */
function typeIcon(row) {
    const extension = String(row?.file_type || '').toLowerCase();

    if (IMAGE_TYPES.includes(extension)) return ImageUp;
    if (SHEET_TYPES.includes(extension)) return ClipboardList;

    return FileText;
}

function typeTone(row) {
    const extension = String(row?.file_type || '').toLowerCase();

    if (IMAGE_TYPES.includes(extension)) {
        return 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300';
    }

    if (SHEET_TYPES.includes(extension)) {
        return 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300';
    }

    return 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300';
}

/** Whose paper it is: a student's name, or everybody's. */
function ownerLabel(row) {
    return row?.student?.full_name || 'Everyone in the dorm';
}

/** Who put it there. */
function uploaderLabel(row) {
    return row?.uploader?.name ? `Added by ${row.uploader.name}` : 'Added by the office';
}

/**
 * Who may correct or remove one.
 *
 * The API lets any signed-in account delete any document, so the page draws
 * those buttons only where they are defensible: the office, and whoever filed
 * it.
 */
function canEdit(row) {
    if (auth.isAdmin) return true;

    return Boolean(row?.uploaded_by) && row.uploaded_by === auth.user?.id;
}

/** Fetch the file and hand it to the browser. */
async function download(row) {
    if (!row) return;

    busyId.value = row.id;

    try {
        await api.download(`/documents/${row.id}/download`, `${row.title}.${row.file_type || 'file'}`);
    } catch (issue) {
        toast.fromError(issue, 'The file could not be downloaded');
    } finally {
        busyId.value = null;
    }
}

const columns = [
    { key: 'title', label: 'Document' },
    { key: 'category', label: 'Category', width: '11rem' },
    { key: 'student.full_name', label: 'Belongs to', width: '13rem' },
    { key: 'created_at', label: 'Added', width: '11rem' },
    { key: 'actions', label: 'Actions', sortable: false, class: 'text-right', width: '9.5rem', sticky: 'right' },
];
/* ------------------------------------------------------------------- the actions */

function openUpload() {
    editing.value = null;
    form.title = '';
    form.category = 'important';
    form.description = '';
    file.value = null;
    fileName.value = '';
    formError.value = '';
    uploading.value = true;
}

function closeUpload() {
    uploading.value = false;
    file.value = null;
    fileName.value = '';

    // The same form is used for an edit, so the chosen file is forgotten.
    if (fileInput.value) fileInput.value.value = '';
}

function pickFile(event) {
    const chosen = event.target.files?.[0] ?? null;
    file.value = chosen;
    fileName.value = chosen?.name || '';

    // A file picked but never named: the filename is a good first guess.
    if (chosen && !form.title.trim()) {
        form.title = chosen.name.replace(/\.[^.]+$/, '');
    }
}

/**
 * Send the new document.
 *
 * A student's upload is filed against their own student record, so it stays
 * private; the office files it with no student attached, which is what makes it
 * readable by everyone. The file travels as multipart, which is why this is a
 * FormData body rather than JSON.
 */
async function submitUpload() {
    if (!form.title.trim()) {
        formError.value = 'Give the document a name first.';
        return;
    }

    if (!file.value) {
        formError.value = 'Choose a file to upload.';
        return;
    }

    saving.value = true;
    formError.value = '';

    try {
        const body = new FormData();
        body.append('title', form.title.trim());
        body.append('category', form.category);
        body.append('file', file.value);

        const note = form.description.trim();
        if (note) body.append('description', note);

        const mine = auth.studentProfile?.id;
        if (isStudent.value && mine) body.append('student_id', String(mine));

        await api.post('/documents', body);

        toast.success('The document is on file', `${form.title.trim()} was added to the cabinet.`);
        closeUpload();
        await load();
    } catch (issue) {
        formError.value = apiErrorMessage(issue, 'The document could not be uploaded.');
    } finally {
        saving.value = false;
    }
}

function openEdit(row) {
    uploading.value = false;
    editing.value = row;
    form.title = row.title || '';
    form.category = row.category || 'important';
    form.description = row.description || '';
    formError.value = '';
}

/** Only the words change here; the file itself is replaced by deleting it. */
async function saveEdit() {
    if (!editing.value) return;

    saving.value = true;
    formError.value = '';

    try {
        await api.put(`/documents/${editing.value.id}`, {
            title: form.title.trim(),
            category: form.category,
            description: form.description.trim() || null,
        });

        toast.success('The document was corrected', form.title.trim());
        editing.value = null;
        await load();
    } catch (issue) {
        formError.value = apiErrorMessage(issue, 'The document could not be saved.');
    } finally {
        saving.value = false;
    }
}

/** Only from the office or the person who filed it, and only after being asked twice. */
async function remove(row) {
    const sure = await confirm.ask({
        title: 'Delete this document?',
        message: `"${row.title}" and the file behind it are gone for good.`,
        confirmLabel: 'Delete',
        tone: 'danger',
    });

    if (!sure) return;

    busyId.value = row.id;

    try {
        await api.del(`/documents/${row.id}`);
        if (reading.value?.id === row.id) reading.value = null;
        if (editing.value?.id === row.id) editing.value = null;
        toast.success('The document was deleted');
        await load();
    } catch (issue) {
        toast.fromError(issue, 'The document could not be deleted');
    } finally {
        busyId.value = null;
    }
}
</script>
