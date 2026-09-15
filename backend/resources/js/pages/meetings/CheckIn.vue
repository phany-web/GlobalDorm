<template>
  <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 p-4">
    <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl">
      <div class="flex flex-col items-center gap-4 p-8 text-center">
        <!-- Working -->
        <template v-if="state === 'working'">
          <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
            <AppIcon name="Spinner" :size="28" spin />
          </div>
          <h1 class="text-lg font-bold text-slate-800">{{ $t('checkin.working') }}</h1>
          <p class="text-sm text-slate-400">{{ $t('checkin.workingHint') }}</p>
        </template>

        <!-- Done -->
        <template v-else-if="state === 'done'">
          <div class="flex h-16 w-16 items-center justify-center rounded-2xl" :class="toneClass">
            <AppIcon :name="icon" :size="30" />
          </div>
          <h1 class="text-lg font-bold text-slate-800">{{ title }}</h1>
          <p v-if="meeting" class="text-sm font-medium text-slate-600">{{ meeting.title }}</p>
          <p v-if="meeting" class="text-xs text-slate-400">{{ fullDateTime(meeting.scheduled_at) }}</p>
          <span v-if="status" class="badge" :class="badgeClass">{{ $t('meetings.attendance.' + status) }}</span>
          <router-link :to="meetingsPath" class="btn btn-primary btn-sm mt-2">{{ $t('checkin.viewMeetings') }}</router-link>
        </template>

        <!-- Failed -->
        <template v-else>
          <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
            <AppIcon name="CircleExclamation" :size="30" />
          </div>
          <h1 class="text-lg font-bold text-slate-800">{{ $t('checkin.failed') }}</h1>
          <p class="text-sm text-slate-500">{{ message }}</p>
          <router-link :to="meetingsPath" class="btn btn-secondary btn-sm mt-2">{{ $t('checkin.viewMeetings') }}</router-link>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AppIcon from '../../components/common/AppIcon.vue';
import { meetingService } from '../../services/meetingService';
import { apiError } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { useI18n } from '../../i18n';

// Landing page for the URL inside a meeting's QR code. Scanning it opens the
// app and checks the signed-in person in straight away.
const route = useRoute();
const auth = useAuthStore();
const { t } = useI18n();

const state = ref('working'); // working | done | failed
const status = ref('');
const message = ref('');
const meeting = ref(null);

const meetingsPath = computed(() => `/${auth.role || 'student'}/meetings`);

const TONES = {
  present: { icon: 'CircleCheck', tone: 'bg-emerald-50 text-emerald-600', badge: 'bg-emerald-100 text-emerald-700' },
  late: { icon: 'Clock', tone: 'bg-amber-50 text-amber-600', badge: 'bg-amber-100 text-amber-700' },
};

const icon = computed(() => (TONES[status.value] || TONES.present).icon);
const toneClass = computed(() => (TONES[status.value] || TONES.present).tone);
const badgeClass = computed(() => (TONES[status.value] || TONES.present).badge);

const title = computed(() => (status.value === 'late' ? t('checkin.late') : t('checkin.success')));

function fullDateTime(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' });
}

onMounted(async () => {
  // We have arrived, so the post-login redirect is no longer needed.
  localStorage.removeItem('dormpay_redirect');

  try {
    const { data } = await meetingService.checkIn(route.params.token);
    status.value = data.status || 'present';
    meeting.value = data.meeting || null;
    state.value = 'done';
  } catch (e) {
    message.value = apiError(e, t('checkin.failedHint'));
    state.value = 'failed';
  }
});
</script>
