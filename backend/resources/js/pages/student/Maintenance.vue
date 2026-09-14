<template>
  <div class="space-y-4">
    <AppButton class="w-full" @click="showForm = !showForm"><AppIcon name="Plus" :size="18" /> {{ showForm ? $t('common.close') : $t('maintenance.report') }}</AppButton>

    <AppCard v-if="showForm" :title="$t('maintenance.newRequest')">
      <form class="space-y-3" @submit.prevent="submit">
        <AppInput v-model="form.title" :label="$t('maintenance.title')" :placeholder="$t('maintenance.titlePlaceholder')" required />
        <div>
          <label class="label">{{ $t('maintenance.description') }}</label>
          <textarea v-model="form.description" rows="3" class="input" :placeholder="$t('maintenance.descriptionPlaceholder')"></textarea>
        </div>
        <AppSelect v-model="form.priority" :label="$t('maintenance.priority')" :options="priorities" />
        <div><label class="label">{{ $t('maintenance.photo') }}</label><input type="file" accept="image/*" class="input" @change="onFile" /></div>
        <p v-if="error" class="text-sm text-rose-600">{{ error }}</p>
        <AppButton native-type="submit" block :loading="saving">{{ $t('maintenance.submit') }}</AppButton>
      </form>
    </AppCard>

    <AppErrorState v-if="loadError" :message="loadError" @retry="load" />

    <AppCard v-else :title="$t('maintenance.myRequests')" no-body>
      <div v-if="requests.length" class="divide-y divide-slate-100">
        <div v-for="r in requests" :key="r.id" class="px-5 py-3.5">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="text-sm font-medium">{{ r.title }}</div>
              <div class="text-xs text-slate-400 mt-0.5">{{ $t('profile.room') }} {{ r.room && r.room.room_number }} - {{ $t('priority.' + r.priority, r.priority) }} - {{ formatDate(r.created_at) }}</div>
            </div>
            <AppBadge :label="statusLabel(r.status)" :tone="tone(r.status)" />
          </div>
          <p v-if="r.resolution_notes" class="text-xs text-emerald-700 bg-emerald-50 rounded-lg p-2 mt-2">{{ $t('maintenance.resolution') }}: {{ r.resolution_notes }}</p>
        </div>
      </div>
      <AppEmptyState v-else :title="$t('maintenance.noRequests')" :description="$t('maintenance.noRequestsHint')" />
    </AppCard>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppInput from '../../components/ui/AppInput.vue';
import AppSelect from '../../components/ui/AppSelect.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { maintenanceService } from '../../services/maintenanceService';
import { useToast } from '../../composables/useToast';
import { apiError } from '../../services/api';
import { formatDate } from '../../utils/format';
import { MAINTENANCE_PRIORITIES } from '../../types/maintenance';
import { useI18n } from '../../i18n';

const toast = useToast();
const { t } = useI18n();
const requests = ref([]);
const showForm = ref(false);
const saving = ref(false);
const error = ref('');
const loadError = ref('');
const file = ref(null);

// The statuses and priorities come from their own i18n namespaces so the list
// never shows raw database values such as "in_progress" or "urgent".
const STATUS_KEYS = { submitted: 'chartSubmitted', in_progress: 'chartInProgress', fixed: 'chartFixed', rejected: 'chartRejected' };
function statusLabel(status) { return STATUS_KEYS[status] ? t('dashboard.' + STATUS_KEYS[status]) : status; }

const priorities = computed(() => MAINTENANCE_PRIORITIES.map((p) => ({ value: p, label: t('priority.' + p, p) })));
const form = reactive({ title: '', description: '', priority: 'normal' });

function tone(s) { return { submitted: 'blue', in_progress: 'amber', fixed: 'green', rejected: 'red' }[s] || 'slate'; }
function onFile(e) { file.value = e.target.files[0]; }

async function submit() {
  if (!form.title.trim()) { error.value = t('maintenance.errTitle'); return; }
  saving.value = true; error.value = '';
  try {
    const fd = new FormData();
    fd.append('title', form.title); fd.append('description', form.description); fd.append('priority', form.priority);
    if (file.value) fd.append('photo', file.value);
    await maintenanceService.create(fd);
    toast.success(t('maintenance.submitted'));
    showForm.value = false; form.title = ''; form.description = ''; file.value = null;
    await load();
  } catch (e) { error.value = apiError(e, t('maintenance.errSubmit')); } finally { saving.value = false; }
}
async function load() {
  loadError.value = '';
  // Failures used to be swallowed here, so a broken request looked like an
  // empty list instead of an error the student could act on.
  try { const r = await maintenanceService.list(); requests.value = r.data.data || r.data || []; }
  catch (e) { loadError.value = apiError(e, t('common.unableToLoad')); }
}
onMounted(load);
</script>