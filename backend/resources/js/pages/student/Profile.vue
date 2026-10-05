<template>
  <div class="space-y-4">
    <AppErrorState v-if="error" :message="error" @retry="load" />
    <AppLoading v-else-if="loading" />
    <template v-else-if="student">
      <div class="card p-4 sm:p-5 text-center">
        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center text-xl font-bold mx-auto">{{ initials(student.full_name) }}</div>
        <h2 class="text-lg font-bold text-slate-800 mt-3">{{ student.full_name }}</h2>
        <p class="text-sm text-slate-400">{{ student.student_id }}</p>
        <div class="flex justify-center gap-2 mt-2">
          <AppBadge :label="student.status" :tone="student.status === 'active' ? 'green' : 'slate'" />
          <AppBadge :label="student.gender" tone="blue" />
        </div>
      </div>

      <AppCard title="Study Information">
        <dl class="divide-y divide-slate-100 -my-1">
          <div v-for="f in studyFields" :key="f.label" class="flex justify-between py-2.5 text-sm"><dt class="text-slate-400">{{ f.label }}</dt><dd class="font-medium text-slate-700 text-right">{{ f.value || '-' }}</dd></div>
        </dl>
      </AppCard>

      <AppCard title="Contact &amp; Emergency">
        <dl class="divide-y divide-slate-100 -my-1">
          <div v-for="f in contactFields" :key="f.label" class="flex justify-between py-2.5 text-sm"><dt class="text-slate-400">{{ f.label }}</dt><dd class="font-medium text-slate-700 text-right">{{ f.value || '-' }}</dd></div>
        </dl>
      </AppCard>

      <AppButton variant="secondary" block @click="logout">Logout</AppButton>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import AppCard from '../../components/ui/AppCard.vue';
import AppBadge from '../../components/ui/AppBadge.vue';
import AppButton from '../../components/ui/AppButton.vue';
import AppLoading from '../../components/ui/AppLoading.vue';
import AppErrorState from '../../components/ui/AppErrorState.vue';
import { dashboardService } from '../../services/dashboardService';
import { useAuthStore } from '../../stores/auth';
import { initials } from '../../utils/format';

const auth = useAuthStore();
const router = useRouter();
const student = ref(null);
const loading = ref(true);
const error = ref('');

const studyFields = computed(() => {
  const s = student.value || {};
  return [
    { label: 'University', value: s.university }, { label: 'Faculty', value: s.faculty },
    { label: 'Major', value: s.major }, { label: 'Year of Study', value: s.year_of_study },
    { label: 'Study Status', value: (s.study_type || '').replace('_', ' + ') },
    { label: 'Workplace', value: s.workplace }, { label: 'Position', value: s.position },
  ];
});
const contactFields = computed(() => {
  const s = student.value || {};
  return [
    { label: 'Email', value: (auth.user && auth.user.email) || (s.user && s.user.email) },
    { label: 'Phone', value: (s.user && s.user.phone) || s.phone },
    { label: 'Emergency Contact', value: s.emergency_contact_name },
    { label: 'Emergency Phone', value: s.emergency_contact_phone },
    { label: 'Check-in', value: s.check_in_date ? new Date(s.check_in_date).toLocaleDateString() : '-' },
  ];
});

async function logout() { await auth.logout(); router.push('/login'); }
async function load() {
  loading.value = true; error.value = '';
  try { const r = await dashboardService.student(); student.value = r.data.student; } catch (e) { error.value = e; } finally { loading.value = false; }
}
onMounted(load);
</script>