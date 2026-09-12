<template>
  <div>
    <div class="relative">
      <span
        class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 transition-colors duration-200"
        :class="focused ? 'text-indigo-500' : 'text-slate-400'"
      >
        <AppIcon :name="icon" :size="15" />
      </span>

      <select
        :id="id"
        :value="modelValue"
        :disabled="disabled"
        class="h-[50px] w-full appearance-none rounded-xl border bg-white pl-10 pr-9 pt-[17px] pb-1 text-sm text-slate-800 outline-none transition-all duration-200"
        :class="inputClass"
        @focus="focused = true"
        @blur="focused = false"
        @change="$emit('update:modelValue', $event.target.value)"
      >
        <option v-if="placeholder" value="" disabled hidden>{{ placeholder }}</option>
        <option v-for="o in normalized" :key="o.value" :value="o.value">{{ o.label }}</option>
      </select>

      <label
        :for="id"
        class="pointer-events-none absolute left-10 top-1.5 text-[11px] font-semibold tracking-wide transition-colors duration-200"
        :style="{ color: focused ? '#4f46e5' : '#475569' }"
      >
        {{ label }}
      </label>

      <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400">
        <AppIcon name="ChevronDown" :size="12" />
      </span>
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
  icon: { type: String, default: 'CircleInfo' },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: '' },
  error: { type: String, default: '' },
  disabled: Boolean,
  id: { type: String, default: () => 'fs-' + Math.random().toString(36).slice(2, 8) },
});
defineEmits(['update:modelValue']);

const focused = ref(false);
const normalized = computed(() => props.options.map((o) => (typeof o === 'object' ? o : { value: o, label: o })));
const inputClass = computed(() => {
  if (props.error) return 'border-rose-400 ring-4 ring-rose-500/10';
  if (focused.value) return 'border-indigo-500 ring-4 ring-indigo-500/10';
  return 'border-slate-300 hover:border-slate-400';
});
</script>