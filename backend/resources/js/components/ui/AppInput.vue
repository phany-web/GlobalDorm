<template>
  <div :class="wrapperClass">
    <label v-if="label" class="label" :for="id">
      {{ label }} <span v-if="required" class="text-rose-500">*</span>
    </label>
    <div class="relative">
      <span v-if="icon" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
        <AppIcon :name="icon" :size="14" />
      </span>
      <input
        :id="id"
        :type="actualType"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :required="required"
        :autocomplete="autocomplete"
        :step="step || undefined"
        :min="min || undefined"
        :class="['input', sizeClass, icon ? 'pl-10' : '', password ? 'pr-11' : '', error ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/30' : '']"
        @input="$emit('update:modelValue', $event.target.value)"
        @blur="$emit('blur', $event)"
      />
      <button
        v-if="password"
        type="button"
        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors"
        :aria-label="reveal ? 'Hide password' : 'Show password'"
        @click="reveal = !reveal"
      >
        <AppIcon :name="reveal ? 'EyeOff' : 'Eye'" :size="15" />
      </button>
    </div>
    <p v-if="error" class="text-xs text-rose-600 mt-1.5 flex items-center gap-1">
      <AppIcon name="CircleExclamation" :size="11" /> {{ error }}
    </p>
    <p v-else-if="hint" class="text-xs text-slate-400 mt-1.5">{{ hint }}</p>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import AppIcon from '../common/AppIcon.vue';

const props = defineProps({
  modelValue: [String, Number],
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
  placeholder: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  icon: { type: String, default: '' },
  size: { type: String, default: 'md' },
  // A number field needs its own step, or the browser refuses 2.5 as invalid.
  step: { type: String, default: '' },
  min: { type: String, default: '' },
  autocomplete: { type: String, default: 'off' },
  required: Boolean,
  disabled: Boolean,
  id: { type: String, default: () => 'in-' + Math.random().toString(36).slice(2, 8) },
  wrapperClass: { type: String, default: '' },
});
defineEmits(['update:modelValue', 'blur']);

const reveal = ref(false);
const password = computed(() => props.type === 'password');
const actualType = computed(() => (password.value && reveal.value ? 'text' : props.type));
const sizeClass = computed(() => ({ sm: 'py-2', lg: 'py-3 text-base' }[props.size] || ''));
</script>