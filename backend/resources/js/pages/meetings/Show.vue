<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center gap-3">
      <router-link :to="backPath" class="flex h-9 w-9 items-center justify-center rounded-xl bg-white text-slate-500 ring-1 ring-slate-200 transition hover:text-slate-700">
        <AppIcon name="ArrowLeft" :size="16" />
      </router-link>
      <div class="min-w-0 flex-1">
        <h1 class="truncate text-lg font-bold text-slate-800">{{ meeting ? meeting.title : '…' }}</h1>
        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-400">
          <span v-if="meeting">{{ fullDateTime(meeting.scheduled_at) }}</span>
          <span v-if="meeting && meeting.location">· {{ meeting.location }}</span>
        </div>
      </div>
      <span v-if="meeting" class="badge" :class="meeting.status === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'">
        {{ $t('meetings.status.' + meeting.status) }}
      </span>
      <span v-if="meeting" class="badge bg-indigo-50 text-indigo-600">{{ $t('meetings.audience.' + meeting.audience) }}</span>
    </div>

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <div v-else-if="loading" class="card p-4 sm:p-6"><AppSkeleton :rows="5" /></div>

    <template v-else-if="meeting">
      <!-- The window is decided by the clock: On time, Late, then closed. -->
      <div class="card p-4">
        <div class="flex flex-wrap items-center gap-3">
          <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl" :class="windowTone.box">
            <AppIcon :name="windowTone.icon" :size="18" />
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-baseline gap-2">
              <span class="text-sm font-bold" :class="windowTone.text">{{ windowTone.label }}</span>
              <span v-if="countdown && accepting" class="text-xs font-medium text-slate-400">
                {{ $t('meetings.window.closesIn').replace('{time}', countdown) }}
              </span>
              <span v-else-if="meeting.window" class="text-xs font-medium text-slate-400">
                {{ $t('meetings.window.closedAt').replace('{time}', clockTime(meeting.window.closes_at)) }}
              </span>
            </div>
            <p class="mt-0.5 text-xs text-slate-400">{{ windowTone.hint }}</p>
          </div>

          <div class="flex flex-col items-end gap-0.5 text-right text-[11px] text-slate-400">
            <span>{{ $t('meetings.window.opensAt').replace('{time}', clockTime(meeting.scheduled_at)) }}</span>
            <span>{{ $t('meetings.window.onTimeUntil').replace('{time}', clockTime(onTimeUntil)) }}</span>
            <span>{{ $t('meetings.window.closesAt').replace('{time}', clockTime(closesAt)) }}</span>
          </div>
        </div>

        <div class="mt-3 border-t border-slate-100 pt-3 text-[11px] leading-relaxed text-slate-400">
          <div class="font-semibold uppercase tracking-wider">{{ $t('meetings.window.ruleTitle') }}</div>
          <ul class="mt-1 space-y-0.5">
            <li>{{ $t('meetings.window.ruleOnTime').replace('{late}', meeting.late_after) }}</li>
            <li>{{ $t('meetings.window.ruleLate').replace('{late}', meeting.late_after).replace('{closes}', meeting.closes_after) }}</li>
            <li>{{ $t('meetings.window.ruleAbsent') }}</li>
          </ul>
        </div>
      </div>

      <!-- ── Student: their own record ─────────────────────────────── -->
      <template v-if="!isStaff">
        <div class="rounded-2xl p-5 text-white shadow-lg" :class="myTone">
          <div class="flex items-center gap-4">
            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-2xl bg-white/20">
              <AppIcon :name="myIcon" :size="22" />
            </div>
            <div class="min-w-0">
              <div class="text-xs uppercase tracking-wider text-white/70">{{ $t('meetings.yourAttendance') }}</div>
              <div class="text-xl font-bold">{{ statusLabel(meeting.my_attendance) }}</div>
              <div v-if="meeting.my_attendance && meeting.my_attendance.checked_in_at" class="text-xs text-white/80">
                {{ fullDateTime(meeting.my_attendance.checked_in_at) }}
              </div>
            </div>
          </div>
        </div>

        <!-- Their own code, which the office scans to mark them present. -->
        <AttendanceIdCard />

        <p v-if="meeting.status !== 'open'" class="text-center text-xs font-semibold text-rose-500">
          {{ $t('meetings.closedHint') }}
        </p>

        <AppCard v-if="meeting.description" :title="$t('meetings.form.notes')">
          <p class="whitespace-pre-wrap text-sm text-slate-600">{{ meeting.description }}</p>
        </AppCard>
      </template>

      <!-- ── Staff: the register ───────────────────────────────────── -->
      <template v-else>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
          <div v-for="s in statCards" :key="s.key" class="card p-4">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('meetings.attendance.' + s.key) }}</div>
            <div class="mt-1 text-2xl font-bold" :class="s.tone">{{ s.value }}</div>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
          <!-- QR panel -->
          <AppCard :title="$t('meetings.checkInQr')">
            <div class="flex flex-col items-center gap-3">
              <div class="rounded-2xl border border-slate-200 bg-white p-3">
                <img v-if="qrImage" id="meeting-qr" :src="qrImage" class="h-44 w-44" alt="QR" />
                <div v-else class="flex h-44 w-44 items-center justify-center text-slate-300"><AppIcon name="Spinner" :size="22" spin /></div>
              </div>
              <p class="text-center text-[11px] leading-relaxed text-slate-400">{{ $t('meetings.qrHint') }}</p>
              <div class="flex w-full gap-2">
                <AppButton variant="secondary" size="sm" class="flex-1" @click="printQr"><AppIcon name="Download" :size="13" /> {{ $t('meetings.print') }}</AppButton>
                <AppButton variant="secondary" size="sm" class="flex-1" @click="copyLink"><AppIcon name="PaperPlane" :size="13" /> {{ $t('meetings.copyLink') }}</AppButton>
              </div>
            </div>
          </AppCard>

          <!-- Exports -->
          <AppCard :title="$t('meetings.export')" class="lg:col-span-2">
            <div class="flex flex-wrap items-center gap-2">
              <AppButton size="sm" :loading="exporting === 'xlsx'" @click="download('xlsx')">
                <AppIcon name="FileExcel" :size="14" /> {{ $t('meetings.exportExcel') }}
              </AppButton>
              <AppButton variant="secondary" size="sm" :loading="exporting === 'csv'" @click="download('csv')">
                <AppIcon name="FileExport" :size="14" /> {{ $t('meetings.exportCsv') }}
              </AppButton>
              <AppButton variant="secondary" size="sm" @click="copyForSheets">
                <AppIcon name="TableCells" :size="14" /> {{ $t('meetings.copyForSheets') }}
              </AppButton>
            </div>
            <p class="mt-3 text-xs leading-relaxed text-slate-400">{{ $t('meetings.exportHint') }}</p>

            <div class="mt-4 rounded-xl bg-slate-50 p-3 text-xs text-slate-500">
              <div v-if="meeting.stats">{{ $t('meetings.rate') }} <span class="font-bold text-slate-700">{{ attendanceRate }}%</span></div>
            </div>
          </AppCard>
        </div>

        <!-- The register -->
        <AppCard :title="$t('meetings.register')" no-body>
          <template #actions>
            <div class="flex flex-wrap items-center gap-2">
              <select v-model="rosterFilter" class="input w-full py-1.5 text-xs sm:max-w-[140px]">
                <option value="">{{ $t('meetings.allStatuses') }}</option>
                <option v-for="s in statuses" :key="s" :value="s">{{ $t('meetings.attendance.' + s) }}</option>
              </select>
              <AppButton
                variant="secondary"
                size="sm"
                :disabled="!accepting"
                :title="accepting ? $t('meetings.scan.title') : $t('meetings.window.manualHint')"
                @click="showScanner = true"
              >
                <AppIcon name="QrCode" :size="13" /> {{ $t('meetings.scan.title') }}
              </AppButton>
              <AppButton variant="secondary" size="sm" :loading="working" @click="markAllAbsent">
                <AppIcon name="UserX" :size="13" /> {{ $t('meetings.markAbsent') }}
              </AppButton>
              <AppButton size="sm" :loading="working" @click="toggleStatus">
                <AppIcon :name="meeting.status === 'open' ? 'Lock' : 'KeyRound'" :size="13" />
                {{ meeting.status === 'open' ? $t('meetings.close') : $t('meetings.reopen') }}
              </AppButton>
            </div>
          </template>

          <div class="border-b border-slate-100 px-5 py-2.5">
            <div class="relative max-w-xs">
              <AppIcon name="Search" :size="14" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
              <input v-model="search" class="input py-2 pl-9 text-xs" :placeholder="$t('meetings.searchPeople')" />
            </div>
          </div>

          <div class="max-h-[28rem] divide-y divide-slate-100 overflow-y-auto">
            <div v-for="row in filteredRoster" :key="row.user.id" class="flex flex-wrap items-center gap-3 px-5 py-3">
              <div class="flex min-w-0 flex-1 items-center gap-3">
                <img v-if="row.user.photo" :src="row.user.photo" class="h-9 w-9 flex-shrink-0 rounded-full object-cover" alt="" />
                <div v-else class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-indigo-100 text-[11px] font-bold text-indigo-700">{{ initials(row.user.name) }}</div>
                <div class="min-w-0">
                  <div class="truncate text-sm font-medium text-slate-700">{{ row.user.name }}</div>
                  <div class="truncate text-[11px] text-slate-400">
                    {{ $t('role.' + row.user.role) }}<span v-if="row.checked_in_at"> · {{ clockTime(row.checked_in_at) }}</span><span v-if="row.method"> · {{ row.method.toUpperCase() }}</span>
                  </div>
                </div>
              </div>

              <AppBadge :label="statusLabel(row)" :tone="rowTone(row)" />

              <div class="flex gap-1">
                <button
                  v-for="s in quickMarks"
                  :key="s.value"
                  type="button"
                  :title="$t('meetings.attendance.' + s.value)"
                  class="flex h-7 w-7 items-center justify-center rounded-lg transition hover:bg-slate-100 disabled:opacity-40"
                  :class="row.status === s.value ? s.active : 'text-slate-400'"
                  :disabled="working"
                  @click="mark(row.user.id, s.value)"
                >
                  <AppIcon :name="s.icon" :size="13" />
                </button>
              </div>
            </div>

            <AppEmptyState v-if="!filteredRoster.length" :title="$t('meetings.nobodyMatches')" />
          </div>
        </AppCard>
      </template>
    </template>

    <!-- The office scanning somebody's own code to mark them in. -->
    <QrScannerModal
      v-if="meeting"
      v-model="showScanner"
      :meeting-id="meeting.id"
      :scan-window="meeting.window"
      @scanned="onScanned"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { useRoute } from 'vue-router';
