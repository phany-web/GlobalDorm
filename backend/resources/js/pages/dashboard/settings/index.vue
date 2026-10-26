<template>
    <div>
        <AppPageHeader
            :title="isAdmin ? 'Settings' : 'Dorm settings'"
            :subtitle="subtitle"
            :currency="false"
            :refresh="isAdmin"
            :busy="loading"
            @refresh="load"
        >
            <template v-if="isAdmin" #actions>
                <button type="button" class="btn btn-primary btn-sm" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    Add a setting
                </button>
            </template>
        </AppPageHeader>

        <!-- The API refused, or the network failed: one panel, one way out. -->
        <div v-if="isAdmin && error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        The settings could not be loaded
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <template v-else>
            <!--
                Everybody else gets the four values the pages actually draw,
                read-only: a student has no business renaming the dorm or
                changing what a kilowatt hour costs.
            -->
            <div v-if="!isAdmin" class="card card-body">
                <div class="flex items-start gap-3">
                    <span class="icon-chip bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300">
                        <ShieldCheck class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                            These belong to the dorm office
                        </p>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            What DormPay shows you is set here. Ask at the office if something looks wrong.
                        </p>
                    </div>
                </div>

                <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div
                        v-for="entry in appRows"
                        :key="entry.label"
                        class="rounded-2xl border border-slate-200/70 px-4 py-3 dark:border-white/10"
                    >
                        <dt class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                            {{ entry.label }}
                        </dt>
                        <dd class="mt-1 truncate text-sm font-semibold text-slate-800 dark:text-slate-100">
                            {{ entry.value }}
                        </dd>
                    </div>
                </dl>
            </div>

            <template v-else>
                <!-- What the office is looking after, at a glance. -->
                <div class="mb-5 grid gap-4 sm:grid-cols-3">
                    <AppStat
                        label="Settings"
                        :value="number(rows.length)"
                        :icon="SlidersHorizontal"
                        hint="Everything DormPay reads"
                    />
                    <AppStat
                        label="Groups"
                        :value="number(groups.length)"
                        :icon="FolderOpen"
                        hint="General, billing, and whatever else is added"
                        tone="bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300"
                    />
                    <AppStat
                        label="Billing"
                        :value="number(billingCount)"
                        :icon="Coins"
                        hint="Rates a bill is built from"
                        tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                    />
                </div>

                <AppTable
                    :columns="columns"
                    :table="table"
                    :loading="loading"
                    title="Every setting"
                    singular="setting"
                    plural="settings"
                    search-placeholder="A name, a value…"
                    empty-title="No settings here"
                    empty-message="Nothing has been added to this group yet."
                    :empty-icon="Settings"
                >
                    <template #filters>
                        <select v-model="group" class="input w-full py-2 sm:w-44" aria-label="Filter by group">
                            <option value="">All groups</option>
                            <option v-for="option in groups" :key="option" :value="option">{{ humanise(option) }}</option>
                        </select>
                    </template>


                    <template #cell-key="{ row }">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-800 dark:text-slate-100">{{ label(row.key) }}</p>
                            <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ row.key }}</p>
                            <p v-if="hint(row.key)" class="mt-1 max-w-xs text-[11px] leading-relaxed text-slate-400">
                                {{ hint(row.key) }}
                            </p>
                        </div>
                    </template>

                    <template #cell-value="{ row }">
                        <div class="flex flex-wrap items-center gap-2">
                            <input
                                v-model="drafts[row.id]"
                                class="input w-32 py-1.5 font-mono text-xs"
                                :aria-label="`Value of ${row.key}`"
                                @keyup.enter="save(row)"
                            />

                            <template v-if="isDirty(row)">
                                <button
                                    type="button"
                                    class="btn btn-primary btn-sm"
                                    :disabled="saving === row.id"
                                    @click="save(row)"
                                >
                                    <Loader2 v-if="saving === row.id" class="h-3.5 w-3.5 animate-spin" />
                                    <Save v-else class="h-3.5 w-3.5" />
                                    Save
                                </button>
                                <button type="button" class="btn btn-ghost btn-sm" @click="undo(row)">Undo</button>
                            </template>
                        </div>
                    </template>

                    <template #cell-group="{ row }">
                        <AppBadge
                            :label="humanise(row.group || 'general')"
                            :tone="row.group === 'billing' ? 'emerald' : 'slate'"
                        />
                    </template>

                    <template #cell-updated_at="{ row }">
                        <span class="block text-slate-600 dark:text-slate-300">{{ formatDate(row.updated_at) }}</span>
                        <span class="block text-[11px] text-slate-400">{{ timeAgo(row.updated_at) }}</span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="flex items-center justify-end">
                            <button
                                type="button"
                                class="btn btn-ghost btn-icon text-rose-500 hover:text-rose-600"
                                :aria-label="`Remove the ${row.key} setting`"
                                @click="remove(row)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </template>
                </AppTable>
            </template>
        </template>

        <!-- ------------------------------------------------- adding a setting -->
        <AppModal
            :open="creator.open"
            size="sm"
            title="Add a setting"
            subtitle="A name DormPay will read, and the value it finds"
            @close="creator.open = false"
        >
            <form id="setting-form" class="space-y-4" @submit.prevent="create">
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300">Name (key)</span>
                    <input
                        v-model.trim="creator.key"
                        class="input font-mono text-xs"
                        placeholder="quiet_hours_from"
                        required
                        pattern="[a-z][a-z0-9_]*"
                        title="Lower case letters, numbers and underscores"
                    />
                    <span class="mt-1 block text-[11px] text-slate-400">
                        Lower case, words joined by underscores - this is the name the code asks for.
                    </span>
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300">Value</span>
                    <input v-model="creator.value" class="input font-mono text-xs" placeholder="22:00" />
                </label>

                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-slate-600 dark:text-slate-300">Group</span>
                    <input v-model.trim="creator.group" class="input" list="setting-groups" placeholder="general" />
                    <datalist id="setting-groups">
                        <option v-for="option in groups" :key="option" :value="option" />
                    </datalist>
                    <span class="mt-1 block text-[11px] text-slate-400">
                        Settings are grouped on this page; 'billing' is where the rates live.
                    </span>
                </label>
            </form>

            <template #footer>
                <button type="button" class="btn btn-secondary btn-sm" @click="creator.open = false">Cancel</button>
                <button type="submit" form="setting-form" class="btn btn-primary btn-sm" :disabled="creator.busy">
                    <Loader2 v-if="creator.busy" class="h-4 w-4 animate-spin" />
                    <Plus v-else class="h-4 w-4" />
                    Add the setting
                </button>
            </template>
        </AppModal>
    </div>
