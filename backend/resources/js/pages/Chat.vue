<template>
  <div class="flex h-[calc(100dvh-12rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:h-[calc(100dvh-8rem)] dark:border-slate-700 dark:bg-slate-800">
    <!-- Conversation list -->
    <aside class="flex w-full flex-shrink-0 flex-col border-slate-100 lg:w-80 lg:border-r dark:border-slate-700" :class="active ? 'hidden lg:flex' : 'flex'">
      <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3.5 dark:border-slate-700">
        <div class="flex items-center gap-2">
          <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white"><AppIcon name="Comments" :size="15" /></span>
          <h1 class="text-sm font-bold text-slate-800">{{ $t('chat.title') }}</h1>
        </div>
        <button class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm shadow-indigo-500/30 transition hover:bg-indigo-700" :title="$t('chat.newChat')" @click="openNew">
          <AppIcon name="Plus" :size="14" />
        </button>
      </div>

      <div class="border-b border-slate-100 px-3 py-2.5 dark:border-slate-700">
        <div class="relative">
          <AppIcon name="Search" :size="14" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input v-model="search" class="input py-2 pl-9 text-xs" :placeholder="$t('chat.searchConversations')" />
        </div>
      </div>

      <div class="flex-1 overflow-y-auto">
        <div v-if="loadingList" class="space-y-1 p-3">
          <div v-for="i in 5" :key="i" class="flex items-center gap-3 rounded-xl p-2">
            <div class="h-10 w-10 animate-pulse rounded-full bg-slate-100"></div>
            <div class="flex-1 space-y-1.5"><div class="h-3 w-24 animate-pulse rounded bg-slate-100"></div><div class="h-3 w-36 animate-pulse rounded bg-slate-100"></div></div>
          </div>
        </div>

        <button
          v-for="c in filteredConversations"
          v-else
          :key="c.id"
          type="button"
          class="flex w-full items-center gap-3 px-3 py-2.5 text-left transition-colors"
          :class="active && active.id === c.id ? 'bg-indigo-50 dark:bg-indigo-500/10' : 'hover:bg-slate-50 dark:hover:bg-slate-700/40'"
          @click="open(c)"
        >
          <ChatAvatar :name="c.title" :photo="c.avatar" :group="c.type === 'group'" :size="40" />
          <span class="min-w-0 flex-1">
            <span class="flex items-center justify-between gap-2">
              <span class="truncate text-[13px] font-semibold text-slate-700">{{ c.title }}</span>
              <span class="whitespace-nowrap text-[10px] text-slate-400">{{ relativeTime(c.last_message_at || c.created_at) }}</span>
            </span>
            <span class="mt-0.5 flex items-center justify-between gap-2">
              <span class="truncate text-[11.5px] text-slate-400">{{ preview(c) }}</span>
              <span v-if="c.unread_count" class="flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-indigo-600 px-1 text-[10px] font-bold text-white">{{ c.unread_count > 99 ? '99+' : c.unread_count }}</span>
            </span>
          </span>
        </button>

        <AppEmptyState v-if="!loadingList && !filteredConversations.length" :title="search ? $t('chat.noMatches') : $t('chat.noConversations')" :description="search ? '' : $t('chat.noConversationsHint')">
          <template #icon><AppIcon name="Comments" :size="28" /></template>
        </AppEmptyState>
      </div>
    </aside>

    <!-- Thread -->
    <section class="flex min-w-0 flex-1 flex-col" :class="active ? 'flex' : 'hidden lg:flex'">
      <template v-if="active">
        <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-3 dark:border-slate-700">
          <button class="flex h-8 w-8 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 lg:hidden" @click="active = null">
            <AppIcon name="ArrowLeft" :size="16" />
          </button>
          <ChatAvatar :name="active.title" :photo="active.avatar" :group="active.type === 'group'" :size="38" />
          <div class="min-w-0 flex-1">
            <div class="truncate text-sm font-bold text-slate-800">{{ active.title }}</div>
            <div class="truncate text-[11px] text-slate-400">{{ memberLine }}</div>
          </div>
          <button v-if="active.type === 'group'" class="flex h-8 w-8 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100" :title="$t('chat.addMembers')" @click="openAddMembers">
            <AppIcon name="UserPlus" :size="15" />
          </button>
          <button v-if="active.type === 'group'" class="flex h-8 w-8 items-center justify-center rounded-xl text-slate-500 transition hover:bg-rose-50 hover:text-rose-600" :title="$t('chat.leave')" @click="leaveChat">
            <AppIcon name="LogOut" :size="15" />
          </button>
        </div>

        <div ref="scroller" class="flex-1 space-y-1 overflow-y-auto bg-slate-50/60 px-3 py-4 dark:bg-slate-900/40">
          <div v-if="loadingThread" class="flex h-full items-center justify-center"><AppLoading /></div>
          <template v-else-if="messages.length">
            <div v-for="(m, i) in messages" :key="m.id" class="flex gap-2" :class="isMine(m) ? 'justify-end' : 'justify-start'">
              <div class="w-7 flex-shrink-0 self-end">
                <ChatAvatar v-if="!isMine(m) && showAvatar(i)" :name="m.user && m.user.name" :photo="m.user && m.user.photo" :size="28" />
              </div>

              <div class="flex max-w-[78%] flex-col" :class="isMine(m) ? 'items-end' : 'items-start'">
                <span v-if="active.type === 'group' && !isMine(m) && showAvatar(i)" class="mb-0.5 px-1 text-[10.5px] font-semibold text-slate-500">{{ m.user && m.user.name }}</span>

                <div class="rounded-2xl px-3.5 py-2 text-[13px] leading-relaxed shadow-sm" :class="isMine(m) ? 'rounded-br-md bg-indigo-600 text-white' : 'rounded-bl-md bg-white text-slate-700 dark:bg-slate-800 dark:text-slate-200'">
                  <img v-if="m.type === 'image'" :src="m.attachment_url" class="mb-1.5 max-h-64 w-full cursor-zoom-in rounded-xl object-cover" alt="" @click="lightbox = m.attachment_url" />
                  <div v-if="m.type === 'voice'" class="flex items-center gap-2 py-0.5">
                    <AppIcon name="Microphone" :size="14" />
                    <audio :src="m.attachment_url" controls class="h-8"></audio>
                    <span class="text-[10px] opacity-70">{{ duration(m) }}</span>
                  </div>
                  <p v-if="m.body" class="whitespace-pre-wrap break-words">{{ m.body }}</p>
                </div>

                <span class="mt-0.5 px-1 text-[10px] text-slate-400">{{ clockTime(m.created_at) }}</span>
              </div>
            </div>
          </template>

          <AppEmptyState v-else :title="$t('chat.noMessages')" :description="$t('chat.sayHello')">
            <template #icon><AppIcon name="Comments" :size="28" /></template>
          </AppEmptyState>
        </div>

        <!-- Composer -->
        <div class="border-t border-slate-100 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-800">
          <div v-if="recording" class="flex items-center gap-3 rounded-2xl bg-rose-50 px-3.5 py-3">
            <span class="relative flex h-2.5 w-2.5">
              <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
              <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-rose-500"></span>
            </span>
            <span class="text-xs font-semibold text-rose-600">{{ $t('chat.recording') }} {{ recordSeconds }}s</span>
            <span class="flex-1"></span>
            <button class="btn btn-secondary btn-sm" @click="cancelRecording">{{ $t('common.cancel') }}</button>
            <button class="btn btn-primary btn-sm" :disabled="sending" @click="stopRecording"><AppIcon name="PaperPlane" :size="13" /> {{ $t('chat.send') }}</button>
          </div>

          <div v-else class="flex items-end gap-2">
            <button class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition hover:bg-slate-200 disabled:opacity-50 dark:bg-slate-700" :disabled="sending" :title="$t('chat.sendPhoto')" @click="imageInput && imageInput.click()">
              <AppIcon name="Image" :size="16" />
            </button>
            <input ref="imageInput" type="file" accept="image/*" class="hidden" @change="sendImage" />

            <textarea
              v-model="draft"
              rows="1"
              class="input max-h-28 flex-1 resize-none py-2.5"
              :placeholder="$t('chat.typeMessage')"
              @keydown.enter.exact.prevent="sendText"
            ></textarea>

            <button class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500 transition hover:bg-slate-200 disabled:opacity-50 dark:bg-slate-700" :disabled="sending" :title="$t('chat.recordVoice')" @click="startRecording">
              <AppIcon name="Microphone" :size="16" />
            </button>
            <button class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white transition hover:bg-indigo-700 disabled:opacity-40" :disabled="sending || !draft.trim()" :title="$t('chat.send')" @click="sendText">
              <AppIcon name="PaperPlane" :size="16" />
            </button>
          </div>

          <p v-if="error" class="mt-2 text-xs text-rose-600">{{ error }}</p>
        </div>
      </template>

      <!-- Nothing picked yet -->
      <div v-else class="flex flex-1 items-center justify-center">
        <AppEmptyState :title="$t('chat.pickConversation')" :description="$t('chat.pickConversationHint')">
          <template #icon><AppIcon name="Comments" :size="30" /></template>
        </AppEmptyState>
      </div>
    </section>

    <!-- New chat / add members -->
    <AppModal v-model="showPicker" :title="pickerMode === 'add' ? $t('chat.addMembers') : $t('chat.newChat')">
      <div class="space-y-3">
        <div v-if="pickerMode === 'new'" class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
          <button class="rounded-lg px-3 py-1.5 text-xs font-semibold transition" :class="pickType === 'direct' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500'" @click="pickType = 'direct'">
            <AppIcon name="User" :size="12" /> {{ $t('chat.direct') }}
          </button>
          <button class="rounded-lg px-3 py-1.5 text-xs font-semibold transition" :class="pickType === 'group' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-500'" @click="pickType = 'group'">
            <AppIcon name="Users" :size="12" /> {{ $t('chat.group') }}
          </button>
        </div>

        <div v-if="pickType === 'group' && pickerMode === 'new'">
          <label class="label">{{ $t('chat.groupName') }}</label>
          <input v-model="groupName" class="input" :placeholder="$t('chat.groupNamePlaceholder')" />
        </div>

        <div class="relative">
          <AppIcon name="Search" :size="14" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
          <input v-model="peopleSearch" class="input pl-9 text-sm" :placeholder="$t('chat.searchPeople')" @input="debouncedSearch" />
        </div>

        <div v-if="selected.length" class="flex flex-wrap gap-1.5">
          <span v-for="u in selected" :key="u.id" class="flex items-center gap-1 rounded-full bg-indigo-50 py-1 pl-2.5 pr-1.5 text-[11px] font-semibold text-indigo-700">
            {{ u.name }}
            <button class="text-indigo-400 transition hover:text-indigo-700" @click="toggle(u)"><AppIcon name="X" :size="10" /></button>
          </span>
        </div>

        <div class="max-h-64 space-y-1 overflow-y-auto">
          <div v-if="searching" class="py-6 text-center text-xs text-slate-400">{{ $t('common.loading') }}</div>
          <button
            v-for="u in people"
            v-else
            :key="u.id"
            type="button"
            class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition hover:bg-slate-50"
            @click="pick(u)"
          >
            <ChatAvatar :name="u.name" :photo="u.photo" :size="34" />
            <span class="min-w-0 flex-1">
              <span class="block truncate text-[13px] font-semibold text-slate-700">{{ u.name }}</span>
              <span class="block truncate text-[11px] text-slate-400">{{ roleLabel(u.role) }}</span>
            </span>
            <span v-if="isSelected(u)" class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-white"><AppIcon name="Check" :size="11" /></span>
          </button>

          <p v-if="!searching && !people.length" class="py-6 text-center text-xs text-slate-400">{{ $t('chat.noPeople') }}</p>
        </div>
      </div>

      <template #footer>
        <AppButton variant="secondary" @click="showPicker = false">{{ $t('common.cancel') }}</AppButton>
        <AppButton :loading="creating" :disabled="!canSubmit" @click="submitPicker">
          {{ pickerMode === 'add' ? $t('chat.add') : $t('chat.start') }}
        </AppButton>
      </template>
    </AppModal>

    <!-- Tap a photo to view it full size -->
    <Transition name="fade">
      <div v-if="lightbox" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/80 p-4 backdrop-blur-sm" @click="lightbox = null">
        <img :src="lightbox" class="max-h-[85vh] max-w-full rounded-2xl shadow-2xl" alt="" />
        <button class="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25" @click="lightbox = null">
          <AppIcon name="X" :size="18" />
        </button>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, nextTick } from 'vue';
