<template>
  <div>
    <AppPageHeader :title="title" :subtitle="subtitle">
      <template #actions>
        <AppButton v-if="!readOnly" @click="openCreate"><AppIcon name="Plus" :size="16" /> {{ createLabel }}</AppButton>
        <slot name="header-actions" />
      </template>
    </AppPageHeader>

    <div class="mb-4 flex flex-wrap items-center gap-2">
      <div class="relative flex-1 min-w-[180px] max-w-xs">
        <AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="search" class="input pl-9" :placeholder="$t('common.search')" />
      </div>
      <slot name="filters" />
    </div>

    <AppErrorState v-if="error" @retry="load" />

    <div v-else class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table">
          <thead>
            <tr>
              <th v-for="col in columns" :key="col.key" :class="col.align === 'right' ? 'text-right' : ''">{{ col.label }}</th>
              <th v-if="!readOnly" class="text-right">{{ $t('common.actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, i) in paged" :key="row.id != null ? row.id : i">
              <td v-for="col in columns" :key="col.key" :class="col.align === 'right' ? 'text-right' : ''">
                <slot :name="'cell-' + col.key" :row="row" :value="row[col.key]">
                  <AppBadge v-if="col.type === 'badge'" :tone="badgeTone(row[col.key])" :label="String(row[col.key] || '-').replace('_', ' ')" />
                  <span v-else-if="col.type === 'money'" class="font-semibold">{{ formatMoney(row[col.key]) }}</span>
                  <span v-else-if="col.type === 'date'">{{ formatDate(row[col.key]) }}</span>
                  <span v-else>{{ display(row, col) }}</span>
                </slot>
              </td>
              <td v-if="!readOnly" class="text-right whitespace-nowrap">
                <button v-if="hasShow" class="btn btn-ghost btn-sm" @click="$emit('show', row)"><AppIcon name="Eye" :size="15" /></button>
                <button class="btn btn-ghost btn-sm" @click="openEdit(row)"><AppIcon name="Pencil" :size="15" /></button>
                <button class="btn btn-ghost btn-sm text-rose-600" @click="askDelete(row)"><AppIcon name="Trash2" :size="15" /></button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppSkeleton v-if="loading" class="p-6" :rows="4" />
      <AppEmptyState v-else-if="!filtered.length" :title="$t('common.noData')" />
      <div v-else class="px-5 pb-4">
        <AppPagination :page="page" :last-page="lastPage" :total="filtered.length" @update:page="page = $event" />
      </div>
    </div>

    <AppModal v-model="showModal" :title="editing ? $t('common.editTitle').replace('{name}', singular) : $t('common.addTitle').replace('{name}', singular)">
      <form :id="formId" class="grid grid-cols-1 sm:grid-cols-2 gap-4" @submit.prevent="save">
        <template v-for="f in fields" :key="f.key">
          <div :class="f.span === 2 ? 'sm:col-span-2' : ''">
            <label class="label">{{ f.label }} <span v-if="f.required" class="text-rose-500">*</span></label>
            <select v-if="f.type === 'select'" v-model="form[f.key]" class="input">
              <option v-if="f.placeholder" value="">{{ f.placeholder }}</option>
              <option v-for="o in f.options" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
            <textarea v-else-if="f.type === 'textarea'" v-model="form[f.key]" rows="3" class="input"></textarea>
            <input v-else v-model="form[f.key]" :type="f.type || 'text'" :step="f.step" class="input" />
          </div>
        </template>
        <p v-if="saveError" class="text-rose-600 text-sm sm:col-span-2">{{ saveError }}</p>
      </form>
      <template #footer>
        <AppButton variant="secondary" @click="showModal = false">{{ $t('common.cancel') }}</AppButton>
        <AppButton :loading="saving" @click="save">{{ editing ? $t('common.saveChanges') : $t('common.create') }}</AppButton>
      </template>
    </AppModal>

    <AppConfirmDialog
      v-model="showDelete"
      :title="$t('common.confirmDeleteTitle')"
      :message="$t('common.confirmDeleteBody') + ' ' + singular.toLowerCase() + '.'"
      :confirm-text="$t('common.delete')"
      :loading="deleting"
      @confirm="confirmDelete"
    />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import AppPageHeader from './AppPageHeader.vue';
import AppIcon from './AppIcon.vue';
import AppButton from '../ui/AppButton.vue';
import AppBadge from '../ui/AppBadge.vue';
import AppModal from '../modals/AppModal.vue';
import AppConfirmDialog from '../modals/AppConfirmDialog.vue';
import AppEmptyState from '../ui/AppEmptyState.vue';
import AppSkeleton from '../ui/AppSkeleton.vue';
import AppErrorState from '../ui/AppErrorState.vue';
import AppPagination from '../tables/AppPagination.vue';
import { formatMoney, formatDate } from '../../utils/format';
import { matchesAny } from '../../utils/search';
import { apiError } from '../../services/api';
import { useToast } from '../../composables/useToast';
import { t } from '../../i18n';

const props = defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  singular: { type: String, default: 'Item' },
  createLabel: { type: String, default: 'Add' },
  columns: { type: Array, required: true },
  fields: { type: Array, default: () => [] },
  fetchFn: { type: Function, required: true },
  createFn: { type: Function, default: null },
  updateFn: { type: Function, default: null },
  deleteFn: { type: Function, default: null },
  searchKeys: { type: Array, default: () => [] },
  readOnly: Boolean,
  hasShow: Boolean,
  perPage: { type: Number, default: 10 },
});
const emit = defineEmits(['show', 'saved', 'deleted']);

const toast = useToast();
const items = ref([]);
const loading = ref(false);
const error = ref('');
const search = ref('');
const page = ref(1);
const showModal = ref(false);
const showDelete = ref(false);
const saving = ref(false);
const deleting = ref(false);
const editing = ref(null);
const target = ref(null);
const saveError = ref('');
const form = reactive({});
const formId = 'rm-' + Math.random().toString(36).slice(2, 8);

const filtered = computed(() => {
  const query = search.value.trim();
  if (!query) return items.value;
  // matchesText ignores case and separators, so a license plate is found
  // whether it is typed as "1A-2345", "1a 2345" or "1a2345".
  return items.value.filter((row) => matchesAny(props.searchKeys.map((k) => getByPath(row, k)), query));
});
const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / props.perPage)));
const paged = computed(() => { const s = (page.value - 1) * props.perPage; return filtered.value.slice(s, s + props.perPage); });
watch(search, () => (page.value = 1));

