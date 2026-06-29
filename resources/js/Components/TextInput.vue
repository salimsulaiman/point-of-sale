<template>
  <div class="flex flex-col gap-1.5 w-full">
    <label v-if="label" :for="id" class="font-sans font-bold text-xs text-charcoal uppercase tracking-wider">
      {{ label }}
    </label>
    <input
      :id="id"
      :type="type"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      class="w-full h-11 px-4 font-sans text-sm text-ink bg-white border border-hairline rounded-lg transition-all duration-150 focus:outline-none focus:border-2 focus:border-primary disabled:opacity-50 disabled:bg-surface-soft placeholder:text-stone"
      :class="[
        error ? 'border-critical-bg focus:border-critical-bg' : ''
      ]"
      @input="$emit('update:modelValue', $event.target.value)"
    />
    <span v-if="error" class="font-sans text-xs text-critical-bg mt-0.5 font-semibold">
      {{ error }}
    </span>
  </div>
</template>

<script setup>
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
