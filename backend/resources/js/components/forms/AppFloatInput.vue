<template>
  <div>
    <div class="relative">
      <!-- leading icon -->
      <span
        class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 transition-colors duration-200"
        :class="focused ? 'text-indigo-500' : 'text-slate-400'"
      >
        <AppIcon :name="icon" :size="15" />
      </span>

      <input
        :id="id"
        :type="actualType"
        :value="modelValue"
        :autocomplete="autocomplete"
        :disabled="disabled"
        placeholder=" "
        class="h-[50px] w-full rounded-xl border bg-white pl-10 pr-10 pt-[17px] pb-1 text-sm text-slate-800 outline-none transition-all duration-200"
        :class="inputClass"
        @focus="focused = true"
        @blur="focused = false"
        @input="$emit('update:modelValue', $event.target.value)"
      />

      <label
        :for="id"
        class="pointer-events-none absolute left-11 transition-all duration-200"
        :class="floating
          ? 'top-1.5 text-[11px] font-semibold tracking-wide'
          : 'top-1/2 -translate-y-1/2 text-sm text-slate-400'"
        :style="floating ? { color: focused ? '#4f46e5' : '#475569' } : null"
      >
        {{ label }}
      </label>

      <button
        v-if="password"
        type="button"
        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 transition-colors hover:text-slate-600"
        :aria-label="reveal ? 'Hide password' : 'Show password'"
        @click="reveal = !reveal"
      >
        <AppIcon :name="reveal ? 'EyeOff' : 'Eye'" :size="15" />
      </button>
    </div>

    <p v-if="error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
      <AppIcon name="CircleExclamation" :size="11" /> {{ error }}
    </p>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import AppIcon from '../common/AppIcon.vue';

const props = defineProps({
  modelValue: [String, Number],
  label: { type: String, default: '' },
  type: { type: String, default: 'text' },
  icon: { type: String, default: 'CircleInfo' },
  autocomplete: { type: String, default: 'off' },
  error: { type: String, default: '' },
  disabled: Boolean,
  // Keep the label raised even when empty (needed for type="date").
  floatAlways: Boolean,
  id: { type: String, default: () => 'fi-' + Math.random().toString(36).slice(2, 8) },
});
defineEmits(['update:modelValue']);

const focused = ref(false);
const reveal = ref(false);

const password = computed(() => props.type === 'password');
const actualType = computed(() => (password.value && reveal.value ? 'text' : props.type));
const hasValue = computed(() => props.modelValue !== '' && props.modelValue !== null && props.modelValue !== undefined);
const floating = computed(() => props.floatAlways || focused.value || hasValue.value);

const inputClass = computed(() => {
  if (props.error) return 'border-rose-400 ring-4 ring-rose-500/10';
  if (focused.value) return 'border-indigo-500 ring-4 ring-indigo-500/10';
  return 'border-slate-300 hover:border-slate-400';
});
</script>