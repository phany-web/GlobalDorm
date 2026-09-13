<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <div v-else-if="loading" class="space-y-4">
      <div class="card p-5"><AppSkeleton :rows="2" /></div>
      <div class="card p-5"><AppSkeleton :rows="3" /></div>
    </div>

    <template v-else>
      <div class="card p-5 bg-gradient-to-br from-indigo-600 to-violet-700 text-white border-0">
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

      <div class="card p-5 text-center">
        <div class="flex items-center justify-between">
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $t('profile.balance') }}</p>
          <AppCurrencySwitch />
        </div>
        <p class="mt-1 text-3xl font-bold text-slate-800">{{ formatMoney(balance) }}</p>
        <p class="text-sm text-slate-400">{{ formatAlternate(balance) }}</p>
        <AppButton class="mt-4 w-full" size="lg" :disabled="balance <= 0" @click="openPay">
          <AppIcon name="CreditCard" :size="18" /> {{ balance > 0 ? $t('dashboard.payNow') : $t('dashboard.allPaid') }}
        </AppButton>
        <p v-if="currentBill" class="text-xs text-slate-400 mt-2">{{ $t('dashboard.dueLabel') }} {{ formatDate(currentBill.due_date) }}</p>
      </div>

      <div class="grid grid-cols-3 gap-3">
        <router-link v-for="tile in tiles" :key="tile.to" :to="tile.to" class="card p-4 flex flex-col items-center gap-2 text-center hover:border-indigo-300 transition">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><AppIcon :name="tile.icon" :size="20" /></div>
          <span class="text-xs font-medium text-slate-600">{{ $t(tile.key) }}</span>
        </router-link>
      </div>

      <AppCard v-if="currentBill" :title="$t('dashboard.cardCurrentBill')">
        <div class="divide-y divide-slate-100 -mt-1">
          <div v-for="row in billItems" :key="row.label" class="flex justify-between py-2 text-sm"><span class="text-slate-500">{{ row.label }}</span><span class="font-medium">{{ row.negative ? '-' : '' }}{{ formatMoney(row.value) }}</span></div>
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

    <AppModal v-model="showPay" :title="$t('dashboard.cardMakePayment')">
      <div class="space-y-4">
        <div class="p-3 bg-slate-50 rounded-xl text-center">
          <div class="text-xs text-slate-400">{{ $t('dashboard.remainingBalance') }}</div>
          <div class="text-xl font-bold">{{ formatIn(balance, pay.currency) }}</div>
          <div class="text-xs text-slate-400">{{ formatIn(balance, pay.currency === 'KHR' ? 'USD' : 'KHR') }}</div>
        </div>
        <AppInput v-model="pay.amount" type="number" step="0.01" :label="$t('dashboard.amountLabel') + ' (' + pay.currency + ')'" />
        <AppSelect v-model="pay.currency" :label="$t('common.currency')" :options="currencies" />
        <AppSelect v-model="pay.payment_method" :label="$t('dashboard.paymentMethod')" :options="methods" />
        <AppInput v-model="pay.reference_number" :label="$t('dashboard.referenceNumber')" />
        <p v-if="payError" class="text-sm text-rose-600">{{ payError }}</p>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="showPay = false">{{ $t('common.cancel') }}</AppButton>
        <AppButton :loading="paying" @click="submitPay">{{ $t('dashboard.confirmPayment') }}</AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppInput from '../../components/ui/AppInput.vue';
import AppSelect from '../../components/ui/AppSelect.vue';
import AppModal from '../../components/modals/AppModal.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppCurrencySwitch from '../../components/common/AppCurrencySwitch.vue';
import { dashboardService } from '../../services/dashboardService';
import { paymentService } from '../../services/paymentService';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';
import { formatMoney, formatAlternate, formatIn, formatDate, timeAgo, initials, usdToKhr } from '../../utils/format';
import { PAYMENT_METHODS } from '../../utils/constants';
import { useCurrency } from '../../composables/useCurrency';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToast();
const loading = ref(true);
const error = ref('');
const data = ref({});
const showPay = ref(false);
const paying = ref(false);
const payError = ref('');
const pay = reactive({ amount: 0, currency: 'USD', payment_method: 'aba', reference_number: '' });
const currencies = computed(() => [
  { value: 'USD', label: t('currency.usd') },
  { value: 'KHR', label: t('currency.khr') },
]);
const methods = PAYMENT_METHODS;
const { currency, rate } = useCurrency();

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
const billItems = computed(() => {
  const b = currentBill.value || {};
  return [
    { label: t('dashboard.rent'), value: b.monthly_rent },
    { label: t('dashboard.electricity'), value: b.electricity },
    { label: t('dashboard.water'), value: b.water },
    { label: t('dashboard.internet'), value: b.internet },
    { label: t('dashboard.cleaningFee'), value: b.cleaning_fee },
    { label: t('dashboard.otherCharges'), value: b.other_charges },
    { label: t('dashboard.lateFees'), value: b.late_fees },
    { label: t('dashboard.discounts'), value: b.discounts, negative: true },
  ].filter((r) => parseFloat(r.value || 0) > 0);
});
const tiles = [
  { to: '/student/payments', key: 'nav.payments', label: 'Payments', icon: 'CreditCard' },
  { to: '/student/room', key: 'nav.myRoom', label: 'My Room', icon: 'Home' },
  { to: '/student/maintenance', key: 'nav.maintenance', label: 'Maintenance', icon: 'Wrench' },
  { to: '/student/documents', key: 'nav.documents', label: 'Documents', icon: 'FileText' },
  { to: '/student/notifications', key: 'nav.notifications', label: 'Alerts', icon: 'Bell' },
  { to: '/student/profile', key: 'nav.profile', label: 'Profile', icon: 'User' },
];

function openPay() {
  payError.value = '';
  // default the payment to whatever the student is currently viewing in
  pay.currency = currency.value;
  pay.amount = currency.value === 'KHR' ? usdToKhr(balance.value) : balance.value;
  showPay.value = true;
}

// Switching the payment currency re-fills the amount in that currency.
watch(() => pay.currency, (next) => {
  pay.amount = next === 'KHR' ? usdToKhr(balance.value) : balance.value;
});

async function submitPay() {
  if (!pay.amount || pay.amount <= 0) { payError.value = t('dashboard.errAmount'); return; }
  paying.value = true; payError.value = '';
  try {
    const payload = {
      bill_id: currentBill.value.id,
      amount: pay.amount,
      currency: pay.currency,
      payment_method: pay.payment_method,
      reference_number: pay.reference_number || undefined,
    };
    // A KHR amount is converted to USD for storage using the exchange rate.
    if (pay.currency === 'KHR') payload.exchange_rate = rate.value;

    await paymentService.create(payload);
    toast.success(t('dashboard.paymentSuccessful')); showPay.value = false; await load();
  } catch (e) { payError.value = apiError(e, t('dashboard.errPaymentFailed')); } finally { paying.value = false; }
}
async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.student(); data.value = r.data; }
  catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>