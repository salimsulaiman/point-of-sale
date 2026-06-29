<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    class="relative inline-flex items-center justify-center font-sans font-bold text-sm tracking-tight rounded-lg transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed select-none active:scale-[0.98]"
    :class="[
      variantClasses[variant],
      paddingClasses[size],
      wFull ? 'w-full' : ''
    ]"
    @click="$emit('click', $event)"
  >
    <span v-if="loading" class="absolute left-4 inline-flex items-center justify-center">
      <svg class="animate-spin h-5 w-5 text-current" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
      </svg>
    </span>
    <span :class="{ 'opacity-0': loading }">
      <slot />
    </span>
  </button>
</template>

<script setup>
defineProps({
  type: {
    type: String,
    default: 'button'
  },
  variant: {
    type: String,
    default: 'primary' // primary (cobalt), ink (black), secondary, ghost
  },
  size: {
    type: String,
    default: 'md' // sm, md, lg
  },
  disabled: {
    type: Boolean,
    default: false
  },
  loading: {
    type: Boolean,
    default: false
  },
  wFull: {
    type: Boolean,
    default: false
  }
});

defineEmits(['click']);

const variantClasses = {
  primary: 'bg-primary text-white hover:bg-primary-deep active:bg-primary-deep',
  ink: 'bg-ink-button text-white hover:bg-charcoal active:bg-charcoal',
  secondary: 'bg-transparent text-ink-deep border-2 border-ink-deep hover:bg-ink-deep hover:text-white',
  ghost: 'bg-transparent text-ink border-2 border-hairline hover:bg-surface-soft active:bg-surface-soft'
};

const paddingClasses = {
  sm: 'px-3.5 py-1.5 text-xs',
  md: 'px-4.5 py-2.5 text-sm',
  lg: 'px-6 py-3 text-base'
};
</script>
