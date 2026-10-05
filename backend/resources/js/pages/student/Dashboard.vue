<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <div v-else-if="loading" class="space-y-4">
      <div class="card p-4 sm:p-5"><AppSkeleton :rows="2" /></div>
      <div class="card p-4 sm:p-5"><AppSkeleton :rows="3" /></div>
    </div>

    <template v-else>
      <div class="card p-4 sm:p-5 bg-gradient-to-br from-indigo-600 to-violet-700 text-white border-0">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-indigo-200 text-xs font-semibold uppercase tracking-wider">{{ greetingLabel }}</p>
            <h2 class="text-xl font-bold mt-0.5">{{ studentName }} 👋</h2>
          </div>
          <div class="w-11 h-11 rounded-2xl bg-white/15 flex items-center justify-center font-bold">{{ initials(studentName) }}</div>
        </div>
        <div class="mt-4 flex items-center gap-2 text-sm bg-white/10 rounded-xl px-3 py-2">
          <AppIcon name="MapPin" :size="16" />
          <span>{{ roomLabel }}</span>
        </div>
      </div>

      <div class="card p-4 sm:p-5 text-center">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $t('profile.balance') }}</p>
          <AppCurrencySwitch />
        </div>
        <p class="mt-1 text-2xl font-bold sm:text-3xl text-slate-800 dark:text-slate-100">{{ formatMoney(balance) }}</p>
        <p class="text-sm text-slate-400">{{ formatAlternate(balance) }}</p>
        <p v-if="currentBill" class="mt-1 text-xs text-slate-400">{{ $t('dashboard.dueLabel') }} {{ formatDate(currentBill.due_date) }}</p>
        <AppButton
          class="mt-4 w-full bg-gradient-to-r from-indigo-600 to-violet-600 shadow-lg shadow-indigo-500/25 hover:from-indigo-700 hover:to-violet-700"
          size="lg"
          :disabled="balance <= 0"
          @click="openPay"
        >
          <AppIcon name="CreditCard" :size="18" /> {{ balance > 0 ? $t('dashboard.payNow') : $t('dashboard.allPaid') }}
        </AppButton>
      </div>

      <div class="grid grid-cols-3 gap-3">
        <router-link v-for="tile in tiles" :key="tile.to" :to="tile.to" class="card p-4 flex flex-col items-center gap-2 text-center hover:border-indigo-300 transition">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><AppIcon :name="tile.icon" :size="20" /></div>
          <span class="text-xs font-medium text-slate-600">{{ $t(tile.key) }}</span>
        </router-link>
      </div>

      <AppCard v-if="currentBill" :title="$t('dashboard.cardCurrentBill')">
        <div class="divide-y divide-slate-100 -mt-1">
          <!-- Cost by cost: what each cost came to, and what came off it -->
          <div v-for="row in billItems.rows" :key="row.key" class="py-2 text-sm">
            <div class="flex justify-between">
              <span class="text-slate-500">{{ row.label }}</span>
              <span class="font-medium">{{ formatMoney(row.amount) }}</span>
            </div>
            <div v-if="row.off > 0" class="flex justify-between text-xs">
              <span class="text-slate-400">{{ $t('dashboard.discount') }}</span>
              <span class="font-medium text-emerald-600">- {{ formatMoney(row.off) }}</span>
            </div>
          </div>
          <!-- An invoice written before the discounts were kept apart carries the
               whole of it in one figure -->
          <div v-if="billItems.whole" class="flex justify-between py-2 text-sm">
            <span class="text-slate-500">{{ $t('dashboard.discounts') }}</span>
            <span class="font-medium text-emerald-600">- {{ formatMoney(currentBill.discounts) }}</span>
          </div>
          <div class="flex justify-between py-2.5 font-bold"><span>{{ $t('dashboard.totalDue') }}</span><span>{{ formatMoney(currentBill.total_due) }}</span></div>
        </div>
      </AppCard>

      <AppCard v-if="recentPayment" :title="$t('dashboard.cardRecentPayment')">
        <div class="flex items-center justify-between text-sm">
          <div><div class="font-medium">{{ recentPayment.payment_number }}</div><div class="text-xs text-slate-400">{{ formatDate(recentPayment.paid_at || recentPayment.created_at) }}</div></div>
          <span class="font-semibold text-emerald-600">{{ formatMoney(recentPayment.amount) }}</span>
        </div>
      </AppCard>

      <AppCard v-if="announcements.length" :title="$t('dashboard.cardAnnouncements')">
        <div class="divide-y divide-slate-100 -mt-1">
          <div v-for="a in announcements.slice(0, 3)" :key="a.id" class="py-3">
            <div class="flex justify-between gap-2"><span class="font-medium text-sm">{{ a.title }}</span><span class="text-xs text-slate-400 whitespace-nowrap">{{ timeAgo(a.published_at || a.created_at) }}</span></div>
            <p class="text-sm text-slate-500 mt-1">{{ a.content }}</p>
          </div>
        </div>
      </AppCard>
    </template>

    <PaymentSheet v-model="showPay" :bill="currentBill" :student="data.student" :student-name="studentName" @paid="load" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppCurrencySwitch from '../../components/common/AppCurrencySwitch.vue';
