<template>
  <AppCard :title="$t('meetings.idCard.title')">
    <div class="flex flex-col items-center gap-3">
      <!-- The card itself. Everything inside is what gets printed. -->
      <div
        id="attendance-id-card"
        class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
      >
        <!-- Institution band -->
        <div class="flex items-center gap-2 bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2.5 text-white">
          <AppIcon name="BuildingUser" :size="16" />
          <span class="truncate text-xs font-bold uppercase tracking-wider">{{ dormName }}</span>
        </div>

        <div class="flex gap-3 p-4">
          <!-- Who they are -->
          <div class="min-w-0 flex-1">
            <img
              v-if="photo"
              :src="photo"
              class="h-16 w-16 rounded-xl object-cover ring-1 ring-slate-200"
              alt=""
            />
            <div
              v-else
              class="flex h-16 w-16 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-bold text-white"
            >
              {{ initials(name) }}
            </div>

            <div class="mt-2.5 truncate text-sm font-bold text-slate-800">{{ name }}</div>
            <div v-if="studentId" class="mt-0.5 text-[11px] font-medium text-slate-400">
              {{ $t('meetings.idCard.idLabel') }} {{ studentId }}
            </div>
            <div v-if="room" class="mt-0.5 text-[11px] text-slate-400">{{ room }}</div>
            <div v-else class="mt-0.5 text-[11px] text-slate-400">{{ $t('role.' + roleLabel) }}</div>
          </div>

          <!-- The attendance code -->
          <div class="flex flex-shrink-0 flex-col items-center gap-1.5">
            <div class="rounded-xl border border-slate-200 p-1.5">
              <img v-if="image" :src="image" class="h-24 w-24" alt="" />
              <div v-else class="flex h-24 w-24 items-center justify-center text-slate-300">
                <AppIcon name="Spinner" :size="20" spin />
              </div>
            </div>
            <span class="text-[9px] font-semibold uppercase tracking-wider text-slate-400">
              {{ $t('meetings.idCard.qrLabel') }}
            </span>
          </div>
        </div>

        <div class="border-t border-dashed border-slate-200 px-4 py-2 text-center text-[10px] text-slate-400">
          {{ $t('meetings.idCard.scanLine') }}
        </div>
      </div>

      <div v-if="error" class="text-center text-xs font-medium text-rose-500">{{ error }}</div>

      <div class="flex w-full gap-2">
        <AppButton variant="secondary" size="sm" class="flex-1" :disabled="!code.url" @click="printCard">
          <AppIcon name="IdCard" :size="13" /> {{ $t('meetings.myQr.print') }}
        </AppButton>
        <AppButton variant="secondary" size="sm" class="flex-1" :disabled="!code.url" @click="showRefresh = true">
          <AppIcon name="RefreshCw" :size="13" /> {{ $t('meetings.myQr.refresh') }}
        </AppButton>
      </div>

      <p class="text-center text-[11px] leading-relaxed text-slate-400">{{ $t('meetings.idCard.printHint') }}</p>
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
import { computed, onMounted, ref } from 'vue';
import QRCode from 'qrcode';
import AppCard from '../ui/AppCard.vue';
import AppButton from '../ui/AppButton.vue';
import AppIcon from '../common/AppIcon.vue';
import AppConfirmDialog from '../modals/AppConfirmDialog.vue';
import { meetingService } from '../../services/meetingService';
import { settingService } from '../../services/settingService';
import { apiError } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { initials } from '../../utils/format';
import { useI18n } from '../../i18n';

// The attendance QR, carried on a student ID card. The code belongs to the
// person rather than to one meeting, so the same card works month after month
// and a printed one still works where there is no signal.
const auth = useAuthStore();
const toast = useToast();
const { t } = useI18n();

const code = ref({ token: '', url: '', name: '' });
const image = ref('');
const dormName = ref('');
const error = ref('');
const showRefresh = ref(false);
const refreshing = ref(false);

const me = computed(() => auth.user || {});
const name = computed(() => me.value.name || code.value.name || '');

