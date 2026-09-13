<template>
  <div>
    <ResourceManager
      title="Students" singular="Student" create-label="Add Student"
      :columns="columns" :fields="fields" has-show
      :fetch-fn="fetchFn" :create-fn="createFn" :update-fn="updateFn" :delete-fn="deleteFn"
      :search-keys="['full_name', 'student_id', 'university', 'major']"
      @show="openProfile"
    >
      <template #cell-full_name="{ row }">
        <div class="flex items-center gap-3">
          <img v-if="row.user && row.user.photo" :src="row.user.photo" class="h-8 w-8 rounded-full object-cover" alt="" />
          <div v-else class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">{{ initials(row.full_name) }}</div>
          <span class="font-medium text-slate-700">{{ row.full_name }}</span>
        </div>
      </template>
      <template #cell-gender="{ row }"><AppBadge :label="row.gender" :tone="row.gender === 'female' ? 'violet' : 'blue'" /></template>
      <template #cell-age="{ row }">
        <span v-if="row.age !== null && row.age !== undefined" class="text-slate-700">{{ row.age }}</span>
        <span v-else class="text-slate-400">-</span>
      </template>
      <template #cell-vehicle="{ row }">
        <AppBadge
          :label="row.vehicle_type === 'motorcycle' ? 'Motorcycle' : row.vehicle_type === 'bicycle' ? 'Bicycle' : 'None'"
          :tone="row.vehicle_type === 'motorcycle' ? 'indigo' : row.vehicle_type === 'bicycle' ? 'green' : 'slate'"
        />
      </template>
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
  { key: 'age', label: 'Age' },
  { key: 'university', label: 'University' },
  { key: 'major', label: 'Major' },
  { key: 'vehicle', label: 'Vehicle' },
  { key: 'housing', label: 'Room / Bed' },
  { key: 'status', label: 'Status' },
];
const fields = [
  { key: 'full_name', label: 'Full Name', required: true },
  { key: 'student_id', label: 'Student ID', required: true },
  { key: 'email', label: 'Email', type: 'email' },
  { key: 'phone', label: 'Phone' },
  { key: 'gender', label: 'Gender', type: 'select', default: 'male', options: [{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }] },
  { key: 'date_of_birth', label: 'Date of Birth', type: 'date' },
  { key: 'university', label: 'University' },
  { key: 'faculty', label: 'Faculty' },
  { key: 'major', label: 'Major' },
  { key: 'year_of_study', label: 'Year of Study' },
  { key: 'study_type', label: 'Study Status', type: 'select', default: 'study', options: STUDY_TYPES },
  { key: 'workplace', label: 'Workplace' },
  { key: 'position', label: 'Position' },
  {
    key: 'vehicle_type',
    label: 'Vehicle',
    type: 'select',
    default: 'none',
    options: [
      { value: 'none', label: 'None' },
      { value: 'motorcycle', label: 'Motorcycle' },
      { value: 'bicycle', label: 'Bicycle' },
    ],
  },
  { key: 'vehicle_plate', label: 'License Plate (motorcycle)' },
  { key: 'vehicle_model', label: 'Vehicle Model' },
  { key: 'emergency_contact_name', label: 'Emergency Contact' },
  { key: 'emergency_contact_phone', label: 'Emergency Phone' },
];
const fetchFn = async () => (await studentService.list()).data;
const createFn = async (d) => (await studentService.create(d)).data;
const updateFn = async (id, d) => (await studentService.update(id, d)).data;
const deleteFn = async (id) => (await studentService.remove(id)).data;
function openProfile(row) { router.push('/admin/students/' + row.id); }
</script>