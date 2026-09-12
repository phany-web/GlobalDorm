<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <AppCard v-else title="My Documents" no-body>
      <div v-if="items.length" class="divide-y divide-slate-100">
        <div v-for="d in items" :key="d.id" class="px-5 py-4 flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0"><AppIcon name="FileText" :size="20" /></div>
          <div class="flex-1 min-w-0">
            <div class="text-sm font-medium text-slate-700 truncate">{{ d.title }}</div>
            <div class="text-xs text-slate-400 mt-0.5"><AppBadge :label="d.category" tone="indigo" /> {{ formatDate(d.created_at) }}</div>
            <p v-if="d.description" class="text-xs text-slate-400 mt-1">{{ d.description }}</p>
          </div>
          <a :href="documentService.downloadUrl(d.id)" target="_blank" class="btn btn-secondary btn-sm flex-shrink-0"><AppIcon name="Download" :size="14" /> View</a>
        </div>
      </div>
      <AppEmptyState v-else title="No documents" description="Your agreements and statements will appear here." />
    </AppCard>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import AppCard from '../../components/ui/AppCard.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppEmptyState from '../../components/ui/AppEmptyState.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import AppIcon from '../../components/common/AppIcon.vue';
import { documentService } from '../../services/documentService';
import { formatDate } from '../../utils/format';

const items = ref([]);
const loading = ref(true);
const error = ref('');
async function load() {
  loading.value = true; error.value = '';
  try { const r = await documentService.list(); items.value = r.data.data || r.data || []; }
  catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>