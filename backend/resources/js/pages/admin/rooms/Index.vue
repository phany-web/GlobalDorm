<template>
  <ResourceManager
    title="Rooms" singular="Room" create-label="Add Room"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['room_number', 'code']"
    :filter-fn="genderFilter"
  >
    <!-- A room has no gender of its own, it inherits one from its floor.
         This switch narrows the list to the women's or the men's floor. -->
    <template #filters>
      <div class="inline-flex gap-1 rounded-xl bg-slate-100 p-1">
        <button
          v-for="o in genderOptions"
          :key="o.value"
          type="button"
          class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-all duration-200"
          :class="gender === o.value ? 'bg-white text-indigo-600 shadow-sm ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'"
          @click="gender = o.value"
        >
          <span class="h-2 w-2 rounded-full" :class="o.dot"></span>
          {{ $t(o.key) }}
        </button>
      </div>
    </template>
  </ResourceManager>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import ResourceManager from '../../../components/common/ResourceManager.vue';
import { dormitoryService } from '../../../services/dormitoryService';

const floorOptions = ref([]);
const columns = [
  { key: 'room_number', label: 'Room' },
  { key: 'floor.name', label: 'Floor' },
  { key: 'code', label: 'Code' },
  { key: 'capacity', label: 'Capacity' },
  { key: 'monthly_rent', label: 'Monthly Rent', type: 'money' },
];
// Violet = women, blue = men: the tones the gender badges already use.
const genderOptions = [
  { value: 'all', key: 'common.all', dot: 'bg-slate-400' },
  { value: 'female', key: 'auth.female', dot: 'bg-violet-500' },
  { value: 'male', key: 'auth.male', dot: 'bg-blue-500' },
];
const gender = ref('all');
const genderFilter = (row) => gender.value === 'all' || !!(row.floor && row.floor.gender === gender.value);
const fields = computed(() => [
  { key: 'floor_id', label: 'Floor', type: 'select', options: floorOptions.value, required: true, placeholder: 'Select floor' },
  { key: 'room_number', label: 'Room Number', required: true },
  { key: 'code', label: 'Code', required: true },
  { key: 'capacity', label: 'Capacity', type: 'number', default: 6 },
  { key: 'monthly_rent', label: 'Monthly Rent (USD)', type: 'number', step: '0.01', default: 60, hint: 'The whole room per month. A private room (capacity 1) is billed this in full; a shared room is billed per person' },
]);
const fetchFn = async () => (await dormitoryService.rooms.list()).data;
const createFn = async (d) => (await dormitoryService.rooms.create(d)).data;
const updateFn = async (id, d) => (await dormitoryService.rooms.update(id, d)).data;
const deleteFn = async (id) => (await dormitoryService.rooms.remove(id)).data;
onMounted(async () => { const r = await dormitoryService.floors.list(); const d = r.data; floorOptions.value = (d.data || d).map((x) => ({ value: x.id, label: x.name })); });
</script>