import QRCode from 'qrcode';
import AppIcon from '../../components/common/AppIcon.vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AttendanceIdCard from '../../components/meetings/AttendanceIdCard.vue';
import QrScannerModal from '../../components/meetings/QrScannerModal.vue';
import { meetingService } from '../../services/meetingService';
import { apiError } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { initials } from '../../utils/format';
import { useI18n } from '../../i18n';

const auth = useAuthStore();
const route = useRoute();
const toast = useToast();
const { t } = useI18n();

const meeting = ref(null);
const loading = ref(true);
const error = ref('');
const working = ref(false);
const exporting = ref('');
const qrImage = ref('');
const showScanner = ref(false);

/*
 * The scan window counts down on the SERVER's clock, not this device's. A
 * phone with a wrong clock must not think the window is still open when the
 * API has already stopped accepting, so the offset between the two is worked
 * out once per load and applied to every tick.
 */
const tick = ref(Date.now());
const skew = ref(0);
let ticker = null;

/** This moment, as the server would tell it. */
const serverNow = computed(() => tick.value + skew.value);

const startsAt = computed(() => (meeting.value ? new Date(meeting.value.scheduled_at).getTime() : 0));
const onTimeUntil = computed(() =>
  meeting.value && meeting.value.window ? new Date(meeting.value.window.on_time_until).getTime() : 0);
