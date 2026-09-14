<template>
  <div class="space-y-5">
    <!-- Hero summary -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 p-5 text-white shadow-lg shadow-indigo-500/20">
      <div class="pointer-events-none absolute -right-10 -top-14 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>
      <div class="pointer-events-none absolute -bottom-16 left-10 h-36 w-36 rounded-full bg-white/10 blur-2xl"></div>

      <div class="relative flex flex-wrap items-center gap-4">
        <div class="relative flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur">
          <AppIcon name="Bell" :size="22" />
          <span v-if="unread > 0" class="absolute -right-1.5 -top-1.5 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-white px-1 text-[11px] font-bold text-indigo-600 shadow">{{ unread > 99 ? '99+' : unread }}</span>
        </div>

        <div class="min-w-0 flex-1">
          <h1 class="text-lg font-bold leading-tight">{{ $t('notifications.title') }}</h1>
          <p class="mt-0.5 text-sm text-indigo-100">
            <template v-if="unread > 0">{{ $t('notifications.unreadCount').replace('{count}', unread) }}</template>
            <template v-else>{{ $t('notifications.allCaughtUp') }}</template>
          </p>
        </div>

        <button
          v-if="unread > 0"
          class="flex items-center gap-1.5 rounded-xl bg-white/15 px-3.5 py-2 text-xs font-semibold ring-1 ring-white/25 backdrop-blur transition hover:bg-white/25 disabled:opacity-60"
          :disabled="markingAll"
          @click="markAll"
        >
          <AppIcon name="CheckDouble" :size="15" /> {{ $t('notifications.markAllRead') }}
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="flex flex-wrap items-center gap-2">
      <button
        v-for="tab in tabs"
        :key="tab.value"
        class="flex items-center gap-2 rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
        :class="filter === tab.value ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-500/30' : 'bg-white text-slate-500 ring-1 ring-slate-200 hover:text-slate-700 hover:ring-slate-300'"
        @click="filter = tab.value"
      >
        {{ $t('notifications.' + tab.key) }}
        <span class="rounded-full px-1.5 py-0.5 text-[10px]" :class="filter === tab.value ? 'bg-white/20' : 'bg-slate-100 text-slate-500'">{{ tab.count }}</span>
      </button>
    </div>

    <AppErrorState v-if="error" :message="error" @retry="load" />

    <div v-else-if="loading" class="card divide-y divide-slate-100">
      <div v-for="i in 4" :key="i" class="flex gap-3 p-4">
        <div class="h-10 w-10 flex-shrink-0 animate-pulse rounded-xl bg-slate-100"></div>
        <div class="flex-1 space-y-2 py-0.5">
          <div class="h-3 w-40 animate-pulse rounded bg-slate-100"></div>
          <div class="h-3 w-full animate-pulse rounded bg-slate-100"></div>
        </div>
      </div>
    </div>

    <template v-else-if="visible.length">
      <div v-for="group in groups" :key="group.key" class="space-y-2">
        <div class="flex items-center gap-3 px-1">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $t('notifications.' + group.key) }}</span>
          <span class="h-px flex-1 bg-slate-200"></span>
        </div>

        <div class="card overflow-hidden">
          <TransitionGroup name="notif">
            <button
              v-for="n in group.items"
              :key="n.id"
              type="button"
              class="group relative flex w-full gap-3 px-4 py-3.5 text-left transition-colors hover:bg-slate-50"
              :class="!n.is_read ? 'bg-indigo-50/50' : ''"
              @click="read(n)"
            >
              <span v-if="!n.is_read" class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-indigo-500"></span>

              <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl transition-transform group-hover:scale-105" :class="toneClass(n.type)">
                <AppIcon :name="iconName(n.type)" :size="18" />
              </span>

              <span class="min-w-0 flex-1">
                <span class="flex items-start justify-between gap-2">
                  <span class="truncate text-sm text-slate-700" :class="!n.is_read ? 'font-semibold' : 'font-medium'">{{ n.title }}</span>
                  <span class="whitespace-nowrap text-[11px] text-slate-400">{{ timeAgo(n.created_at) }}</span>
                </span>
                <span class="mt-0.5 line-clamp-3 block text-[13px] leading-relaxed text-slate-500">{{ n.message }}</span>
                <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">
                  <AppIcon :name="iconName(n.type)" :size="10" /> {{ $t('notifications.types.' + n.type, n.type) }}
                </span>
              </span>

              <span v-if="!n.is_read" class="mt-3 h-2 w-2 flex-shrink-0 rounded-full bg-indigo-500 ring-4 ring-indigo-500/10"></span>
              <span v-else class="mt-2.5 flex-shrink-0 text-slate-300 opacity-0 transition-opacity group-hover:opacity-100"><AppIcon name="Check" :size="14" /></span>
            </button>
          </TransitionGroup>
        </div>
      </div>
    </template>

    <div v-else class="card">
      <AppEmptyState :title="$t(filter === 'unread' ? 'notifications.emptyUnread' : 'notifications.empty')" :description="$t(filter === 'unread' ? 'notifications.emptyUnreadHint' : 'notifications.emptyHint')">
        <template #icon><AppIcon name="BellSlash" :size="28" /></template>
      </AppEmptyState>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppIcon from '../components/common/AppIcon.vue';