function getByPath(obj, path) { return path.split('.').reduce((o, k) => (o ? o[k] : null), obj); }
function display(row, col) { const v = getByPath(row, col.key); return col.display ? col.display(v, row) : (v === null || v === undefined || v === '' ? '-' : v); }
function badgeTone(v) { return { available: 'green', occupied: 'red', maintenance: 'amber', paid: 'green', unpaid: 'red', partial: 'amber', overdue: 'red', active: 'green', inactive: 'slate', submitted: 'blue', in_progress: 'amber', fixed: 'green', rejected: 'red', completed: 'green', pending: 'amber', failed: 'red', male: 'blue', female: 'violet' }[v] || 'slate'; }

async function load() {
  loading.value = true; error.value = '';
  try { const data = await props.fetchFn(); items.value = data.data || data || []; }
  catch (e) { error.value = e; } finally { loading.value = false; }
}

function openCreate() { editing.value = null; saveError.value = ''; resetForm(); showModal.value = true; }
function openEdit(row) { editing.value = row; saveError.value = ''; resetForm(); props.fields.forEach((f) => (form[f.key] = row[f.key])); showModal.value = true; }
function resetForm() { Object.keys(form).forEach((k) => delete form[k]); props.fields.forEach((f) => (form[f.key] = f.default !== undefined ? f.default : '')); }

async function save() {
  saving.value = true; saveError.value = '';
  try {
    if (editing.value) { await props.updateFn(editing.value.id, { ...form }); toast.success(t('common.updated')); }
    else { await props.createFn({ ...form }); toast.success(t('common.created')); }
    showModal.value = false; await load(); emit('saved');
  } catch (e) { saveError.value = apiError(e); }
  finally { saving.value = false; }
}

function askDelete(row) { target.value = row; showDelete.value = true; }
async function confirmDelete() {
  deleting.value = true;
  try { await props.deleteFn(target.value.id); toast.success(t('common.deleted')); showDelete.value = false; await load(); emit('deleted'); }
  catch (e) { toast.error(apiError(e)); }
  finally { deleting.value = false; }
}

onMounted(load);
defineExpose({ reload: load, items });
</script>