import AppIcon from '../components/common/AppIcon.vue';
import AppModal from '../components/modals/AppModal.vue';
import AppButton from '../components/ui/AppButton.vue';
import AppEmptyState from '../components/ui/AppEmptyState.vue';
import AppLoading from '../components/ui/AppLoading.vue';
import ChatAvatar from '../components/chat/ChatAvatar.vue';
import { chatService } from '../services/chatService';
import { apiError } from '../services/api';
import { useAuthStore } from '../stores/auth';
import { timeAgo } from '../utils/format';
import { useI18n } from '../i18n';

// One chat page for every role - the API only ever returns your own threads.
const { t } = useI18n();
const auth = useAuthStore();

const conversations = ref([]);
const active = ref(null);
const messages = ref([]);
const loadingList = ref(true);
const loadingThread = ref(false);
const sending = ref(false);
const error = ref('');
const search = ref('');
const draft = ref('');
const lightbox = ref(null);
const scroller = ref(null);
const imageInput = ref(null);

// "New chat" / "add members" picker
const showPicker = ref(false);
const pickerMode = ref('new'); // new | add
const pickType = ref('direct'); // direct | group
const groupName = ref('');
const people = ref([]);
const peopleSearch = ref('');
const selected = ref([]);
const searching = ref(false);
const creating = ref(false);

