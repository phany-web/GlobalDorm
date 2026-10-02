<template>
  <AppModal :model-value="modelValue" :title="$t('pay.qrTitle')" size="sm" @update:model-value="onToggle">
    <div class="space-y-4">
      <!-- Brand bar (PayWay section 3: Deep Blue #005E7B, Red #E1232E) -->
      <div class="flex items-center justify-center gap-2 rounded-xl px-3 py-2" :style="{ backgroundColor: colour }">
        <span class="text-xs font-black tracking-wide text-white">{{ methodLabel }}</span>
        <span v-if="accent" class="h-1.5 w-1.5 rounded-full" :style="{ backgroundColor: accent }"></span>
      </div>

      <div class="mx-auto w-full rounded-2xl bg-white p-3 ring-1 ring-slate-200 dark:ring-slate-700">
        <div v-if="rendering" class="mx-auto flex h-56 items-center justify-center text-slate-300">
          <AppIcon name="Spinner" :size="26" class="animate-spin" />
        </div>
        <img v-else-if="qrImage" :src="qrImage" :alt="$t('pay.qrTitle')" class="mx-auto w-full max-w-[15rem]" />
        <img
          v-else-if="image && !failed"
          :src="image"
          :alt="$t('pay.qrTitle')"
          class="mx-auto max-h-[22rem] w-full object-contain"
          @error="failed = true"
        />
        <div v-else class="mx-auto flex h-64 w-full flex-col items-center justify-center gap-2 text-slate-400">
          <AppIcon name="QrCode" :size="28" />
          <p class="px-3 text-[11px] leading-snug">{{ $t('pay.qrMissing') }}</p>
        </div>
      </div>

      <!-- Waiting / paid / expired, straight from the Bakong check -->
      <div v-if="md5" class="flex items-center justify-center">
        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold" :class="statusClass">
          <AppIcon :name="statusIcon" :size="11" />
          {{ statusText }}
        </span>
      </div>

      <div class="text-center">
        <p v-if="accountName" class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ accountName }}</p>
        <p v-if="accountId" class="text-[11px] text-slate-400">{{ $t('pay.qrAccount') }} · {{ accountId }}</p>
        <p class="mt-1 text-[11px] uppercase tracking-wider text-[#697386] dark:text-slate-400">{{ $t('pay.qrAmount') }}</p>
        <p class="text-2xl font-bold text-slate-800 dark:text-slate-100">{{ amountText }}</p>
        <p class="text-xs text-slate-400">{{ alternateText }}</p>
      </div>

      <p class="rounded-xl bg-slate-50 p-3 text-xs text-[#697386] dark:bg-slate-900/40 dark:text-slate-400">{{ hint }}</p>

      <div v-if="qr" class="flex flex-wrap items-center justify-center gap-2">
        <a
          v-if="deeplink"
          :href="deeplink"
          target="_blank"
          rel="noopener"
          class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-1.5 text-[11px] font-semibold text-slate-600 transition-colors hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-200"
        >
          <AppIcon name="Wallet" :size="12" /> {{ $t('pay.qrOpenApp') }}
        </a>
        <a
          v-if="qrImage"
          :href="qrImage"
          :download="downloadName"
          class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-1.5 text-[11px] font-semibold text-slate-600 transition-colors hover:bg-slate-200 dark:bg-slate-700 dark:text-slate-200"
        >
          <AppIcon name="Download" :size="12" /> {{ $t('pay.qrDownload') }}
        </a>
      </div>
    </div>

    <template #footer>
      <template v-if="paid">
        <AppButton class="w-full" @click="close">{{ $t('pay.done') }}</AppButton>
      </template>
      <template v-else>
        <AppButton variant="secondary" @click="close">{{ $t('common.back') }}</AppButton>
        <AppButton v-if="expired" @click="$emit('refresh')">{{ $t('pay.qrRefresh') }}</AppButton>
        <AppButton v-else-if="md5" :loading="checking" @click="checkNow">{{ $t('pay.qrCheck') }}</AppButton>
        <AppButton v-else @click="$emit('confirmed')">{{ $t('pay.next') }}</AppButton>
      </template>
    </template>
  </AppModal>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import QRCode from 'qrcode';