import PaymentSheet from '../../components/payments/PaymentSheet.vue';
import { dashboardService } from '../../services/dashboardService';
import { useAuthStore } from '../../stores/auth';
import { apiError } from '../../services/api';
import { formatMoney, formatAlternate, formatDate, timeAgo, initials } from '../../utils/format';
import { invoiceLines, itemI18nKey } from '../../utils/discount';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const auth = useAuthStore();
const loading = ref(true);
const error = ref('');
const data = ref({});
const showPay = ref(false);

const greetingLabel = computed(() => {
  const h = new Date().getHours();
  if (h < 12) return t('dashboard.goodMorning');
  return h < 17 ? t('dashboard.goodAfternoon') : t('dashboard.goodEvening');
});

const studentName = computed(() => (data.value.student && data.value.student.full_name) || (auth.user && auth.user.name) || t('dashboard.studentFallback'));
const currentBill = computed(() => data.value.current_bill);
const balance = computed(() => parseFloat((currentBill.value && currentBill.value.remaining_balance) || 0));
const announcements = computed(() => data.value.announcements || []);
const recentPayment = computed(() => (data.value.payments && data.value.payments[0]) || null);
const roomLabel = computed(() => {
  const s = data.value.student;
  if (!s || !s.bed || !s.bed.room) return t('profile.noRoom');
  const room = s.bed.room; const floor = room.floor || {}; const building = floor.building || {}; const dorm = building.dorm || {};
  return [
    dorm.name,
    floor.name,
    t('profile.room') + ' ' + room.room_number,
    t('profile.bed') + ' ' + s.bed.bed_number,
  ].filter(Boolean).join(' - ');
});
const billItems = computed(() => invoiceLines(currentBill.value, (key) => {
  // The cost in this page's own words, and the API's label of it when this page
  // has no translation for that cost.
  const name = itemI18nKey(key);
  return name ? t(name) : '';
}));
const tiles = [
  { to: '/student/payments', key: 'nav.payments', label: 'Payments', icon: 'CreditCard' },
  { to: '/student/room', key: 'nav.myRoom', label: 'My Room', icon: 'Home' },
  { to: '/student/maintenance', key: 'nav.maintenance', label: 'Maintenance', icon: 'Wrench' },
  { to: '/student/documents', key: 'nav.documents', label: 'Documents', icon: 'FileText' },
  { to: '/student/notifications', key: 'nav.notifications', label: 'Alerts', icon: 'Bell' },
  { to: '/student/profile', key: 'nav.profile', label: 'Profile', icon: 'User' },
];

function openPay() {
  showPay.value = true;
}

async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.student(); data.value = r.data; }
  catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>