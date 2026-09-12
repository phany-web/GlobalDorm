<template>
  <ResourceManager
    title="Buildings" singular="Building" create-label="+ Add Building"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['name', 'code']"
  />
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import ResourceManager from '../../../components/common/ResourceManager.vue';
import { dormitoryService } from '../../../services/dormitoryService';

const dormOptions = ref([]);
const columns = [
  { key: 'name', label: 'Building' },
  { key: 'code', label: 'Code' },
  { key: 'total_floors', label: 'Floors' },
];
const fields = computed(() => [
  { key: 'dorm_id', label: 'Dormitory', type: 'select', options: dormOptions.value, required: true, placeholder: 'Select dormitory' },
  { key: 'name', label: 'Name', required: true },
  { key: 'code', label: 'Code', required: true },
  { key: 'total_floors', label: 'Total Floors', type: 'number', default: 1 },
]);
const fetchFn = async () => (await dormitoryService.buildings.list()).data;
const createFn = async (d) => (await dormitoryService.buildings.create(d)).data;
const updateFn = async (id, d) => (await dormitoryService.buildings.update(id, d)).data;
const deleteFn = async (id) => (await dormitoryService.buildings.remove(id)).data;
onMounted(async () => { const r = await dormitoryService.dorms.list(); const d = r.data; dormOptions.value = (d.data || d).map((x) => ({ value: x.id, label: x.name })); });
</script>