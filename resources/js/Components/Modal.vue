<template>
  <Teleport to="body">
    <Transition enter-active-class="transition-opacity ease-out duration-200" enter-from-class="opacity-0"
      enter-to-class="opacity-100" leave-active-class="transition-opacity ease-in duration-150"
      leave-from-class="opacity-100" leave-to-class="opacity-0">
      <div v-if="show" class="fixed inset-0 bg-ink-deep/30 backdrop-blur-[2px] z-50"
        @click="closeOnBackdrop && close()"></div>
    </Transition>

    <Transition enter-active-class="transition-all ease-out duration-200"
      enter-from-class="opacity-0 translate-y-2 scale-[0.98]" enter-to-class="opacity-100 translate-y-0 scale-100"
      leave-active-class="transition-all ease-in duration-150" leave-from-class="opacity-100 translate-y-0 scale-100"
      leave-to-class="opacity-0 translate-y-2 scale-[0.98]">
      <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center p-4 pointer-events-none">
        <div
          class="relative w-full bg-white rounded-2xl shadow-xl shadow-ink-deep/10 overflow-hidden flex flex-col pointer-events-auto"
          :class="maxWidthClass[maxWidth]">
          <div class="flex items-center justify-between gap-3 px-5 pt-4 pb-3 bg-white">
            <h3 class="text-sm font-semibold text-ink-deep leading-tight tracking-tight">
              <slot name="title" />
            </h3>
            <button v-if="showClose"
              class="h-7 w-7 shrink-0 flex items-center justify-center text-steel hover:text-ink-deep rounded-md hover:bg-surface-soft active:bg-surface-soft select-none cursor-pointer transition-colors duration-150"
              @click="close">
              <XMarkIcon class="h-4 w-4 stroke-[1.5]" />
            </button>
          </div>

          <div class="flex-1 px-5 py-3 overflow-y-auto max-h-[70vh]">
            <slot />
          </div>

          <div v-if="$slots.footer" class="flex justify-end gap-2 px-5 py-3 mt-1 bg-surface-soft/70">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { onMounted, onUnmounted, watch } from 'vue';
import { XMarkIcon } from '@heroicons/vue/24/outline'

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