const closesAt = computed(() =>
  meeting.value && meeting.value.window ? new Date(meeting.value.window.closes_at).getTime() : 0);

const secondsLeft = computed(() => Math.max(0, Math.round((closesAt.value - serverNow.value) / 1000)));

/** Is the scanner still taking codes right now, by our own reckoning? */
const accepting = computed(() => !!meeting.value && meeting.value.status === 'open' && secondsLeft.value > 0);

const countdown = computed(() => {
  if (secondsLeft.value <= 0) return '';
  const minutes = Math.floor(secondsLeft.value / 60);
  const seconds = secondsLeft.value % 60;
  return minutes + ':' + String(seconds).padStart(2, '0');
});

const PHASES = {
  before: { icon: 'Clock', box: 'bg-slate-100 text-slate-500', text: 'text-slate-600', hint: 'beforeHint' },
  on_time: { icon: 'CircleCheck', box: 'bg-emerald-50 text-emerald-600', text: 'text-emerald-600', hint: 'onTimeHint' },
  late: { icon: 'Clock', box: 'bg-amber-50 text-amber-600', text: 'text-amber-600', hint: 'lateHint' },
  closed: { icon: 'Lock', box: 'bg-rose-50 text-rose-600', text: 'text-rose-600', hint: 'closedHint' },
};

