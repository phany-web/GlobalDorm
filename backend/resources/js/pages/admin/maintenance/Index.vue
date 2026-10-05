<template>
  <div>
    <AppPageHeader title="Maintenance" subtitle="All maintenance requests">
      <template #actions><AppButton variant="secondary" @click="load"><AppIcon name="RefreshCw" :size="15" /> Refresh</AppButton></template>
    </AppPageHeader>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
      <StatCard label="Submitted" :value="counts.submitted" icon="EnvelopeOpenText" tone="sky" />
      <StatCard label="In Progress" :value="counts.in_progress" icon="Wrench" tone="amber" />
      <StatCard label="Fixed" :value="counts.fixed" icon="CircleCheck" tone="emerald" />
      <StatCard label="Rejected" :value="counts.rejected" icon="Ban" tone="rose" />
    </div>

    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
      <div class="relative w-full sm:min-w-[200px] sm:max-w-xs">
        <AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="search" class="input pl-9" placeholder="Search requests..." />
      </div>
      <select v-model="status" class="input w-full sm:max-w-[160px]"><option value="">All statuses</option><option v-for="s in statuses" :key="s" :value="s">{{ s.replace('_', ' ') }}</option></select>
      <select v-model="priority" class="input w-full sm:max-w-[150px]"><option value="">All priorities</option><option v-for="p in priorities" :key="p" :value="p">{{ p }}</option></select>
    </div>

    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Request</th><th>Student</th><th>Room</th><th>Priority</th><th>Date</th><th>Status</th><th class="text-right">Update</th></tr></thead>
          <tbody>
            <tr v-for="m in paged" :key="m.id">
              <td><div class="font-medium">{{ m.title }}</div><div class="text-xs text-slate-400 truncate max-w-[200px]">{{ m.description }}</div></td>
              <td>{{ (m.student && m.student.full_name) || 'Student' }}</td>
              <td>{{ m.room && m.room.room_number }}</td>
              <td><AppBadge :label="m.priority" :tone="m.priority === 'urgent' || m.priority === 'high' ? 'red' : m.priority === 'normal' ? 'amber' : 'slate'" /></td>
              <td>{{ formatDate(m.created_at) }}</td>
              <td><AppBadge :label="m.status.replace('_', ' ')" :tone="tone(m.status)" /></td>
              <td class="text-right"><AppButton variant="secondary" size="sm" @click="openUpdate(m)">Update</AppButton></td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" title="No maintenance requests" />
      <div v-else class="px-5 pb-4"><AppPagination :page="page" :last-page="lastPage" :total="filtered.length" @update:page="page = $event" /></div>
    </div>

    <AppModal v-model="showModal" title="Update Request">
      <div class="space-y-4">
        <div>
          <label class="label">Status</label>
          <select v-model="form.status" class="input"><option v-for="s in statuses" :key="s" :value="s">{{ s.replace('_', ' ') }}</option></select>
        </div>
        <div><label class="label">Resolution Notes</label><textarea v-model="form.resolution_notes" rows="3" class="input"></textarea></div>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="showModal = false">Cancel</AppButton>
        <AppButton :loading="saving" @click="save">Save</AppButton>
      </template>
    </AppModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppModal from '../../../components/modals/AppModal.vue';
import AppSkeleton from '../../../components/ui/AppSkeleton.vue';
import AppEmptyState from '../../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import AppPagination from '../../../components/tables/AppPagination.vue';
import StatCard from '../../../components/dashboard/StatCard.vue';
import { maintenanceService } from '../../../services/maintenanceService';
import { formatDate } from '../../../utils/format';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';

const statuses = ['submitted', 'in_progress', 'fixed', 'rejected'];
const priorities = ['low', 'normal', 'high', 'urgent'];
const items = ref([]);
const loading = ref(false);
const error = ref('');
const search = ref('');
const status = ref('');
const priority = ref('');
const page = ref(1);
const perPage = 10;
const showModal = ref(false);
const saving = ref(false);
const target = ref(null);
const form = reactive({ status: 'submitted', resolution_notes: '' });
const toast = useToast();

const counts = computed(() => ({ submitted: items.value.filter((m) => m.status === 'submitted').length, in_progress: items.value.filter((m) => m.status === 'in_progress').length, fixed: items.value.filter((m) => m.status === 'fixed').length, rejected: items.value.filter((m) => m.status === 'rejected').length }));
const filtered = computed(() => items.value.filter((m) => { const q = search.value.trim().toLowerCase(); const okQ = !q || m.title.toLowerCase().includes(q); return okQ && (!status.value || m.status === status.value) && (!priority.value || m.priority === priority.value); }));
const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage)));
const paged = computed(() => { const s = (page.value - 1) * perPage; return filtered.value.slice(s, s + perPage); });
watch([search, status, priority], () => (page.value = 1));

function tone(s) { return { submitted: 'blue', in_progress: 'amber', fixed: 'green', rejected: 'red' }[s] || 'slate'; }
function openUpdate(m) { target.value = m; form.status = m.status; form.resolution_notes = m.resolution_notes || ''; showModal.value = true; }
async function save() {
  saving.value = true;
  try { await maintenanceService.update(target.value.id, { ...form }); toast.success('Request updated'); showModal.value = false; await load(); }
  catch (e) { toast.error(apiError(e)); } finally { saving.value = false; }
}
async function load() {
  loading.value = true; error.value = '';
  try { const r = await maintenanceService.list(); items.value = r.data.data || r.data || []; }
  catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>