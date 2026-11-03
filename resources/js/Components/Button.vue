<template>
  <button :type="type" :disabled="disabled || loading"
    class="relative inline-flex items-center justify-center gap-1.5 font-sans font-medium text-xs rounded-lg transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-deep/20 disabled:opacity-40 disabled:cursor-not-allowed select-none cursor-pointer active:scale-[0.98]"
    :class="[
      variantClasses[variant],
      paddingClasses[size],
      wFull ? 'w-full' : ''
    ]" @click="$emit('click', $event)">
    <span v-if="loading" class="absolute inset-0 inline-flex items-center justify-center">
      <svg class="animate-spin h-3.5 w-3.5 text-current" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
        <path class="opacity-75" fill="currentColor"
          d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
        </path>
      </svg>
    </span>
    <span class="inline-flex items-center justify-center gap-1.5" :class="{ 'opacity-0': loading }">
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
  primary: 'bg-ink-deep text-white hover:bg-charcoal',
  ink: 'bg-ink-deep text-white hover:bg-charcoal',
  secondary: 'bg-surface-soft text-ink-deep hover:bg-surface-soft/60',
  ghost: 'bg-transparent text-steel hover:bg-surface-soft hover:text-ink-deep',
  danger: 'bg-critical-bg/10 text-critical-bg hover:bg-critical-bg hover:text-white',
}

const paddingClasses = {
  sm: 'h-8 px-3',
  md: 'h-9 px-3.5',
  lg: 'h-10 px-4',
}
</script>
