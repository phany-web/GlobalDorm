<template>
  <div>
    <AppPageHeader :title="$t('students.myStudents')" :subtitle="$t('students.leaderSubtitle')" />
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="p-4 border-b border-slate-100">
        <div class="relative max-w-xs"><AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" /><input v-model="search" class="input pl-9" :placeholder="$t('students.searchPlaceholder')" /></div>
      </div>
      <div class="overflow-x-auto">
        <table class="table">
          <thead>
            <tr>
              <th>{{ $t('students.name') }}</th>
              <th>{{ $t('auth.studentId') }}</th>
              <th>{{ $t('auth.gender') }}</th>
              <th>{{ $t('auth.vehiclePlate') }}</th>
              <th>{{ $t('students.roomBed') }}</th>
              <th>{{ $t('common.status') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="s in filtered" :key="s.id">
              <td><div class="flex items-center gap-2"><div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">{{ initials(s.full_name) }}</div><span class="font-medium">{{ s.full_name }}</span></div></td>
              <td class="font-mono text-xs">{{ s.student_id }}</td>
              <td>{{ $t('auth.' + s.gender, s.gender) }}</td>
              <td>
                <span v-if="s.vehicle_plate" class="font-mono text-xs text-slate-700">{{ s.vehicle_plate }}</span>
                <span v-else class="text-slate-300">-</span>
              </td>
              <td>{{ roomLabel(s) }}</td>
              <td><AppBadge :label="$t('status.' + s.status, s.status)" :tone="s.status === 'active' ? 'green' : 'slate'" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" :title="$t('students.noFound')" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import { dashboardService } from '../../services/dashboardService';
import { apiError } from '../../services/api';
import { initials } from '../../utils/format';
import { matchesAny } from '../../utils/search';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const students = ref([]);
const loading = ref(true);
const error = ref('');
const search = ref('');

const filtered = computed(() => {
  const query = search.value.trim();
  if (!query) return students.value;
  // Includes the license plate, so a plate finds the student it belongs to.
  return students.value.filter((s) =>
    matchesAny([s.full_name, s.student_id, s.vehicle_plate, s.vehicle_model], query),
  );
});

function roomLabel(s) {
  const room = s.bed && s.bed.room;
  return room ? room.room_number + ' / ' + s.bed.bed_number : t('common.notAssigned');
}

async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.leader(); students.value = r.data.students || []; }
  catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>