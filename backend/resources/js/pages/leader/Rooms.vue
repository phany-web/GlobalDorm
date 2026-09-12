<template>
  <div>
    <AppPageHeader title="My Rooms" subtitle="Rooms on your assigned floors" />
    <AppErrorState v-if="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <div v-else class="space-y-4">
      <div v-for="f in floors" :key="f.id" class="card">
        <div class="card-header"><h3 class="card-title">{{ f.name }}</h3><AppBadge :label="f.gender" :tone="f.gender === 'female' ? 'violet' : 'blue'" /></div>
        <div class="p-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
          <div v-for="r in f.rooms" :key="r.id" class="border border-slate-200 rounded-xl p-3">
            <div class="flex items-center justify-between mb-2"><span class="font-semibold text-sm">Room {{ r.room_number }}</span><span class="text-xs text-slate-400">{{ formatMoney(r.monthly_rent) }}</span></div>
            <div class="flex flex-wrap gap-1">
              <span v-for="b in r.beds" :key="b.id" class="badge text-[10px]" :class="b.status === 'occupied' ? 'bg-rose-100 text-rose-700' : b.status === 'available' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">Bed {{ b.bed_number }}</span>
            </div>
          </div>
          <p v-if="!f.rooms || !f.rooms.length" class="text-xs text-slate-400">No rooms</p>
        </div>
      </div>
      <AppEmptyState v-if="!floors.length" title="No floors assigned" />
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import { dashboardService } from '../../services/dashboardService';
import { formatMoney } from '../../utils/format';

const floors = ref([]);
const loading = ref(true);
const error = ref('');
async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.leader(); floors.value = (r.data.floors || []).map((f) => ({ ...f, rooms: f.rooms || [] })); } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>