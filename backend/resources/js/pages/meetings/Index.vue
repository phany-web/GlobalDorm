<template>
  <div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-lg font-bold text-slate-800">{{ $t('meetings.title') }}</h1>
        <p class="mt-0.5 text-sm text-slate-400">{{ isStaff ? $t('meetings.staffSubtitle') : $t('meetings.studentSubtitle') }}</p>
      </div>
      <div class="flex items-center gap-2">
        <AppButton variant="secondary" size="sm" @click="load"><AppIcon name="RefreshCw" :size="14" /> {{ $t('common.refresh') }}</AppButton>
        <AppButton v-if="isAdmin" size="sm" @click="openCreate"><AppIcon name="Plus" :size="14" /> {{ $t('meetings.newMeeting') }}</AppButton>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
      <div class="card p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('meetings.total') }}</div>
        <div class="mt-1 text-2xl font-bold text-slate-800">{{ meetings.length }}</div>
      </div>
      <div class="card p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('meetings.openNow') }}</div>
        <div class="mt-1 text-2xl font-bold text-emerald-600">{{ openCount }}</div>
      </div>
      <div v-if="!isStaff" class="card p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('meetings.attended') }}</div>
        <div class="mt-1 text-2xl font-bold text-indigo-600">{{ attendedCount }}</div>
      </div>
      <div v-if="!isStaff" class="card p-4">
        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $t('meetings.missed') }}</div>
        <div class="mt-1 text-2xl font-bold text-rose-600">{{ missedCount }}</div>
      </div>
    </div>

    <!-- The code this person carries, which the office scans at the meeting. -->
    <AttendanceIdCard v-if="!isAdmin" />

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <div v-else-if="loading" class="card p-4 sm:p-6"><AppSkeleton :rows="4" /></div>

    <template v-else-if="meetings.length">
      <div v-for="group in groups" :key="group.key" class="space-y-2">
        <div class="flex items-center gap-3 px-1">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ group.label }}</span>
          <span class="h-px flex-1 bg-slate-200"></span>
          <span class="text-[11px] text-slate-400">{{ group.items.length }}</span>
        </div>

        <router-link
          v-for="m in group.items"
          :key="m.id"
          :to="detailPath(m)"
          class="card flex items-center gap-4 p-4 transition hover:border-indigo-300 hover:shadow-md"
        >
          <div class="flex h-12 w-12 flex-shrink-0 flex-col items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
            <span class="text-[9px] font-bold uppercase leading-tight">{{ monthLabel(m.scheduled_at) }}</span>
            <span class="text-base font-bold leading-tight">{{ dateDay(m.scheduled_at) }}</span>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <span class="truncate text-sm font-semibold text-slate-800">{{ m.title }}</span>
              <span class="badge" :class="m.status === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                {{ $t('meetings.status.' + m.status) }}
              </span>
              <span class="badge bg-indigo-50 text-indigo-600">{{ $t('meetings.audience.' + m.audience) }}</span>
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-400">
              <span>{{ clockTime(m.scheduled_at) }}</span>
              <span v-if="m.location">{{ m.location }}</span>
              <span v-if="isStaff && m.stats">{{ $t('meetings.attended') }} {{ m.stats.attended }}/{{ m.stats.expected }}</span>
            </div>
          </div>

          <div v-if="!isStaff" class="flex-shrink-0">
            <AppBadge :label="statusLabel(m.my_attendance)" :tone="statusTone(m.my_attendance)" />
          </div>
          <AppIcon v-else name="ChevronRight" :size="16" class="flex-shrink-0 text-slate-300" />
        </router-link>
      </div>
    </template>

    <AppEmptyState v-else :title="$t('meetings.none')" :description="isAdmin ? $t('meetings.noneAdmin') : $t('meetings.noneHint')">
      <template #icon><AppIcon name="CalendarCheck" :size="28" /></template>
    </AppEmptyState>

    <!-- Create a session -->
    <AppModal v-model="showCreate" :title="$t('meetings.newMeeting')">
      <div class="space-y-3">
        <div>
          <label class="label">{{ $t('meetings.form.title') }}</label>
          <input v-model="form.title" class="input" :placeholder="$t('meetings.form.titlePlaceholder')" />
        </div>
        <div>
          <label class="label">{{ $t('meetings.form.when') }}</label>
          <input v-model="form.scheduled_at" type="datetime-local" class="input" />
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="label">{{ $t('meetings.form.location') }}</label>
            <input v-model="form.location" class="input" :placeholder="$t('meetings.form.locationPlaceholder')" />
          </div>
          <div>
            <label class="label">{{ $t('meetings.form.audience') }}</label>
            <select v-model="form.audience" class="input">
              <option value="all">{{ $t('meetings.audience.all') }}</option>
              <option value="students">{{ $t('meetings.audience.students') }}</option>
              <option value="leaders">{{ $t('meetings.audience.leaders') }}</option>
            </select>
          </div>
        </div>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label class="label">{{ $t('meetings.form.lateAfter') }}</label>
            <input v-model.number="form.late_after" type="number" min="0" max="1440" class="input" />
            <p class="mt-1 text-[11px] text-slate-400">{{ $t('meetings.form.lateHint') }}</p>
          </div>
          <div>
            <label class="label">{{ $t('meetings.form.closesAfter') }}</label>
            <input v-model.number="form.closes_after" type="number" min="1" max="1440" class="input" />
            <p class="mt-1 text-[11px] text-slate-400">{{ $t('meetings.form.closesHint') }}</p>
          </div>
        </div>
        <p class="text-[11px] text-slate-400">{{ $t('meetings.form.windowHint') }}</p>
        <div>
          <label class="label">{{ $t('meetings.form.notes') }}</label>
          <textarea v-model="form.description" rows="3" class="input"></textarea>
        </div>
        <p v-if="formError" class="text-sm text-rose-600">{{ formError }}</p>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="showCreate = false">{{ $t('common.cancel') }}</AppButton>
        <AppButton :loading="saving" @click="submitCreate">{{ $t('meetings.form.create') }}</AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import AppIcon from '../../components/common/AppIcon.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppModal from '../../components/modals/AppModal.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AttendanceIdCard from '../../components/meetings/AttendanceIdCard.vue';
