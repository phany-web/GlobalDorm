<template>
  <div>
    <AppPageHeader title="Assignments" subtitle="Dorm > Building > Floor > Room > Bed hierarchy">
      <template #actions><AppButton variant="secondary" @click="load"><AppIcon name="RefreshCw" :size="15" /> Refresh</AppButton></template>
    </AppPageHeader>

    <div class="flex flex-wrap gap-2 mb-4 text-xs">
      <span class="badge bg-emerald-100 text-emerald-700">Available: {{ counts.available }}</span>
      <span class="badge bg-rose-100 text-rose-700">Occupied: {{ counts.occupied }}</span>
      <span class="badge bg-amber-100 text-amber-700">Maintenance: {{ counts.maintenance }}</span>
    </div>

    <AppErrorState v-if="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <div v-else class="space-y-4">
      <div v-for="dorm in tree" :key="dorm.id" class="card overflow-hidden">
        <div class="card-header"><h3 class="card-title"><AppIcon name="Building2" :size="16" class="inline mr-1.5" />{{ dorm.name }}</h3><span class="text-xs text-slate-400">{{ dorm.code }}</span></div>
        <div class="p-4 space-y-3">
          <div v-for="b in dorm.buildings" :key="b.id" class="border border-slate-200 rounded-xl">
            <div class="px-4 py-2 bg-slate-50 rounded-t-xl text-sm font-semibold text-slate-600 flex items-center gap-2"><AppIcon name="Home" :size="15" /> {{ b.name }}</div>
            <div class="p-3 space-y-3">
              <div v-for="f in b.floors" :key="f.id">
                <div class="text-xs font-semibold text-slate-500 mb-1.5 flex items-center gap-1.5"><AppIcon name="Layers" :size="13" /> {{ f.name }} <AppBadge :label="f.gender" :tone="f.gender === 'female' ? 'violet' : f.gender === 'male' ? 'blue' : 'slate'" /></div>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                  <div v-for="r in f.rooms" :key="r.id" class="border border-slate-200 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2"><span class="font-semibold text-sm text-slate-700">Room {{ r.room_number }}</span><span class="text-xs text-slate-400">{{ formatMoney(r.monthly_rent) }}</span></div>
                    <div class="space-y-1">
                      <div v-for="bed in r.beds" :key="bed.id" class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs" :class="bedClass(bed.status)">
                        <span class="font-medium">Bed {{ bed.bed_number }} {{ studentName(bed) ? '- ' + studentName(bed) : '' }}</span>
                        <span>{{ bed.status === 'occupied' ? '\u{1F534}' : bed.status === 'available' ? '\u{1F7E2}' : '\u{1F7E1}' }}</span>
                      </div>
                      <p v-if="!r.beds.length" class="text-xs text-slate-400">No beds</p>
                    </div>
                  </div>
                  <p v-if="!f.rooms.length" class="text-xs text-slate-400">No rooms</p>
                </div>
              </div>
              <p v-if="!b.floors.length" class="text-xs text-slate-400">No floors</p>
            </div>
          </div>
          <p v-if="!dorm.buildings.length" class="text-xs text-slate-400">No buildings</p>
        </div>
      </div>
      <AppEmptyState v-if="!tree.length" title="No dormitory structure yet" description="Create dormitories, buildings, floors, rooms and beds first." />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppEmptyState from '../../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { dormitoryService } from '../../../services/dormitoryService';
import { studentService } from '../../../services/studentService';
import { formatMoney } from '../../../utils/format';

const dorms = ref([]);
const buildings = ref([]);
const floors = ref([]);
const rooms = ref([]);
const beds = ref([]);
const students = ref([]);
const loading = ref(true);
const error = ref('');

const arr = (r) => r.data.data || r.data || [];

const tree = computed(() => dorms.value.map((d) => ({
  ...d,
  buildings: buildings.value.filter((b) => b.dorm_id === d.id).map((b) => ({
    ...b,
    floors: floors.value.filter((f) => f.building_id === b.id).map((f) => ({
      ...f,
      rooms: rooms.value.filter((r) => r.floor_id === f.id).map((r) => ({ ...r, beds: beds.value.filter((bd) => bd.room_id === r.id) })),
    })),
  })),
})));

const counts = computed(() => ({
  available: beds.value.filter((b) => b.status === 'available').length,
  occupied: beds.value.filter((b) => b.status === 'occupied').length,
  maintenance: beds.value.filter((b) => b.status === 'maintenance').length,
}));

function studentName(bed) { const s = students.value.find((x) => x.bed_id === bed.id); return s ? s.full_name : (bed.student && bed.student.full_name) || ''; }
function bedClass(status) { return { occupied: 'bg-rose-50 text-rose-700', available: 'bg-emerald-50 text-emerald-700', maintenance: 'bg-amber-50 text-amber-700' }[status] || 'bg-slate-50 text-slate-600'; }

async function load() {
  loading.value = true; error.value = '';
  try {
    const [d, b, f, r, bd, s] = await Promise.all([
      dormitoryService.dorms.list(), dormitoryService.buildings.list(), dormitoryService.floors.list(),
      dormitoryService.rooms.list(), dormitoryService.beds.list(), studentService.list(),
    ]);
    dorms.value = arr(d); buildings.value = arr(b); floors.value = arr(f);
    rooms.value = arr(r); beds.value = arr(bd); students.value = arr(s);
  } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>