<template>
  <ResourceManager
    title="Beds" singular="Bed" create-label="Add Bed"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['bed_number', 'code', 'status']"
    :filter-fn="genderFilter"
  >
    <!-- A bed belongs to a room, and the room belongs to a women's or a
         men's floor. This switch narrows the list to one gender. -->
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

const roomOptions = ref([]);
const columns = [
  { key: 'bed_number', label: 'Bed' },
  { key: 'room', label: 'Room', display: (v, row) => (row.room ? roomLabel(row.room) : '-') },
  { key: 'code', label: 'Code' },
  { key: 'status', label: 'Status', type: 'badge' },
];
// The floor name carries the gender ("Floor 1 - Women"), so a bed is easy to
// place even when the table is not filtered.
const roomLabel = (room) => (room.floor ? room.floor.name + ' - ' : '') + 'Room ' + room.room_number;
// Violet = women, blue = men: the tones the gender badges already use.
const genderOptions = [
  { value: 'all', key: 'common.all', dot: 'bg-slate-400' },
  { value: 'female', key: 'auth.female', dot: 'bg-violet-500' },
  { value: 'male', key: 'auth.male', dot: 'bg-blue-500' },
];
const gender = ref('all');
const genderFilter = (row) => gender.value === 'all' || !!(row.room && row.room.floor && row.room.floor.gender === gender.value);
const fields = computed(() => [
  { key: 'room_id', label: 'Room', type: 'select', options: roomOptions.value, required: true, placeholder: 'Select room' },
  { key: 'bed_number', label: 'Bed Number', required: true },
  { key: 'code', label: 'Code', required: true },
  { key: 'status', label: 'Status', type: 'select', default: 'available', options: [{ value: 'available', label: 'Available' }, { value: 'occupied', label: 'Occupied' }, { value: 'maintenance', label: 'Maintenance' }] },
]);
const fetchFn = async () => (await dormitoryService.beds.list()).data;
const createFn = async (d) => (await dormitoryService.beds.create(d)).data;
const updateFn = async (id, d) => (await dormitoryService.beds.update(id, d)).data;
const deleteFn = async (id) => (await dormitoryService.beds.remove(id)).data;
onMounted(async () => { const r = await dormitoryService.rooms.list(); const d = r.data; roomOptions.value = (d.data || d).map((x) => ({ value: x.id, label: (x.floor ? x.floor.name + ' - ' : '') + 'Room ' + x.room_number })); });
</script>