const student = computed(() => me.value.student || null);
const studentId = computed(() => (student.value && student.value.student_id) || '');
const photo = computed(() => me.value.photo || '');
const roleLabel = computed(() => me.value.role || 'student');

/** "Room 204 · Bed 3", when they have one. */
const room = computed(() => {
  const bed = student.value && student.value.bed;
  const r = bed && bed.room;
  if (!r) return '';

  const parts = [t('profile.room') + ' ' + r.room_number];
  if (bed.bed_number) parts.push(t('profile.bed') + ' ' + bed.bed_number);

  return parts.join(' \u00b7 ');
});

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

  // The institution's name goes on the card, but a failure here must not stop
  // somebody getting at their own code.
  try {
    const { data } = await settingService.appSettings();
    dormName.value = data.dorm_name || '';
  } catch (e) {
    dormName.value = '';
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

function esc(value) {
  return String(value === null || value === undefined ? '' : value)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/**
 * Print at the real size of an ID-1 card (85.6 x 54 mm), so it can be cut out
 * and carried in a wallet - which is the whole point of printing one.
 */
function printCard() {
  if (!image.value) return;

  const w = window.open('', '_blank', 'width=560,height=460');
  if (!w) return;

  const who = room.value
    ? '<div class="meta">' + esc(room.value) + '</div>'
    : '<div class="meta">' + esc(t('role.' + roleLabel.value)) + '</div>';

  w.document.write(
    '<html><head><title>' + esc(name.value) + '</title><style>' +
    '@page{size:85.6mm 54mm;margin:0}' +
    'body{margin:0;font-family:system-ui,sans-serif}' +
    '.card{width:85.6mm;height:54mm;box-sizing:border-box;display:flex;flex-direction:column;' +
    'border:1px solid #cbd5e1;border-radius:3mm;overflow:hidden}' +
    '.band{background:#4f46e5;color:#fff;padding:1.6mm 3mm;font-size:3mm;font-weight:700;' +
    'text-transform:uppercase;letter-spacing:.04em;white-space:nowrap;overflow:hidden}' +
    '.body{display:flex;flex:1;gap:2.5mm;padding:2.5mm 3mm}' +
    '.left{flex:1;min-width:0}' +
    '.photo{width:16mm;height:16mm;border-radius:2mm;object-fit:cover;border:1px solid #e2e8f0}' +
    '.initials{width:16mm;height:16mm;border-radius:2mm;background:#4f46e5;color:#fff;display:flex;' +
    'align-items:center;justify-content:center;font-size:6mm;font-weight:700}' +
    '.name{margin-top:1.5mm;font-size:3.4mm;font-weight:700;color:#1e293b}' +
    '.meta{margin-top:.6mm;font-size:2.6mm;color:#64748b}' +
    '.qr{flex-shrink:0;text-align:center}' +
    '.qr img{width:24mm;height:24mm}' +
    '.qr span{display:block;font-size:2mm;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em}' +
    '.foot{border-top:1px dashed #cbd5e1;padding:1.2mm 3mm;font-size:2.2mm;color:#94a3b8;text-align:center}' +
    '</style></head><body><div class="card">' +
    '<div class="band">' + esc(dormName.value || t('meetings.idCard.title')) + '</div>' +
    '<div class="body"><div class="left">' +
    (photo.value
      ? '<img class="photo" src="' + esc(photo.value) + '" alt="" />'
      : '<div class="initials">' + esc(initials(name.value)) + '</div>') +
    '<div class="name">' + esc(name.value) + '</div>' +
    (studentId.value ? '<div class="meta">' + esc(t('meetings.idCard.idLabel')) + ' ' + esc(studentId.value) + '</div>' : '') +
    who +
    '</div><div class="qr"><img src="' + image.value + '" alt="QR" />' +
    '<span>' + esc(t('meetings.idCard.qrLabel')) + '</span></div></div>' +
    '<div class="foot">' + esc(t('meetings.idCard.scanLine')) + '</div>' +
    '</div></body></html>',
  );
  w.document.close();
  w.focus();
  setTimeout(() => w.print(), 400);
}

onMounted(load);
</script>

