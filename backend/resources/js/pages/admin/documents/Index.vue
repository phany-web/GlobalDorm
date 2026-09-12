<template>
  <div>
    <AppPageHeader title="Documents" subtitle="Dorm agreements, statements, receipts and rules">
      <template #actions><AppButton @click="openUpload"><AppIcon name="Plus" :size="16" /> Upload Document</AppButton></template>
    </AppPageHeader>

    <AppErrorState v-if="error" @retry="load" />
    <div v-else class="card overflow-hidden">
      <div v-if="documents.length" class="divide-y divide-slate-100">
        <div v-for="d in documents" :key="d.id" class="px-5 py-4 flex items-center justify-between gap-4">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><AppIcon name="FileText" :size="18" /></div>
            <div class="min-w-0">
              <div class="font-medium text-sm text-slate-700 truncate">{{ d.title }}</div>
              <div class="text-xs text-slate-400"><AppBadge :label="d.category" tone="indigo" /> {{ formatDate(d.created_at) }}</div>
            </div>
          </div>
          <div class="flex gap-2">
            <a :href="documentService.downloadUrl(d.id)" target="_blank" class="btn btn-secondary btn-sm">Download</a>
            <AppButton variant="danger" size="sm" @click="askDelete(d)"><AppIcon name="Trash2" :size="15" /></AppButton>
          </div>
        </div>
      </div>
      <AppLoading v-else-if="loading" />
      <AppEmptyState v-else title="No documents yet" description="Upload dorm agreements, statements or rules." />
    </div>

    <AppModal v-model="showUpload" title="Upload Document">
      <div class="space-y-4">
        <AppInput v-model="form.title" label="Title" required />
        <AppSelect v-model="form.category" label="Category" :options="categories" />
        <div><label class="label">Description</label><textarea v-model="form.description" rows="2" class="input"></textarea></div>
        <div><label class="label">File</label><input type="file" class="input" @change="onFile" /></div>
      </div>
      <template #footer>
        <AppButton variant="secondary" @click="showUpload = false">Cancel</AppButton>
        <AppButton :loading="saving" @click="upload">Upload</AppButton>
      </template>
    </AppModal>

    <AppConfirmDialog v-model="showDelete" title="Delete document?" message="This file will be removed permanently." confirm-text="Delete" :loading="deleting" @confirm="confirmDelete" />
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppIcon from '../../../components/common/AppIcon.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppBadge from '../../../components/ui/AppBadge.vue';
import AppInput from '../../../components/ui/AppInput.vue';
import AppSelect from '../../../components/ui/AppSelect.vue';
import AppModal from '../../../components/modals/AppModal.vue';
import AppConfirmDialog from '../../../components/modals/AppConfirmDialog.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppEmptyState from '../../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { documentService } from '../../../services/documentService';
import { formatDate } from '../../../utils/format';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';

const categories = ['agreement', 'receipt', 'statement', 'rules', 'important'].map((c) => ({ value: c, label: c }));
const documents = ref([]);
const loading = ref(false);
const error = ref('');
const showUpload = ref(false);
const showDelete = ref(false);
const saving = ref(false);
const deleting = ref(false);
const target = ref(null);
const file = ref(null);
const form = reactive({ title: '', category: 'important', description: '' });
const toast = useToast();

function openUpload() { form.title = ''; form.category = 'important'; form.description = ''; file.value = null; showUpload.value = true; }
function onFile(e) { file.value = e.target.files[0]; }
function askDelete(d) { target.value = d; showDelete.value = true; }

async function upload() {
  saving.value = true;
  try {
    const fd = new FormData();
    fd.append('title', form.title); fd.append('category', form.category); fd.append('description', form.description);
    if (file.value) fd.append('file', file.value);
    await documentService.create(fd);
    toast.success('Document uploaded'); showUpload.value = false; await load();
  } catch (e) { toast.error(apiError(e)); } finally { saving.value = false; }
}
async function confirmDelete() {
  deleting.value = true;
  try { await documentService.remove(target.value.id); toast.success('Deleted'); showDelete.value = false; await load(); }
  catch (e) { toast.error(apiError(e)); } finally { deleting.value = false; }
}
async function load() {
  loading.value = true; error.value = '';
  try { const r = await documentService.list(); documents.value = r.data.data || r.data || []; }
  catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>