import AppEmptyState from '../components/ui/AppEmptyState.vue';
import AppErrorState from '../components/ui/AppErrorState.vue';
import { useNotificationStore } from '../stores/notification';
import { apiError } from '../services/api';
import { timeAgo } from '../utils/format';
import { useI18n } from '../i18n';

// One page for every role - the API is always scoped to the signed-in user.
const { t } = useI18n();
const store = useNotificationStore();
const loading = ref(true);
const error = ref('');
const markingAll = ref(false);
const filter = ref('all');

const items = computed(() => store.items);
const unread = computed(() => store.unreadCount);

const tabs = computed(() => [
  { value: 'all', key: 'all', count: items.value.length },
  { value: 'unread', key: 'unread', count: unread.value },
  { value: 'read', key: 'read', count: items.value.filter((n) => n.is_read).length },
]);

// Filtering happens on the client so switching tabs is instant.
const visible = computed(() => {
  if (filter.value === 'unread') return items.value.filter((n) => !n.is_read);
  if (filter.value === 'read') return items.value.filter((n) => n.is_read);
  return items.value;
});

function dayKey(iso) {
  const d = new Date(iso);
  if (isNaN(d)) return 'earlier';
  const midnight = (x) => new Date(x.getFullYear(), x.getMonth(), x.getDate()).getTime();
  const days = Math.round((midnight(new Date()) - midnight(d)) / 86400000);
  if (days <= 0) return 'today';
  return days === 1 ? 'yesterday' : 'earlier';
}

// Grouped by day so a long list stays readable.
const groups = computed(() => {
  const buckets = { today: [], yesterday: [], earlier: [] };
  visible.value.forEach((n) => buckets[dayKey(n.created_at)].push(n));
  return ['today', 'yesterday', 'earlier']
    .filter((key) => buckets[key].length)
    .map((key) => ({ key, items: buckets[key] }));
});

const ICONS = {
  payment_success: 'CreditCard',
  rent_due: 'Calendar',
  payment_overdue: 'AlertTriangle',
  maintenance_update: 'Wrench',
  announcement: 'Megaphone',
  room_change: 'Home',
  general: 'Bell',
};
const TONES = {
  payment_success: 'bg-emerald-50 text-emerald-600',
  rent_due: 'bg-sky-50 text-sky-600',
  payment_overdue: 'bg-rose-50 text-rose-600',
  maintenance_update: 'bg-amber-50 text-amber-600',
  announcement: 'bg-indigo-50 text-indigo-600',
  room_change: 'bg-violet-50 text-violet-600',
  general: 'bg-slate-100 text-slate-500',
};

function iconName(type) { return ICONS[type] || 'Bell'; }
function toneClass(type) { return TONES[type] || TONES.general; }

// Marking read is optimistic, so the row loses its tint straight away and is
// put back if the request fails.
async function read(n) {
  if (n.is_read) return;
  n.is_read = true;
  try { await store.markRead(n.id); } catch (e) { n.is_read = false; }
}

async function markAll() {
  markingAll.value = true;
  try { await store.markAllRead(); } catch (e) { /* leave the list untouched */ }
  finally { markingAll.value = false; }
}

async function load() {
  loading.value = true; error.value = '';
  try {
    // Fetched in one go so the tab counts are always in sync with the list.
    await Promise.all([store.fetchAll({ per_page: 200 }), store.fetchUnreadCount()]);
  } catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>

<style scoped>
/* Rows animate in/out when a filter changes or everything is marked read. */
.notif-move,
.notif-enter-active,
.notif-leave-active {
  transition: all 0.28s cubic-bezier(0.22, 1, 0.36, 1);
}
.notif-enter-from,
.notif-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}
</style>
