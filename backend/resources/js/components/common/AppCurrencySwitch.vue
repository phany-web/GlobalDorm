<template>
  <div
    class="inline-flex items-center gap-0.5 rounded-xl p-0.5"
    :class="wrap"
    role="group"
    :aria-label="$t('common.currency')"
  >
    <button
      v-for="o in options"
      :key="o.value"
      type="button"
      class="flex h-7 items-center justify-center rounded-lg px-2.5 text-[11px] font-bold transition-colors"
      :class="currency === o.value ? active : idle"
      :title="$t('currency.' + o.value)"
      :aria-pressed="currency === o.value"
      @click="setCurrency(o.value)"
    >
      {{ o.short }}
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useCurrency } from '../../composables/useCurrency';

const props = defineProps({
  // 'surface' adapts to the current theme, 'sidebar' is for the always-dark nav.
  tone: { type: String, default: 'surface' },
});

const { currency, setCurrency } = useCurrency();

const options = [
  { value: 'USD', short: '$', label: 'USD' },
  { value: 'KHR', short: '៛', label: 'KHR' },
];

const onSidebar = computed(() => props.tone === 'sidebar');
const wrap = computed(() => (onSidebar.value ? 'bg-white/10' : 'bg-slate-100 dark:bg-slate-700/60'));
const active = computed(() =>
  onSidebar.value ? 'bg-white/25 text-white' : 'bg-white text-indigo-600 shadow-sm dark:bg-slate-900 dark:text-indigo-300'
);
const idle = computed(() =>
  onSidebar.value ? 'text-slate-400 hover:text-white' : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'
);
</script>
