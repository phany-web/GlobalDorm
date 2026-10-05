<template>
  <div>
    <AppPageHeader title="Maintenance" subtitle="Requests from your students" />
    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
      <div class="relative w-full sm:min-w-[200px] sm:max-w-xs"><AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" /><input v-model="search" class="input pl-9" placeholder="Search requests..." /></div>
      <select v-model="status" class="input w-full sm:max-w-[160px]"><option value="">All statuses</option><option v-for="s in statuses" :key="s" :value="s">{{ s.replace('_', ' ') }}</option></select>
    </div>
    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Request</th><th>Student</th><th>Room</th><th>Priority</th><th>Status</th><th class="text-right">Update</th></tr></thead>
          <tbody><tr v-for="m in filtered" :key="m.id">
            <td><div class="font-medium">{{ m.title }}</div><div class="text-xs text-slate-400 truncate max-w-[200px]">{{ m.description }}</div></td>
            <td>{{ m.student && m.student.full_name }}</td><td>{{ m.room && m.room.room_number }}</td>
            <td><AppBadge :label="m.priority" :tone="m.priority === 'high' || m.priority === 'urgent' ? 'red' : 'amber'" /></td>
            <td><AppBadge :label="m.status.replace('_', ' ')" :tone="tone(m.status)" /></td>
            <td class="text-right"><AppButton variant="secondary" size="sm" @click="openUpdate(m)">Update</AppButton></td>
          </tr></tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" title="No requests" />
    </div>

    <AppModal v-model="showModal" title="Update Request">
      <div class="space-y-4">
        <div><label class="label">Status</label><select v-model="form.status" class="input"><option v-for="s in statuses" :key="s" :value="s">{{ s.replace('_', ' ') }}</option></select></div>
        <div><label class="label">Resolution Notes</label><textarea v-model="form.resolution_notes" rows="3" class="input"></textarea></div>
      </div>
      <template #footer><AppButton variant="secondary" @click="showModal = false">Cancel</AppButton><AppButton :loading="saving" @click="save">Save</AppButton></template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import AppPageHeader from '../../components/common/AppPageHeader.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppModal from '../../components/modals/AppModal.vue';
import AppSkeleton from '../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import { maintenanceService } from '../../services/maintenanceService';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';

const statuses = ['submitted', 'in_progress', 'fixed', 'rejected'];
const items = ref([]);
const loading = ref(true);
const error = ref('');
const search = ref('');
const status = ref('');
const showModal = ref(false);
const saving = ref(false);
const target = ref(null);
const form = reactive({ status: 'submitted', resolution_notes: '' });
const toast = useToast();
const filtered = computed(() => items.value.filter((m) => { const q = search.value.trim().toLowerCase(); return (!q || m.title.toLowerCase().includes(q)) && (!status.value || m.status === status.value); }));
function tone(s) { return { submitted: 'blue', in_progress: 'amber', fixed: 'green', rejected: 'red' }[s] || 'slate'; }
function openUpdate(m) { target.value = m; form.status = m.status; form.resolution_notes = m.resolution_notes || ''; showModal.value = true; }
async function save() { saving.value = true; try { await maintenanceService.update(target.value.id, { ...form }); toast.success('Updated'); showModal.value = false; await load(); } catch (e) { toast.error(apiError(e)); } finally { saving.value = false; } }
async function load() { loading.value = true; try { const r = await maintenanceService.list(); items.value = r.data.data || r.data || []; } catch (e) { error.value = e; } finally { loading.value = false; } }
onMounted(load);
</script>