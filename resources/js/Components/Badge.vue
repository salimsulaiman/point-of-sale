<template>
  <span 
    class="inline-flex items-center justify-center font-sans font-bold text-[10px] tracking-wider rounded-full px-3 py-1 select-none leading-none uppercase"
    :class="variantClasses[variant]"
  >
    <slot />
  </span>
</template>

<script setup>
defineProps({
  variant: {
    type: String,
    default: 'neutral' // success (paid), warning (pending), danger (failed/expired), info (dine_in), neutral
  }
});

const variantClasses = {
  success: 'bg-success-bg text-white',
  warning: 'bg-attention-bg text-white',
  danger: 'bg-critical-bg text-white',
  info: 'bg-primary text-white',
  neutral: 'bg-charcoal text-white'
};
</script>
