<template>
  <div class="min-h-screen bg-slate-100 lg:flex">
    <aside class="hidden lg:flex w-64 bg-slate-900 text-slate-300 flex-col flex-shrink-0">
      <div class="flex items-center gap-2.5 px-5 h-16 border-b border-white/5">
        <img :src="APP_LOGO" alt="DormPay" class="h-9 w-auto rounded-lg bg-white p-1" />
        <div><div class="font-bold text-white leading-tight">DormPay</div><div class="text-[10px] text-slate-500 uppercase tracking-widest">{{ $t('role.student') }}</div></div>
      </div>
      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-0.5">
        <router-link v-for="item in menu" :key="item.to" :to="item.to" class="nav-link"
          :class="isActive(item.to) ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white'">
          <AppIcon :name="item.icon" :size="18" /> <span>{{ $t(item.key, item.label) }}</span>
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

    <div class="flex-1 flex flex-col min-w-0">
      <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4">
        <div class="flex min-w-0 items-center gap-2.5">
          <img :src="APP_LOGO" alt="DormPay" class="h-8 w-auto shrink-0 lg:hidden" />
          <div class="min-w-0">
            <h1 class="truncate text-[15px] font-bold leading-tight text-slate-800 sm:text-base">{{ pageTitle }}</h1>
            <p class="truncate text-[11px] text-slate-400">{{ $t('layout.tagline') }}</p>
          </div>
        </div>
        <div class="flex shrink-0 items-center gap-2">
          <!-- The sidebar above is desktop-only (lg:flex) and the bottom bar is
               navigation only, so on a phone this is the one place logging out
               has to live. It sits in the header, which every student page
               carries, so it is there whatever the page itself is doing - a page
               still loading or one that failed to load included. -->
          <button
            type="button"
            class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-rose-50 flex items-center justify-center text-slate-600 hover:text-rose-600 transition-colors lg:hidden"
            :aria-label="$t('common.logout')"
            :title="$t('common.logout')"
            @click="logout"
          >
            <AppIcon name="LogOut" :size="18" />
          </button>
          <router-link to="/student/notifications" class="relative w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-600">
            <AppIcon name="Bell" :size="18" />
            <span v-if="unread > 0" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">{{ unread > 9 ? '9+' : unread }}</span>
          </router-link>
          <router-link to="/student/profile" class="h-10 w-10 overflow-hidden rounded-xl" :aria-label="$t('profile.title')">
            <img v-if="auth.user && auth.user.photo" :src="auth.user.photo" class="h-full w-full object-cover" alt="" />
            <span v-else class="flex h-full w-full items-center justify-center bg-gradient-to-br from-indigo-500 to-fuchsia-500 text-xs font-bold text-white">{{ initials(auth.user && auth.user.name) }}</span>
          </router-link>
        </div>
      </header>
      <main class="flex-1 w-full max-w-3xl mx-auto p-4 pb-28 lg:pb-8"><router-view /></main>
    </div>

    <nav class="fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 safe-bottom lg:hidden">
      <div class="grid grid-cols-5">
        <router-link v-for="item in bottom" :key="item.to" :to="item.to"
          class="flex min-h-[3.5rem] flex-col items-center justify-center gap-1 px-0.5 py-2 text-[10px] font-medium transition-colors"
          :class="isActive(item.to) ? 'text-indigo-600' : 'text-slate-400'">
          <AppIcon :name="item.icon" :size="20" />
          <span class="w-full truncate text-center leading-tight">{{ $t(item.key, item.label) }}</span>
        </router-link>
      </div>
    </nav>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '../components/common/AppIcon.vue';
import AppThemeToggle from '../components/common/AppThemeToggle.vue';
import AppLocaleSwitch from '../components/common/AppLocaleSwitch.vue';
import AppCurrencySwitch from '../components/common/AppCurrencySwitch.vue';
import { APP_LOGO } from '../utils/constants';
import { useAuthStore } from '../stores/auth';
import { useNotificationStore } from '../stores/notification';
import { studentMenu } from '../utils/nav';
import { t } from '../i18n';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
// Shared store so the badge updates the moment notifications are read.
const notifications = useNotificationStore();
const unread = computed(() => notifications.unreadCount);
const menu = studentMenu;
const bottom = studentMenu.filter((m) => ['Dashboard', 'My Room', 'Billing', 'Maintenance', 'Profile'].includes(m.label));
const pageTitle = computed(() => (route.meta.title ? t(route.meta.title) : 'DormPay'));
function isActive(to) { return route.path === to || route.path.startsWith(to + '/'); }
async function logout() { await auth.logout(); router.push('/login'); }
onMounted(() => { notifications.fetchUnreadCount(); });
</script>