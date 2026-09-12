<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <span class="text-sm text-slate-400">{{ unread }} unread</span>
      <AppButton variant="secondary" size="sm" @click="markAll">Mark all read</AppButton>
    </div>

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <AppCard v-else no-body>
      <div v-if="items.length" class="divide-y divide-slate-100">
        <button v-for="n in items" :key="n.id" class="w-full text-left px-5 py-4 flex gap-3 hover:bg-slate-50 transition-colors" @click="read(n)">
          <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" :class="iconTone(n.type)"><AppIcon :name="iconName(n.type)" :size="18" /></div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-2">
              <span class="text-sm font-medium text-slate-700" :class="!n.is_read ? 'font-semibold' : ''">{{ n.title }}</span>
              <span class="text-xs text-slate-400 whitespace-nowrap">{{ timeAgo(n.created_at) }}</span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">{{ n.message }}</p>
          </div>
          <span v-if="!n.is_read" class="w-2 h-2 rounded-full bg-indigo-500 mt-2 flex-shrink-0"></span>
        </button>
      </div>
      <AppEmptyState v-else title="No notifications" />
    </AppCard>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { useNotificationStore } from '../../stores/notification';
import { timeAgo } from '../../utils/format';

const store = useNotificationStore();
const loading = ref(true);
const error = ref('');
const items = computed(() => store.items);
const unread = computed(() => store.unreadCount);

function iconName(t) { return { payment_success: 'CreditCard', rent_due: 'Calendar', payment_overdue: 'AlertTriangle', maintenance_update: 'Wrench', announcement: 'Megaphone', room_change: 'Home' }[t] || 'Bell'; }
function iconTone(t) { return { payment_success: 'bg-emerald-50 text-emerald-600', rent_due: 'bg-sky-50 text-sky-600', payment_overdue: 'bg-rose-50 text-rose-600', maintenance_update: 'bg-amber-50 text-amber-600', announcement: 'bg-indigo-50 text-indigo-600' }[t] || 'bg-slate-100 text-slate-500'; }
async function read(n) { if (n.is_read) return; try { await store.markRead(n.id); } catch (e) {} }
async function markAll() { try { await store.markAllRead(); } catch (e) {} }
async function load() {
  loading.value = true; error.value = '';
  try { await Promise.all([store.fetchAll(), store.fetchUnreadCount()]); }
  catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>