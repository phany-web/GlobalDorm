<template>
  <div>
    <label class="label">{{ label }}</label>
    <div class="border-2 border-dashed border-slate-300 rounded-xl p-4 text-center hover:border-indigo-400 transition">
      <input ref="input" type="file" class="hidden" :accept="accept" @change="onChange" />
      <div v-if="!preview" class="text-slate-400 text-sm cursor-pointer" @click="input.click()">
        <svg class="w-8 h-8 mx-auto mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
        Click to upload ({{ accept }})
      </div>
      <div v-else class="relative inline-block">
        <img :src="preview" class="max-h-40 rounded-lg mx-auto" />
        <button type="button" class="absolute -top-2 -right-2 bg-rose-500 text-white rounded-full w-6 h-6 text-xs" @click="clear">\u2715</button>
      </div>
    </div>
    <p v-if="error" class="text-xs text-rose-600 mt-1">{{ error }}</p>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const props = defineProps({ label: { type: String, default: 'Photo' }, accept: { type: String, default: 'image/*' }, error: { type: String, default: '' } });
const emit = defineEmits(['change']);
const input = ref(null);
const preview = ref('');

function onChange(e) {
  const file = e.target.files[0];
  if (!file) return;
  if (file.type.startsWith('image/')) preview.value = URL.createObjectURL(file);
  emit('change', file);
}
function clear() { preview.value = ''; if (input.value) input.value.value = ''; emit('change', null); }
</script>