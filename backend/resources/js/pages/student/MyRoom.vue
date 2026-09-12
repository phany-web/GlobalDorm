<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <template v-else>
      <div class="card p-5 bg-gradient-to-br from-indigo-600 to-violet-700 text-white border-0">
        <div class="flex items-center gap-3">
          <div class="w-11 h-11 rounded-2xl bg-white/15 flex items-center justify-center"><AppIcon name="Home" :size="22" /></div>
          <div><p class="text-indigo-200 text-xs uppercase tracking-wider">My Room</p><h2 class="text-xl font-bold">{{ room.room ? 'Room ' + room.room : 'Not assigned' }}</h2></div>
        </div>
      </div>

      <AppCard title="Housing Details">
        <div class="grid grid-cols-2 gap-3 text-sm">
          <div v-for="f in fields" :key="f.label" class="p-3 bg-slate-50 rounded-xl">
            <div class="text-xs text-slate-400">{{ f.label }}</div><div class="font-semibold text-slate-700 mt-0.5">{{ f.value || '-' }}</div>
          </div>
        </div>
      </AppCard>

      <AppCard title="Roommates" no-body>
        <div v-if="roommates.length" class="divide-y divide-slate-100">
          <div v-for="r in roommates" :key="r.id" class="px-5 py-3 flex items-center gap-3">
            <div class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">{{ initials(r.full_name) }}</div>
            <div><div class="text-sm font-medium">{{ r.full_name }}</div><div class="text-xs text-slate-400">Bed {{ r.bed && r.bed.bed_number }}</div></div>
          </div>
        </div>
        <AppEmptyState v-else title="No roommates yet" />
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
import { studentService } from '../../services/studentService';
import { initials } from '../../utils/format';
import { useAuthStore } from '../../stores/auth';

const auth = useAuthStore();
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
  { label: 'Dorm', value: room.value.dorm }, { label: 'Building', value: room.value.building },
  { label: 'Floor', value: room.value.floor }, { label: 'Room', value: room.value.room },
  { label: 'Bed', value: room.value.bed }, { label: 'Monthly Rent', value: room.value.rent ? '$' + room.value.rent : '-' },
]);

async function load() {
  loading.value = true; error.value = '';
  try {
    const r = await dashboardService.student();
    student.value = r.data.student;
    const s = await studentService.list();
    const all = s.data.data || s.data || [];
    const myRoomId = student.value && student.value.bed && student.value.bed.room_id;
    roommates.value = all.filter((x) => x.bed && x.bed.room_id === myRoomId && x.id !== (student.value && student.value.id));
  } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>