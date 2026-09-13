<template>
  <div class="flex flex-col items-center justify-center py-14 text-center px-6">
    <div class="w-14 h-14 rounded-2xl bg-rose-50 flex items-center justify-center mb-4 text-rose-500">
      <AppIcon name="AlertTriangle" :size="28" />
    </div>
    <h3 class="font-semibold text-slate-700">{{ heading }}</h3>
    <p class="text-sm text-slate-400 mt-1 max-w-sm">{{ detail }}</p>
    <button v-if="retry" class="btn btn-secondary btn-sm mt-5" @click="$emit('retry')">{{ $t('common.retry') }}</button>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import AppIcon from '../common/AppIcon.vue';
import { t } from '../../i18n';

const props = defineProps({
  title: { type: String, default: '' },
  // Callers sometimes hand us a raw error object - never render that directly.
  message: { type: [String, Object], default: '' },
  retry: { type: Boolean, default: true },
});
defineEmits(['retry']);

const text = (value) => (typeof value === 'string' && value.trim() ? value : '');

const heading = computed(() => text(props.title) || t('common.unableToLoad'));
const detail = computed(() => text(props.message) || t('common.connectionError'));
</script>