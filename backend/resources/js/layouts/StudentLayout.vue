<template>
  <div class="min-h-screen bg-slate-100 lg:flex">
    <aside class="hidden lg:flex w-64 bg-slate-900 text-slate-300 flex-col flex-shrink-0">
      <div class="flex items-center gap-2.5 px-5 h-16 border-b border-white/5">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center font-bold text-white text-sm">DP</div>
        <div><div class="font-bold text-white leading-tight">DormPay</div><div class="text-[10px] text-slate-500 uppercase tracking-widest">Student</div></div>
      </div>
      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-0.5">
        <router-link v-for="item in menu" :key="item.to" :to="item.to" class="nav-link"
          :class="isActive(item.to) ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white' : 'text-slate-400 hover:bg-white/5 hover:text-white'">
          <AppIcon :name="item.icon" :size="18" /> <span>{{ item.label }}</span>
        </router-link>
      </nav>
      <div class="p-3 border-t border-white/5">
        <button class="nav-link w-full text-slate-400 hover:bg-rose-500/10 hover:text-rose-300" @click="logout">
          <AppIcon name="LogOut" :size="18" /> <span>Logout</span>
        </button>
      </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
      <header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center font-bold text-white text-sm lg:hidden">DP</div>
          <div>
            <h1 class="text-base font-bold text-slate-800 leading-tight">{{ pageTitle }}</h1>
            <p class="text-[11px] text-slate-400">Student Portal</p>
          </div>
        </div>
        <router-link to="/student/notifications" class="relative w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-600">
          <AppIcon name="Bell" :size="18" />
          <span v-if="unread > 0" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">{{ unread > 9 ? '9+' : unread }}</span>
        </router-link>
      </header>
      <main class="flex-1 w-full max-w-3xl mx-auto p-4 pb-28 lg:pb-8"><router-view /></main>
    </div>

    <nav class="fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 safe-bottom lg:hidden">
      <div class="grid grid-cols-5">
        <router-link v-for="item in bottom" :key="item.to" :to="item.to"
          class="flex flex-col items-center gap-1 py-2.5 text-[10px] font-medium transition-colors"
          :class="isActive(item.to) ? 'text-indigo-600' : 'text-slate-400'">
          <AppIcon :name="item.icon" :size="20" /> {{ item.label }}
        </router-link>
      </div>
    </nav>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '../components/common/AppIcon.vue';
import { useAuthStore } from '../stores/auth';
import { studentMenu } from '../utils/nav';
import api from '../services/api';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const unread = ref(0);
const menu = studentMenu;
const bottom = studentMenu.filter((m) => ['Dashboard', 'My Room', 'Billing', 'Maintenance', 'Profile'].includes(m.label));
const pageTitle = computed(() => route.meta.title || 'DormPay');
function isActive(to) { return route.path === to || route.path.startsWith(to + '/'); }
async function logout() { await auth.logout(); router.push('/login'); }
onMounted(async () => { try { const { data } = await api.get('/notifications/unread-count'); unread.value = data.unread_count || 0; } catch (e) {} });
</script>