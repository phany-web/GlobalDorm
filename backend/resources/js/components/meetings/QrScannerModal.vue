<template>
  <AppModal
    :model-value="modelValue"
    :title="$t('meetings.scan.title')"
    size="md"
    @update:model-value="close"
  >
    <!-- What just happened: whose code it was, and how they were marked. -->
    <div
      v-if="result"
      class="mb-3 flex items-center gap-3 rounded-2xl border p-3"
      :class="result.already ? 'border-slate-200 bg-slate-50' : (result.status === 'late' ? 'border-amber-200 bg-amber-50' : 'border-emerald-200 bg-emerald-50')"
    >
      <img v-if="result.person.photo" :src="result.person.photo" class="h-14 w-14 flex-shrink-0 rounded-full object-cover" alt="" />
      <div v-else class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-full bg-white text-base font-bold text-slate-500">
        {{ initials(result.person.name) }}
      </div>
      <div class="min-w-0 flex-1">
        <div class="truncate text-sm font-bold text-slate-800">{{ result.person.name }}</div>
        <div class="text-xs text-slate-500">
          {{ $t('role.' + result.person.role) }} · {{ $t('meetings.attendance.' + result.status) }}
        </div>
        <div class="mt-0.5 text-[11px] text-slate-400">{{ $t('meetings.scan.verifyFace') }}</div>
      </div>
      <AppIcon :name="result.status === 'late' ? 'Clock' : 'UserCheck'" :size="22" class="flex-shrink-0 text-slate-400" />
    </div>

    <div v-else-if="problem" class="mb-3 rounded-2xl border border-rose-200 bg-rose-50 p-3 text-xs font-medium text-rose-600">
      {{ problem }}
    </div>

    <!-- Which phase the clock is in, so it is clear how a scan will be taken. -->
    <div
      v-if="phase && !choices.length"
      class="mb-3 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-medium"
      :class="phase.classes"
    >
      <AppIcon :name="phase.icon" :size="14" />
      <span>{{ phase.label }}</span>
    </div>

    <!-- More than one register open: ask rather than guess. -->
    <div v-if="choices.length" class="space-y-2">
      <p class="text-sm text-slate-600">{{ $t('meetings.scan.pickMeeting') }}</p>
      <button
        v-for="m in choices"
        :key="m.id"
        type="button"
        class="flex w-full items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-left transition hover:border-indigo-300 hover:bg-indigo-50"
        @click="chooseMeeting(m.id)"
      >
        <span class="text-sm font-medium text-slate-700">{{ m.title }}</span>
        <span class="text-xs text-slate-400">{{ fullDateTime(m.scheduled_at) }}</span>
      </button>
    </div>

    <template v-else>
      <div class="relative aspect-square overflow-hidden rounded-2xl bg-slate-900">
        <video ref="video" class="h-full w-full object-cover" playsinline muted></video>

        <!-- A frame to aim with, so it is obvious where to put the code. -->
        <div v-if="streaming" class="pointer-events-none absolute inset-0 flex items-center justify-center">
          <div class="h-3/5 w-3/5 rounded-2xl border-2 border-white/70 shadow-[0_0_0_9999px_rgba(15,23,42,0.45)]"></div>
        </div>

        <!-- Front by default; some desks are easier with the other one. -->
        <button
          v-if="streaming"
          type="button"
          :title="$t('meetings.scan.switchCamera')"
          class="absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-slate-700 shadow transition hover:bg-white"
          @click="switchCamera"
        >
          <AppIcon name="CameraRotate" :size="16" />
        </button>

        <span v-if="streaming" class="absolute bottom-3 left-3 rounded-full bg-slate-900/70 px-2.5 py-1 text-[11px] font-medium text-white">
          {{ $t('meetings.scan.facing.' + facing) }}
        </span>

        <div v-if="!streaming" class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-6 text-center text-slate-300">
          <AppIcon :name="cameraError ? 'CircleExclamation' : 'Spinner'" :size="26" :spin="!cameraError" />
          <p class="text-xs leading-relaxed">{{ cameraError || $t('meetings.scan.starting') }}</p>
          <p v-if="cameraError" class="mt-1 text-[11px] leading-relaxed text-slate-400">{{ $t('meetings.scan.cameraHint') }}</p>
        </div>
      </div>

      <p class="mt-3 text-center text-xs text-slate-400">{{ $t('meetings.scan.aim') }}</p>

      <!-- Last resort when there is no camera: type or paste the code instead. -->
      <div class="mt-4 border-t border-slate-100 pt-4">
        <label class="mb-1.5 block text-xs font-medium text-slate-500">{{ $t('meetings.scan.paste') }}</label>
        <div class="flex gap-2">
          <input v-model="manual" class="input flex-1 text-xs" :placeholder="$t('meetings.scan.pastePlaceholder')" @keyup.enter="submitManual" />
          <AppButton size="sm" :loading="busy" @click="submitManual">{{ $t('meetings.scan.mark') }}</AppButton>
        </div>
      </div>
    </template>

    <template #footer>
      <AppButton variant="secondary" @click="close">{{ $t('common.close') }}</AppButton>
    </template>
  </AppModal>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import jsQR from 'jsqr';
import AppModal from '../modals/AppModal.vue';
import AppButton from '../ui/AppButton.vue';
import AppIcon from '../common/AppIcon.vue';
import { meetingService } from '../../services/meetingService';
import { apiError } from '../../services/api';
import { useToast } from '../../composables/useToast';
import { initials } from '../../utils/format';
import { useI18n } from '../../i18n';

