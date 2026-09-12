<template>
  <div>
    <ResourceManager
      title="Students" singular="Student" create-label="+ Add Student"
      :columns="columns" :fields="fields" has-show
      :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
      :search-keys="['full_name', 'student_id', 'university', 'major']"
      @show="openProfile"
    >
      <template #cell-full_name="{ row }">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">{{ initials(row.full_name) }}</div>
          <span class="font-medium text-slate-700">{{ row.full_name }}</span>
        </div>
      </template>
      <template #cell-gender="{ row }"><AppBadge :label="row.gender" :tone="row.gender === 'female' ? 'violet' : 'blue'" /></template>
      <template #cell-status="{ row }"><AppBadge :label="row.status" :tone="row.status === 'active' ? 'green' : 'slate'" /></template>
      <template #cell-housing="{ row }">{{ row.bed ? row.bed.room.room_number + ' / ' + row.bed.bed_number : 'Not assigned' }}</template>
    </ResourceManager>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import ResourceManager from '../../../components/common/ResourceManager.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import { studentService } from '../../../services/studentService';
import { initials } from '../../../utils/format';
import { STUDY_TYPES } from '../../../types/student';

const router = useRouter();
const columns = [
  { key: 'full_name', label: 'Name' },
  { key: 'student_id', label: 'Student ID' },
  { key: 'gender', label: 'Gender' },
  { key: 'university', label: 'University' },
  { key: 'major', label: 'Major' },
  { key: 'housing', label: 'Room / Bed' },
  { key: 'status', label: 'Status' },
];
const fields = [
  { key: 'full_name', label: 'Full Name', required: true },
  { key: 'student_id', label: 'Student ID', required: true },
  { key: 'email', label: 'Email', type: 'email' },
  { key: 'phone', label: 'Phone' },
  { key: 'gender', label: 'Gender', type: 'select', default: 'male', options: [{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }] },
  { key: 'university', label: 'University' },
  { key: 'faculty', label: 'Faculty' },
  { key: 'major', label: 'Major' },
  { key: 'year_of_study', label: 'Year of Study' },
  { key: 'study_type', label: 'Study Status', type: 'select', default: 'study', options: STUDY_TYPES },
  { key: 'workplace', label: 'Workplace' },
  { key: 'position', label: 'Position' },
  { key: 'emergency_contact_name', label: 'Emergency Contact' },
  { key: 'emergency_contact_phone', label: 'Emergency Phone' },
];
const fetchFn = async () => (await studentService.list()).data;
const createFn = async (d) => (await studentService.create(d)).data;
const updateFn = async (id, d) => (await studentService.update(id, d)).data;
const deleteFn = async (id) => (await studentService.remove(id)).data;
function openProfile(row) { router.push('/admin/students/' + row.id); }
</script>