<template>
  <div class="card overflow-hidden">
    <div class="overflow-x-auto">
      <table class="table">
        <thead>
          <tr>
            <th v-for="col in columns" :key="col.key" :class="col.align === 'right' ? 'text-right' : ''">{{ col.label }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(row, i) in rows" :key="row.id != null ? row.id : i">
            <td v-for="col in columns" :key="col.key" :class="col.align === 'right' ? 'text-right' : ''">
              <slot :name="'cell-' + col.key" :row="row" :value="row[col.key]">{{ row[col.key] }}</slot>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-if="loading" class="p-8"><AppSkeleton :rows="4" /></div>
    <AppEmptyState v-else-if="!rows.length" :title="emptyTitle" :description="emptyText">
      <template #action><slot name="empty-action" /></template>
    </AppEmptyState>
  </div>
</template>

<script setup>
import AppSkeleton from '../ui/AppSkeleton.vue';
import AppEmptyState from '../ui/AppEmptyState.vue';

defineProps({
  columns: { type: Array, required: true },
  rows: { type: Array, default: () => [] },
  loading: Boolean,
  emptyTitle: { type: String, default: 'No records found' },
  emptyText: { type: String, default: '' },
});
</script>