// The office points a camera at somebody's own QR code and this marks them in.
// The name, role and photo of whoever was scanned stay on screen for a moment
// afterwards - that glance is what stops a shared screenshot standing in for a
// person who is not actually in the room.
const props = defineProps({
  modelValue: Boolean,
  meetingId: { type: [Number, String], default: null },
  // Where the clock is in the meeting's window, if the caller knows.
  scanWindow: { type: Object, default: null },
});
const emit = defineEmits(['update:modelValue', 'scanned']);

const toast = useToast();
const { t } = useI18n();

const video = ref(null);
const streaming = ref(false);
const cameraError = ref('');
const result = ref(null);
const problem = ref('');
const choices = ref([]);
const manual = ref('');
const busy = ref(false);

// The office holds the card up to the screen it is already looking at, so the
// front-facing camera is the useful one by default. A button swaps it.
const facing = ref('user');

let stream = null;
let frameId = null;
let lastText = '';
let lastAt = 0;
let clearTimer = null;

// Decoding happens on a plain off-screen canvas.
const canvas = document.createElement('canvas');

function close() {
  emit('update:modelValue', false);
}

function fullDateTime(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}

/* --------------------------------------------------------------------------
 | Camera
 -------------------------------------------------------------------------- */

async function start() {
  cameraError.value = '';
  result.value = null;
  problem.value = '';
  choices.value = [];
  manual.value = '';

  await nextTick();

  if (!video.value || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    cameraError.value = t('meetings.scan.cameraUnavailable');
    return;
  }

  try {
    stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: facing.value },
      audio: false,
    });
    video.value.srcObject = stream;
    await video.value.play();
    streaming.value = true;
    frameId = requestAnimationFrame(tick);
  } catch (e) {
    streaming.value = false;
    // Most often a refused permission, or a page served over plain HTTP from
    // something other than localhost - browsers only allow a camera on a
    // secure origin. Both are solvable, so the UI says how.
    cameraError.value = t('meetings.scan.cameraFailed');
  }
}

function stop() {
  if (frameId) cancelAnimationFrame(frameId);
  frameId = null;
  streaming.value = false;

  if (stream) {
    stream.getTracks().forEach((track) => track.stop());
    stream = null;
  }
  if (video.value) video.value.srcObject = null;
}

/** Swap between the front and the rear camera and start again. */
function switchCamera() {
  facing.value = facing.value === 'user' ? 'environment' : 'user';
  stop();
  start();
}

/** Where the clock is in the window, said plainly. */
const phase = computed(() => {
  const state = props.scanWindow && props.scanWindow.state;
  if (!state) return null;

  const map = {
    early: { icon: 'Clock', classes: 'bg-slate-100 text-slate-600', key: 'beforeHint' },
    on_time: { icon: 'CircleCheck', classes: 'bg-emerald-50 text-emerald-700', key: 'onTimeHint' },
    late: { icon: 'Clock', classes: 'bg-amber-50 text-amber-700', key: 'lateHint' },
    closed: { icon: 'Lock', classes: 'bg-rose-50 text-rose-600', key: 'closedHint' },
  };
  const found = map[state] || map.on_time;

  return { icon: found.icon, classes: found.classes, label: t('meetings.window.' + found.key) };
});

/** Reads frames and looks for a QR code in them. */
function tick() {
  if (!streaming.value) return;

  const v = video.value;

  if (v && v.readyState === v.HAVE_ENOUGH_DATA && v.videoWidth) {
    const w = v.videoWidth;
    const h = v.videoHeight;

    canvas.width = w;
    canvas.height = h;

    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(v, 0, 0, w, h);

    const found = jsQR(ctx.getImageData(0, 0, w, h).data, w, h, { inversionAttempts: 'dontInvert' });

    if (found && found.data) {
      // The same code parked in front of the lens must not fire over and over.
      const now = Date.now();
      if (found.data !== lastText || now - lastAt > 4000) {
        lastText = found.data;
        lastAt = now;
        send(found.data);
      }
    }
  }

  frameId = requestAnimationFrame(tick);
}

/* --------------------------------------------------------------------------
 | Marking
 -------------------------------------------------------------------------- */

async function send(token, meetingId) {
  if (busy.value) return;
  busy.value = true;
  problem.value = '';
  choices.value = [];

  try {
    const { data } = await meetingService.scan(token, meetingId !== undefined ? meetingId : props.meetingId);
    result.value = data;
    emit('scanned', data);

    if (data.already) toast.info(data.message);
    else toast.success(data.message);

    // Leave the confirmation up long enough to read, then resume scanning.
    clearTimer = setTimeout(() => { result.value = null; }, 3000);
  } catch (e) {
    const body = e && e.response && e.response.data;

    if (body && body.needs_meeting && Array.isArray(body.meetings)) {
      // Two registers open at once: whoever is scanning knows which is which.
      choices.value = body.meetings;
      problem.value = body.message || '';
    } else {
      problem.value = apiError(e, t('meetings.scan.failed'));
      clearTimer = setTimeout(() => { problem.value = ''; }, 4000);
    }
  } finally {
    busy.value = false;
  }
}

function chooseMeeting(id) {
  const token = lastText;
  choices.value = [];
  problem.value = '';
  if (token) send(token, id);
}

function submitManual() {
  const value = manual.value.trim();
  if (!value) return;
  lastText = value;
  lastAt = Date.now();
  manual.value = '';
  send(value);
}

/* --------------------------------------------------------------------------
 | Lifecycle
 -------------------------------------------------------------------------- */

// flush: 'post' so the video element exists by the time we reach for it.
watch(
  () => props.modelValue,
  (open) => { if (open) start(); else stop(); },
  { flush: 'post' },
);

onBeforeUnmount(() => {
  if (clearTimer) clearTimeout(clearTimer);
  stop();
});
</script>

