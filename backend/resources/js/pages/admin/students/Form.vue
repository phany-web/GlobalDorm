<template>
  <div class="max-w-3xl">
    <AppPageHeader :title="isEdit ? 'Edit Student' : 'Add Student'" subtitle="Student profile and housing details">
      <template #actions><AppButton variant="secondary" to="/admin/students">Back to list</AppButton></template>
    </AppPageHeader>

    <AppErrorState v-if="loadError" @retry="load" />

    <form v-else class="card p-4 sm:p-6 space-y-6" @submit.prevent="save">
      <!-- Login account: the email + password the student signs in with -->
      <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <h3 class="sm:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
          <AppIcon name="CircleUser" :size="11" /> Login Account
        </h3>
        <AppInput v-model="form.name" label="Account Name" hint="Shown as the login name; the full name is used when left empty" />
        <AppInput v-model="form.email" type="email" label="Email" required hint="The student signs in with this address" />
        <AppInput v-model="form.password" type="password" label="Password" :required="!isEdit" :hint="passwordHint" />
        <AppInput v-model="form.phone" label="Phone" />
      </section>

      <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <h3 class="sm:col-span-2 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">
          <AppIcon name="GraduationCap" :size="11" /> Student Profile
        </h3>
        <AppInput v-model="form.full_name" label="Full Name" required />
        <AppInput v-model="form.student_id" label="Student ID" required />
        <AppSelect v-model="form.gender" label="Gender" :options="genders" />
        <AppInput v-model="form.date_of_birth" type="date" label="Date of Birth" />
        <AppInput v-model="form.university" label="University" />
        <AppInput v-model="form.faculty" label="Faculty" />
        <AppInput v-model="form.major" label="Major" />
        <AppInput v-model="form.year_of_study" label="Year of Study" />
        <AppSelect v-model="form.study_type" label="Study Status" :options="studyTypes" />
        <AppInput v-model="form.workplace" label="Workplace" />
        <AppInput v-model="form.position" label="Position" />
        <div>
          <AppSelect v-model="form.bed_id" label="Bed Assignment" :options="bedOptions" placeholder="Not assigned" />
          <p class="mt-1.5 text-xs text-slate-400">{{ $t('students.bedHint') }}</p>
        </div>
        <AppInput v-model="form.emergency_contact_name" label="Emergency Contact" />
        <AppInput v-model="form.emergency_contact_phone" label="Emergency Phone" />
      </section>

      <p v-if="saveError" class="text-rose-600 text-sm">{{ saveError }}</p>
      <div class="flex justify-end gap-2">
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
import AppIcon from '../../../components/common/AppIcon.vue';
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
const beds = ref([]);
const genders = [{ value: 'male', label: 'Male' }, { value: 'female', label: 'Female' }];
const studyTypes = STUDY_TYPES;

const form = reactive({
  name: '', email: '', password: '', phone: '',
  full_name: '', student_id: '', gender: 'male', date_of_birth: '',
  university: '', faculty: '', major: '', year_of_study: '', study_type: 'study',
  workplace: '', position: '', bed_id: '', emergency_contact_name: '', emergency_contact_phone: '',
});

const passwordHint = computed(() => (isEdit.value
  ? 'Leave it empty to keep the current password'
  : 'At least 6 characters; the student signs in with it'));

/**
 * Only beds that suit the student are offered: the floor has to match their
 * gender and a bed somebody already lives in cannot be picked. The student's
 * own bed stays in the list while editing.
 */
const bedOptions = computed(() => beds.value
  .filter((b) => !form.gender || (b.room && b.room.floor && b.room.floor.gender === form.gender))
  .filter((b) => b.status !== 'occupied' || String(b.id) === String(form.bed_id))
  .map((b) => ({ value: b.id, label: bedLabel(b) })));

function bedLabel(bed) {
  const floor = bed.room && bed.room.floor ? bed.room.floor.name : '';
  const room = bed.room ? 'Room ' + bed.room.room_number : '';
  return [floor, room, 'Bed ' + bed.bed_number].filter(Boolean).join(' - ');
}

async function load() {
  loadError.value = '';
  try {
    const r = await dormitoryService.beds.list();
    const d = r.data;
    beds.value = d.data || d;

    if (isEdit.value) {
      const s = await studentService.show(route.params.id);
      const data = s.data.data || s.data;
      Object.keys(form).forEach((k) => {
        if (data[k] === undefined || data[k] === null) return;
        // A date input only understands yyyy-mm-dd.
        form[k] = k === 'date_of_birth' ? String(data[k]).slice(0, 10) : data[k];
      });
      // The password is never sent back, so it starts empty on purpose.
      form.password = '';
    }
  } catch (e) { loadError.value = e; }
}

function validate() {
  if (!form.full_name) return 'The full name is required';
  if (!form.student_id) return 'The student ID is required';
  if (!form.email) return 'An email address is required to sign in';
  if ((!isEdit.value || form.password) && (form.password || '').length < 6) {
    return 'The password must be at least 6 characters';
  }
  return '';
}

async function save() {
  const problem = validate();
  if (problem) { saveError.value = problem; return; }

  saving.value = true; saveError.value = '';
  try {
    const payload = { ...form };
    // Everyone signs in, so the account name falls back to the full name.
    if (!payload.name) payload.name = payload.full_name;
    if (!payload.bed_id) payload.bed_id = null;
    // A blank password on the edit form keeps the current one.
    if (!payload.password) delete payload.password;
    if (!payload.date_of_birth) delete payload.date_of_birth;
    if (isEdit.value) { await studentService.update(route.params.id, payload); toast.success('Student updated'); }
    else { await studentService.create(payload); toast.success('Student created'); }
    router.push('/admin/students');
  } catch (e) { saveError.value = apiError(e); }
  finally { saving.value = false; }
}

onMounted(load);
</script>