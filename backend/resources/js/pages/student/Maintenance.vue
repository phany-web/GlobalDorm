<template>
  <div class="space-y-4">
    <AppButton class="w-full" @click="showForm = !showForm"><AppIcon name="Plus" :size="18" /> {{ showForm ? 'Close' : 'Report Problem' }}</AppButton>

    <AppCard v-if="showForm" title="New Maintenance Request">
      <form class="space-y-3" @submit.prevent="submit">
        <AppInput v-model="form.title" label="Title" placeholder="e.g. Air conditioner not working" required />
        <div><label class="label">Description</label><textarea v-model="form.description" rows="3" class="input" placeholder="Describe the problem"></textarea></div>
        <AppSelect v-model="form.priority" label="Priority" :options="priorities" />
        <div><label class="label">Photo (optional)</label><input type="file" accept="image/*" class="input" @change="onFile" /></div>
        <p v-if="error" class="text-sm text-rose-600">{{ error }}</p>
        <AppButton native-type="submit" block :loading="saving">Submit Request</AppButton>
      </form>
    </AppCard>

    <AppCard title="My Requests" no-body>
      <div v-if="requests.length" class="divide-y divide-slate-100">
        <div v-for="r in requests" :key="r.id" class="px-5 py-3.5">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="text-sm font-medium">{{ r.title }}</div>
              <div class="text-xs text-slate-400 mt-0.5">Room {{ r.room && r.room.room_number }} - {{ r.priority }} - {{ formatDate(r.created_at) }}</div>
            </div>
            <AppBadge :label="r.status.replace('_', ' ')" :tone="tone(r.status)" />
          </div>
          <p v-if="r.resolution_notes" class="text-xs text-emerald-700 bg-emerald-50 rounded-lg p-2 mt-2">Resolution: {{ r.resolution_notes }}</p>
        </div>
      </div>
      <AppEmptyState v-else title="No requests yet" description="Report a problem and we'll take care of it." />
    </AppCard>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppInput from '../../components/ui/AppInput.vue';
import AppSelect from '../../components/ui/AppSelect.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { maintenanceService } from '../../services/maintenanceService';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';
import { formatDate } from '../../utils/format';
import { MAINTENANCE_PRIORITIES } from '../../types/maintenance';

const toast = useToast();
const requests = ref([]);
const showForm = ref(false);
const saving = ref(false);
const error = ref('');
const file = ref(null);
const priorities = MAINTENANCE_PRIORITIES.map((p) => ({ value: p, label: p }));
const form = reactive({ title: '', description: '', priority: 'normal' });

function tone(s) { return { submitted: 'blue', in_progress: 'amber', fixed: 'green', rejected: 'red' }[s] || 'slate'; }
function onFile(e) { file.value = e.target.files[0]; }

async function submit() {
  saving.value = true; error.value = '';
  try {
    const fd = new FormData();
    fd.append('title', form.title); fd.append('description', form.description); fd.append('priority', form.priority);
    if (file.value) fd.append('photo', file.value);
    await maintenanceService.create(fd);
    toast.success('Request submitted'); showForm.value = false; form.title = ''; form.description = ''; file.value = null; await load();
  } catch (e) { error.value = apiError(e); } finally { saving.value = false; }
}
async function load() {
  try { const r = await maintenanceService.list(); requests.value = r.data.data || r.data || []; } catch (e) {}
}
onMounted(load);
</script>