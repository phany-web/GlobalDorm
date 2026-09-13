<template>
  <div class="flex items-center gap-4">
    <div class="relative flex-shrink-0">
      <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-lg font-bold text-white">
        <img v-if="preview" :src="preview" class="h-full w-full object-cover" alt="" />
        <span v-else>{{ initialsText }}</span>
      </div>
      <button
        v-if="localPreview"
        type="button"
        class="absolute -right-1.5 -top-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-rose-500 text-white shadow"
        :aria-label="$t('common.cancel')"
        @click="clear"
      >
        <AppIcon name="X" :size="11" />
      </button>
    </div>

    <div class="min-w-0">
      <button type="button" class="btn btn-secondary btn-sm" @click="fileInput.click()">
        <AppIcon name="Upload" :size="13" /> {{ preview ? $t('photo.change') : $t('photo.upload') }}
      </button>
      <p class="mt-1 text-[11px] text-slate-400">{{ $t('photo.hint') }}</p>
      <p v-if="error" class="mt-1 flex items-center gap-1 text-xs text-rose-600">
        <AppIcon name="CircleExclamation" :size="11" /> {{ error }}
      </p>
    </div>

    <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onChange" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import AppIcon from '../common/AppIcon.vue';
import { initials } from '../../utils/format';

const props = defineProps({
  name: { type: String, default: '' },
  // Existing image URL (production profile picture).
  current: { type: String, default: '' },
  error: { type: String, default: '' },
});
const emit = defineEmits(['change']);

const fileInput = ref(null);
const localPreview = ref('');

const initialsText = computed(() => initials(props.name) || '?');
const preview = computed(() => localPreview.value || props.current);

function revoke() {
  if (localPreview.value) URL.revokeObjectURL(localPreview.value);
}

function onChange(event) {
  const file = event.target.files[0];
  if (!file) return;
  revoke();
  localPreview.value = URL.createObjectURL(file);
  emit('change', file);
}

function clear() {
  revoke();
  localPreview.value = '';
  if (fileInput.value) fileInput.value.value = '';
  emit('change', null);
}

onBeforeUnmount(revoke);
</script>
