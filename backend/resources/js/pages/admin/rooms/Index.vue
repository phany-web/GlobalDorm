<template>
  <ResourceManager
    title="Rooms" singular="Room" create-label="+ Add Room"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['room_number', 'code']"
  />
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import ResourceManager from '../../../components/common/ResourceManager.vue';
import { dormitoryService } from '../../../services/dormitoryService';

const floorOptions = ref([]);
const columns = [
  { key: 'room_number', label: 'Room' },
  { key: 'code', label: 'Code' },
  { key: 'capacity', label: 'Capacity' },
  { key: 'monthly_rent', label: 'Monthly Rent', type: 'money' },
];
const fields = computed(() => [
  { key: 'floor_id', label: 'Floor', type: 'select', options: floorOptions.value, required: true, placeholder: 'Select floor' },
  { key: 'room_number', label: 'Room Number', required: true },
  { key: 'code', label: 'Code', required: true },
  { key: 'capacity', label: 'Capacity', type: 'number', default: 2 },
  { key: 'monthly_rent', label: 'Monthly Rent (USD)', type: 'number', step: '0.01', default: 80 },
]);
const fetchFn = async () => (await dormitoryService.rooms.list()).data;
const createFn = async (d) => (await dormitoryService.rooms.create(d)).data;
const updateFn = async (id, d) => (await dormitoryService.rooms.update(id, d)).data;
const deleteFn = async (id) => (await dormitoryService.rooms.remove(id)).data;
onMounted(async () => { const r = await dormitoryService.floors.list(); const d = r.data; floorOptions.value = (d.data || d).map((x) => ({ value: x.id, label: x.name })); });
</script>