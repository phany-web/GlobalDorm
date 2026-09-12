<template>
  <div
    class="inline-flex items-center gap-0.5 rounded-xl p-0.5"
    :class="wrap"
    role="group"
    :aria-label="$t('common.theme')"
  >
    <button
      v-for="opt in options"
      :key="opt.value"
      type="button"
      class="flex h-7 w-7 items-center justify-center rounded-lg transition-colors"
      :class="theme === opt.value ? active : idle"
      :title="$t('common.' + opt.value)"
      :aria-label="$t('common.' + opt.value)"
      :aria-pressed="theme === opt.value"
      @click="setTheme(opt.value)"
    >
      <AppIcon :name="opt.icon" :size="12" />
    </button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import AppIcon from '../common/AppIcon.vue';
import { useTheme } from '../../composables/useTheme';

const props = defineProps({
  // 'surface' adapts to the current theme, 'sidebar' is for the always-dark nav.
  tone: { type: String, default: 'surface' },
});

const { theme, setTheme } = useTheme();

const options = [
  { value: 'light', icon: 'Sun' },
  { value: 'dark', icon: 'Moon' },
  { value: 'system', icon: 'Desktop' },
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