import AppModal from '../modals/AppModal.vue';
import AppButton from '../ui/AppButton.vue';
import AppIcon from '../common/AppIcon.vue';
import { paymentService } from '../../services/paymentService';
import { useI18n } from '../../i18n';

const props = defineProps({
  modelValue: Boolean,
  methodLabel: { type: String, default: '' },
  image: { type: String, default: '' },
  colour: { type: String, default: '#4f46e5' },
  accent: { type: String, default: '' },
  accountName: { type: String, default: '' },
  accountId: { type: String, default: '' },
  amountText: { type: String, default: '' },
  alternateText: { type: String, default: '' },
  hint: { type: String, default: '' },

  // Bakong KHQR, straight from POST /api/bakong/khqr
  qr: { type: String, default: '' },
  md5: { type: String, default: '' },
  billId: { type: [String, Number], default: '' },
  amount: { type: [String, Number], default: 0 },
  currency: { type: String, default: 'USD' },
  exchangeRate: { type: [String, Number], default: 1 },
  expiresAt: { type: String, default: '' },
  deeplink: { type: String, default: '' },
  // Brand mark drawn in the middle of the code (error correction 'H' leaves
  // room for it). Falls back to /payway/bakong.jpg when the file is missing.
  logo: { type: String, default: '' },
});
const emit = defineEmits(['update:modelValue', 'confirmed', 'paid', 'refresh']);

const { t } = useI18n();

const failed = ref(false);
const qrImage = ref('');
const rendering = ref(false);
const checking = ref(false);
const paid = ref(false);
const secondsLeft = ref(0);

// The code is polled while the popup is open so a payment lands on its own.
const POLL_MS = 6000;
let poll = null;
let ticker = null;

const expired = computed(() => Boolean(props.md5) && Boolean(props.expiresAt) && secondsLeft.value <= 0);
const mmss = computed(() => {
  const seconds = Math.max(0, secondsLeft.value);
  return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
});
const downloadName = computed(() => 'dormpay-khqr-' + (props.billId || 'payment') + '.png');

const statusText = computed(() => {
  if (paid.value) return t('pay.qrPaid');
  if (expired.value) return t('pay.qrExpired');
  return props.expiresAt ? t('pay.qrExpires').replace('{time}', mmss.value) : t('pay.qrWaiting');
});
const statusClass = computed(() => {
  if (paid.value) return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300';
  if (expired.value) return 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300';
  return 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300';
});
const statusIcon = computed(() => {
  if (paid.value) return 'CircleCheck';
  if (expired.value) return 'Clock';
  return 'UserClock';
});

// Render the KHQR ourselves, so the picture always matches the amount asked for.
watch(() => props.qr, async (value) => {
  failed.value = false;
  if (!value) { qrImage.value = ''; return; }
  rendering.value = true;
  try {
    qrImage.value = await composeQr(value);
  } catch (e) {
    qrImage.value = '';
  } finally {
    rendering.value = false;
  }
}, { immediate: true });

const QR_SIZE = 720;

// If the configured mark is missing, a .jpg dropped next to it still works.
const LOGO_FALLBACK = '/payway/bakong.jpg';

