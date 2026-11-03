<template>
  <div class="flex flex-col gap-1.5 w-full">
    <label v-if="label" :for="id" class="text-xs font-medium text-steel">
      {{ label }}
    </label>
    <input :id="id" :type="type" :value="modelValue" :placeholder="placeholder" :disabled="disabled"
      class="w-full h-9 px-3 text-xs text-ink-deep bg-surface-soft rounded-lg transition-all duration-150 hover:bg-surface-soft/60 focus:outline-none focus:bg-surface-soft/60 focus:ring-2 focus:ring-ink-deep/15 disabled:opacity-50 disabled:cursor-not-allowed placeholder:text-stone"
      :class="error ? 'ring-2 ring-critical-bg/30 bg-critical-bg/5 focus:ring-critical-bg/30' : ''"
      @input="$emit('update:modelValue', $event.target.value)" />
    <span v-if="error" class="text-[11px] text-critical-bg font-medium flex items-center gap-1">
      <ExclamationCircleIcon class="h-3.5 w-3.5 shrink-0 stroke-[1.5]" />
      {{ error }}
    </span>
  </div>
</template>

<script setup>
import { ExclamationCircleIcon } from '@heroicons/vue/24/outline'
defineProps({
  modelValue: {
    type: [String, Number],
    default: ''
  },
  label: {
    type: String,
    default: ''
  },
  error: {
    type: String,
    default: ''
  },
  type: {
    type: String,
    default: 'text'
  },
  placeholder: {
    type: String,
    default: ''
  },
  disabled: {
    type: Boolean,
    default: false
  },
  id: {
    type: String,
    default: () => 'input_' + Math.random().toString(36).substr(2, 9)
  }
});

defineEmits(['update:modelValue']);
</script>
