<template>
  <div>
    <label class="label">{{ label }}</label>
    <div class="rounded-xl border-2 border-dashed border-slate-300 p-4 text-center transition hover:border-indigo-400">
      <input ref="fileInput" type="file" class="hidden" :accept="accept" @change="onChange" />

      <div v-if="!preview" class="cursor-pointer text-sm text-slate-400" @click="fileInput.click()">
        <AppIcon name="Upload" :size="30" class="mx-auto mb-1" />
        {{ $t('photo.clickToUpload') }}
      </div>

      <div v-else class="relative inline-block cursor-pointer" @click="fileInput.click()">
        <img :src="preview" class="mx-auto max-h-40 rounded-lg" alt="" />
        <button
          v-if="localPreview"
          type="button"
          class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-rose-500 text-xs text-white"
          :aria-label="$t('common.cancel')"
          @click.stop="clear"
        >
          <AppIcon name="X" :size="12" />
        </button>
        <p v-else class="mt-1 text-[11px] text-slate-400">{{ $t('photo.tapToReplace') }}</p>
      </div>
    </div>
    <p v-if="error" class="mt-1 text-xs text-rose-600">{{ error }}</p>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import AppIcon from '../common/AppIcon.vue';

const props = defineProps({
  label: { type: String, default: 'Photo' },
  accept: { type: String, default: 'image/*' },
  error: { type: String, default: '' },
  // Existing image URL when the photo has already been uploaded once.
  current: { type: String, default: '' },
});
const emit = defineEmits(['change']);

const fileInput = ref(null);
const localPreview = ref('');

const preview = computed(() => localPreview.value || props.current);

function revoke() {
  if (localPreview.value) URL.revokeObjectURL(localPreview.value);
}

function onChange(e) {
  const file = e.target.files[0];
  if (!file) return;
  revoke();
  if (file.type.startsWith('image/')) localPreview.value = URL.createObjectURL(file);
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