import { meetingService } from '../../services/meetingService';
import { apiError } from '../../services/api';
import { useAuthStore } from '../../stores/auth';
import { useToast } from '../../composables/useToast';
import { useI18n } from '../../i18n';

// One meetings page for every role; the API decides what each person receives.
const auth = useAuthStore();
const router = useRouter();
const toast = useToast();
const { t } = useI18n();

const meetings = ref([]);
const loading = ref(true);
const error = ref('');
const saving = ref(false);
const formError = ref('');
const showCreate = ref(false);

const isAdmin = computed(() => auth.role === 'admin');
const isStaff = computed(() => ['admin', 'leader'].includes(auth.role));

const form = reactive({
  title: '', description: '', scheduled_at: '', location: '', audience: 'all',
  late_after: 20, closes_after: 30,
});

const openCount = computed(() => meetings.value.filter((m) => m.status === 'open').length);
const attendedCount = computed(() =>
  meetings.value.filter((m) => ['present', 'late'].includes(m.my_attendance && m.my_attendance.status)).length);
const missedCount = computed(() =>
  meetings.value.filter((m) => m.my_attendance && m.my_attendance.status === 'absent').length);

/** Sessions grouped under "September 2026", newest first. */
const groups = computed(() => {
  const buckets = new Map();

  meetings.value.forEach((m) => {
    const d = new Date(m.scheduled_at);
    const valid = !isNaN(d);
    const key = valid ? `${d.getFullYear()}-${d.getMonth()}` : 'unknown';

    if (!buckets.has(key)) {
      buckets.set(key, {
        key,
        label: valid ? d.toLocaleDateString([], { month: 'long', year: 'numeric' }) : t('meetings.unknownDate'),
        items: [],
      });
    }
    buckets.get(key).items.push(m);
  });

  return [...buckets.values()];
});

const ATTENDANCE_TONES = { present: 'green', late: 'amber', absent: 'red', excused: 'indigo' };

function statusLabel(attendance) {
  return t('meetings.attendance.' + ((attendance && attendance.status) || 'pending'));
}
function statusTone(attendance) {
  return ATTENDANCE_TONES[attendance && attendance.status] || 'slate';
}

function monthLabel(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleDateString([], { month: 'short' });
}
function dateDay(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.getDate();
}
function clockTime(iso) {
  const d = new Date(iso);
  return isNaN(d) ? '' : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}
function detailPath(m) {
  return `/${auth.role}/meetings/${m.id}`;
}

function openCreate() {
  formError.value = '';
  const when = new Date(Date.now() + 3600000);
  when.setMinutes(0, 0, 0);
  const pad = (n) => String(n).padStart(2, '0');

  form.title = t('meetings.form.defaultTitle');
  form.description = '';
  form.location = '';
  form.audience = 'all';
  form.late_after = 20;
  form.closes_after = 30;
  form.scheduled_at = `${when.getFullYear()}-${pad(when.getMonth() + 1)}-${pad(when.getDate())}T${pad(when.getHours())}:${pad(when.getMinutes())}`;
  showCreate.value = true;
}

async function submitCreate() {
  if (!form.title.trim()) { formError.value = t('meetings.form.errTitle'); return; }
  if (!form.scheduled_at) { formError.value = t('meetings.form.errWhen'); return; }

  saving.value = true;
  formError.value = '';
  try {
    const { data } = await meetingService.create({ ...form });
    toast.success(t('meetings.form.created'));
    showCreate.value = false;
    router.push(detailPath(data));
  } catch (e) {
    formError.value = apiError(e, t('meetings.form.errCreate'));
  } finally {
    saving.value = false;
  }
}

async function load() {
  loading.value = true;
  error.value = '';
  try {
    const { data } = await meetingService.list();
    meetings.value = data;
  } catch (e) {
    error.value = apiError(e, t('common.unableToLoad'));
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>
