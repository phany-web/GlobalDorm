<template>
    <div class="flex h-full min-h-0 gap-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
        <!-- ── Left panel: conversation list ─────────────────────────── -->
        <aside
            class="flex w-full flex-col border-r border-slate-200 dark:border-white/10 sm:w-80 xl:w-96"
            :class="activeConv ? 'hidden sm:flex' : 'flex'"
        >
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3 dark:border-white/10">
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">Messages</h2>
                <button
                    type="button"
                    class="btn btn-ghost btn-sm"
                    title="New conversation"
                    @click="openNew = true"
                >
                    <SquarePen class="h-4 w-4" />
                </button>
            </div>

            <!-- Search -->
            <div class="px-3 py-2">
                <div class="relative">
                    <Search class="absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="convSearch"
                        type="search"
                        placeholder="Search…"
                        class="input pl-8 text-sm"
                    />
                </div>
            </div>

            <!-- List -->
            <ul class="scrollbar-thin min-h-0 flex-1 overflow-y-auto divide-y divide-slate-100 dark:divide-white/5">
                <li v-if="loadingConvs" v-for="i in 5" :key="i" class="flex items-center gap-3 px-4 py-3">
                    <span class="skeleton h-10 w-10 shrink-0 rounded-full" />
                    <span class="skeleton h-4 flex-1 rounded" />
                </li>

                <li
                    v-for="conv in filteredConvs"
                    :key="conv.id"
                    class="flex cursor-pointer items-center gap-3 px-4 py-3 transition-colors"
                    :class="
                        activeConv?.id === conv.id
                            ? 'bg-brand-50 dark:bg-brand-900/20'
                            : 'hover:bg-slate-50 dark:hover:bg-white/5'
                    "
                    @click="selectConv(conv)"
                >
                    <div class="relative shrink-0">
                        <AppAvatar :name="conv.title" :photo="conv.avatar" size="md" />
                        <span
                            v-if="conv.unread_count > 0"
                            class="absolute -top-1 -right-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white"
                        >{{ conv.unread_count > 9 ? '9+' : conv.unread_count }}</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-baseline justify-between gap-2">
                            <p class="truncate text-sm font-semibold text-slate-800 dark:text-white">{{ conv.title }}</p>
                            <p v-if="conv.last_message_at" class="shrink-0 text-[10px] text-slate-400">{{ relTime(conv.last_message_at) }}</p>
                        </div>
                        <p class="truncate text-xs text-slate-400">
                            <template v-if="conv.last_message?.type === 'image'">📷 Photo</template>
                            <template v-else-if="conv.last_message?.type === 'voice'">🎤 Voice note</template>
                            <template v-else>{{ conv.last_message?.body || 'No messages yet' }}</template>
                        </p>
                    </div>
                </li>

                <li v-if="!loadingConvs && filteredConvs.length === 0" class="px-4 py-8 text-center text-sm text-slate-400">
                    No conversations yet
                </li>
            </ul>
        </aside>

        <!-- ── Right panel: thread ──────────────────────────────────── -->
        <section class="flex min-w-0 flex-1 flex-col" :class="activeConv ? 'flex' : 'hidden sm:flex'">
            <!-- No conversation picked -->
            <div v-if="!activeConv" class="flex flex-1 flex-col items-center justify-center gap-4 text-slate-400">
                <MessageSquare class="h-12 w-12" />
                <p class="text-sm">Select a conversation to start chatting</p>
                <button type="button" class="btn btn-primary btn-sm" @click="openNew = true">
                    <SquarePen class="h-4 w-4" /> New message
                </button>
            </div>

            <template v-else>
                <!-- Thread header -->
                <div class="flex items-center gap-3 border-b border-slate-200 px-4 py-3 dark:border-white/10">
                    <button type="button" class="btn btn-ghost btn-sm sm:hidden" @click="activeConv = null">
                        <ChevronLeft class="h-4 w-4" />
                    </button>
                    <AppAvatar :name="activeConv.title" :photo="activeConv.avatar" size="sm" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-slate-800 dark:text-white">{{ activeConv.title }}</p>
                        <p v-if="activeConv.type === 'group'" class="text-[11px] text-slate-400">
                            {{ activeConv.participants.length }} members
                        </p>
                    </div>
                </div>

                <!-- Messages -->
                <div ref="threadEl" class="scrollbar-thin flex-1 overflow-y-auto px-4 py-4 space-y-3">
                    <div v-if="loadingMsgs" class="flex flex-col gap-3">
                        <span v-for="i in 6" :key="i" class="skeleton block h-8 rounded-xl" :class="i % 2 === 0 ? 'w-3/4 self-end' : 'w-2/3'" />
                    </div>

                    <template v-for="(msg, idx) in messages" :key="msg.id">
                        <p v-if="showDateDivider(idx)" class="text-center text-[11px] text-slate-400">{{ dayLabel(msg.created_at) }}</p>

                        <div class="flex gap-2" :class="isMine(msg) ? 'flex-row-reverse' : 'flex-row'">
                            <AppAvatar
                                v-if="!isMine(msg) && activeConv.type === 'group'"
                                :name="msg.user?.name"
                                :photo="msg.user?.photo"
                                size="xs"
                                class="mt-auto shrink-0"
                            />
                            <div
                                class="max-w-[70%] rounded-2xl px-3 py-2 text-sm"
                                :class="isMine(msg) ? 'rounded-tr-sm bg-brand-600 text-white' : 'rounded-tl-sm bg-slate-100 text-slate-800 dark:bg-white/10 dark:text-white'"
                            >
                                <p v-if="!isMine(msg) && activeConv.type === 'group'" class="mb-1 text-[10px] font-bold opacity-70">{{ msg.user?.name }}</p>
                                <template v-if="msg.type === 'text'">
                                    <p class="whitespace-pre-wrap break-words">{{ msg.body }}</p>
                                </template>
                                <template v-else-if="msg.type === 'image'">
                                    <img :src="attachUrl(msg.attachment_path)" alt="Photo" class="max-w-full rounded-xl" style="max-height:240px" />
                                </template>
                                <template v-else-if="msg.type === 'voice'">
                                    <audio :src="attachUrl(msg.attachment_path)" controls class="h-8 w-48" />
                                </template>
                                <p class="mt-0.5 text-right text-[10px] opacity-60">{{ timeOnly(msg.created_at) }}</p>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Compose -->
                <div class="border-t border-slate-200 px-4 py-3 dark:border-white/10">
                    <div v-if="attachFile" class="mb-2 flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-white/10 dark:bg-white/5">
                        <Paperclip class="h-3.5 w-3.5 shrink-0 text-slate-400" />
                        <p class="min-w-0 flex-1 truncate text-xs text-slate-600 dark:text-slate-300">{{ attachFile.name }}</p>
                        <button type="button" class="btn btn-ghost btn-xs" @click="attachFile = null"><X class="h-3 w-3" /></button>
                    </div>

                    <form class="flex items-end gap-2" @submit.prevent="sendMessage">
                        <textarea
                            v-model="draft"
                            rows="1"
                            placeholder="Type a message…"
                            class="input flex-1 resize-none text-sm"
                            style="min-height:38px;max-height:120px"
                            @keydown.enter.exact.prevent="sendMessage"
                            @input="autoResize"
                        />
                        <label class="btn btn-ghost btn-sm cursor-pointer" title="Attach image">
                            <ImageIcon class="h-4 w-4" />
                            <input type="file" accept="image/*,.heic,.heif" class="sr-only" @change="pickImage" />
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm" :disabled="sending || (!draft.trim() && !attachFile)">
                            <Send class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </template>
        </section>
    </div>

    <!-- ── New conversation modal ──────────────────────────────────── -->
    <AppModal v-if="openNew" :open="openNew" title="New conversation" @close="closeNewModal">
        <div class="space-y-4">
            <div class="flex gap-2">
                <button
                    type="button"
                    class="flex-1 rounded-xl border py-2 text-sm font-medium transition-colors"
                    :class="newType === 'direct' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300' : 'border-slate-200 dark:border-white/10'"
                    @click="newType = 'direct'"
                >Direct</button>
                <button
                    type="button"
                    class="flex-1 rounded-xl border py-2 text-sm font-medium transition-colors"
                    :class="newType === 'group' ? 'border-brand-500 bg-brand-50 text-brand-700 dark:bg-brand-900/30 dark:text-brand-300' : 'border-slate-200 dark:border-white/10'"
                    @click="newType = 'group'"
                >Group</button>
            </div>

            <input
                v-if="newType === 'group'"
                v-model="newGroupName"
                type="text"
                placeholder="Group name"
                class="input w-full"
            />

            <div>
                <div class="relative mb-2">
                    <Search class="absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="userSearch"
                        type="search"
                        placeholder="Search people…"
                        class="input w-full pl-8 text-sm"
                        @input="searchUsers"
                    />
                </div>

                <div v-if="newType === 'group' && selectedUsers.length" class="mb-2 flex flex-wrap gap-1">
                    <span
                        v-for="u in selectedUsers"
                        :key="u.id"
                        class="flex items-center gap-1 rounded-full bg-brand-100 px-2 py-0.5 text-xs text-brand-700 dark:bg-brand-900/40 dark:text-brand-300"
                    >
                        {{ u.name }}
                        <button type="button" @click="toggleUser(u)"><X class="h-3 w-3" /></button>
                    </span>
                </div>

                <ul class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-white/10">
                    <li v-if="loadingUsers" class="px-3 py-2 text-xs text-slate-400">Searching…</li>
                    <li
                        v-for="u in userResults"
                        :key="u.id"
                        class="flex cursor-pointer items-center gap-3 px-3 py-2 transition-colors hover:bg-slate-50 dark:hover:bg-white/5"
                        @click="toggleUser(u)"
                    >
                        <AppAvatar :name="u.name" :photo="u.photo" size="xs" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm">{{ u.name }}</p>
                            <p class="text-[11px] text-slate-400 capitalize">{{ u.role }}</p>
                        </div>
                        <Check v-if="isSelected(u)" class="h-4 w-4 text-brand-600" />
                    </li>
                    <li v-if="!loadingUsers && userResults.length === 0 && userSearch" class="px-3 py-2 text-xs text-slate-400">No users found</li>
                </ul>
            </div>

            <p v-if="newError" class="text-xs font-medium text-rose-600">{{ newError }}</p>
        </div>
        <template #footer>
            <button type="button" class="btn btn-secondary" @click="closeNewModal">Cancel</button>
            <button type="button" class="btn btn-primary" :disabled="!canCreate || creatingConv" @click="createConversation">
                {{ creatingConv ? 'Starting…' : 'Start chat' }}
            </button>
        </template>
    </AppModal>
