<template>
  <div class="min-h-screen bg-slate-100 lg:flex">
    <aside
      :class="open ? 'translate-x-0' : '-translate-x-full'"
      class="fixed inset-y-0 left-0 z-40 w-72 max-w-[85vw] bg-slate-900 text-slate-300 flex flex-col transition-transform lg:static lg:w-64 lg:max-w-none lg:translate-x-0 lg:flex-shrink-0"
    >
      <div class="flex items-center gap-2.5 px-5 h-16 border-b border-white/5">
        <img :src="APP_LOGO" alt="DormPay" class="h-9 w-auto rounded-lg bg-white p-1" />
        <div>
          <div class="font-bold text-white leading-tight">DormPay</div>
          <span class="text-[10px] text-slate-500 uppercase tracking-widest">{{ $t(roleKey, roleLabel) }}</span>
        </div>
      </div>
      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-0.5">
        <router-link
          v-for="item in menu"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="isActive(item.to) ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-950/40' : 'text-slate-400 hover:bg-white/5 hover:text-white'"
        >
          <AppIcon :name="item.icon" :size="18" />
          <span>{{ $t(item.key, item.label) }}</span>
        </router-link>
      </nav>
      <div class="space-y-2 border-t border-white/5 p-3">
        <div class="flex items-center justify-between gap-2 px-1">
          <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ $t('common.currency') }}</span>
          <AppCurrencySwitch tone="sidebar" />
        </div>
        <div class="flex items-center justify-between gap-2 px-1">
          <AppThemeToggle tone="sidebar" />
          <AppLocaleSwitch tone="sidebar" />
        </div>
        <button class="nav-link w-full text-slate-400 hover:bg-rose-500/10 hover:text-rose-300" @click="logout">
          <AppIcon name="LogOut" :size="18" /> <span>{{ $t('common.logout') }}</span>
        </button>
      </div>
    </aside>

    <div v-if="open" class="fixed inset-0 bg-black/50 z-30 lg:hidden" @click="open = false"></div>

    <div class="flex-1 flex flex-col min-w-0">
      <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
        <div class="flex min-w-0 items-center gap-2">
          <button
            type="button"
            class="-ml-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-500 transition-colors hover:bg-slate-100 lg:hidden"
            :aria-label="$t('common.menu', 'Menu')"
            @click="open = true"
          >
            <AppIcon name="Menu" :size="22" />
          </button>
          <div class="min-w-0">
            <h1 class="truncate text-[15px] font-bold leading-tight text-slate-800 sm:text-base">{{ pageTitle }}</h1>
            <p class="hidden truncate text-[11px] text-slate-400 sm:block">{{ $t('layout.tagline') }}</p>
          </div>
        </div>
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
          <router-link v-if="notificationsTo" :to="notificationsTo" class="relative w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-600">
            <AppIcon name="Bell" :size="18" />
            <span v-if="unread > 0" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">{{ unread > 9 ? '9+' : unread }}</span>
          </router-link>
          <div class="flex items-center gap-2">
            <img
              v-if="auth.user && auth.user.photo"
              :src="auth.user.photo"
              class="h-9 w-9 rounded-xl object-cover"
              alt=""
            />
            <div v-else class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-fuchsia-500 text-white flex items-center justify-center text-xs font-bold">{{ initials(auth.user && auth.user.name) }}</div>
            <div class="hidden sm:block text-left">
              <div class="text-[13px] font-semibold text-slate-700 leading-tight">{{ auth.user && auth.user.name }}</div>
              <div class="text-[11px] text-slate-400">{{ $t('role.' + auth.role, auth.role) }}</div>
            </div>
          </div>
        </div>
      </header>
      <main class="flex-1 p-4 sm:p-6"><router-view /></main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from './AppIcon.vue';
import AppThemeToggle from './AppThemeToggle.vue';
import AppLocaleSwitch from './AppLocaleSwitch.vue';
import AppCurrencySwitch from './AppCurrencySwitch.vue';
import { APP_LOGO } from '../../utils/constants';
import { useAuthStore } from '../../stores/auth';
import { useNotificationStore } from '../../stores/notification';
import { initials } from '../../utils/format';
import { t } from '../../i18n';

const props = defineProps({
  menu: { type: Array, required: true },
  // i18n key (preferred) with a plain-text fallback
  roleKey: { type: String, default: '' },
  roleLabel: { type: String, default: '' },
  notificationsTo: { type: String, default: '' },
});

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const open = ref(false);
// Read from the shared store so marking notifications read updates the badge
// immediately without a page reload.
const notifications = useNotificationStore();
const unread = computed(() => notifications.unreadCount);
const pageTitle = computed(() => (route.meta.title ? t(route.meta.title) : 'DormPay'));

function isActive(to) { return route.path === to || route.path.startsWith(to + '/'); }

async function logout() { await auth.logout(); router.push('/login'); }

watch(() => route.path, () => { open.value = false; });

// On a phone the drawer owns the screen: the page behind it must not scroll,
// and Escape closes it like any other overlay.
function lockScroll(locked) {
  document.body.style.overflow = locked ? 'hidden' : '';
}

function onKeydown(event) {
  if (event.key === 'Escape') open.value = false;
}

watch(open, (isOpen) => {
  lockScroll(isOpen);

  if (isOpen) window.addEventListener('keydown', onKeydown);
  else window.removeEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
  lockScroll(false);
  window.removeEventListener('keydown', onKeydown);
});

onMounted(() => {
  if (props.notificationsTo) notifications.fetchUnreadCount();
});
</script>