</template>

<script setup>
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Settings' });

import { computed, onMounted, reactive, ref } from 'vue';
import {
    AlertTriangle,
    Coins,
    FolderOpen,
    Loader2,
    Plus,
    Save,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Trash2,
} from '@lucide/vue';

/*
|--------------------------------------------------------------------------
| Settings
|--------------------------------------------------------------------------
| Every row of the `settings` table, which is what DormPay reads to know the
| dorm's name, what a kilowatt hour costs and what money is shown in. The office
| changes a value here and the bills built afterwards use it - nothing is
| recalculated in place, so a new rate is right from the next invoice onwards.
|
| Values are edited where they sit: the input in the Value column only grows a
| Save button once it differs from what the API holds.
|
| Four of these keys are read by name in the front-end (currency,
| khr_exchange_rate, dorm_name, language), so saving one of those re-reads the
| app's own copy - the sidebar and every amount on the page catch up at once.
*/

/** The keys the SPA keeps a copy of; save one and that copy is re-read. */
const APP_KEYS = new Set(['currency', 'khr_exchange_rate', 'dorm_name', 'language']);

/** What each known setting is called, and what it does. */
const KNOWN = {
    dorm_name: { label: 'Dorm name', hint: 'Shown in the sidebar, the browser tab and on an invoice' },
    currency: { label: 'Base currency', hint: 'USD or KHR - the money everything is kept in' },
    khr_exchange_rate: { label: 'Riel per dollar', hint: 'Used whenever an amount is shown in riel' },
    language: { label: 'Language', hint: 'The language the dashboard is read in' },
    electricity_rate: { label: 'Electricity', hint: 'Charged for every kWh used' },
    water_rate: { label: 'Water', hint: 'Charged for every cubic metre used' },
    room_rate_solo: { label: 'Solo room rate', hint: 'A room to yourself, per month' },
    room_rate_shared: { label: 'Shared bed rate', hint: 'One bed in a shared room, per month' },
    internet_fee: { label: 'Internet', hint: 'Per student, per month' },
    cleaning_fee: { label: 'Cleaning', hint: 'Per student, per month' },
    late_fee_per_day: { label: 'Late fee', hint: 'Added for every day a bill is overdue' },
};

/** The settings that are a number rather than a word. */
const NUMERIC = new Set([
    'khr_exchange_rate',
    'electricity_rate',
    'water_rate',
    'room_rate_solo',
    'room_rate_shared',
    'internet_fee',
    'cleaning_fee',
    'late_fee_per_day',
]);

const api = useApi();
const auth = useAuthStore();
const toast = useToast();
const confirm = useConfirm();
const { number, formatDate, timeAgo, humanise } = useFormat();
const { settings: appSettings, load: loadAppSettings } = useSettings();

const isAdmin = computed(() => auth.isAdmin);

/** The one line under the title, which says something different to each role. */
const subtitle = computed(() =>
    isAdmin.value
        ? "The dorm's name, the rates every bill is built from, and the rest of what DormPay reads"
        : 'What the office has set up, and what it means for what you pay',
);

/* -------------------------------------------------------------------- the list */

const { data, loading, error, load: fetchSettings } = useResource(
    async () => {
        const answer = await api.get('/settings');

        return Array.isArray(answer) ? answer : (answer?.data ?? []);
    },
    { message: 'The settings could not be loaded.', immediate: false },
);

const rows = computed(() => data.value ?? []);

