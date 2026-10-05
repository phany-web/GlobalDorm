<template>
  <AppModal
    :model-value="modelValue"
    :title="billPeriod || $t('pay.invoice')"
    size="lg"
    @update:model-value="onToggle"
  >
    <div class="space-y-5">
      <!-- The payment itself, in the steps this sheet has always used. -->
      <section class="space-y-5 rounded-2xl border border-slate-200 p-4 sm:p-5 dark:border-slate-700">
        <!-- Progress rail -->
        <div v-if="step < 4">
          <div class="flex items-center gap-1.5">
            <div
              v-for="(label, i) in stepLabels"
              :key="label"
              class="h-1.5 flex-1 rounded-full transition-colors"
              :class="i + 1 <= step ? 'bg-indigo-600' : 'bg-slate-200 dark:bg-slate-700'"
            ></div>
          </div>
          <div class="mt-2 flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ stepLabels[step - 1] }}</p>
            <p class="text-[11px] text-slate-400">{{ stepOf }}</p>
          </div>
        </div>

      <!-- Step 1 - amount -->
      <template v-if="step === 1">
        <div class="rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-700 p-4 text-white">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-200">{{ $t('dashboard.remainingBalance') }}</p>
          <p class="mt-0.5 text-2xl font-bold">{{ formatIn(maxUsd, payCurrency) }}</p>
          <p class="text-xs text-indigo-200">{{ formatIn(maxUsd, otherCurrency) }}</p>
          <p v-if="bill" class="mt-2 text-[11px] text-indigo-200">
            {{ $t('pay.bill') }} {{ bill.bill_number || '-' }}<span v-if="billPeriod"> - {{ billPeriod }}</span>
          </p>
        </div>

        <div class="flex items-center justify-between gap-3">
          <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $t('common.currency') }}</span>
          <div class="inline-flex rounded-xl bg-slate-100 p-1 dark:bg-slate-700/60">
            <button
              v-for="c in ['USD', 'KHR']"
              :key="c"
              type="button"
              class="rounded-lg px-3 py-1 text-xs font-semibold transition-colors"
              :class="payCurrency === c
                ? 'bg-white text-indigo-600 shadow-sm dark:bg-slate-900 dark:text-indigo-300'
                : 'text-slate-500 dark:text-slate-400'"
              @click="setCurrency(c)"
            >{{ c }}</button>
          </div>
        </div>

        <div>
          <label class="label" for="pay-amount">{{ $t('dashboard.amountLabel') }} ({{ payCurrency }})</label>
          <div class="relative">
            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-base font-semibold text-slate-400">{{ symbol }}</span>
            <input
              id="pay-amount"
              v-model="amount"
              type="number"
              inputmode="decimal"
              min="0"
              :step="payCurrency === 'KHR' ? 100 : 0.01"
              class="input text-center text-lg font-bold"
              :class="amountError ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30' : ''"
            />
          </div>
          <p v-if="amountError" class="mt-1.5 text-xs text-rose-600">
            <AppIcon name="CircleExclamation" :size="11" /> {{ amountError }}
          </p>
        </div>

        <PayWayAccepted />
      </template>

      <!-- Step 2 - method -->
      <template v-else-if="step === 2">
        <p class="text-xs text-slate-400">{{ $t('pay.methodHint') }}</p>

        <div class="space-y-2">
          <button
            v-for="m in methods"
            :key="m.value"
            type="button"
            class="flex w-full items-center gap-3 rounded-2xl border p-3 text-left transition-colors"
            :class="pay.method === m.value
              ? 'border-indigo-600 bg-indigo-50/60 ring-1 ring-indigo-600 dark:bg-indigo-500/10'
              : 'border-slate-200 hover:border-indigo-300 dark:border-slate-700'"
            @click="pay.method = m.value"
          >
            <!-- PayWay logo rules: 10px clear space, logo at least 20px high -->
            <span
              class="flex h-10 w-14 shrink-0 items-center justify-center gap-1 rounded-lg p-2.5"
              :style="brandColour(m.value) ? { backgroundColor: brandColour(m.value) } : {}"
              :class="brandColour(m.value) ? '' : 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300'"
            >
              <img v-if="brandLogo(m.value)" :src="brandLogo(m.value)" :alt="$t('method.' + m.value)" class="h-5 w-auto" />
              <template v-else-if="brandBadge(m.value)">
                <span class="text-[11px] font-black tracking-wide text-white">{{ brandBadge(m.value) }}</span>
                <span
                  v-if="brandAccent(m.value)"
                  class="h-1.5 w-1.5 rounded-full"
                  :style="{ backgroundColor: brandAccent(m.value) }"
                ></span>
              </template>
              <AppIcon v-else :name="m.icon" :size="16" />
            </span>

            <span class="min-w-0 flex-1">
              <span class="block text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $t('method.' + m.value) }}</span>
              <span class="mt-0.5 block text-xs text-[#697386] dark:text-slate-400">{{ methodHint(m.value) }}</span>
            </span>

            <AppIcon
              :name="pay.method === m.value ? 'Check' : 'ChevronRight'"
              :size="14"
              class="shrink-0"
              :class="pay.method === m.value ? 'text-indigo-600' : 'text-[#697386] dark:text-slate-500'"
            />
          </button>
        </div>

        <!-- Methods paid by scanning get their QR code in a popup on Continue -->
        <div
          v-if="qr"
          class="flex gap-2 rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs text-[#697386] dark:border-slate-700 dark:bg-slate-900/40 dark:text-slate-400"
        >
          <AppIcon name="QrCode" :size="12" class="mt-0.5 shrink-0" />
          <span>{{ qrNextHint }}</span>
        </div>

        <!-- Bakong could not build the code (offline, bad token...): say so. -->
        <p v-if="khqrError" class="flex items-start gap-2 rounded-xl border border-rose-100 bg-rose-50 p-3 text-xs text-rose-700">
          <AppIcon name="CircleExclamation" :size="12" class="mt-0.5 shrink-0" />
          <span>{{ khqrError }}</span>
        </p>

        <AppInput
          v-if="pay.method !== 'cash'"
          v-model="pay.reference"
          :label="$t('pay.reference')"
          :hint="$t('pay.referenceHint')"
        />
      </template>

      <!-- Step 3 - review -->
      <template v-else-if="step === 3">
        <p class="text-xs text-slate-400">{{ $t('pay.reviewHint') }}</p>

        <dl class="divide-y divide-slate-100 rounded-2xl border border-slate-100 text-sm dark:divide-slate-700 dark:border-slate-700">
          <div class="flex items-center justify-between gap-3 px-4 py-3">
            <dt class="text-slate-400">{{ $t('pay.student') }}</dt>
            <dd class="truncate font-medium">{{ studentName || '-' }}</dd>
          </div>
          <div v-if="bill" class="flex items-center justify-between gap-3 px-4 py-3">
            <dt class="text-slate-400">{{ $t('pay.bill') }}</dt>
            <dd class="truncate font-mono text-xs">{{ bill.bill_number || '-' }}</dd>
          </div>
          <div class="flex items-center justify-between gap-3 px-4 py-3">
            <dt class="text-slate-400">{{ $t('dashboard.paymentMethod') }}</dt>
            <dd class="font-medium">{{ $t('method.' + pay.method) }}</dd>
          </div>
          <div v-if="pay.method !== 'cash' && pay.reference" class="flex items-center justify-between gap-3 px-4 py-3">
            <dt class="text-slate-400">{{ $t('pay.reference') }}</dt>
            <dd class="truncate font-mono text-xs">{{ pay.reference }}</dd>
          </div>
          <div class="flex items-center justify-between gap-3 px-4 py-3">
            <dt class="text-slate-400">{{ $t('pay.date') }}</dt>
            <dd class="font-medium">{{ formatDate(new Date()) }}</dd>
          </div>
        </dl>

        <div class="rounded-2xl bg-indigo-50 p-4 text-center dark:bg-indigo-500/10">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-500">{{ $t('dashboard.amountLabel') }}</p>
          <p class="mt-0.5 text-2xl font-bold text-indigo-700 dark:text-indigo-300">{{ formatMoney(amountNumber, payCurrency) }}</p>
          <p class="text-xs text-indigo-400 dark:text-indigo-300/70">{{ formatIn(amountUsd, otherCurrency) }}</p>
        </div>

        <button
          v-if="qr"
          type="button"
          class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 py-2.5 text-xs font-semibold text-[#697386] transition-colors hover:border-indigo-300 dark:border-slate-700 dark:text-slate-300"
          @click="showQr = true"
        >
          <AppIcon name="QrCode" :size="12" /> {{ $t('pay.qrAgain') }}
        </button>

        <p v-if="payError" class="text-sm text-rose-600">{{ payError }}</p>
      </template>

      <!-- Step 4 - done. The success is announced with a toast, so the step
           itself shows only the receipt, printed the way the office's own
           invoice is: the letterhead, the student it is billed to, the month's
           charges cost by cost, and the balance left to pay. -->
      <template v-else>
        <InvoiceDocument
          :bill="receipt || bill"
          :student="student"
          :student-name="studentName"
          :dorm-name="dormName"
        />
      </template>
      </section>
    </div>

    <template #footer>
      <template v-if="step === 1">
        <AppButton variant="secondary" @click="close">{{ $t('common.cancel') }}</AppButton>
        <AppButton @click="nextFromAmount">{{ $t('pay.next') }}</AppButton>
      </template>
      <template v-else-if="step === 2">
        <AppButton variant="secondary" @click="step = 1">{{ $t('common.back') }}</AppButton>
        <AppButton @click="nextFromMethod">{{ $t('pay.next') }}</AppButton>
      </template>
      <template v-else-if="step === 3">
        <AppButton variant="secondary" :disabled="paying" @click="step = 2">{{ $t('common.back') }}</AppButton>
        <AppButton :loading="paying" @click="submit">{{ $t('dashboard.confirmPayment') }}</AppButton>
      </template>
      <AppButton v-else class="w-full" @click="close">{{ $t('pay.done') }}</AppButton>
    </template>
  </AppModal>

  <!-- PayWay section 5: the scan code opens in its own modal, above the sheet -->
  <PaymentQrModal
    v-model="showQr"
    :method-label="$t('method.' + pay.method)"
    :image="qr ? qr.image : ''"
    :colour="qrColour"
    :accent="qrAccent"
    :account-name="khqr ? khqr.account_name : qrAccountName"
    :account-id="khqr ? khqr.account_id : ''"
    :amount-text="formatMoney(amountNumber, payCurrency)"
    :alternate-text="formatIn(amountUsd, otherCurrency)"
    :hint="khqr ? $t('pay.qrBakong') : qrHint"
    :qr="khqr ? khqr.qr : ''"
    :md5="khqr ? khqr.md5 : ''"
    :logo="qr ? qr.logo : ''"
    :bill-id="bill ? bill.id : ''"
    :amount="amountNumber"
    :currency="currency"
    :exchange-rate="currency === 'KHR' ? rate : 1"
    :expires-at="khqr ? khqr.expires_at : ''"
    :deeplink="khqr ? khqr.deeplink : ''"
    @confirmed="goReview"
    @refresh="loadKhqr"
    @paid="onQrPaid"
  />
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';
import AppModal from '../modals/AppModal.vue';
import AppButton from '../ui/AppButton.vue';
import AppInput from '../ui/AppInput.vue';
import AppIcon from '../common/AppIcon.vue';
import PayWayAccepted from './PayWayAccepted.vue';
import PaymentQrModal from './PaymentQrModal.vue';
import InvoiceDocument from './InvoiceDocument.vue';
import { paymentService } from '../../services/paymentService';
import { dashboardService } from '../../services/dashboardService';
import { settingService } from '../../services/settingService';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';
import { PAYMENT_METHODS, PAYMENT_QR, PAYWAY_BRANDS, PAYWAY_COLOURS } from '../../utils/constants';
import { useCurrency } from '../../composables/useCurrency';
import { useI18n } from '../../i18n';
import { formatDate, formatIn, formatMoney, khrToUsd, usdToKhr } from '../../utils/format';

const props = defineProps({
  modelValue: Boolean,
  bill: { type: Object, default: null },
  studentName: { type: String, default: '' },
  // The student with their room and dorm, so the invoice can print its
  // letterhead and the "bill to" block. The pages that open the sheet already
  // hold it; when it is not passed the sheet fetches its own.
  student: { type: Object, default: null },
});
const emit = defineEmits(['update:modelValue', 'paid']);

const { t } = useI18n();
const toast = useToast();
const { currency, rate, setCurrency } = useCurrency();

// The payment methods themselves come from constants; only the tile icon lives here.
const METHOD_ICONS = {
  aba: 'Wallet',
  wing: 'PaperPlane',
  piay: 'Phone',
  cash: 'MoneyBillWave',
  bank_transfer: 'Building2',
  credit_card: 'CreditCard',
};
const methods = PAYMENT_METHODS.map((m) => ({ ...m, icon: METHOD_ICONS[m.value] || 'CreditCard' }));

const TOTAL = 3;
const step = ref(1);
const paying = ref(false);
const amount = ref(0);
const amountError = ref('');
const payError = ref('');
// The bill exactly as it was when the payment was made - see snapshotReceipt().
const receipt = ref(null);
const pay = reactive({ method: 'aba', reference: '' });

const payCurrency = computed(() => currency.value);
const otherCurrency = computed(() => (currency.value === 'KHR' ? 'USD' : 'KHR'));
const symbol = computed(() => (currency.value === 'KHR' ? '៛' : '$'));

const maxUsd = computed(() => parseFloat((props.bill && props.bill.remaining_balance) || 0));
const maxAmount = computed(() => (currency.value === 'KHR' ? usdToKhr(maxUsd.value) : maxUsd.value));

const amountNumber = computed(() => Number(amount.value) || 0);
const amountUsd = computed(() => (currency.value === 'KHR' ? khrToUsd(amountNumber.value) : amountNumber.value));

const billPeriod = computed(() => {
  const b = props.bill || {};
  return [b.month, b.year].filter(Boolean).join(' ');
});

const stepLabels = computed(() => [t('pay.stepAmount'), t('pay.stepMethod'), t('pay.stepReview')]);
// The templates substitute placeholders with .replace(), never by interpolation.
const stepOf = computed(() =>
  t('pay.stepOf').replace('{current}', String(step.value)).replace('{total}', String(TOTAL))
);
const methodHint = (method) => t('pay.methodHints.' + method);

// PayWay brand marks and colours for the option cards (see utils/constants.js).
const brandOf = (method) => PAYWAY_BRANDS[method] || null;
const brandLogo = (method) => (brandOf(method) || {}).logo || '';
const brandBadge = (method) => (brandOf(method) || {}).badge || '';
const brandColour = (method) => PAYWAY_COLOURS[(brandOf(method) || {}).colour] || '';
const brandAccent = (method) => PAYWAY_COLOURS[(brandOf(method) || {}).accent] || '';

// Methods that are paid by scanning show their own QR code - see utils/constants.js.
const qr = computed(() => PAYMENT_QR[pay.method] || null);
const qrColour = computed(() => brandColour(pay.method) || '#4f46e5');
const qrAccent = computed(() => brandAccent(pay.method) || '#4f46e5');
const showQr = ref(false);
// The Bakong KHQR built for this bill (null until the API answers).
const khqr = ref(null);
const khqrLoading = ref(false);
const khqrError = ref('');
// The dorm the invoice is addressed from: the student's own room when the
// sheet has it, and the admin settings otherwise.
const studentRef = ref(null);
const dormSetting = ref('');
const student = computed(() => props.student || studentRef.value);
const dorm = computed(() => {
  const s = student.value;
  const room = s && s.bed && s.bed.room;
  const floor = room && room.floor;
  const building = floor && floor.building;
  return (building && building.dorm) || null;
});
const dormName = computed(() => (dorm.value && dorm.value.name) || dormSetting.value || 'DormPay Student Housing');
const qrAccountName = computed(() => (qr.value && qr.value.accountName) || dormName.value);
// The templates substitute placeholders with .replace(), never by interpolation.
const qrHint = computed(() => t('pay.qrHint').replace('{method}', t('method.' + pay.method)));
const qrNextHint = computed(() => t('pay.qrNextHint').replace('{method}', t('method.' + pay.method)));

/**
 * The bill as it stood the moment the payment was made, so the receipt prints
 * the invoice that was actually paid. The page behind reloads as soon as the
 * payment is booked and `current_bill` only holds unpaid bills, so without this
 * the receipt would jump to the next bill along (or go blank) on the last
 * payment. It carries the balance forward, so the receipt shows what is still
 * owed once the money is taken off.
 */
function snapshotReceipt(paidUsd) {
  const b = props.bill;
  if (!b) return null;
  const paid = Number(paidUsd) > 0 ? Number(paidUsd) : amountUsd.value;
  const remaining = Math.max(0, parseFloat(b.remaining_balance || 0) - paid);
  return { ...b, remaining_balance: remaining };
}

function start() {
  step.value = 1;
  paying.value = false;
  amountError.value = '';
  payError.value = '';
  receipt.value = null;
  showQr.value = false;
  khqr.value = null;
  khqrError.value = '';
  khqrLoading.value = false;
  pay.method = 'aba';
  pay.reference = '';
  amount.value = maxAmount.value;
  loadStudent();
  loadDormName();
}

/** The student's room and dorm, for the invoice's letterhead and "bill to". */
async function loadStudent() {
  if (props.student || studentRef.value) return;
  try {
    const { data } = await dashboardService.student();
    studentRef.value = (data && data.student) || null;
  } catch (e) {
    studentRef.value = null;
  }
}

/** The dorm name from the admin settings - the fallback for the letterhead. */
async function loadDormName() {
  if (dormSetting.value) return;
  try {
    const { data } = await settingService.appSettings();
    dormSetting.value = (data && data.dorm_name) || '';
  } catch (e) {
    dormSetting.value = '';
  }
}

function nextFromAmount() {
  if (!(maxUsd.value > 0)) { amountError.value = t('pay.errNoBill'); return; }
  if (!(amountNumber.value > 0)) { amountError.value = t('dashboard.errAmount'); return; }
  if (amountNumber.value > maxAmount.value + 0.001) { amountError.value = t('pay.errExceeds'); return; }
  amountError.value = '';
  step.value = 2;
}

/** PayWay section 5: a scanning method shows its QR code before the review. */
async function nextFromMethod() {
  if (!qr.value) { step.value = 3; return; }
  showQr.value = true;
  await loadKhqr();
}

/**
 * Build the Bakong KHQR for this bill and amount. When Bakong is not
 * configured the popup falls back to the static picture in constants.js.
 */
async function loadKhqr() {
  khqr.value = null;
  khqrError.value = '';
  khqrLoading.value = false;

  if (!props.bill || !props.bill.id || !qr.value || !qr.value.bakong) return;

  khqrLoading.value = true;
  try {
    const { data } = await paymentService.khqr({
      bill_id: props.bill.id,
      amount: amountNumber.value,
      currency: currency.value,
      exchange_rate: currency.value === 'KHR' ? rate.value : 1,
    });
    khqr.value = data || null;
  } catch (e) {
    khqrError.value = apiError(e, '');
    khqr.value = null;
  } finally {
    khqrLoading.value = false;
  }
}

/** The student scanned and paid - carry on to the review step. */
function goReview() {
  showQr.value = false;
  step.value = 3;
}

/** Bakong confirmed the money arrived; the backend has already booked it. */
function onQrPaid(payment) {
  showQr.value = false;
  step.value = 4;
  receipt.value = snapshotReceipt(payment && payment.amount);
  toast.success(t('dashboard.paymentSuccessful'));
  emit('paid', payment);
}

async function submit() {
  if (!props.bill || !props.bill.id) { payError.value = t('pay.errNoBill'); return; }

  paying.value = true;
  payError.value = '';
  try {
    const payload = {
      bill_id: props.bill.id,
      amount: amountNumber.value,
      currency: currency.value,
      payment_method: pay.method,
      reference_number: pay.reference || undefined,
    };
    // A KHR amount is converted to USD for storage using the exchange rate.
    if (currency.value === 'KHR') payload.exchange_rate = rate.value;

    const { data } = await paymentService.create(payload);
    step.value = 4;
    receipt.value = snapshotReceipt(data && data.amount);
    toast.success(t('dashboard.paymentSuccessful'));
    emit('paid', data);
  } catch (e) {
    payError.value = apiError(e, t('dashboard.errPaymentFailed'));
  } finally {
    paying.value = false;
  }
}

function close() {
  if (paying.value) return;
  emit('update:modelValue', false);
}

function onToggle(value) {
  if (!value) { close(); return; }
  emit('update:modelValue', value);
}

// Opening the sheet always starts a fresh payment at the full remaining balance.
watch(() => props.modelValue, (open) => { if (open) start(); });

// Switching currency keeps whatever was typed, converted.
watch(currency, (next, prev) => {
  if (step.value === 4) return;
  const typed = Number(amount.value) || 0;
  const usd = prev === 'KHR' ? khrToUsd(typed) : typed;
  amount.value = next === 'KHR' ? usdToKhr(usd) : Math.round(usd * 100) / 100;
  amountError.value = '';
});
</script>