// Voice recording
const recording = ref(false);
const recordSeconds = ref(0);

let recorder = null;
let recordChunks = [];
let recordStream = null;
let recordTimer = null;
let recordCancelled = false;
let searchTimer = null;
let messageTimer = null;
let listTimer = null;

const myId = computed(() => (auth.user && auth.user.id) || null);

const filteredConversations = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return conversations.value;
  return conversations.value.filter((c) => (c.title || '').toLowerCase().includes(q));
});

const memberLine = computed(() => {
  const c = active.value;
  if (!c) return '';
  if (c.type === 'group') return t('chat.members').replace('{count}', String(c.participants.length));
  const other = c.participants.find((p) => p.id !== myId.value);
  return other ? t('role.' + other.role, other.role) : '';
});

function isMine(m) {
  return m.user_id === myId.value;
}

/** Only label the first message in a run from the same person. */
function showAvatar(index) {
  if (index === 0) return true;
  return messages.value[index - 1].user_id !== messages.value[index].user_id;
}

function preview(c) {
  const m = c.last_message;
  if (!m) return t('chat.noMessages');
  const from = c.type === 'group' && m.user_name
    ? (m.user_id === myId.value ? t('chat.you') : m.user_name) + ': '
    : '';
  if (m.type === 'image') return from + t('chat.photo');
  if (m.type === 'voice') return from + t('chat.voice');
  return from + (m.body || '');
}

