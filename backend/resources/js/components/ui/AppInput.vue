<template>
  <div :class="wrapperClass">
    <label v-if="label" class="label" :for="id">{{ label }} <span v-if="required" class="text-rose-500">*</span></label>
    <div class="relative">
      <input
        :id="id"
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :required="required"
        :class="['input', error ? 'border-rose-400' : '']"
        @input="$emit('update:modelValue', $event.target.value)"
      />
    </div>
    <p v-if="error" class="text-xs text-rose-600 mt-1">{{ error }}</p>
    <p v-else-if="hint" class="text-xs text-slate-400 mt-1">{{ hint }}</p>
  </div>
</template>

<script setup>
defineProps({
  modelValue: [String, Number],
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
  placeholder: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  required: Boolean,
  disabled: Boolean,
  id: { type: String, default: () => 'in-' + Math.random().toString(36).slice(2, 8) },
  wrapperClass: { type: String, default: '' },
});
defineEmits(['update:modelValue']);
</script>