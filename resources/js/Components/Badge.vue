<template>
  <span
    class="inline-flex items-center justify-center gap-1 font-sans font-medium text-[11px] rounded-md px-2 h-5 select-none leading-none whitespace-nowrap"
    :class="variantClasses[variant]">
    <slot />
  </span>
</template>

<script setup>
defineProps({
  variant: {
    type: String,
    default: 'neutral'
  }
});

const variantClasses = {
  success: 'bg-success-bg/10 text-success-bg',
  warning: 'bg-attention-bg/10 text-attention-bg',
  danger: 'bg-critical-bg/10 text-critical-bg',
  info: 'bg-primary/10 text-primary',
  neutral: 'bg-surface-soft text-steel'
};
</script>