</template>

<script setup>
import {
    Check,
    ChevronLeft,
    ImageIcon,
    MessageSquare,
    Paperclip,
    Search,
    Send,
    SquarePen,
    X,
} from '@lucide/vue';

usePageTitle('Chat');

const api   = useApi();
const auth  = useAuthStore();
const toast = useToast();

// ── State ─────────────────────────────────────────────────────────────────
const conversations  = ref([]);
const loadingConvs   = ref(true);
const activeConv     = ref(null);
const messages       = ref([]);
const loadingMsgs    = ref(false);
const draft          = ref('');
const attachFile     = ref(null);
const sending        = ref(false);
const convSearch     = ref('');
const threadEl       = ref(null);

// New conversation modal
const openNew       = ref(false);
const newType       = ref('direct');
const newGroupName  = ref('');
const userSearch    = ref('');
const userResults   = ref([]);
const selectedUsers = ref([]);
const loadingUsers  = ref(false);
const creatingConv  = ref(false);
const newError      = ref('');

// Polling
const POLL_MS = 4000;
let pollTimer = null;
let visibilityListener = null;
let lastMsgId = null;

// ── Computed ──────────────────────────────────────────────────────────────
const filteredConvs = computed(() => {
    const q = convSearch.value.toLowerCase();
    if (!q) return conversations.value;
    return conversations.value.filter((c) => c.title?.toLowerCase().includes(q));
});

