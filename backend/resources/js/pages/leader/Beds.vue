<template>
  <div>
    <AppPageHeader title="My Beds" subtitle="Bed availability on your floors" />
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
      <StatCard label="Total" :value="beds.length" icon="BedDouble" tone="indigo" />
      <StatCard label="Occupied" :value="counts.occupied" icon="CircleXmark" tone="rose" />
      <StatCard label="Available" :value="counts.available" icon="CircleCheck" tone="emerald" />
    </div>
    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Bed</th><th>Code</th><th>Room</th><th>Floor</th><th>Status</th></tr></thead>
          <tbody><tr v-for="b in beds" :key="b.id"><td>Bed {{ b.bed_number }}</td><td class="font-mono text-xs">{{ b.code }}</td><td>{{ b.room && b.room.room_number }}</td><td>{{ b.room && b.room.floor && b.room.floor.name }}</td><td><AppBadge :label="b.status" :tone="b.status === 'occupied' ? 'red' : b.status === 'available' ? 'green' : 'amber'" /></td></tr></tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!beds.length" title="No beds on your floors" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import StatCard from '../../components/dashboard/StatCard.vue';
import { dashboardService } from '../../services/dashboardService';

const beds = ref([]);
const loading = ref(true);
const error = ref('');
const counts = computed(() => ({ occupied: beds.value.filter((b) => b.status === 'occupied').length, available: beds.value.filter((b) => b.status === 'available').length }));
async function load() {
  loading.value = true; error.value = '';
  try {
    const r = await dashboardService.leader();
    const all = [];
    (r.data.floors || []).forEach((f) => (f.rooms || []).forEach((rm) => (rm.beds || []).forEach((b) => all.push({ ...b, room: { room_number: rm.room_number, floor: { name: f.name } } }))));
    beds.value = all;
  } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>