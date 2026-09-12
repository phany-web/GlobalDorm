<template>
  <div>
    <AppPageHeader title="Student Approvals" :subtitle="subtitle">
      <template #actions>
        <AppButton variant="secondary" size="sm" :loading="loading" @click="load">
          <AppIcon name="RefreshCw" :size="14" /> Refresh
        </AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" text="Loading registrations..." />

    <div v-else-if="!rows.length" class="card">
      <AppEmptyState
        title="No registrations waiting"
        description="Every student account has been reviewed. New sign-ups appear here automatically."
      >
        <template #icon><AppIcon name="UserCheck" :size="28" /></template>
      </AppEmptyState>
    </div>

    <div v-else class="space-y-3">
      <div v-for="row in rows" :key="row.id" class="card p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="flex items-start gap-3">
            <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 text-sm font-bold text-white">
              {{ initials(row.full_name) }}
            </div>
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-semibold text-slate-800">{{ row.full_name }}</h3>
                <AppBadge label="pending" tone="amber" />
                <AppBadge v-if="row.user && row.user.uses_google" label="Google" tone="blue" />
              </div>
              <p class="mt-0.5 text-xs text-slate-500">
                {{ row.student_id }}<span v-if="row.user && row.user.email"> &middot; {{ row.user.email }}</span>
              </p>
              <p class="mt-0.5 text-[11px] text-slate-400">Registered {{ timeAgo(row.created_at) }}</p>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <AppButton variant="success" size="sm" :loading="busyId === row.id" @click="doApprove(row)">
              <AppIcon name="UserCheck" :size="14" /> Approve
            </AppButton>
            <AppButton variant="danger" size="sm" :disabled="busyId === row.id" @click="askReject(row)">
              <AppIcon name="UserX" :size="14" /> Reject
            </AppButton>
          </div>
        </div>

        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-3 lg:grid-cols-5">
          <div v-for="f in details(row)" :key="f.label">
            <dt class="text-slate-400">{{ f.label }}</dt>
            <dd class="font-medium text-slate-700">{{ f.value || '-' }}</dd>
          </div>
        </dl>
      </div>
    </div>

    <AppConfirmDialog
      v-model="confirmOpen"
      title="Reject this registration?"
      :message="target ? target.full_name + ' will not be able to sign in. You can still approve them later from the Students list.' : ''"
      confirm-text="Reject"
      danger
      :loading="busyId !== null"
      @confirm="doReject"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppEmptyState from '../../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import AppConfirmDialog from '../../../components/modals/AppConfirmDialog.vue';
import { studentService } from '../../../services/studentService';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';
import { initials, timeAgo, capitalize } from '../../../utils/format';

const toast = useToast();
const rows = ref([]);
const loading = ref(true);
const error = ref('');
const busyId = ref(null);
const confirmOpen = ref(false);
const target = ref(null);

const subtitle = computed(() => {
  if (loading.value) return 'Loading registrations...';
  if (!rows.value.length) return 'No registrations waiting for approval';
  return rows.value.length === 1
    ? '1 registration is waiting for your confirmation'
    : rows.value.length + ' registrations are waiting for your confirmation';
});

function details(row) {
  return [
    { label: 'Phone', value: row.user && row.user.phone },
    { label: 'Gender', value: capitalize(row.gender) },
    { label: 'Study status', value: (row.study_type || '').replace('_', ' + ') },
    { label: 'University', value: row.university },
    { label: 'Faculty', value: row.faculty },
    { label: 'Major', value: row.major },
    { label: 'Year', value: row.year_of_study },
    { label: 'Workplace', value: row.workplace },
    { label: 'Emergency contact', value: row.emergency_contact_name },
    { label: 'Emergency phone', value: row.emergency_contact_phone },
  ];
}

async function load() {
  loading.value = true;
  error.value = '';
  try {
    const { data } = await studentService.pending();
    rows.value = data.data || [];
  } catch (e) {
    error.value = apiError(e, 'Could not load the approval queue.');
  } finally {
    loading.value = false;
  }
}

async function doApprove(row) {
  busyId.value = row.id;
  try {
    const { data } = await studentService.approve(row.id);
    toast.success(data.message || row.full_name + ' approved.');
    rows.value = rows.value.filter((r) => r.id !== row.id);
  } catch (e) {
    toast.error(apiError(e, 'Could not approve this student.'));
  } finally {
    busyId.value = null;
  }
}

function askReject(row) {
  target.value = row;
  confirmOpen.value = true;
}

async function doReject() {
  const row = target.value;
  if (!row) return;
  busyId.value = row.id;
  try {
    const { data } = await studentService.reject(row.id);
    toast.success(data.message || row.full_name + ' rejected.');
    rows.value = rows.value.filter((r) => r.id !== row.id);
    confirmOpen.value = false;
    target.value = null;
  } catch (e) {
    toast.error(apiError(e, 'Could not reject this student.'));
  } finally {
    busyId.value = null;
  }
}

onMounted(load);
</script>