/** Which part of the window we are in, judged locally as the clock runs. */
const phaseKey = computed(() => {
  if (!accepting.value) return 'closed';
  if (serverNow.value < startsAt.value) return 'before';
  return serverNow.value < onTimeUntil.value ? 'on_time' : 'late';
});

const windowTone = computed(() => {
  const phase = PHASES[phaseKey.value] || PHASES.on_time;

  return {
    key: phaseKey.value,
    icon: phase.icon,
    box: phase.box,
    text: phase.text,
    label: t('meetings.window.' + phaseKey.value),
    hint: t('meetings.window.' + phase.hint),
  };
});
const search = ref('');
const rosterFilter = ref('');

const isStaff = computed(() => ['admin', 'leader'].includes(auth.role));
const statuses = ['present', 'late', 'excused', 'absent'];
const backPath = computed(() => `/${auth.role}/meetings`);

const quickMarks = [
  { value: 'present', icon: 'UserCheck', active: 'bg-emerald-100 text-emerald-700' },
  { value: 'late', icon: 'Clock', active: 'bg-amber-100 text-amber-700' },
  { value: 'excused', icon: 'ShieldCheck', active: 'bg-indigo-100 text-indigo-700' },
  { value: 'absent', icon: 'UserX', active: 'bg-rose-100 text-rose-700' },
];

const BADGE_TONES = { present: 'green', late: 'amber', absent: 'red', excused: 'indigo' };

const attendanceRate = computed(() => {
  const s = (meeting.value && meeting.value.stats) || {};
  return s.expected ? Math.round(((s.present + s.late) / s.expected) * 100) : 0;
});

