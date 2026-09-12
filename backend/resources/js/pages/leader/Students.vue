<template>
  <div>
    <AppPageHeader title="My Students" subtitle="Students on your assigned floors" />
    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="p-4 border-b border-slate-100">
        <div class="relative max-w-xs"><AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" /><input v-model="search" class="input pl-9" placeholder="Search students..." /></div>
      </div>
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Name</th><th>Student ID</th><th>Gender</th><th>Room / Bed</th><th>Status</th></tr></thead>
          <tbody>
            <tr v-for="s in filtered" :key="s.id">
              <td><div class="flex items-center gap-2"><div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">{{ initials(s.full_name) }}</div><span class="font-medium">{{ s.full_name }}</span></div></td>
              <td class="font-mono text-xs">{{ s.student_id }}</td>
              <td class="capitalize">{{ s.gender }}</td>
              <td>{{ s.bed ? (s.bed.room && s.bed.room.room_number) + ' / ' + s.bed.bed_number : 'Not assigned' }}</td>
              <td><AppBadge :label="s.status" :tone="s.status === 'active' ? 'green' : 'slate'" /></td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" title="No students found" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import { dashboardService } from '../../services/dashboardService';
import { initials } from '../../utils/format';

const students = ref([]);
const loading = ref(true);
const error = ref('');
const search = ref('');
const filtered = computed(() => { const q = search.value.trim().toLowerCase(); return !q ? students.value : students.value.filter((s) => s.full_name.toLowerCase().includes(q) || s.student_id.toLowerCase().includes(q)); });
async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.leader(); students.value = r.data.students || []; } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>