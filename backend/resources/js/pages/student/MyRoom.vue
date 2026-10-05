<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <template v-else>
      <div class="card p-4 sm:p-5 bg-gradient-to-br from-indigo-600 to-violet-700 text-white border-0">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-2xl bg-white/15 flex items-center justify-center"><AppIcon name="Home" :size="22" /></div>
          <div>
            <p class="text-indigo-200 text-xs uppercase tracking-wider">{{ $t('nav.myRoom') }}</p>
            <h2 class="text-xl font-bold">{{ room.room ? $t('profile.room') + ' ' + room.room : $t('common.notAssigned') }}</h2>
          </div>
        </div>
      </div>

      <AppCard :title="$t('students.housingDetails')">
        <div class="grid grid-cols-2 gap-3 text-sm">
          <div v-for="f in fields" :key="f.label" class="p-3 bg-slate-50 rounded-xl">
            <div class="text-xs text-slate-400">{{ f.label }}</div><div class="font-semibold text-slate-700 mt-0.5">{{ f.value || '-' }}</div>
          </div>
        </div>
      </AppCard>

      <AppCard :title="$t('students.roommates')" no-body>
        <div v-if="roommates.length" class="divide-y divide-slate-100">
          <div v-for="r in roommates" :key="r.id" class="px-5 py-3 flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">{{ initials(r.full_name) }}</div>
            <div><div class="text-sm font-medium">{{ r.full_name }}</div><div class="text-xs text-slate-400">{{ $t('profile.bed') }} {{ r.bed && r.bed.bed_number }}</div></div>
          </div>
        </div>
        <AppEmptyState v-else :title="$t('students.noRoommates')" />
      </AppCard>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { dashboardService } from '../../services/dashboardService';
import { apiError } from '../../services/api';
import { formatMoney, initials } from '../../utils/format';
import { useI18n } from '../../i18n';

const { t } = useI18n();
const student = ref(null);
const roommates = ref([]);
const loading = ref(true);
const error = ref('');

const room = computed(() => {
  const bed = student.value && student.value.bed;
  const r = bed && bed.room;
  const floor = r && r.floor;
  const building = floor && floor.building;
  const dorm = building && building.dorm;
  return { dorm: dorm && dorm.name, building: building && building.name, floor: floor && floor.name, room: r && r.room_number, bed: bed && bed.bed_number, rent: r && r.monthly_rent };
});
const fields = computed(() => [
  { label: t('profile.dormitory'), value: room.value.dorm },
  { label: t('profile.building'), value: room.value.building },
  { label: t('profile.floor'), value: room.value.floor },
  { label: t('profile.room'), value: room.value.room },
  { label: t('profile.bed'), value: room.value.bed },
  { label: t('students.monthlyRent'), value: room.value.rent ? formatMoney(room.value.rent) : '' },
]);

// The room and its roommates come from the student dashboard payload, which a
// student is allowed to read. The /students list is admin-only (403 here).
async function load() {
  loading.value = true; error.value = '';
  try {
    const { data } = await dashboardService.student();
    student.value = data.student;
    roommates.value = data.roommates || [];
  } catch (e) { error.value = apiError(e, t('common.unableToLoad')); } finally { loading.value = false; }
}
onMounted(load);
</script>