const statCards = computed(() => {
  const s = (meeting.value && meeting.value.stats) || {};
  return [
    { key: 'expected', value: s.expected || 0, tone: 'text-slate-700' },
    { key: 'present', value: s.present || 0, tone: 'text-emerald-600' },
    { key: 'late', value: s.late || 0, tone: 'text-amber-600' },
    { key: 'excused', value: s.excused || 0, tone: 'text-indigo-600' },
    { key: 'absent', value: s.absent || 0, tone: 'text-rose-600' },
    { key: 'rate', value: attendanceRate.value + '%', tone: 'text-indigo-600' },
  ];
});

const roster = computed(() => (meeting.value && meeting.value.roster) || []);

const filteredRoster = computed(() => {
  const q = search.value.trim().toLowerCase();
  return roster.value.filter((row) => {
    if (rosterFilter.value && row.status !== rosterFilter.value) return false;
    if (!q) return true;
    return row.user.name.toLowerCase().includes(q) || (row.user.email || '').toLowerCase().includes(q);
  });
});

/* ---- the student's own card ---- */
const MY_TONES = {
  present: 'bg-gradient-to-br from-emerald-500 to-teal-600',
  late: 'bg-gradient-to-br from-amber-500 to-orange-600',
  absent: 'bg-gradient-to-br from-rose-500 to-rose-700',
  excused: 'bg-gradient-to-br from-indigo-500 to-violet-600',
  pending: 'bg-gradient-to-br from-slate-500 to-slate-700',
};
const MY_ICONS = { present: 'CircleCheck', late: 'Clock', absent: 'CircleXmark', excused: 'ShieldCheck', pending: 'QrCode' };

function myStatus() {
  return (meeting.value && meeting.value.my_attendance && meeting.value.my_attendance.status) || 'pending';
}
const myTone = computed(() => MY_TONES[myStatus()] || MY_TONES.pending);
const myIcon = computed(() => MY_ICONS[myStatus()] || 'QrCode');

function statusLabel(row) {
  const status = row && row.status ? row.status : 'pending';
  return t('meetings.attendance.' + status);
}
function rowTone(row) {
  // "Nobody has seen them yet" reads differently from a deliberate absence.
  if (row && !row.has_record && row.status === 'absent') return 'slate';
  return BADGE_TONES[row && row.status] || 'slate';
}

