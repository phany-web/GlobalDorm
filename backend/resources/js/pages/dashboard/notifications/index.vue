<template>
    <div>
        <AppPageHeader
            title="Notifications"
            subtitle="What the dorm has told you, newest first"
            :currency="false"
            refresh
            :busy="notifications.loading"
            @refresh="load"
        >
            <template #actions>
                <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    :disabled="!notifications.unread"
                    @click="markAll"
                >
                    <CheckCheck class="h-4 w-4" />
                    Mark all as read
                </button>
            </template>
        </AppPageHeader>

        <!-- The API refused, or the network failed: one panel, one way out. -->
        <div v-if="error" class="card card-body flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-start gap-3">
                <span class="icon-chip bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300">
                    <AlertTriangle class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">
                        Your notifications could not be loaded
                    </p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ error }}</p>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm" @click="load">Try again</button>
        </div>

        <template v-else>
            <!-- What the pile comes to, at a glance. -->
            <div class="mb-5 grid gap-4 sm:grid-cols-3">
                <AppStat
                    label="Unread"
                    :value="number(counts.unread)"
                    :icon="BellRing"
                    hint="Waiting for an answer"
                    tone="bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-300"
                />
                <AppStat
                    label="Read"
                    :value="number(counts.read)"
                    :icon="CheckCheck"
                    hint="Already seen"
                    tone="bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300"
                />
                <AppStat
                    label="Everything"
                    :value="number(counts.total)"
                    :icon="Inbox"
                    hint="The last two hundred messages"
                    tone="bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"
                />
            </div>

            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-4 py-3 dark:border-white/5">
                    <div class="mr-auto min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ heading }}</p>
                        <p class="text-[11px] text-slate-400">
                            {{ number(visible.length) }} of {{ number(counts.total) }} messages
                        </p>
                    </div>

                    <!-- All / Unread / Read -->
                    <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1 dark:bg-white/5" role="tablist">
                        <button
                            v-for="tab in tabs"
                            :key="tab.value"
                            type="button"
                            role="tab"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
                            :class="
                                filter === tab.value
                                    ? 'bg-white text-slate-900 shadow-sm dark:bg-white/10 dark:text-white'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'
                            "
                            :aria-selected="filter === tab.value"
                            @click="filter = tab.value"
                        >
                            {{ tab.label }}
                            <span v-if="tab.count" class="ml-1 text-[10px] font-bold text-slate-400">{{ tab.count }}</span>
                        </button>
                    </div>
                </div>

                <!-- The first answer, on its way. -->
                <div v-if="notifications.loading && !notifications.loaded" class="space-y-3 p-4">
                    <span class="skeleton block h-14 w-full" />
                    <span class="skeleton block h-14 w-full" />
                    <span class="skeleton block h-14 w-3/4" />
                </div>

                <AppEmpty v-else-if="!visible.length" :title="emptyTitle" :message="emptyMessage" :icon="Bell">
                    <template #action>
                        <button
                            v-if="filter !== 'all'"
                            type="button"
                            class="btn btn-secondary btn-sm"
                            @click="filter = 'all'"
                        >
                            Show everything
                        </button>
                    </template>
                </AppEmpty>


                <template v-else>
                    <section v-for="group in groups" :key="group.key">
                        <p
                            class="border-b border-slate-100 bg-slate-50/60 px-4 py-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase dark:border-white/5 dark:bg-white/5"
                        >
                            {{ group.label }}
                        </p>

                        <ul>
                            <li
                                v-for="item in group.rows"
                                :key="item.id"
                                class="flex items-start gap-3 border-b border-slate-100 px-4 py-3.5 transition-colors last:border-0 dark:border-white/5"
                                :class="item.is_read ? '' : 'bg-brand-50/40 dark:bg-brand-500/5'"
                            >
                                <span class="icon-chip" :class="typeMeta(item.type).tone">
                                    <component :is="typeMeta(item.type).icon" class="h-4.5 w-4.5" />
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start gap-2">
                                        <p class="min-w-0 flex-1 text-sm font-semibold text-slate-800 dark:text-slate-100">
                                            {{ item.title }}
                                        </p>
                                        <span
                                            v-if="!item.is_read"
                                            class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-500"
                                            title="Unread"
                                        />
                                    </div>

                                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                        {{ item.message }}
                                    </p>

                                    <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-slate-400">
                                        <AppBadge :label="typeMeta(item.type).label" tone="slate" />
                                        <span>{{ timeAgo(item.created_at) }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span>{{ formatDateTime(item.created_at) }}</span>
                                    </p>
                                </div>

                                <button
                                    v-if="!item.is_read"
                                    type="button"
                                    class="btn btn-ghost btn-sm shrink-0"
                                    aria-label="Mark this notification as read"
                                    @click="markRead(item)"
                                >
                                    <Check class="h-4 w-4" />
                                    <span class="hidden sm:inline">Mark read</span>
                                </button>
                            </li>
                        </ul>
                    </section>
                </template>
            </div>
        </template>
    </div>
</template>


<script setup>
definePageMeta({ layout: 'dashboard', middleware: 'auth', title: 'Notifications' });

import { computed, onMounted, ref } from 'vue';
import {
    AlertTriangle,
    Banknote,
    Bell,
    BellRing,
    Check,
    CheckCheck,
    Inbox,
    Info,
    Megaphone,
    Wrench,
} from '@lucide/vue';
import { useNotificationsStore } from '~/stores/notifications';

/*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
| The bell in the top bar and this page are the same store, so a message marked
| read here loses its number up there at once - no second request, no waiting
| for the two-minute poll.
|
| The list is read in one go (the API's own default, which is everything) and
| the All / Unread / Read tabs are answered from what is already in memory. The
| three counters above them have to be right whichever tab is open, and asking
| the API for `read` would hide the very unread rows it is counting.
*/

/** The three tabs. Their numbers are handed over by `tabs` below. */
const TABS = [
    { value: 'all', label: 'All' },
    { value: 'unread', label: 'Unread' },
    { value: 'read', label: 'Read' },
];

/*
| A message's type, drawn. The API writes four of them - general, announcement,
| payment_success and maintenance_update - and anything it adds later falls back
| to the quiet grey one rather than to nothing at all.
*/
const TYPES = {
    general: {
        icon: Info,
        label: 'General',
        tone: 'bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400',
    },
    announcement: {
        icon: Megaphone,
        label: 'Announcement',
        tone: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300',
    },
    payment_success: {
        icon: Banknote,
        label: 'Payment',
        tone: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
    },
    maintenance_update: {
        icon: Wrench,
        label: 'Maintenance',
        tone: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
    },
};

const notifications = useNotificationsStore();
const toast = useToast();
const confirm = useConfirm();
const { number, formatDate, formatDateTime, timeAgo } = useFormat();

const error = ref('');

/** Which of the three tabs is open. The list itself is already all here. */
const filter = ref('all');

/*
| What the tabs read. `unread` counts the rows, exactly like the store does for
| a full list, so the tab and the three cards above it can never disagree.
*/
const counts = computed(() => {
    const total = notifications.items.length;
    const unread = notifications.items.filter((item) => !item.is_read).length;

    return { total, unread, read: total - unread };
});

const tabs = computed(() => TABS.map((tab) => ({ ...tab, count: counts.value[tab.value] ?? 0 })));

/** The rows the open tab asks for. */
const visible = computed(() => {
    if (filter.value === 'unread') return notifications.items.filter((item) => !item.is_read);
    if (filter.value === 'read') return notifications.items.filter((item) => item.is_read);

    return notifications.items;
});

const heading = computed(
    () => ({ all: 'Every message', unread: 'Waiting to be read', read: 'Already read' })[filter.value] ?? 'Every message',
);

const emptyTitle = computed(() => {
    if (filter.value === 'unread') return 'Nothing is waiting';
    if (filter.value === 'read') return 'Nothing read yet';

    return 'No messages yet';
});

const emptyMessage = computed(() => {
    if (filter.value === 'unread') {
        return 'Everything has been read. The dorm fills this up again the moment there is news.';
    }

    if (filter.value === 'read') {
        return 'Messages you open or mark as read are kept here, so you can find them again.';
    }

    return 'Payments, maintenance updates and announcements from the office all arrive here.';
});

/*
| One heading per day - Today, Yesterday, then the date - because a long column
| of "3d ago" is hard to skim. The API sends the rows newest first and the groups
| are collected in that same order, so nothing has to be sorted twice.
*/
const groups = computed(() => {
    const buckets = new Map();

    for (const item of visible.value) {
        const key = String(item.created_at ?? '').slice(0, 10);

        if (!buckets.has(key)) buckets.set(key, []);
        buckets.get(key).push(item);
    }

    return [...buckets.entries()].map(([key, rows]) => ({ key, label: dayLabel(key), rows }));
});

function dayLabel(key) {
    if (!key) return 'Undated';

    const day = new Date();
    const today = localDay(day);
    if (key === today) return 'Today';

    day.setDate(day.getDate() - 1);
    if (key === localDay(day)) return 'Yesterday';

    return formatDate(key);
}

/** 'YYYY-MM-DD' in the visitor's own timezone, to match what they see. */
function localDay(date) {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${date.getFullYear()}-${month}-${day}`;
}

/** How one type is drawn, with a safe default for anything new. */
function typeMeta(type) {
    return TYPES[type] ?? TYPES.general;
}

/** Read the list once more. Anything that goes wrong is a sentence on the page. */
async function load() {
    error.value = '';

    try {
        // 'all': the tabs slice what is already here, so every row they count is
        // in the list.
        await notifications.load('all');
    } catch (issue) {
        error.value = apiErrorMessage(issue, 'Your notifications could not be loaded.');
    } finally {
        // The bell shows the API's own number rather than the length of a list
        // that may not have arrived.
        await notifications.refreshCount();
    }
}

async function markRead(item) {
    try {
        await notifications.markRead(item);
    } catch (issue) {
        toast.fromError(issue, 'That notification is still unread');
    }
}

async function markAll() {
    const confirmed = await confirm.ask({
        title: 'Mark everything as read?',
        message: 'Every unread notification loses its marker. The messages themselves stay.',
        confirmLabel: 'Mark all as read',
    });
    if (!confirmed) return;

    try {
        await notifications.markAllRead();
        toast.success('All caught up', 'Every notification is marked as read.');
    } catch (issue) {
        toast.fromError(issue, 'They are still unread');
    }
}

onMounted(load);
</script>

