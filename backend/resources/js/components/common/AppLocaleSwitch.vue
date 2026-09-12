<template>
  <div
    class="inline-flex items-center gap-0.5 rounded-xl p-0.5"
    :class="wrap"
    role="group"
    :aria-label="$t('common.language')"
  >
    <button
      v-for="l in locales"
      :key="l.value"
      type="button"
      class="flex h-7 min-w-[30px] items-center justify-center rounded-lg px-2 text-[11px] font-bold transition-colors"
      :class="locale === l.value ? active : idle"
      :title="l.label"
      :aria-label="l.label"
      :aria-pressed="locale === l.value"
      @click="setLocale(l.value)"
    >
      {{ l.short }}
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from '../../i18n';

const props = defineProps({
  // 'surface' adapts to the current theme, 'sidebar' is for the always-dark nav.
  tone: { type: String, default: 'surface' },
});

const { locale, locales, setLocale } = useI18n();

const onSidebar = computed(() => props.tone === 'sidebar');
const wrap = computed(() => (onSidebar.value ? 'bg-white/10' : 'bg-slate-100 dark:bg-slate-700/60'));
const active = computed(() =>
  onSidebar.value ? 'bg-white/25 text-white' : 'bg-white text-indigo-600 shadow-sm dark:bg-slate-900 dark:text-indigo-300'
);
const idle = computed(() =>
  onSidebar.value ? 'text-slate-400 hover:text-white' : 'text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'
);
</script>
