<template>
  <div class="card overflow-hidden">
    <div class="card-header flex-wrap gap-3">
      <div>
        <h3 class="card-title">{{ $t('dashboard.studentDetails') }}</h3>
        <p class="mt-0.5 text-xs text-slate-400">{{ filtered.length }}</p>
      </div>
      <div class="relative w-full max-w-[220px]">
        <AppIcon name="Search" :size="14" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
        <input v-model="search" class="input py-1.5 pl-9 text-xs" :placeholder="$t('dashboard.searchStudents')" />
      </div>
    </div>

    <div v-if="filtered.length" class="overflow-x-auto">
      <table class="table">
        <thead>
          <tr>
            <th>{{ $t('dashboard.name') }}</th>
            <th class="hidden md:table-cell">{{ $t('dashboard.studentId') }}</th>
            <th class="hidden lg:table-cell">{{ $t('dashboard.age') }}</th>
            <th>{{ $t('auth.gender') }}</th>
            <th>{{ $t('dashboard.room') }}</th>
            <th class="hidden lg:table-cell">{{ $t('auth.vehiclePlate') }}</th>
            <th class="text-right">{{ $t('dashboard.unpaid') }}</th>
            <th>{{ $t('common.status') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="s in filtered" :key="s.id">
            <td>
              <div class="flex items-center gap-2.5">
                <img
                  v-if="s.user && s.user.photo"
                  :src="s.user.photo"
                  class="h-8 w-8 flex-shrink-0 rounded-full object-cover"
                  alt=""
                />
                <div v-else class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-indigo-100 text-[11px] font-bold text-indigo-700">
                  {{ initials(s.full_name) }}
                </div>
                <div class="min-w-0">
                  <div class="truncate font-medium text-slate-700">{{ s.full_name }}</div>
                  <div class="truncate text-[11px] text-slate-400">{{ s.user && s.user.email }}</div>
                </div>
              </div>
            </td>
            <td class="hidden md:table-cell">{{ s.student_id }}</td>
            <td class="hidden lg:table-cell">{{ s.age === null || s.age === undefined ? '-' : s.age }}</td>
            <td><AppBadge :label="$t('auth.' + s.gender, s.gender)" :tone="s.gender === 'female' ? 'violet' : 'blue'" /></td>
            <td>{{ roomLabel(s) }}</td>
            <td class="hidden lg:table-cell">
              <span v-if="s.vehicle_plate" class="font-mono text-xs text-slate-600">{{ s.vehicle_plate }}</span>
              <span v-else class="text-slate-300">-</span>
            </td>
            <td class="text-right">
              <span v-if="s.unpaid_bills_count" class="font-semibold text-rose-600">{{ s.unpaid_bills_count }}</span>
              <span v-else class="text-slate-300">0</span>
            </td>
            <td>
              <AppBadge :label="$t('status.' + s.status, s.status)" :tone="s.status === 'active' ? 'green' : 'slate'" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <AppEmptyState v-else :title="$t('dashboard.noStudents')" />
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import AppIcon from '../common/AppIcon.vue';
import AppBadge from '../ui/AppBadge.vue';
import AppEmptyState from '../ui/AppEmptyState.vue';
import { initials } from '../../utils/format';
import { matchesAny } from '../../utils/search';

const props = defineProps({
  students: { type: Array, default: () => [] },
});

const search = ref('');

const filtered = computed(() => {
  const query = search.value.trim();
  if (!query) return props.students;

  return props.students.filter((s) =>
    matchesAny(
      [
        s.full_name, s.student_id, s.university, s.major, s.workplace,
        // find a student by the plate or model of their motorbike / bicycle
        s.vehicle_plate, s.vehicle_model,
        s.user && s.user.email, s.user && s.user.phone,
      ],
      query,
    ),
  );
});

function roomLabel(student) {
  const bed = student.bed;
  if (!bed || !bed.room) return '-';
  return bed.room.room_number + ' / ' + bed.bed_number;
}
</script>