const canCreate = computed(() => {
    if (newType.value === 'direct') return selectedUsers.value.length === 1;
    return newGroupName.value.trim().length > 0 && selectedUsers.value.length >= 1;
});

// ── Load conversations ────────────────────────────────────────────────────
async function loadConversations() {
    loadingConvs.value = true;
    try {
        const data = await api.get('/chat/conversations');
        conversations.value = Array.isArray(data) ? data : [];
    } catch (err) {
        toast.fromError(err, 'Could not load conversations');
    } finally {
        loadingConvs.value = false;
    }
}

// ── Select conversation ───────────────────────────────────────────────────
async function selectConv(conv) {
    stopPoll();
    activeConv.value = conv;
    lastMsgId = null;
    messages.value = [];
    loadingMsgs.value = true;

    try {
        const data = await api.get(`/chat/conversations/${conv.id}/messages`);
        messages.value = Array.isArray(data) ? data : [];
        if (messages.value.length) lastMsgId = messages.value[messages.value.length - 1].id;
        await markRead(conv.id);
        conv.unread_count = 0;
        await nextTick(scrollBottom);
    } catch (err) {
        toast.fromError(err, 'Could not load messages');
    } finally {
        loadingMsgs.value = false;
    }

    startPoll();
}

// ── Polling ───────────────────────────────────────────────────────────────
/**
 * One poll: whatever arrived after the last message on screen.
 *
 * `after_id` means an idle conversation answers with an empty list instead of
 * the whole history, which is what a four-second timer should cost.
 */
