<template>
  <AppCard :title="$t('meetings.myQr.title')">
    <div class="flex flex-col items-center gap-3">
      <div class="rounded-2xl border border-slate-200 bg-white p-3">
        <img v-if="image" :src="image" class="h-44 w-44" alt="" />
        <div v-else class="flex h-44 w-44 items-center justify-center text-slate-300">
          <AppIcon name="Spinner" :size="22" spin />
        </div>
      </div>

      <div v-if="error" class="text-center text-xs font-medium text-rose-500">{{ error }}</div>
      <p v-else class="max-w-md text-center text-[11px] leading-relaxed text-slate-400">
        {{ $t('meetings.myQr.hint') }}
      </p>

      <div class="flex w-full gap-2">
        <AppButton variant="secondary" size="sm" class="flex-1" :disabled="!code.url" @click="printCard">
          <AppIcon name="Download" :size="13" /> {{ $t('meetings.myQr.print') }}
        </AppButton>
        <AppButton variant="secondary" size="sm" class="flex-1" :disabled="!code.url" @click="showRefresh = true">
          <AppIcon name="RefreshCw" :size="13" /> {{ $t('meetings.myQr.refresh') }}
        </AppButton>
      </div>
    </div>

    <AppConfirmDialog
      v-model="showRefresh"
      :title="$t('meetings.myQr.refreshTitle')"
      :message="$t('meetings.myQr.refreshMessage')"
      :confirm-text="$t('meetings.myQr.refresh')"
      :danger="false"
      :loading="refreshing"
      @confirm="refresh"
    />
  </AppCard>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import QRCode from 'qrcode';
import AppCard from '../ui/AppCard.vue';
import AppButton from '../ui/AppButton.vue';
import AppIcon from '../common/AppIcon.vue';
import AppConfirmDialog from '../modals/AppConfirmDialog.vue';
import { meetingService } from '../../services/meetingService';
import { apiError } from '../../services/api';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';

// The QR code a person carries, which the office scans at the meeting. It is
// drawn here in the browser from the URL the API hands out, so the code only
// ever travels to its owner's own screen.
const toast = useToast();
const { t } = useI18n();

const code = ref({ token: '', url: '', name: '' });
const image = ref('');
const error = ref('');
const showRefresh = ref(false);
const refreshing = ref(false);

async function draw(url) {
  return QRCode.toDataURL(url, {
    width: 512,
    margin: 1,
    color: { dark: '#1e1b4b', light: '#ffffff' },
  });
}

async function load() {
  error.value = '';
  try {
    const { data } = await meetingService.myCode();
    code.value = data;
    image.value = await draw(data.url);
  } catch (e) {
    error.value = apiError(e, t('common.unableToLoad'));
  }
}

/** A new code; the old one stops working the moment this succeeds. */
async function refresh() {
  refreshing.value = true;
  try {
    const { data } = await meetingService.refreshMyCode();
    code.value = data;
    image.value = await draw(data.url);
    showRefresh.value = false;
    toast.success(t('meetings.myQr.refreshed'));
  } catch (e) {
    error.value = apiError(e, t('meetings.myQr.refreshFailed'));
    showRefresh.value = false;
  } finally {
    refreshing.value = false;
  }
}

function escapeHtml(value) {
  return String(value === null || value === undefined ? '' : value)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/**
 * A printable card, so somebody without a phone - or whose battery has died -
 * can still be scanned in.
 */
function printCard() {
  if (!image.value || !code.value.url) return;

  const w = window.open('', '_blank', 'width=460,height=660');
  if (!w) return;

  w.document.write(
    '<html><head><title>' + escapeHtml(code.value.name) + '</title></head>' +
    '<body style="margin:0;padding:40px;text-align:center;font-family:system-ui,sans-serif">' +
    '<p style="margin:0;color:#94a3b8;font-size:12px;letter-spacing:.08em;text-transform:uppercase">' +
    escapeHtml(t('meetings.myQr.cardLabel')) + '</p>' +
    '<h1 style="margin:8px 0 20px;font-size:20px">' + escapeHtml(code.value.name) + '</h1>' +
    '<img src="' + image.value + '" style="width:320px;height:320px" alt="QR" />' +
    '<p style="margin:20px 0 0;color:#334155;font-weight:600">' + escapeHtml(t('meetings.myQr.cardHint')) + '</p>' +
    '</body></html>',
  );
  w.document.close();
  w.focus();
  setTimeout(() => w.print(), 350);
}

onMounted(load);
</script>