/** A value per row, edited in place. Keyed by the row's id. */
const drafts = reactive({});

/** Whichever row is mid-save, and which button is spinning. */
const saving = ref(null);

/** Give every row a draft to edit, without treading on one already being typed. */
function syncDrafts() {
    for (const row of rows.value) {
        if (drafts[row.id] === undefined) drafts[row.id] = row.value ?? '';
    }
}

async function load() {
    // The settings endpoints belong to the office; everybody else is handed the
    // four values they read through /app-settings instead.
    if (!isAdmin.value) return;

    await fetchSettings();
    syncDrafts();
}

const group = ref('');

const groups = computed(() => [...new Set(rows.value.map((row) => row.group || 'general'))].sort());

const filtered = computed(() =>
    group.value ? rows.value.filter((row) => (row.group || 'general') === group.value) : rows.value,
);

/** How many of these are the rates a bill is built from. */
const billingCount = computed(() => rows.value.filter((row) => row.group === 'billing').length);

const table = useTable(filtered, { fields: ['key', 'value', 'group'], sortKey: 'key', perPage: 20 });

const columns = [
    { key: 'key', label: 'Setting', width: '40%' },
    { key: 'value', label: 'Value' },
    { key: 'group', label: 'Group' },
    { key: 'updated_at', label: 'Last changed' },
    { key: 'actions', label: '', sortable: false, class: 'text-right' },
];

/** The office's name for a key, falling back to putting the key in words. */
function label(key) {
    return KNOWN[key]?.label ?? humanise(key);
}

function hint(key) {
    return KNOWN[key]?.hint ?? '';
}

/* ---------------------------------------------------------------- one value */

/** True once the input differs from what the API last gave us. */
function isDirty(row) {
    return String(drafts[row.id] ?? '') !== String(row.value ?? '');
}

function undo(row) {
    drafts[row.id] = row.value ?? '';
}

async function save(row) {
    const value = String(drafts[row.id] ?? '').trim();

    if (NUMERIC.has(row.key) && (value === '' || Number.isNaN(Number(value)) || Number(value) < 0)) {
        toast.error('That is not a number', `${label(row.key)} is a rate, so it has to be a number.`);

        return;
    }

    saving.value = row.id;

    try {
        const updated = await api.put(`/settings/${row.id}`, { value });

        row.value = updated?.value ?? value;
        drafts[row.id] = row.value ?? '';

        // One of the four the app reads itself: re-read it, or the sidebar
        // would still be showing yesterday's dorm name.
        if (APP_KEYS.has(row.key)) await loadAppSettings({ force: true });

        toast.success('Saved', `${label(row.key)} is now "${row.value}".`);
    } catch (issue) {
        toast.fromError(issue, 'That setting was not saved');
    } finally {
        saving.value = null;
    }
}

async function remove(row) {
    const known = Boolean(KNOWN[row.key]);

    const confirmed = await confirm.ask({
        title: `Remove ${label(row.key)}?`,
        message: known
            ? `${row.key} is read by name in DormPay, so the pages that use it fall back to a built-in default until it is put back.`
            : `${row.key} is taken out of the database.`,
        confirmLabel: 'Remove',
        tone: 'danger',
    });

    if (!confirmed) return;

    try {
        await api.del(`/settings/${row.id}`);

        delete drafts[row.id];
        await load();

        toast.success('Setting removed', `${label(row.key)} is gone.`);
    } catch (issue) {
        toast.fromError(issue, 'That setting was not removed');
    }
}

/* ------------------------------------------------------------ a new setting */

const creator = reactive({ open: false, key: '', value: '', group: 'general', busy: false });

function openCreate() {
    creator.open = true;
    creator.key = '';
    creator.value = '';
    creator.group = 'general';
    creator.busy = false;
}

async function create() {
    // Guard again here: the pattern attribute is only as good as the browser.
    if (!/^[a-z][a-z0-9_]*$/.test(creator.key)) {
        toast.error('That name will not work', 'A key is lower case, with words joined by underscores.');

        return;
    }

    creator.busy = true;

    try {
        await api.post('/settings', {
            key: creator.key,
            value: creator.value,
            group: creator.group || 'general',
        });

        const added = label(creator.key);

        creator.open = false;
        await load();

        toast.success('Setting added', `${added} is ready to be read.`);
    } catch (issue) {
        toast.fromError(issue, 'That setting was not added');
    } finally {
        creator.busy = false;
    }
}

/* -------------------------------------------------------------- everybody else */

/** The four values the pages draw, read-only, for whoever is not the office. */
const appRows = computed(() => [
    { label: 'Dorm name', value: appSettings.value.dorm_name },
    { label: 'Currency money is kept in', value: appSettings.value.currency },
    { label: 'Riel per dollar', value: number(appSettings.value.khr_exchange_rate) },
    { label: 'Language', value: String(appSettings.value.language ?? 'en').toUpperCase() },
]);

onMounted(async () => {
    // The read-only card reads the app's own copy of the four values, so it is
    // asked for first (the layout usually has it already).
    await loadAppSettings();
    await load();
});
</script>
