<template>
  <ResourceManager
    title="Floors" singular="Floor" create-label="+ Add Floor"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['name', 'code']"
  />
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import ResourceManager from '../../../components/common/ResourceManager.vue';
import { dormitoryService } from '../../../services/dormitoryService';

const buildingOptions = ref([]);
const columns = [
  { key: 'name', label: 'Floor' },
  { key: 'code', label: 'Code' },
  { key: 'floor_number', label: 'Level' },
  { key: 'gender', label: 'Gender', type: 'badge' },
];
const fields = computed(() => [
  { key: 'building_id', label: 'Building', type: 'select', options: buildingOptions.value, required: true, placeholder: 'Select building' },
  { key: 'name', label: 'Name', required: true },
  { key: 'code', label: 'Code', required: true },
  { key: 'floor_number', label: 'Floor Number', type: 'number', required: true },
  { key: 'gender', label: 'Gender', type: 'select', default: 'mixed', options: [{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }, { value: 'mixed', label: 'Mixed' }] },
]);
const fetchFn = async () => (await dormitoryService.floors.list()).data;
const createFn = async (d) => (await dormitoryService.floors.create(d)).data;
const updateFn = async (id, d) => (await dormitoryService.floors.update(id, d)).data;
const deleteFn = async (id) => (await dormitoryService.floors.remove(id)).data;
onMounted(async () => { const r = await dormitoryService.buildings.list(); const d = r.data; buildingOptions.value = (d.data || d).map((x) => ({ value: x.id, label: x.name })); });
</script>