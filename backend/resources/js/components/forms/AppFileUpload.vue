<template>
  <div>
    <label class="label">{{ label }}</label>
    <div class="border-2 border-dashed border-slate-300 rounded-xl p-4 text-center hover:border-indigo-400 transition">
      <input ref="fileInput" type="file" class="hidden" :accept="accept" @change="onChange" />
      <div v-if="!preview" class="text-slate-400 text-sm cursor-pointer" @click="fileInput.click()">
        <AppIcon name="Upload" :size="30" class="mx-auto mb-1" />
        {{ $t('photo.clickToUpload') }}
      </div>
      <div v-else class="relative inline-block">
        <img :src="preview" class="max-h-40 rounded-lg mx-auto" />
        <button type="button" class="absolute -top-2 -right-2 bg-rose-500 text-white rounded-full w-6 h-6 text-xs" @click="clear"><AppIcon name="X" :size="12" /></button>
      </div>
    </div>
    <p v-if="error" class="text-xs text-rose-600 mt-1">{{ error }}</p>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import AppIcon from '../common/AppIcon.vue';

const props = defineProps({ label: { type: String, default: 'Photo' }, accept: { type: String, default: 'image/*' }, error: { type: String, default: '' } });
const emit = defineEmits(['change']);
const fileInput = ref(null);
const preview = ref('');

function onChange(e) {
  const file = e.target.files[0];
  if (!file) return;
  if (file.type.startsWith('image/')) preview.value = URL.createObjectURL(file);
  emit('change', file);
}
function clear() { preview.value = ''; if (fileInput.value) fileInput.value.value = ''; emit('change', null); }
</script>