<template>
  <div :class="wrapperClass">
    <label v-if="label" class="label" :for="id">{{ label }} <span v-if="required" class="text-rose-500">*</span></label>
    <select
      :id="id"
      :value="modelValue"
      :disabled="disabled"
      :required="required"
      :class="['input', error ? 'border-rose-400' : '']"
      @change="$emit('update:modelValue', $event.target.value)"
    >
      <option v-if="placeholder" value="">{{ placeholder }}</option>
      <option v-for="opt in normalized" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
    </select>
    <p v-if="error" class="text-xs text-rose-600 mt-1">{{ error }}</p>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: [String, Number, null],
  label: { type: String, default: '' },
  placeholder: { type: String, default: '' },
  options: { type: Array, default: () => [] },
  error: { type: String, default: '' },
  required: Boolean,
  disabled: Boolean,
  id: { type: String, default: () => 'sel-' + Math.random().toString(36).slice(2, 8) },
  wrapperClass: { type: String, default: '' },
});
defineEmits(['update:modelValue']);

const normalized = computed(() => props.options.map((o) => (typeof o === 'object' ? o : { value: o, label: o })));
</script>