function clockTime(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}
function fullDateTime(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}
function escapeHtml(value) {
  return String(value === null || value === undefined ? '' : value)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/* ---------------------------------------------------------------------------
   Actions
--------------------------------------------------------------------------- */

/**
 * Keep the payload, and re-sync our idea of "now" with the server's so the
 * countdown is measured against the right clock.
 */
function applyMeeting(data) {
  meeting.value = data;

  if (data.window && data.window.server_now) {
    skew.value = new Date(data.window.server_now).getTime() - Date.now();
  }

  tick.value = Date.now();
}

async function load() {
  loading.value = true;
  error.value = '';
  try {
    const { data } = await meetingService.show(route.params.id);
    applyMeeting(data);

    // The QR is drawn in the browser from the check-in link, so the token only
    // ever travels to the organiser's own screen.
    if (isStaff.value && data.check_in_url) {
      qrImage.value = await QRCode.toDataURL(data.check_in_url, {
        width: 512,
        margin: 1,
        color: { dark: '#1e1b4b', light: '#ffffff' },
      });
    }
  } catch (e) {
    error.value = apiError(e, t('common.unableToLoad'));
  } finally {
    loading.value = false;
  }
}

/**
 * Once a code has been scanned, pull the register again so the counts and rows
 * match. Deliberately not the full load(): that flashes the loading skeleton,
 * and the scanner keeps its own confirmation on screen meanwhile.
 */
async function onScanned() {
  try {
    const { data } = await meetingService.show(meeting.value.id);
    applyMeeting(data);
  } catch (e) {
    error.value = apiError(e, t('common.unableToLoad'));
  }
}

async function mark(userId, status) {
  working.value = true;
  try {
    const { data } = await meetingService.mark(meeting.value.id, userId, { status });
    meeting.value = data;
  } catch (e) {
    error.value = apiError(e, t('meetings.markFailed'));
  } finally {
    working.value = false;
  }
}

async function markAllAbsent() {
  working.value = true;
  try {
    const { data } = await meetingService.markAbsent(meeting.value.id);
    meeting.value = data.meeting;
    toast.success(data.message);
  } catch (e) {
    error.value = apiError(e, t('meetings.markFailed'));
  } finally {
    working.value = false;
  }
}

async function toggleStatus() {
  working.value = true;
  try {
    const next = meeting.value.status === 'open' ? 'closed' : 'open';
    const { data } = await meetingService.setStatus(meeting.value.id, next);
    meeting.value = data;
    toast.success(t(next === 'open' ? 'meetings.reopened' : 'meetings.closedMsg'));
  } catch (e) {
    error.value = apiError(e, t('meetings.markFailed'));
  } finally {
    working.value = false;
  }
}

function fileStem() {
  const date = meeting.value ? new Date(meeting.value.scheduled_at) : new Date();
  const stamp = isNaN(date) ? '' : '-' + date.toISOString().slice(0, 10);
  return 'attendance' + stamp;
}

async function download(format) {
  exporting.value = format;
  error.value = '';
  try {
    const res = await meetingService.exportFile(meeting.value.id, format);
    const url = URL.createObjectURL(new Blob([res.data]));
    const link = document.createElement('a');
    link.href = url;
    link.download = fileStem() + '.' + format;
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
  } catch (e) {
    error.value = apiError(e, t('meetings.exportFailed'));
  } finally {
    exporting.value = '';
  }
}

/**
 * There is no Google service account configured for this project, so rather
 * than pretend to sync we copy the register as tab-separated text: pasting it
 * into a Sheet fills the rows and columns exactly as they are here.
 */
async function copyForSheets() {
  try {
    const res = await meetingService.exportFile(meeting.value.id, 'tsv');
    const text = typeof res.data === 'string' ? res.data : await res.data.text();
    await navigator.clipboard.writeText(text);
    toast.success(t('meetings.copiedForSheets'));
  } catch (e) {
    error.value = apiError(e, t('meetings.clipboardFailed'));
  }
}

async function copyLink() {
  try {
    await navigator.clipboard.writeText(meeting.value.check_in_url);
    toast.success(t('meetings.linkCopied'));
  } catch (e) {
    error.value = apiError(e, t('meetings.clipboardFailed'));
  }
}

/** A printable poster with the QR code on it. */
function printQr() {
  if (!qrImage.value || !meeting.value) return;

  const w = window.open('', '_blank', 'width=540,height=720');
  if (!w) return;

  w.document.write(
    '<html><head><title>' + escapeHtml(meeting.value.title) + '</title></head>' +
    '<body style="margin:0;padding:48px;text-align:center;font-family:system-ui,sans-serif">' +
    '<h1 style="margin:0 0 6px;font-size:22px">' + escapeHtml(meeting.value.title) + '</h1>' +
    '<p style="margin:0 0 24px;color:#64748b">' + escapeHtml(fullDateTime(meeting.value.scheduled_at)) + '</p>' +
    '<img src="' + qrImage.value + '" style="width:340px;height:340px" alt="QR" />' +
    '<p style="margin:20px 0 0;color:#334155;font-weight:600">Scan to check in</p>' +
    '<p style="margin:6px 0 0;color:#94a3b8;font-size:11px;word-break:break-all">' + escapeHtml(meeting.value.check_in_url) + '</p>' +
    '</body></html>',
  );
  w.document.close();
  w.focus();
  setTimeout(() => w.print(), 350);
}

onMounted(() => {
  load();

  // One tick a second keeps the countdown, and the phase it implies, honest.
  ticker = setInterval(() => { tick.value = Date.now(); }, 1000);
});

onBeforeUnmount(() => {
  if (ticker) clearInterval(ticker);
});
</script>
