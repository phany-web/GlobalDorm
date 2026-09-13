<template>
  <div>
    <AppPageHeader :title="$t('approvals.title')" :subtitle="subtitle">
      <template #actions>
        <AppButton variant="secondary" size="sm" :loading="loading" @click="load">
          <AppIcon name="RefreshCw" :size="14" /> {{ $t('common.refresh') }}
        </AppButton>
      </template>
    </AppPageHeader>

    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" text="Loading registrations..." />

    <div v-else-if="!rows.length" class="card">
      <AppEmptyState
        :title="$t('approvals.empty')"
        :description="$t('approvals.emptyHint')"
      >
        <template #icon><AppIcon name="UserCheck" :size="28" /></template>
      </AppEmptyState>
    </div>

    <div v-else class="space-y-3">
      <div v-for="row in rows" :key="row.id" class="card p-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="flex items-start gap-3">
            <img
              v-if="row.user && row.user.photo"
              :src="row.user.photo"
              class="h-11 w-11 flex-shrink-0 rounded-xl object-cover"
              alt=""
            />
            <div v-else class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-amber-400 to-orange-500 text-sm font-bold text-white">
              {{ initials(row.full_name) }}
            </div>
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="font-semibold text-slate-800">{{ row.full_name }}</h3>
                <AppBadge :label="$t('approvals.pending')" tone="amber" />
                <AppBadge v-if="row.user && row.user.uses_google" :label="$t('approvals.google')" tone="blue" />
              </div>
              <p class="mt-0.5 text-xs text-slate-500">
                {{ row.student_id }}<span v-if="row.user && row.user.email"> &middot; {{ row.user.email }}</span>
              </p>
              <p class="mt-0.5 text-[11px] text-slate-400">{{ $t('approvals.registered') }} {{ timeAgo(row.created_at) }}</p>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <AppButton variant="success" size="sm" :loading="busyId === row.id" @click="doApprove(row)">
              <AppIcon name="UserCheck" :size="14" /> {{ $t('approvals.approve') }}
            </AppButton>
            <AppButton variant="danger" size="sm" :disabled="busyId === row.id" @click="askReject(row)">
              <AppIcon name="UserX" :size="14" /> {{ $t('approvals.reject') }}
            </AppButton>
          </div>
        </div>

        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-slate-100 pt-3 text-xs sm:grid-cols-3 lg:grid-cols-5">
          <div v-for="f in details(row)" :key="f.label">
            <dt class="text-slate-400">{{ f.label }}</dt>
            <dd class="font-medium text-slate-700">{{ f.value || '-' }}</dd>
          </div>
        </dl>

        <!-- Vehicle photos -->
        <div v-if="vehiclePhotos(row).length" class="mt-3 border-t border-slate-100 pt-3">
          <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
            {{ $t('auth.vehiclePhotos') }}
          </p>
          <div class="flex flex-wrap gap-2">
            <a
              v-for="(src, i) in vehiclePhotos(row)"
              :key="i"
              :href="src"
              target="_blank"
              rel="noopener"
              class="block h-20 w-28 overflow-hidden rounded-xl border border-slate-200 transition-transform hover:scale-[1.03]"
            >
              <img :src="src" class="h-full w-full object-cover" alt="" />
            </a>
          </div>
        </div>
      </div>
    </div>

    <AppConfirmDialog
      v-model="confirmOpen"
      :title="$t('approvals.rejectTitle')"
      :message="target ? target.full_name + ' ' + $t('approvals.rejectBody') : ''"
      :confirm-text="$t('approvals.reject')"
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
import { initials, timeAgo, capitalize, formatDate } from '../../../utils/format';
import { t } from '../../../i18n';

const toast = useToast();
const rows = ref([]);
const loading = ref(true);
const error = ref('');
const busyId = ref(null);
const confirmOpen = ref(false);
const target = ref(null);

const subtitle = computed(() => {
  if (loading.value) return t('approvals.loadingSubtitle');
  if (!rows.value.length) return t('approvals.noneSubtitle');
  return rows.value.length === 1
    ? t('approvals.oneSubtitle')
    : rows.value.length + ' ' + t('approvals.manySubtitle');
});

function vehiclePhotos(row) {
  return [row.vehicle_photo_1, row.vehicle_photo_2].filter(Boolean);
}

function vehicleLabel(row) {
  if (row.vehicle_type === 'motorcycle') return t('auth.vehicleMotorcycle');
  if (row.vehicle_type === 'bicycle') return t('auth.vehicleBicycle');
  return t('auth.vehicleNone');
}

function details(row) {
  return [
    { label: t('auth.dateOfBirth'), value: formatDate(row.date_of_birth) },
    { label: t('auth.age'), value: row.age === null || row.age === undefined ? '' : row.age + ' ' + t('auth.years') },
    { label: t('approvals.phone'), value: row.user && row.user.phone },
    { label: t('auth.gender'), value: row.gender ? t('auth.' + row.gender, capitalize(row.gender)) : '' },
    { label: t('approvals.studyStatus'), value: row.study_type ? t('studyType.' + row.study_type) : '' },
    { label: t('approvals.university'), value: row.university },
    { label: t('approvals.faculty'), value: row.faculty },
    { label: t('approvals.major'), value: row.major },
    { label: t('approvals.year'), value: row.year_of_study },
    { label: t('approvals.workplace'), value: row.workplace },
    { label: t('auth.vehicle'), value: vehicleLabel(row) },
    { label: t('auth.vehiclePlate'), value: row.vehicle_plate },
    { label: t('auth.vehicleModel'), value: row.vehicle_model },
    { label: t('approvals.contact'), value: row.emergency_contact_name },
    { label: t('approvals.contactPhone'), value: row.emergency_contact_phone },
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
