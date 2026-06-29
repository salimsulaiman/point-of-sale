<template>
  <Teleport to="body">
    <!-- Backdrop Transition -->
    <Transition
      enter-active-class="transition-opacity ease-out duration-250"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity ease-in duration-200"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div 
        v-if="show" 
        class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50" 
        @click="closeOnBackdrop && close()"
      ></div>
    </Transition>
    
    <!-- Modal Panel Transition -->
    <Transition
      enter-active-class="transition-all ease-out duration-300"
      enter-from-class="opacity-0 translate-y-4 scale-95"
      enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition-all ease-in duration-200"
      leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 translate-y-4 scale-95"
    >
      <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none">
        <div 
          class="relative w-full bg-white rounded-xl shadow-xl border border-hairline-soft overflow-hidden flex flex-col pointer-events-auto"
          :class="maxWidthClass[maxWidth]"
        >
          <!-- Header -->
          <div class="flex items-center justify-between px-6 py-5 border-b border-hairline-soft bg-white">
            <h3 class="font-sans font-bold text-lg text-ink-deep leading-tight">
              <slot name="title" />
            </h3>
            <button 
              v-if="showClose" 
              class="text-stone hover:text-ink transition-colors p-1 rounded-full hover:bg-surface-soft active:bg-surface-soft select-none cursor-pointer"
              @click="close"
            >
              <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
          
          <!-- Body -->
          <div class="flex-1 px-6 py-5 overflow-y-auto max-h-[70vh]">
            <slot />
          </div>
          
          <!-- Footer -->
          <div v-if="$slots.footer" class="flex justify-end gap-3 px-6 py-4 border-t border-hairline-soft bg-surface-soft/40">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { onMounted ,onUnmounted, watch } from 'vue';

const props = defineProps({
  show: {
    type: Boolean,
    default: false
  },
  maxWidth: {
    type: String,
    default: 'md' // sm, md, lg, xl
  },
  showClose: {
    type: Boolean,
    default: true
  },
  closeOnBackdrop: {
    type: Boolean,
    default: true
  }
});

const emit = defineEmits(['close']);

const close = () => {
  emit('close');
};

const handleKeydown = (e) => {
  if (e.key === 'Escape' && props.show) {
    close();
  }
};

const maxWidthClass = {
  sm: 'max-w-sm',
  md: 'max-w-md',
  lg: 'max-w-lg',
  xl: 'max-w-xl'
};

// Lock body scrolling when modal is open
watch(() => props.show, (isOpen) => {
  if (isOpen) {
    document.body.style.overflow = 'hidden';
  } else {
    document.body.style.overflow = '';
  }
});

onUnmounted(() => {
  document.body.style.overflow = '';
  window.removeEventListener('keydown', handleKeydown);
});

onMounted(() => {
  window.addEventListener('keydown', handleKeydown);
});
</script>