/** The plain code, or the code with the Bakong mark in the middle. */
async function composeQr(value) {
  // 'H' recovers 30% of the code, which is what makes room for the mark.
  const plain = await QRCode.toDataURL(value, { width: QR_SIZE, margin: 1, errorCorrectionLevel: 'H' });

  if (!props.logo) return plain;

  try {
    const mark = await firstImage([props.logo, LOGO_FALLBACK]);
    if (!mark) return plain;

    const code = await loadImage(plain);
    const canvas = document.createElement('canvas');
    canvas.width = QR_SIZE;
    canvas.height = QR_SIZE;

    const ctx = canvas.getContext('2d');
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(code, 0, 0, QR_SIZE, QR_SIZE);

    // A white plate under the mark keeps the neighbouring modules readable.
    const plate = Math.round(QR_SIZE * 0.26);
    const plateAt = Math.round((QR_SIZE - plate) / 2);
    ctx.fillStyle = '#ffffff';
    roundRect(ctx, plateAt, plateAt, plate, plate, Math.round(plate * 0.22));
    ctx.fill();

    const markSize = Math.round(plate * 0.74);
    const markAt = Math.round((QR_SIZE - markSize) / 2);
    ctx.drawImage(mark, markAt, markAt, markSize, markSize);

    return canvas.toDataURL('image/png');
  } catch (e) {
    // The mark is decoration: a plain code still pays.
    return plain;
  }
}

function loadImage(src) {
  return new Promise((resolve, reject) => {
    const image = new Image();
    image.onload = () => resolve(image);
    image.onerror = reject;
    image.src = src;
  });
}

/** The first of these images that loads; the mark is optional. */
async function firstImage(sources) {
  for (const src of sources.filter(Boolean)) {
    try {
      return await loadImage(src);
    } catch (e) {
      // try the next candidate
    }
  }

  return null;
}

function roundRect(ctx, x, y, width, height, radius) {
  ctx.beginPath();
  ctx.moveTo(x + radius, y);
  ctx.arcTo(x + width, y, x + width, y + height, radius);
  ctx.arcTo(x + width, y + height, x, y + height, radius);
  ctx.arcTo(x, y + height, x, y, radius);
  ctx.arcTo(x, y, x + width, y, radius);
  ctx.closePath();
}

watch(() => props.expiresAt, (value) => {
  const end = value ? new Date(value).getTime() : 0;
  secondsLeft.value = end ? Math.max(0, Math.round((end - Date.now()) / 1000)) : 0;
}, { immediate: true });

// A fresh code (after "get a new code") restarts the countdown and the polling.
watch(() => props.md5, () => { if (props.modelValue) start(); });

watch(() => props.modelValue, (open) => { if (open) start(); else stop(); });

function start() {
  paid.value = false;
  stop();
  if (!props.md5) return;

  if (props.expiresAt) {
    ticker = setInterval(() => {
      secondsLeft.value = Math.max(0, secondsLeft.value - 1);
      if (expired.value) {
        stop();
        // Replace a code that ran out on the spot, so nobody walks up to the
        // counter with an "expired" alert on their phone.
        emit('refresh');
      }
    }, 1000);
  }

  poll = setInterval(checkNow, POLL_MS);
  // The student may have paid before the popup opened.
  checkNow();
}

function stop() {
  if (poll) { clearInterval(poll); poll = null; }
  if (ticker) { clearInterval(ticker); ticker = null; }
}

/** Ask Bakong whether the money has landed; the backend books it once. */
async function checkNow() {
  if (!props.md5 || !props.billId || checking.value || paid.value) return;
  checking.value = true;
  try {
    const { data } = await paymentService.checkKhqr({
      md5: props.md5,
      bill_id: props.billId,
      amount: props.amount,
      currency: props.currency,
      exchange_rate: props.exchangeRate,
    });
    if (data && data.paid) {
      paid.value = true;
      stop();
      emit('paid', data.payment || null);
    }
  } catch (e) {
    // Bakong may be slow or the code may have just expired: the next poll tries again.
  } finally {
    checking.value = false;
  }
}

function close() {
  emit('update:modelValue', false);
}

function onToggle(value) {
  if (!value) { close(); return; }
  emit('update:modelValue', value);
}

onBeforeUnmount(stop);
</script>
