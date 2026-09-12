<template>
  <ResourceManager
    title="Announcements" singular="Announcement" create-label="+ New Announcement"
    :columns="columns" :fields="fields"
    :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
    :search-keys="['title', 'content']"
  >
    <template #cell-audience="{ row }"><AppBadge :label="String(row.audience || '').replace('_', ' ')" tone="indigo" /></template>
    <template #cell-is_published="{ row }"><AppBadge :label="row.is_published ? 'published' : 'draft'" :tone="row.is_published ? 'green' : 'slate'" /></template>
    <template #cell-created_at="{ row }">{{ formatDate(row.published_at || row.created_at) }}</template>
  </ResourceManager>
</template>

<script setup>
import ResourceManager from '../../../components/common/ResourceManager.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import { announcementService } from '../../../services/announcementService';
import { formatDate } from '../../../utils/format';

const columns = [
  { key: 'title', label: 'Title' },
  { key: 'audience', label: 'Target' },
  { key: 'is_published', label: 'Status' },
  { key: 'created_at', label: 'Date' },
];
const fields = [
  { key: 'title', label: 'Title', required: true, span: 2 },
  { key: 'content', label: 'Description', type: 'textarea', required: true, span: 2 },
  { key: 'audience', label: 'Target', type: 'select', default: 'all', options: [
    { value: 'all', label: 'Everyone' }, { value: 'students', label: 'Students' }, { value: 'leaders', label: 'Leaders' }, { value: 'specific_floor', label: 'Specific Floor' },
  ] },
  { key: 'is_published', label: 'Published', type: 'select', default: 1, options: [{ value: 1, label: 'Published' }, { value: 0, label: 'Draft' }] },
];
const fetchFn = async () => (await announcementService.list()).data;
const createFn = async (d) => (await announcementService.create(d)).data;
const updateFn = async (id, d) => (await announcementService.update(id, d)).data;
const deleteFn = async (id) => (await announcementService.remove(id)).data;
</script>