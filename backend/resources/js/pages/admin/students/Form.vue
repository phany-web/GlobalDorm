<template>
  <div class="max-w-3xl">
    <AppPageHeader :title="isEdit ? 'Edit Student' : 'Add Student'" subtitle="Student profile and housing details">
      <template #actions><AppButton variant="secondary" to="/admin/students">Back to list</AppButton></template>
    </AppPageHeader>

    <AppErrorState v-if="loadError" @retry="load" />

    <form v-else class="card p-6" @submit.prevent="save">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <AppInput v-model="form.full_name" label="Full Name" required />
        <AppInput v-model="form.student_id" label="Student ID" required />
        <AppInput v-model="form.email" type="email" label="Email" />
        <AppInput v-model="form.phone" label="Phone" />
        <AppSelect v-model="form.gender" label="Gender" :options="genders" />
        <AppInput v-model="form.dob" type="date" label="Date of Birth" />
        <AppInput v-model="form.university" label="University" />
        <AppInput v-model="form.faculty" label="Faculty" />
        <AppInput v-model="form.major" label="Major" />
        <AppInput v-model="form.year_of_study" label="Year of Study" />
        <AppSelect v-model="form.study_type" label="Study Status" :options="studyTypes" />
        <AppInput v-model="form.workplace" label="Workplace" />
        <AppInput v-model="form.position" label="Position" />
        <AppSelect v-model="form.bed_id" label="Bed Assignment" :options="bedOptions" placeholder="Not assigned" />
        <AppInput v-model="form.emergency_contact_name" label="Emergency Contact" />
        <AppInput v-model="form.emergency_contact_phone" label="Emergency Phone" />
      </div>
      <p v-if="saveError" class="text-rose-600 text-sm mt-4">{{ saveError }}</p>
      <div class="flex justify-end gap-2 mt-6">
        <AppButton variant="secondary" to="/admin/students">Cancel</AppButton>
        <AppButton native-type="submit" :loading="saving">{{ isEdit ? 'Save Changes' : 'Create Student' }}</AppButton>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppInput from '../../../components/ui/AppInput.vue';
import AppSelect from '../../../components/ui/AppSelect.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { studentService } from '../../../services/studentService';
import { dormitoryService } from '../../../services/dormitoryService';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';
import { STUDY_TYPES } from '../../../types/student';

const route = useRoute();
const router = useRouter();
const toast = useToast();
const isEdit = computed(() => !!route.params.id);
const saving = ref(false);
const loadError = ref('');
const saveError = ref('');
const bedOptions = ref([]);
const genders = [{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }];
const studyTypes = STUDY_TYPES;

const form = reactive({
  full_name: '', student_id: '', email: '', phone: '', gender: 'male', dob: '',
  university: '', faculty: '', major: '', year_of_study: '', study_type: 'study',
  workplace: '', position: '', bed_id: '', emergency_contact_name: '', emergency_contact_phone: '',
});

async function load() {
  loadError.value = '';
  try {
    const r = await dormitoryService.beds.list();
    const d = r.data;
    bedOptions.value = (d.data || d).map((b) => ({ value: b.id, label: b.code + ' (' + b.status + ')' }));
    if (isEdit.value) {
      const s = await studentService.show(route.params.id);
      const data = s.data.data || s.data;
      Object.keys(form).forEach((k) => { if (data[k] !== undefined && data[k] !== null) form[k] = data[k]; });
    }
  } catch (e) { loadError.value = e; }
}

async function save() {
  saving.value = true; saveError.value = '';
  try {
    const payload = { ...form };
    if (!payload.bed_id) payload.bed_id = null;
    if (isEdit.value) { await studentService.update(route.params.id, payload); toast.success('Student updated'); }
    else { await studentService.create(payload); toast.success('Student created'); }
    router.push('/admin/students');
  } catch (e) { saveError.value = apiError(e); }
  finally { saving.value = false; }
}

onMounted(load);
</script>