async function pollOnce() {
    if (!activeConv.value) return;
    try {
        const url = lastMsgId
            ? `/chat/conversations/${activeConv.value.id}/messages?after_id=${lastMsgId}`
            : `/chat/conversations/${activeConv.value.id}/messages`;
        const data = await api.get(url);
        if (data && data.length) {
            messages.value.push(...data);
            lastMsgId = data[data.length - 1].id;
            await markRead(activeConv.value.id);
            await nextTick(scrollBottom);
        }
    } catch { /* silent */ }
}

function startPoll() {
    stopPoll();

    pollTimer = setInterval(() => {
        // A chat left open in a background tab asks nothing until it is looked
        // at again; four seconds is too often for a tab nobody can see.
        if (document.visibilityState === 'hidden') return;
        pollOnce();
    }, POLL_MS);

    // Coming back to the tab catches up straight away, instead of on the next beat.
    visibilityListener = () => {
        if (document.visibilityState === 'visible') pollOnce();
    };
    document.addEventListener('visibilitychange', visibilityListener);
}

function stopPoll() {
    if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    if (visibilityListener) {
        document.removeEventListener('visibilitychange', visibilityListener);
        visibilityListener = null;
    }
}

async function markRead(convId) {
    try { await api.post(`/chat/conversations/${convId}/read`); } catch { /* ignore */ }
}

// ── Send ──────────────────────────────────────────────────────────────────
async function sendMessage() {
    if (sending.value) return;
    if (!draft.value.trim() && !attachFile.value) return;

    sending.value = true;
    try {
        let msg;
        if (attachFile.value) {
            const fd = new FormData();
            fd.append('type', 'image');
            fd.append('attachment', attachFile.value);
            msg = await api.post(`/chat/conversations/${activeConv.value.id}/messages`, fd);
        } else {
            msg = await api.post(`/chat/conversations/${activeConv.value.id}/messages`, {
                type: 'text',
                body: draft.value.trim(),
            });
        }

        messages.value.push(msg);
        lastMsgId = msg.id;
        draft.value = '';
        attachFile.value = null;
        await nextTick(scrollBottom);
    } catch (err) {
        toast.fromError(err, 'Could not send message');
    } finally {
        sending.value = false;
    }
}

