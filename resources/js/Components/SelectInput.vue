<template>
  <div class="flex flex-col gap-1.5 w-full relative" ref="selectRef">
    <label v-if="label" :for="id" class="text-xs font-medium text-steel">
      {{ label }}
    </label>

    <div class="relative w-full">
      <button :id="id" type="button" :disabled="disabled" @click="toggleDropdown"
        class="w-full h-9 pl-3 pr-9 text-xs bg-surface-soft rounded-lg transition-all duration-150 flex items-center justify-between text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-deep/15 hover:bg-surface-soft/60 disabled:opacity-50 disabled:cursor-not-allowed select-none cursor-pointer"
        :class="[
          isOpen ? 'ring-2 ring-ink-deep/15' : '',
          error ? 'ring-2 ring-critical-bg/30 bg-critical-bg/5' : ''
        ]">
        <span class="truncate" :class="!selectedLabel ? 'text-stone' : 'font-medium text-ink-deep'">
          {{ selectedLabel || placeholder }}
        </span>
        <ChevronDownIcon
          class="absolute right-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-stone shrink-0 stroke-2 transition-transform duration-200"
          :class="isOpen ? 'rotate-180 text-ink-deep' : ''" />
      </button>

      <transition name="dropdown-fade">
        <ul v-if="isOpen"
          class="absolute left-0 right-0 z-50 mt-1.5 bg-white rounded-xl shadow-lg shadow-ink-deep/10 overflow-y-auto max-h-56 p-1 flex flex-col gap-0.5">
          <template v-if="normalizedOptions.length">
            <li v-for="option in normalizedOptions" :key="option.value" @click="selectOption(option)"
              class="px-2.5 h-8 rounded-md text-xs font-medium flex items-center justify-between gap-2 cursor-pointer select-none transition-colors"
              :class="option.value === modelValue
                ? 'bg-surface-soft text-ink-deep'
                : 'text-steel hover:bg-surface-soft/70 hover:text-ink-deep'">
              <span class="truncate">{{ option.label }}</span>
              <CheckIcon v-if="option.value === modelValue" class="h-3.5 w-3.5 text-ink-deep shrink-0 stroke-2" />
            </li>
          </template>
          <li v-else class="px-2.5 h-8 flex items-center text-xs font-medium text-stone">
            {{ emptyText }}
          </li>
        </ul>
      </transition>
    </div>

    <span v-if="error" class="text-[11px] text-critical-bg font-medium flex items-center gap-1">
      <ExclamationCircleIcon class="h-3.5 w-3.5 shrink-0 stroke-[1.5]" />
      {{ error }}
    </span>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { ChevronDownIcon, CheckIcon, ExclamationCircleIcon } from '@heroicons/vue/24/outline';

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
