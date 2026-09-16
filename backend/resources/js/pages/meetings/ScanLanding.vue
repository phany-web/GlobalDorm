<template>
  <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 p-4">
    <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
      <div class="flex flex-col items-center gap-4 p-8 text-center">
        <!-- Only staff can turn a code into attendance. -->
        <template v-if="!isStaff">
          <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
            <AppIcon name="ShieldCheck" :size="30" />
          </div>
          <h1 class="text-lg font-bold text-slate-800">{{ $t('scan.staffOnly') }}</h1>
          <p class="text-sm text-slate-500">{{ $t('scan.staffOnlyHint') }}</p>
          <router-link :to="meetingsPath" class="btn btn-secondary btn-sm mt-2">{{ $t('scan.viewMeetings') }}</router-link>
        </template>

        <!-- Working -->
        <template v-else-if="state === 'working'">
          <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
            <AppIcon name="Spinner" :size="28" spin />
          </div>
          <h1 class="text-lg font-bold text-slate-800">{{ $t('scan.working') }}</h1>
          <p class="text-sm text-slate-400">{{ $t('scan.workingHint') }}</p>
        </template>

        <!-- Several registers open: pick the right one. -->
        <template v-else-if="state === 'choose'">
          <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
            <AppIcon name="CalendarDay" :size="28" />
          </div>
          <h1 class="text-lg font-bold text-slate-800">{{ $t('scan.pickMeeting') }}</h1>
          <p class="text-sm text-slate-500">{{ person ? person.name : '' }}</p>
          <div class="w-full space-y-2">
            <button
              v-for="m in choices"
              :key="m.id"
              type="button"
              class="flex w-full items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-left transition hover:border-indigo-300 hover:bg-indigo-50"
              :disabled="busy"
              @click="choose(m.id)"
            >
              <span class="text-sm font-medium text-slate-700">{{ m.title }}</span>
              <span class="text-xs text-slate-400">{{ fullDateTime(m.scheduled_at) }}</span>
            </button>
          </div>
        </template>

        <!-- Marked -->
        <template v-else-if="state === 'done'">
          <img v-if="person && person.photo" :src="person.photo" class="h-20 w-20 rounded-full object-cover ring-4" :class="ringTone" alt="" />
          <div v-else class="flex h-20 w-20 items-center justify-center rounded-full bg-slate-100 text-xl font-bold text-slate-500 ring-4" :class="ringTone">
            {{ initials(person ? person.name : '') }}
          </div>

          <h1 class="text-lg font-bold text-slate-800">{{ person ? person.name : '' }}</h1>
          <span class="badge" :class="badgeClass">{{ $t('meetings.attendance.' + status) }}</span>
          <p v-if="meeting" class="text-sm text-slate-500">{{ meeting.title }}</p>
          <p class="text-xs text-slate-400">{{ already ? $t('scan.alreadyHint') : $t('scan.verifyFace') }}</p>
          <router-link :to="meetingsPath" class="btn btn-primary btn-sm mt-2">{{ $t('scan.viewMeetings') }}</router-link>
        </template>

        <!-- Failed -->
        <template v-else>
          <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
            <AppIcon name="CircleExclamation" :size="30" />
          </div>
          <h1 class="text-lg font-bold text-slate-800">{{ $t('scan.failed') }}</h1>
          <p class="text-sm text-slate-500">{{ message }}</p>
          <router-link :to="meetingsPath" class="btn btn-secondary btn-sm mt-2">{{ $t('scan.viewMeetings') }}</router-link>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import AppIcon from '../../components/common/AppIcon.vue';
import { meetingService } from '../../services/meetingService';
import { apiError } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { initials } from '../../utils/format';
import { useI18n } from '../../i18n';

// Where the URL inside somebody's QR code lands when it is read by a phone's
// own camera app rather than by the in-page scanner. That path matters because
// browsers refuse camera access on anything but a secure origin, so this is how
// the scan still works when the app is served over plain HTTP on a LAN.
const route = useRoute();
const auth = useAuthStore();
const { t } = useI18n();

const state = ref('working'); // working | done | choose | failed
const person = ref(null);
const meeting = ref(null);
const status = ref('');
const already = ref(false);
const message = ref('');
const choices = ref([]);
const busy = ref(false);

const isStaff = computed(() => ['admin', 'leader'].includes(auth.role));
const meetingsPath = computed(() => `/${auth.role || 'student'}/meetings`);

const TONES = {
  present: { ring: 'ring-emerald-400', badge: 'bg-emerald-100 text-emerald-700' },
  late: { ring: 'ring-amber-400', badge: 'bg-amber-100 text-amber-700' },
};
const ringTone = computed(() => (TONES[status.value] || TONES.present).ring);
const badgeClass = computed(() => (TONES[status.value] || TONES.present).badge);

function fullDateTime(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}

function apply(data) {
  person.value = data.person || null;
  meeting.value = data.meeting || null;
  status.value = data.status || 'present';
  already.value = !!data.already;
  state.value = 'done';
}

async function send(meetingId) {
  busy.value = true;
  try {
    const { data } = await meetingService.scan(route.params.token, meetingId);
    apply(data);
  } catch (e) {
    const body = e && e.response && e.response.data;

    // Two registers open, so there is nothing sensible to guess at.
    if (body && body.needs_meeting && Array.isArray(body.meetings)) {
      choices.value = body.meetings;
      person.value = body.person || null;
      state.value = 'choose';
    } else {
      message.value = apiError(e, t('scan.failedHint'));
      state.value = 'failed';
    }
  } finally {
    busy.value = false;
  }
}

function choose(id) {
  send(id);
}

onMounted(() => {
  // We have arrived, so the post-login redirect is no longer needed.
  localStorage.removeItem('dormpay_redirect');

  if (!isStaff.value) {
    state.value = 'failed';
    return;
  }

  send();
});
</script>

