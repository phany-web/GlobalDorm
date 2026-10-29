<template>
    <div class="card card-sheen overflow-hidden">
        <!-- 2026 Full Option Table Toolbar -->
        <div
            v-if="title || showSearch || $slots.filters || $slots.toolbar || exportable || densityToggle"
            class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100/90 px-4 py-3 sm:px-5 sm:py-3.5 dark:border-white/[0.06] bg-slate-50/40 dark:bg-white/[0.015]"
        >
            <!-- Left: Title, Counter & Filters -->
            <div class="flex flex-wrap items-center gap-3 mr-auto min-w-0">
                <div v-if="title" class="min-w-0">
                    <div class="flex items-center gap-2">
                        <p class="truncate text-[15px] font-bold tracking-tight text-slate-900 dark:text-white">{{ tc(title) }}</p>
                        <span class="badge badge-slate text-[10px] font-bold">
                            {{ number(total) }} {{ tc(number(total) === 1 ? singular : plural) }}
                        </span>
                    </div>
                </div>

                <slot name="filters" />
            </div>

            <!-- Right: Search Bar & Utility Actions -->
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <!-- Search Input with Clear Button -->
                <div v-if="showSearch" class="relative flex-1 sm:w-64">
                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchProxy"
                        type="search"
                        class="input py-2 pl-9 pr-8 text-xs sm:text-sm rounded-xl bg-white dark:bg-white/5 border-slate-200/80 dark:border-white/10"
                        :placeholder="tc(searchPlaceholder)"
                        :aria-label="tc(searchPlaceholder)"
                    />
                    <button
                        v-if="searchProxy"
                        type="button"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-0.5 rounded-full"
                        @click="searchProxy = ''"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                </div>

                <!-- Density Toggle Button -->
                <button
                    v-if="densityToggle"
                    type="button"
                    class="btn btn-secondary btn-sm h-9 px-2.5 rounded-xl text-slate-600 dark:text-slate-300"
                    :title="density === 'compact' ? t('table.toComfortable') : t('table.toCompact')"
                    @click="toggleDensity"
                >
                    <component :is="density === 'compact' ? Rows4 : Rows3" class="h-4 w-4" />
                    <span class="hidden md:inline text-xs font-semibold">{{ density === 'compact' ? t('table.compact') : t('table.normal') }}</span>
                </button>

                <!-- Export Excel Button -->
                <button
                    v-if="exportable && total > 0"
                    type="button"
                    class="btn btn-secondary btn-sm h-9 px-2.5 rounded-xl text-slate-700 dark:text-slate-200"
                    :title="t('table.exportHint')"
                    @click="exportExcel"
                >
                    <FileSpreadsheet class="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                    <span class="hidden md:inline text-xs font-semibold">{{ t('table.exportExcel') }}</span>
                </button>

                <slot name="toolbar" />
            </div>
        </div>

        <!-- 2026 Batch Selection Bar -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="-translate-y-2 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="-translate-y-2 opacity-0"
        >
            <div
                v-if="selectable && selectedKeys.length > 0"
                class="flex flex-wrap items-center justify-between gap-3 bg-brand-50/90 dark:bg-brand-950/40 border-b border-brand-200/80 dark:border-brand-500/20 px-4 py-2.5 sm:px-5 text-xs text-brand-900 dark:text-brand-200"
            >
                <div class="flex items-center gap-2">
                    <span class="font-bold tabular-nums">{{ selectedKeys.length }}</span>
                    <span>{{ t('table.selectedOf', { total }) }}</span>
                    <button
                        type="button"
                        class="text-brand-600 dark:text-brand-400 font-semibold underline underline-offset-2 hover:opacity-80 ml-2"
                        @click="selectAllFiltered"
                    >
                        {{ t('table.selectAll', { total }) }}
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <slot name="batch-actions" :selected="selectedRows" :clear="clearSelection" />

                    <button
                        type="button"
                        class="btn btn-secondary btn-sm h-7 px-2 text-[11px] rounded-lg"
                        :title="t('table.exportSelectedHint')"
                        @click="exportSelectedExcel"
                    >
                        <FileSpreadsheet class="h-3 w-3 text-emerald-600 dark:text-emerald-400" />
                        <span>{{ t('table.exportSelected', { count: selectedKeys.length }) }}</span>
                    </button>

                    <button
                        type="button"
                        class="btn btn-ghost btn-sm h-7 px-2 text-[11px] rounded-lg text-slate-500 hover:text-slate-800 dark:hover:text-white"
                        @click="clearSelection"
                    >
                        {{ t('table.clear') }}
                    </button>
                </div>
            </div>
        </Transition>

        <!-- The Table View -->
        <div class="scrollbar-thin overflow-x-auto">
            <table class="table" :class="{ 'table-compact': density === 'compact', 'table-striped': striped }">
                <thead>
                    <tr>
                        <!-- Select All Checkbox -->
                        <th v-if="selectable" class="w-10 px-4 text-center">
                            <input
                                type="checkbox"
                                class="table-checkbox"
                                :checked="isAllPageSelected"
                                :indeterminate.prop="isPageIndeterminate"
                                aria-label="Select all rows on this page"
                                @change="toggleSelectAllPage"
                            />
                        </th>

                        <!-- Column Headers -->
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            :class="[
                                column.class,
                                isActionCol(column) ? 'sticky-col-right' : ''
                            ]"
                            :style="column.width ? { width: column.width, minWidth: column.width } : null"
                        >
                            <button
                                v-if="column.sortable !== false"
                                type="button"
                                class="table-sort group"
                                @click="table.toggleSort(column.key)"
                            >
                                <span class="group-hover:text-slate-900 dark:group-hover:text-white transition-colors">
                                    {{ tc(column.label) || (isActionCol(column) ? t('table.actions') : '') }}
                                </span>
                                <span class="inline-flex items-center justify-center h-4 w-4">
                                    <ArrowUpDown
                                        v-if="!table.directionFor(column.key)"
                                        class="h-3 w-3 text-slate-300 dark:text-slate-600 transition-opacity group-hover:text-slate-500"
                                    />
                                    <ArrowUp
                                        v-else-if="table.directionFor(column.key) === 'asc'"
                                        class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400 font-bold"
                                    />
                                    <ArrowDown
                                        v-else
                                        class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400 font-bold"
                                    />
                                </span>
                            </button>
                            <span v-else>{{ tc(column.label) || (isActionCol(column) ? t('table.actions') : '') }}</span>
                        </th>
                    </tr>
                </thead>

                <tbody>
                    <!-- While the API is answering -->
                    <tr v-if="loading" v-for="skeleton in skeletonRows" :key="`skeleton-${skeleton}`">
                        <td v-if="selectable" class="w-10 px-4 text-center">
                            <span class="skeleton block h-4 w-4 rounded-md mx-auto" />
                        </td>
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            :class="[
                                column.class,
                                isActionCol(column) ? 'sticky-col-right' : ''
                            ]"
                            :style="column.width ? { width: column.width, minWidth: column.width } : null"
                        >
                            <span class="skeleton block h-4 w-full max-w-32" />
                        </td>
                    </tr>

                    <!-- Empty state -->
                    <tr v-else-if="!rows.length">
                        <td :colspan="columns.length + (selectable ? 1 : 0)">
                            <AppEmpty :title="emptyTitle" :message="emptyMessage" :icon="emptyIcon">
                                <template #action>
                                    <slot name="empty-action" />
                                </template>
                            </AppEmpty>
                        </td>
                    </tr>

                    <!-- Real Data Rows -->
                    <tr
                        v-else
                        v-for="(row, index) in rows"
                        :key="keyFor(row, index)"
                        :class="{ 'row-selected': isSelected(row, index) }"
                    >
                        <!-- Row Checkbox -->
                        <td v-if="selectable" class="w-10 px-4 text-center">
                            <input
                                type="checkbox"
                                class="table-checkbox"
                                :checked="isSelected(row, index)"
                                @change="toggleRowSelection(row, index)"
                            />
                        </td>

                        <!-- Cells -->
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            :class="[
                                column.class,
                                isActionCol(column) ? 'sticky-col-right' : ''
                            ]"
                            :style="column.width ? { width: column.width, minWidth: column.width } : null"
                        >
                            <slot
                                v-if="$slots[`cell-${column.key}`]"
                                :name="`cell-${column.key}`"
                                :row="row"
                                :value="valueFor(row, column)"
                            />
                            <span v-else>{{ valueFor(row, column) }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 2026 Full Option Pagination -->
        <AppPagination
            :page="page"
            :page-count="pageCount"
            :total="total"
            :range="range"
            :per-page="perPage"
            :per-page-options="perPageOptions"
            @update:page="(next) => (table.page.value = next)"
            @update:per-page="(next) => (table.perPage.value = next)"
        />
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import * as XLSX from 'xlsx';
import { ArrowDown, ArrowUp, ArrowUpDown, FileSpreadsheet, Rows3, Rows4, Search, X } from '@lucide/vue';

/*
| 2026 Full Option Table:
| - Complete sorting, searching & per-page controls
| - Density toggle (Compact / Normal)
| - CSV data export (all or filtered or selected)
| - Checkbox batch selection with interactive action banner
| - Frosted acrylic header with sticky scroll
*/
const props = defineProps({
    columns: { type: Array, required: true },
    table: { type: Object, required: true },
    title: { type: String, default: '' },
    singular: { type: String, default: 'record' },
    plural: { type: String, default: 'records' },
    loading: { type: Boolean, default: false },
    showSearch: { type: Boolean, default: true },
    searchPlaceholder: { type: String, default: 'Search…' },
    emptyTitle: { type: String, default: 'Nothing here yet' },
    emptyMessage: { type: String, default: '' },
    emptyIcon: { type: [Object, Function], default: undefined },
    /** Which field names a row - a key, or a function of the row. */
    rowKey: { type: [String, Function], default: 'id' },
    selectable: { type: Boolean, default: false },
    exportable: { type: Boolean, default: true },
    densityToggle: { type: Boolean, default: true },
    striped: { type: Boolean, default: false },
    perPageOptions: { type: Array, default: () => [10, 25, 50, 100, 250, 500] },
});

const emit = defineEmits(['selection-change']);

const { number } = useFormat();
/* Titles, column labels and the empty state all arrive as English props. */
const { t, tc } = useLocale();

const density = ref('normal'); // 'normal' | 'compact'
function toggleDensity() {
    density.value = density.value === 'compact' ? 'normal' : 'compact';
}

const rows = computed(() => props.table.paged.value || []);
const total = computed(() => props.table.total.value || 0);
const page = computed(() => props.table.page.value || 1);
const pageCount = computed(() => props.table.pageCount.value || 1);
const range = computed(() => props.table.range.value || { from: 0, to: 0 });
const perPage = computed(() => props.table.perPage?.value || 10);

/** The search box is bound through a computed, never straight to a ref. */
const searchProxy = computed({
    get: () => props.table.search?.value || '',
    set: (value) => {
        if (props.table.search) props.table.search.value = value;
    },
});

/** Grey rows for skeleton loading */
const skeletonRows = computed(() => Math.min(props.table.perPage?.value || 6, 8));

function keyFor(row, index) {
    return typeof props.rowKey === 'function' ? props.rowKey(row) : (row?.[props.rowKey] ?? index);
}

/** 'student.full_name' walks into the row; a `format` column may draw it itself. */
function valueFor(row, column) {
    const raw = String(column.key)
        .split('.')
        .reduce((value, part) => (value === null || value === undefined ? value : value[part]), row);

    if (typeof column.format === 'function') return column.format(raw, row);
    if (raw === null || raw === undefined || raw === '') return '—';
    if (typeof raw === 'boolean') return raw ? t('table.yes') : t('table.no');

    return raw;
}

/* ------------------------------------------------------------- Selection */
const selectedKeys = ref([]);

function isSelected(row, index) {
    const k = keyFor(row, index);
    return selectedKeys.value.includes(k);
}

function toggleRowSelection(row, index) {
    const k = keyFor(row, index);
    const idx = selectedKeys.value.indexOf(k);
    if (idx >= 0) {
        selectedKeys.value.splice(idx, 1);
    } else {
        selectedKeys.value.push(k);
    }
    emit('selection-change', selectedRows.value);
}

const selectedRows = computed(() => {
    const all = props.table.filtered?.value || props.table.rows?.value || [];
    return all.filter((r, idx) => selectedKeys.value.includes(keyFor(r, idx)));
});

const isAllPageSelected = computed(() => {
    if (!rows.value.length) return false;
    return rows.value.every((r, idx) => selectedKeys.value.includes(keyFor(r, idx)));
});

const isPageIndeterminate = computed(() => {
    if (!rows.value.length) return false;
    const count = rows.value.filter((r, idx) => selectedKeys.value.includes(keyFor(r, idx))).length;
    return count > 0 && count < rows.value.length;
});

function toggleSelectAllPage() {
    if (isAllPageSelected.value) {
        // Deselect all on current page
        const pageKeys = rows.value.map((r, idx) => keyFor(r, idx));
        selectedKeys.value = selectedKeys.value.filter((k) => !pageKeys.includes(k));
    } else {
        // Select all on current page
        rows.value.forEach((r, idx) => {
            const k = keyFor(r, idx);
            if (!selectedKeys.value.includes(k)) selectedKeys.value.push(k);
        });
    }
    emit('selection-change', selectedRows.value);
}

function selectAllFiltered() {
    const all = props.table.filtered?.value || props.table.rows?.value || [];
    selectedKeys.value = all.map((r, idx) => keyFor(r, idx));
    emit('selection-change', selectedRows.value);
}

function clearSelection() {
    selectedKeys.value = [];
    emit('selection-change', []);
}

function isActionCol(column) {
    return column.key === 'actions' || column.sticky === 'right';
}

/* ---------------------------------------------------------- Export to Excel */
function exportExcel() {
    const list = props.table.filtered?.value || props.table.rows?.value || rows.value;
    downloadExcel(list, 'all');
}

function exportSelectedExcel() {
    downloadExcel(selectedRows.value, 'selected');
}

/** Backward compatibility alias */
function exportCsv() {
    exportExcel();
}

function exportSelectedCsv() {
    exportSelectedExcel();
}

function downloadExcel(data, tag) {
    if (!data || !data.length) return;

    // Filter out interactive actions column from the exported spreadsheet
    const exportColumns = props.columns.filter((c) => c.key !== 'actions' && c.export !== false);

    const sheetData = data.map((row) => {
        const item = {};
        for (const col of exportColumns) {
            const header = col.label || col.key;
            const val = valueFor(row, col);
            item[header] = val === null || val === undefined ? '' : val;
        }
        return item;
    });

    const worksheet = XLSX.utils.json_to_sheet(sheetData);

    // Compute column widths with padding for optimal Excel presentation
    const colWidths = exportColumns.map((col) => {
        const header = col.label || col.key;
        let maxLen = header.length;
        for (const row of sheetData) {
            const valStr = String(row[header] ?? '');
            if (valStr.length > maxLen) maxLen = Math.min(valStr.length, 45);
        }
        return { wch: Math.max(maxLen + 3, 12) };
    });
    worksheet['!cols'] = colWidths;

    const workbook = XLSX.utils.book_new();
    const sheetTitle = (props.title || 'Data').slice(0, 31);
    XLSX.utils.book_append_sheet(workbook, worksheet, sheetTitle);

    const filename = `${(props.title || 'export').toLowerCase().replace(/\s+/g, '_')}_${tag}_${new Date().toISOString().slice(0, 10)}.xlsx`;
    XLSX.writeFile(workbook, filename);
}
</script>
