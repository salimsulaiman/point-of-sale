<template>
  <div class="flex flex-col gap-1.5 w-full relative" ref="selectRef">
    <label v-if="label" :for="id" class="font-sans font-bold text-xs text-charcoal uppercase tracking-wider">
      {{ label }}
    </label>

    <div class="relative w-full">
      <!-- Trigger Button -->
      <button
        :id="id"
        type="button"
        :disabled="disabled"
        @click="toggleDropdown"
        class="w-full h-11 px-4 pr-10 font-sans text-xs text-ink bg-white border border-hairline rounded-lg transition-all duration-150 flex items-center justify-between text-left focus:outline-none focus:border-2 focus:border-ink-deep disabled:opacity-50 disabled:bg-surface-soft select-none cursor-pointer"
        :class="[
          isOpen ? 'border-2 border-ink-deep ring-2 ring-ink-deep/5' : '',
          error ? 'border-critical-bg focus:border-critical-bg' : ''
        ]"
      >
        <span :class="!selectedLabel ? 'text-stone' : 'font-semibold text-ink-deep'">
          {{ selectedLabel || placeholder }}
        </span>
        <ChevronDownIcon 
          class="h-4 w-4 text-stone shrink-0 transition-transform duration-200"
          :class="{ 'rotate-180 text-ink-deep': isOpen }"
          stroke-width="2.5"
        />
      </button>

      <!-- Dropdown Popover List -->
      <transition name="dropdown-fade">
        <ul
          v-if="isOpen"
          class="absolute left-0 right-0 z-50 mt-1.5 bg-white border border-hairline-soft rounded-lg shadow-lg overflow-y-auto max-h-60 py-1"
        >
          <li
            v-if="normalizedOptions.length"
            v-for="option in normalizedOptions"
            :key="option.value"
            @click="selectOption(option)"
            class="px-4 py-3 font-sans text-xs font-bold text-charcoal hover:bg-surface-soft/60 hover:text-ink-deep flex items-center justify-between cursor-pointer select-none transition-colors"
            :class="{ 'bg-ink-deep/5 text-ink-deep': option.value === modelValue }"
          >
            <span>{{ option.label }}</span>
            <CheckIcon 
              v-if="option.value === modelValue"
              class="h-4 w-4 text-ink-deep shrink-0" 
              stroke-width="3"
            />
          </li>
          <li v-else class="px-4 py-3 font-sans text-xs font-medium text-stone">
            {{ emptyText }}
          </li>
        </ul>
      </transition>
    </div>

    <span v-if="error" class="font-sans text-xs text-critical-bg mt-0.5 font-semibold">
      {{ error }}
    </span>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { ChevronDownIcon, CheckIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  modelValue: {
    type: [String, Number, Boolean],
    default: ''
  },
  options: {
    type: Array,
    required: true,
    // Elements can be strings, numbers, or objects: { value: any, label: string }
  },
  label: {
    type: String,
    default: ''
  },
  error: {
    type: String,
    default: ''
  },
  placeholder: {
    type: String,
    default: 'Select option...'
  },
  emptyText: {
    type: String,
    default: 'No options available'
  },
  disabled: {
    type: Boolean,
    default: false
  },
  id: {
    type: String,
    default: () => 'select_' + Math.random().toString(36).substr(2, 9)
  }
});

const emit = defineEmits(['update:modelValue', 'change']);

const isOpen = ref(false);
const selectRef = ref(null);

const toggleDropdown = () => {
  if (props.disabled) return;
  isOpen.value = !isOpen.value;
};

const normalizedOptions = computed(() => {
  return props.options.map(opt => {
    if (opt !== null && typeof opt === 'object') {
      return {
        value: opt.value !== undefined ? opt.value : opt.id,
        label: opt.label !== undefined ? opt.label : opt.name || opt.table_number || opt.value
      };
    }
    return {
      value: opt,
      label: opt
    };
  });
});

const selectedLabel = computed(() => {
  const matched = normalizedOptions.value.find(opt => opt.value === props.modelValue);
  return matched ? matched.label : '';
});

const selectOption = (option) => {
  emit('update:modelValue', option.value);
  emit('change', option.value);
  isOpen.value = false;
};

// Handle click outside to close dropdown
const handleClickOutside = (event) => {
  if (selectRef.value && !selectRef.value.contains(event.target)) {
    isOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});
</script>

<style scoped>
/* Micro-animation transitions */
.dropdown-fade-enter-active,
.dropdown-fade-leave-active {
  transition: opacity 0.15s ease, transform 0.15s ease;
}
.dropdown-fade-enter-from,
.dropdown-fade-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