function relativeTime(iso) {
  return iso ? timeAgo(iso) : '';
}

function clockTime(iso) {
  const d = new Date(iso);
  if (isNaN(d)) return '';
  return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function duration(m) {
  const s = m.attachment_duration || 0;
  const mins = Math.floor(s / 60);
  return mins + ':' + String(s % 60).padStart(2, '0');
}

function roleLabel(role) {
  return t('role.' + role, role);
}

function isSelected(u) {
  return selected.value.some((s) => s.id === u.id);
}

const canSubmit = computed(() => {
  if (creating.value) return false;
  if (pickerMode.value === 'add') return selected.value.length > 0;
  if (pickType.value === 'group') return selected.value.length > 0 && groupName.value.trim().length > 0;
  return false; // a direct chat starts by tapping the person
});

/* ---------------------------------------------------------------------------
   Loading
--------------------------------------------------------------------------- */

async function loadList() {
  try {
    const { data } = await chatService.conversations();
    conversations.value = data;

    // Keep the open thread's header/badge in step with the list.
    if (active.value) {
      const fresh = data.find((c) => c.id === active.value.id);
      if (fresh) active.value = fresh;
      else { active.value = null; messages.value = []; } // e.g. after leaving
    }
  } catch (e) {
    /* keep showing whatever we already had */
  } finally {
    loadingList.value = false;
  }
}

async function open(conversation) {
  active.value = conversation;
  lightbox.value = null;
  error.value = '';
  await loadMessages(true);
  markRead();
  scrollToBottom();
}

async function loadMessages(reset = false) {
  const c = active.value;
  if (!c) return;

  if (reset) loadingThread.value = true;

  try {
    if (reset) {
      const { data } = await chatService.messages(c.id);
      messages.value = data;
    } else {
      // Poll: ask only for messages newer than the last one we already have.
      const last = messages.value.length ? messages.value[messages.value.length - 1].id : 0;
      const { data } = await chatService.messages(c.id, { after_id: last });
      if (data.length) {
        const known = new Set(messages.value.map((m) => m.id));
        messages.value = messages.value.concat(data.filter((m) => !known.has(m.id)));
        scrollToBottom();
        if (!document.hidden) markRead(); // the thread is on screen, so it is read
      }
    }
  } catch (e) {
    if (reset) error.value = apiError(e, t('common.unableToLoad'));
  } finally {
    loadingThread.value = false;
  }
}

async function markRead() {
  const c = active.value;
  if (!c || !c.unread_count) return;
  c.unread_count = 0;
  try { await chatService.read(c.id); } catch (e) { /* badge catches up next poll */ }
}

async function scrollToBottom() {
  await nextTick();
  const el = scroller.value;
  if (el) el.scrollTop = el.scrollHeight;
}

function appendMessage(message) {
  if (messages.value.some((m) => m.id === message.id)) return;
  messages.value.push(message);
  scrollToBottom();
}

/* ---------------------------------------------------------------------------
   Sending
--------------------------------------------------------------------------- */

async function sendText() {
  const body = draft.value.trim();
  if (!body || !active.value || sending.value) return;

  sending.value = true;
  error.value = '';
  try {
    const { data } = await chatService.send(active.value.id, { type: 'text', body });
    draft.value = '';
    appendMessage(data);
    loadList();
  } catch (e) {
    error.value = apiError(e, t('chat.sendFailed'));
  } finally {
    sending.value = false;
  }
}

async function sendImage(event) {
  const input = event.target;
  const file = input.files && input.files[0];
  input.value = ''; // so the same file can be picked twice
  if (file) await upload(file, 'image', 0);
}

async function upload(file, type, seconds) {
  if (!active.value) return;

  sending.value = true;
  error.value = '';
  try {
    const fd = new FormData();
    fd.append('type', type);
    fd.append('attachment', file);
    if (type === 'voice') fd.append('duration', String(seconds));

    const { data } = await chatService.send(active.value.id, fd);
    appendMessage(data);
    loadList();
  } catch (e) {
    error.value = apiError(e, t('chat.sendFailed'));
  } finally {
    sending.value = false;
  }
}

/* ---------------------------------------------------------------------------
   Voice notes
--------------------------------------------------------------------------- */

async function startRecording() {
  error.value = '';
  if (!navigator.mediaDevices || typeof MediaRecorder === 'undefined') {
    error.value = t('chat.voiceUnsupported');
    return;
  }

  try {
    recordStream = await navigator.mediaDevices.getUserMedia({ audio: true });
  } catch (e) {
    // Denied, or the page is not on https/localhost.
    error.value = t('chat.micDenied');
    return;
  }

  recordChunks = [];
  recordCancelled = false;
  recorder = new MediaRecorder(recordStream);
  recorder.ondataavailable = (ev) => { if (ev.data.size) recordChunks.push(ev.data); };
  recorder.onstop = () => {
    const seconds = recordSeconds.value;
    const blob = new Blob(recordChunks, { type: recorder.mimeType || 'audio/webm' });
    stopTracks();
    if (!recordCancelled && blob.size) sendVoice(blob, seconds);
  };
  recorder.start();

  recording.value = true;
  recordSeconds.value = 0;
  // Hard stop at 5 minutes so a forgotten recording cannot run away.
  recordTimer = setInterval(() => {
    recordSeconds.value += 1;
    if (recordSeconds.value >= 300) stopRecording();
  }, 1000);
}

function stopRecording() {
  recordCancelled = false;
  stopRecorder();
}

function cancelRecording() {
  recordCancelled = true;
  stopRecorder();
}

function stopRecorder() {
  recording.value = false;
  if (recordTimer) { clearInterval(recordTimer); recordTimer = null; }
  if (recorder && recorder.state !== 'inactive') recorder.stop();
  else stopTracks();
}

function stopTracks() {
  if (recordStream) {
    recordStream.getTracks().forEach((track) => track.stop());
    recordStream = null;
  }
}

async function sendVoice(blob, seconds) {
  const type = blob.type || 'audio/webm';
  const ext = type.includes('ogg') ? 'ogg' : type.includes('mp4') ? 'm4a' : 'webm';
  const file = new File([blob], 'voice.' + ext, { type });
  await upload(file, 'voice', seconds);
}

/* ---------------------------------------------------------------------------
   Picker - start a chat, or add people to a group
--------------------------------------------------------------------------- */

function openNew() {
  pickerMode.value = 'new';
  pickType.value = 'direct';
  groupName.value = '';
  selected.value = [];
  peopleSearch.value = '';
  people.value = [];
  showPicker.value = true;
  runSearch();
}

function openAddMembers() {
  pickerMode.value = 'add';
  selected.value = [];
  peopleSearch.value = '';
  people.value = [];
  showPicker.value = true;
  runSearch();
}

function debouncedSearch() {
  if (searchTimer) clearTimeout(searchTimer);
  searchTimer = setTimeout(runSearch, 250);
}

async function runSearch() {
  searching.value = true;
  try {
    const { data } = await chatService.users({ search: peopleSearch.value });
    people.value = data;
  } catch (e) {
    people.value = [];
  } finally {
    searching.value = false;
  }
}

function toggle(person) {
  if (isSelected(person)) selected.value = selected.value.filter((s) => s.id !== person.id);
  else selected.value.push(person);
}

function pick(person) {
  // Tapping somebody in "direct" mode opens the chat straight away.
  if (pickerMode.value === 'new' && pickType.value === 'direct') { startDirect(person); return; }
  toggle(person);
}

async function startDirect(person) {
  creating.value = true;
  error.value = '';
  try {
    const { data } = await chatService.start({ type: 'direct', user_id: person.id });
    showPicker.value = false;
    await loadList();
    await open(conversations.value.find((c) => c.id === data.id) || data);
  } catch (e) {
    error.value = apiError(e, t('chat.startFailed'));
  } finally {
    creating.value = false;
  }
}

async function submitPicker() {
  if (!canSubmit.value) return;
  creating.value = true;
  error.value = '';
  try {
    if (pickerMode.value === 'add') {
      const { data } = await chatService.addParticipants(active.value.id, selected.value.map((u) => u.id));
      active.value = data;
      await loadList();
    } else {
      const { data } = await chatService.start({
        type: 'group',
        name: groupName.value.trim(),
        user_ids: selected.value.map((u) => u.id),
      });
      await loadList();
      await open(conversations.value.find((c) => c.id === data.id) || data);
    }
    showPicker.value = false;
  } catch (e) {
    error.value = apiError(e, t('chat.startFailed'));
  } finally {
    creating.value = false;
  }
}

async function leaveChat() {
  const c = active.value;
  if (!c || sending.value) return;
  try {
    await chatService.leave(c.id);
    active.value = null;
    messages.value = [];
    await loadList();
  } catch (e) {
    error.value = apiError(e, t('chat.leaveFailed'));
  }
}

/* ---------------------------------------------------------------------------
   Polling - there is no websocket in this app, so the open thread refreshes
   every few seconds and the conversation list a little less often.
--------------------------------------------------------------------------- */

onMounted(() => {
  loadList();
  messageTimer = setInterval(() => { if (active.value) loadMessages(false); }, 4000);
  listTimer = setInterval(loadList, 12000);
});

onBeforeUnmount(() => {
  if (messageTimer) clearInterval(messageTimer);
  if (listTimer) clearInterval(listTimer);
  if (searchTimer) clearTimeout(searchTimer);
  cancelRecording();
});
</script>

<style scoped>
/* Keep the native audio player compact inside a bubble. */
audio {
  height: 34px;
  max-width: 200px;
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.18s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
