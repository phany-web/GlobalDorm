<template>
  <ResourceManager
    title="Beds" singular="Bed" create-label="+ Add Bed"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['bed_number', 'code', 'status']"
  />
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import ResourceManager from '../../../components/common/ResourceManager.vue';
import { dormitoryService } from '../../../services/dormitoryService';

const roomOptions = ref([]);
const columns = [
  { key: 'bed_number', label: 'Bed' },
  { key: 'code', label: 'Code' },
  { key: 'status', label: 'Status', type: 'badge' },
];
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
onMounted(async () => { const r = await dormitoryService.rooms.list(); const d = r.data; roomOptions.value = (d.data || d).map((x) => ({ value: x.id, label: 'Room ' + x.room_number })); });
</script>