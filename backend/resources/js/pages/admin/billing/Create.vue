<template>
  <div class="max-w-3xl">
    <AppPageHeader title="Create Invoice" subtitle="Generate a monthly bill for a student">
      <template #actions><AppButton variant="secondary" to="/admin/billing">Back</AppButton></template>
    </AppPageHeader>
    <form class="card p-6" @submit.prevent="save">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <AppSelect v-model="form.student_id" label="Student" :options="studentOptions" placeholder="Select student" required />
        <AppInput v-model="form.bill_number" label="Invoice Number" required />
        <AppSelect v-model="form.month" label="Month" :options="monthOptions" />
        <AppInput v-model="form.year" type="number" label="Year" />
        <AppInput v-model="form.due_date" type="date" label="Due Date" />
        <AppInput v-model="form.monthly_rent" type="number" step="0.01" label="Monthly Rent (USD)" />
        <AppInput v-model="form.electricity" type="number" step="0.01" label="Electricity (USD)" />
        <AppInput v-model="form.water" type="number" step="0.01" label="Water (USD)" />
        <AppInput v-model="form.internet" type="number" step="0.01" label="Internet (USD)" />
        <AppInput v-model="form.cleaning_fee" type="number" step="0.01" label="Cleaning Fee (USD)" />
        <AppInput v-model="form.other_charges" type="number" step="0.01" label="Other Charges (USD)" />
        <AppInput v-model="form.discounts" type="number" step="0.01" label="Discounts (USD)" />
        <AppInput v-model="form.late_fees" type="number" step="0.01" label="Late Fees (USD)" />
        <AppInput v-model="form.previous_balance" type="number" step="0.01" label="Previous Balance (USD)" />
      </div>
      <div class="mt-5 p-4 bg-slate-50 rounded-xl flex items-center justify-between">
        <span class="text-sm text-slate-500">Total Due</span>
        <span class="text-xl font-bold text-slate-800">{{ formatMoney(total) }}</span>
      </div>
      <p v-if="saveError" class="text-rose-600 text-sm mt-4">{{ saveError }}</p>
      <div class="flex justify-end gap-2 mt-6">
        <AppButton variant="secondary" to="/admin/billing">Cancel</AppButton>
        <AppButton native-type="submit" :loading="saving">Create Invoice</AppButton>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppInput from '../../../components/ui/AppInput.vue';
import AppSelect from '../../../components/ui/AppSelect.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import { billingService } from '../../../services/billingService';
import { studentService } from '../../../services/studentService';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';
import { formatMoney } from '../../../utils/format';

const router = useRouter();
const toast = useToast();
const saving = ref(false);
const saveError = ref('');
const studentOptions = ref([]);
const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
const monthOptions = months.map((m) => ({ value: m, label: m }));
const now = new Date();

const form = reactive({
  student_id: '', bill_number: 'INV-' + Date.now(), month: months[now.getMonth()], year: now.getFullYear(),
  due_date: '', monthly_rent: 70, electricity: 5, water: 2, internet: 3, cleaning_fee: 0,
  other_charges: 0, discounts: 0, late_fees: 0, previous_balance: 0,
});

const total = computed(() => {
  const n = (v) => parseFloat(v) || 0;
  return n(form.monthly_rent) + n(form.electricity) + n(form.water) + n(form.internet) + n(form.cleaning_fee) + n(form.other_charges) + n(form.late_fees) + n(form.previous_balance) - n(form.discounts);
});

async function save() {
  saving.value = true; saveError.value = '';
  try {
    await billingService.create({ ...form, total_due: total.value, remaining_balance: total.value });
    toast.success('Invoice created');
    router.push('/admin/billing');
  } catch (e) { saveError.value = apiError(e); } finally { saving.value = false; }
}

onMounted(async () => { const r = await studentService.list(); const d = r.data; studentOptions.value = (d.data || d).map((s) => ({ value: s.id, label: s.full_name + ' (' + s.student_id + ')' })); });
</script>