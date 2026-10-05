<template>
  <div class="max-w-3xl">
    <AppPageHeader title="Settings" subtitle="General, currency, billing and system preferences" />

    <AppErrorState v-if="error" @retry="load" />
    <AppLoading v-else-if="loading" />

    <div v-else class="space-y-5">
      <AppCard title="General Settings">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <AppInput v-model="model.dorm_name" label="Dormitory Name" />
          <AppSelect v-model="model.currency" label="Default Currency" :options="currencyOptions" />
        </div>
      </AppCard>

      <AppCard title="Billing Settings">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <AppInput v-model="model.khr_exchange_rate" type="number" label="KHR Exchange Rate (per 1 USD)" hint="Default 4100 KHR" />
          <AppInput v-model="model.room_rate_solo" type="number" step="0.01" label="Room Rate - Private Room (USD)" hint="A room that holds one bed: its occupant pays this in full. One student alone in a shared room pays the shared rate instead" />
          <AppInput v-model="model.room_rate_shared" type="number" step="0.01" label="Room Rate - Shared (USD per person)" hint="Per person in a shared room, including when only one of its beds is taken" />
          <AppInput v-model="model.water_rate" type="number" step="0.01" label="Water Fee (USD per person)" />
          <AppInput v-model="model.electricity_rate" type="number" step="0.01" label="Electricity Rate (USD/unit)" hint="Room reading x this rate, then split between the occupants" />
          <AppInput v-model="model.internet_fee" type="number" step="0.01" label="Internet Fee (USD per person)" hint="Suggested price per person - the invoice page fills in the total for the room (this price × its occupants), and an invoice only charges it when the office types it in" />
          <AppInput v-model="model.cleaning_fee" type="number" step="0.01" label="Cleaning Fee (USD per person)" hint="Suggested price per person - the invoice page fills in the total for the room (this price × its occupants), and an invoice only charges it when the office types it in" />
          <AppInput v-model="model.late_fee_per_day" type="number" step="0.01" label="Late Fee Per Day (USD)" />
        </div>
        <div class="mt-4 p-3 bg-indigo-50 rounded-xl text-sm text-indigo-700">
          {{ $t('settings.preview') }}: {{ formatMoney(model.room_rate_solo) }} = {{ previewKhr }}
        </div>
      </AppCard>

      <AppCard title="System Settings">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <AppInput v-model="model.timezone" label="Timezone" hint="Default: Asia/Phnom_Penh" />
          <AppSelect v-model="model.language" label="Language" :options="languageOptions" />
        </div>
      </AppCard>

      <div class="flex justify-end gap-2">
        <AppButton variant="secondary" @click="load">Reset</AppButton>
        <AppButton :loading="saving" @click="save">Save Settings</AppButton>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import AppPageHeader from '../../../components/common/AppPageHeader.vue';
import AppCard from '../../../components/ui/AppCard.vue';
import AppInput from '../../../components/ui/AppInput.vue';
import AppSelect from '../../../components/ui/AppSelect.vue';
import AppButton from '../../../components/ui/AppButton.vue';
import AppLoading from '../../../components/ui/AppLoading.vue';
import AppErrorState from '../../../components/ui/AppErrorState.vue';
import { settingService } from '../../../services/settingService';
import { useToast } from '../../../composables/useToast';
import { apiError } from '../../../services/api';
import { formatMoney, usdToKhr } from '../../../utils/format';
import { useCurrency } from '../../../composables/useCurrency';
import { useI18n } from '../../../i18n';

const currencyOptions = [{ value: 'USD', label: 'USD ($)' }, { value: 'KHR', label: 'KHR (riel)' }];
const languageOptions = [{ value: 'en', label: 'English' }, { value: 'km', label: 'Khmer' }];
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const items = ref([]);
const toast = useToast();
const { setCurrency, setRate } = useCurrency();
const { setLocale } = useI18n();

const model = reactive({
  dorm_name: 'DormPay Student Housing', currency: 'USD', khr_exchange_rate: 4100,
  room_rate_solo: 60, room_rate_shared: 10, electricity_rate: 0.25, water_rate: 2.5,
  internet_fee: 10, cleaning_fee: 5, late_fee_per_day: 1,
  timezone: 'Asia/Phnom_Penh', language: 'en',
});

// Preview uses the rate currently typed in the form, not the saved one.
const previewKhr = computed(() => {
  const rate = Number(model.khr_exchange_rate) || 4100;
  const amount = Number(model.room_rate_solo) || 0;
  return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(Math.round(amount * rate)) + ' ៛';
});

async function load() {
  loading.value = true; error.value = '';
  try {
    const r = await settingService.list();
    items.value = r.data.data || r.data || [];
    items.value.forEach((s) => { if (model[s.key] !== undefined) model[s.key] = s.value; });
  } catch (e) { error.value = e; } finally { loading.value = false; }
}

/**
 * Push the saved currency / rate / language into the running app so money is
 * re-rendered everywhere straight away.
 */
function applySettings() {
  setRate(model.khr_exchange_rate);
  setCurrency(model.currency);
  if (model.language) setLocale(model.language);
}

async function save() {
  saving.value = true;
  try {
    for (const key of Object.keys(model)) {
      const existing = items.value.find((s) => s.key === key);
      const value = String(model[key]);
      if (existing) await settingService.update(existing.id, { key, value, group: 'general' });
      else { const r = await settingService.create({ key, value, group: 'general' }); const created = r.data.data || r.data; items.value.push(created); }
    }
    applySettings();
    toast.success('Settings saved');
  } catch (e) { toast.error(apiError(e)); } finally { saving.value = false; }
}
onMounted(load);
</script>