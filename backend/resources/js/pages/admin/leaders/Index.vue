<template>
  <ResourceManager
    title="Leaders" singular="Leader" create-label="+ Add Leader"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['name', 'email', 'phone']"
  />
</template>

<script setup>
import ResourceManager from '../../../components/common/ResourceManager.vue';
import { authService } from '../../../services/authService';

const columns = [
  { key: 'name', label: 'Name' },
  { key: 'email', label: 'Email' },
  { key: 'phone', label: 'Phone' },
  { key: 'role', label: 'Role', type: 'badge' },
];
const fields = [
  { key: 'name', label: 'Full Name', required: true },
  { key: 'email', label: 'Email', type: 'email', required: true },
  { key: 'password', label: 'Password (leave blank to keep)', type: 'password' },
  { key: 'phone', label: 'Phone' },
];
const fetchFn = async () => (await authService.leaders.list()).data;
const createFn = async (d) => (await authService.leaders.create(d)).data;
const updateFn = async (id, d) => (await authService.leaders.update(id, d)).data;
const deleteFn = async (id) => (await authService.leaders.remove(id)).data;
</script>