// ── New conversation ──────────────────────────────────────────────────────
let searchTimer = null;
function searchUsers() {
    clearTimeout(searchTimer);
    const q = userSearch.value.trim();
    if (!q) { userResults.value = []; return; }
    searchTimer = setTimeout(async () => {
        loadingUsers.value = true;
        try {
            const data = await api.get('/chat/users', { query: { search: q } });
            userResults.value = Array.isArray(data) ? data : [];
        } catch { userResults.value = []; }
        finally { loadingUsers.value = false; }
    }, 300);
}

function toggleUser(u) {
    const idx = selectedUsers.value.findIndex((s) => s.id === u.id);
    if (newType.value === 'direct') {
        selectedUsers.value = idx >= 0 ? [] : [u];
    } else {
        if (idx >= 0) selectedUsers.value.splice(idx, 1);
        else selectedUsers.value.push(u);
    }
}

function isSelected(u) { return selectedUsers.value.some((s) => s.id === u.id); }

function closeNewModal() {
    openNew.value = false;
    newGroupName.value = '';
    selectedUsers.value = [];
    userSearch.value = '';
    userResults.value = [];
    newError.value = '';
}

async function createConversation() {
    newError.value = '';
    if (!canCreate.value) return;

    creatingConv.value = true;
    try {
        const payload = newType.value === 'direct'
            ? { type: 'direct', user_id: selectedUsers.value[0].id }
            : { type: 'group', name: newGroupName.value.trim(), user_ids: selectedUsers.value.map((u) => u.id) };

        const conv = await api.post('/chat/conversations', payload);

        const idx = conversations.value.findIndex((c) => c.id === conv.id);
        if (idx >= 0) conversations.value[idx] = conv;
        else conversations.value.unshift(conv);

        closeNewModal();
        await selectConv(conv);
    } catch (err) {
        newError.value = apiErrorMessage(err);
    } finally {
        creatingConv.value = false;
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────
function isMine(msg) { return msg.user_id === auth.user?.id; }

function scrollBottom() {
    if (threadEl.value) threadEl.value.scrollTop = threadEl.value.scrollHeight;
}

function attachUrl(path) {
    if (!path) return '';
    if (path.startsWith('http')) return path;
    return `/storage/${path}`;
}

function pickImage(e) { attachFile.value = e.target.files[0] || null; }

function autoResize(e) {
    e.target.style.height = 'auto';
    e.target.style.height = Math.min(e.target.scrollHeight, 120) + 'px';
}

function relTime(iso) {
    const diff = Date.now() - new Date(iso);
    const m = Math.floor(diff / 60000);
    if (m < 1) return 'now';
    if (m < 60) return `${m}m`;
    const h = Math.floor(m / 60);
    if (h < 24) return `${h}h`;
    return `${Math.floor(h / 24)}d`;
}

function timeOnly(iso) {
    return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function dayLabel(iso) {
    const d = new Date(iso);
    const diff = Math.floor((Date.now() - d) / 86400000);
    if (diff === 0) return 'Today';
    if (diff === 1) return 'Yesterday';
    return d.toLocaleDateString([], { month: 'short', day: 'numeric' });
}

function showDateDivider(idx) {
    if (idx === 0) return true;
    const cur  = new Date(messages.value[idx].created_at).toDateString();
    const prev = new Date(messages.value[idx - 1].created_at).toDateString();
    return cur !== prev;
}

// ── Lifecycle ─────────────────────────────────────────────────────────────
onMounted(loadConversations);
onUnmounted(stopPoll);
</script>
