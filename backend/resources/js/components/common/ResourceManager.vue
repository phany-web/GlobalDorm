<template>
  <div>
    <AppPageHeader :title="title" :subtitle="subtitle">
      <template #actions>
        <AppButton v-if="!readOnly" @click="openCreate"><AppIcon name="Plus" :size="16" /> {{ createLabel }}</AppButton>
        <slot name="header-actions" />
      </template>
    </AppPageHeader>

    <!-- Search + filters: stacked on a phone, one row from sm up -->
    <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center">
      <div class="relative w-full sm:max-w-xs sm:flex-1 sm:min-w-[180px]">
        <AppIcon name="Search" :size="16" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="search" class="input pl-9" :placeholder="$t('common.search')" />
      </div>
      <slot name="filters" />
    </div>

    <AppErrorState v-if="error" @retry="load" />

    <div v-else class="card overflow-hidden">
      <!-- Phones: one card per row, so nothing has to be pushed sideways -->
      <div v-if="paged.length && !loading" class="divide-y divide-slate-100 sm:hidden">
        <div v-for="(row, i) in paged" :key="row.id != null ? row.id : i" class="p-4">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="min-w-0 text-sm font-semibold text-slate-800">
                <slot :name="'cell-' + columns[0].key" :row="row" :value="row[columns[0].key]">
                  <span class="block truncate">{{ display(row, columns[0]) }}</span>
                </slot>
              </div>
              <div v-if="columns[1]" class="mt-0.5 min-w-0 text-xs text-slate-400">
                <slot :name="'cell-' + columns[1].key" :row="row" :value="row[columns[1].key]">
                  <span class="block truncate">{{ display(row, columns[1]) }}</span>
                </slot>
              </div>
            </div>
            <span v-if="statusColumn" class="shrink-0">
              <slot :name="'cell-' + statusColumn.key" :row="row" :value="row[statusColumn.key]">
                <AppBadge :tone="badgeTone(row[statusColumn.key])" :label="String(row[statusColumn.key] || '-').replace('_', ' ')" />
              </slot>
            </span>
          </div>

          <dl v-if="detailColumns.length" class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2">
            <div v-for="col in detailColumns" :key="col.key" class="min-w-0">
              <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ col.label }}</dt>
              <dd class="min-w-0 text-[13px] text-slate-700 dark:text-slate-200">
                <slot :name="'cell-' + col.key" :row="row" :value="row[col.key]">
                  <span v-if="col.type === 'money'" class="block truncate font-semibold">{{ formatMoney(row[col.key]) }}</span>
                  <span v-else-if="col.type === 'date'" class="block truncate">{{ formatDate(row[col.key]) }}</span>
                  <span v-else class="block truncate">{{ display(row, col) }}</span>
                </slot>
              </dd>
            </div>
          </dl>

          <div v-if="!readOnly" class="mt-3 flex gap-2">
            <button v-if="hasShow" class="btn btn-secondary btn-sm flex-1" @click="$emit('show', row)">
              <AppIcon name="Eye" :size="14" /> {{ $t('common.view', 'View') }}
            </button>
            <button class="btn btn-secondary btn-sm flex-1" @click="openEdit(row)">
              <AppIcon name="Pencil" :size="14" /> {{ $t('common.edit') }}
            </button>
            <button class="btn btn-ghost btn-sm text-rose-600" :aria-label="$t('common.delete')" @click="askDelete(row)">
              <AppIcon name="Trash2" :size="15" />
            </button>
          </div>
        </div>
      </div>

      <!-- Tablet and up: the table, unchanged -->
      <div class="table-wrap hidden sm:block">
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
      <div v-else class="px-4 pb-4 sm:px-5">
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
            <p v-if="f.hint" class="text-xs text-slate-400 mt-1.5">{{ f.hint }}</p>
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
  // Optional extra predicate for a filter control the page renders in the
  // `filters` slot (e.g. show only the women's rooms).
  filterFn: { type: Function, default: null },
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
  const rows = props.filterFn ? items.value.filter(props.filterFn) : items.value;
  const query = search.value.trim();
  if (!query) return rows;
  // matchesText ignores case and separators, so a license plate is found
  // whether it is typed as "1A-2345", "1a 2345" or "1a2345".
  return rows.filter((row) => matchesAny(props.searchKeys.map((k) => getByPath(row, k)), query));
});
// Mobile cards: the first two columns become the title/subtitle, the badge
// column sits at the top right, and the rest become label/value pairs.
const statusColumn = computed(() => props.columns.find((col) => col.type === 'badge') || null);
const detailColumns = computed(() => props.columns.slice(2).filter((col) => col !== statusColumn.value));

const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / props.perPage)));
const paged = computed(() => { const s = (page.value - 1) * props.perPage; return filtered.value.slice(s, s + props.perPage); });
watch(search, () => (page.value = 1));
// A filter that shortens the list must never leave the user on an empty page.
watch(filtered, () => { if (page.value > lastPage.value) page.value = 1; });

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