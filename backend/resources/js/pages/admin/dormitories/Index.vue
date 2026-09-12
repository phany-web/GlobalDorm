<template>
  <ResourceManager
    title="Dormitories" singular="Dormitory" create-label="+ Add Dormitory"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['name', 'code', 'address']"
  />
</template>

<script setup>
import ResourceManager from '../../../components/common/ResourceManager.vue';
import { dormitoryService } from '../../../services/dormitoryService';

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'code', label: 'Code' },
  { key: 'address', label: 'Address' },
  { key: 'phone', label: 'Phone' },
];
const fields = [
  { key: 'name', label: 'Name', required: true },
  { key: 'code', label: 'Code', required: true },
  { key: 'phone', label: 'Phone' },
  { key: 'email', label: 'Email', type: 'email' },
  { key: 'address', label: 'Address', span: 2 },
];
const fetchFn = async () => (await dormitoryService.dorms.list()).data;
const createFn = async (d) => (await dormitoryService.dorms.create(d)).data;
const updateFn = async (id, d) => (await dormitoryService.dorms.update(id, d)).data;
const deleteFn = async (id) => (await dormitoryService.dorms.remove(id)).data;
</script>