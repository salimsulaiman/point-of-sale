<template>
  <AdminLayout title="Manage Variants">
    <div class="flex flex-col gap-4">
      <div class="bg-white rounded-xl p-4 flex justify-between items-center gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="h-8 w-8 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
            <AdjustmentsHorizontalIcon class="h-4 w-4 stroke-[1.5]" />
          </div>
          <div class="leading-tight min-w-0">
            <h3 class="text-[13px] font-semibold text-ink-deep">Variant attributes</h3>
            <p class="text-[11px] text-steel mt-0.5">{{ attributes.length }} registered</p>
          </div>
        </div>

        <button @click="openCreateAttrModal"
          class="h-9 px-3.5 rounded-lg bg-ink-deep hover:bg-charcoal text-white text-xs font-medium flex items-center gap-1.5 select-none cursor-pointer transition-colors duration-150 shrink-0">
          <PlusIcon class="h-3.5 w-3.5 stroke-2" />
          <span>Add attribute</span>
        </button>
      </div>

      <div class="bg-white rounded-xl p-4 overflow-hidden">
        <div v-if="isLoading" class="flex flex-col gap-2">
          <div v-for="n in 3" :key="n" class="h-14 bg-surface-soft/70 rounded-lg animate-pulse"></div>
        </div>

        <div v-else-if="attributes.length === 0"
          class="py-16 text-center text-stone flex flex-col gap-2 items-center justify-center">
          <AdjustmentsHorizontalIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
          <span class="text-xs font-medium">No attributes configured</span>
          <span class="text-[11px] text-stone/80">Add an attribute such as Size or Sugar level</span>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-separate border-spacing-y-1">
            <thead>
              <tr class="text-stone text-[11px] font-medium">
                <th class="px-3 py-2 font-medium">Attribute name</th>
                <th class="px-3 py-2 font-medium">Configured options</th>
                <th class="px-3 py-2 font-medium text-right">Action</th>
              </tr>
            </thead>
            <tbody class="text-xs text-charcoal">
              <tr v-for="attr in attributes" :key="attr.id"
                class="bg-surface-soft/70 hover:bg-surface-soft transition-colors">
                <td class="px-3 py-3 rounded-l-lg align-top">
                  <div class="flex items-center gap-2.5">
                    <div class="h-7 w-7 rounded-md bg-white text-steel flex items-center justify-center shrink-0">
                      <AdjustmentsHorizontalIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                    </div>
                    <span class="font-medium text-ink-deep whitespace-nowrap">{{ attr.name }}</span>
                  </div>
                </td>
                <td class="px-3 py-3 align-top">
                  <div class="flex flex-wrap gap-1.5 pt-0.5">
                    <span v-for="opt in attr.options" :key="opt.id"
                      class="h-6 px-2 bg-white text-charcoal rounded-md font-medium text-[11px] inline-flex items-center gap-1.5">
                      {{ opt.option_value }}
                      <span v-if="parseFloat(opt.additional_price) > 0" class="text-steel font-normal tabular-nums">
                        +{{ formatRupiah(opt.additional_price) }}
                      </span>
                    </span>
                    <span v-if="!attr.options || attr.options.length === 0"
                      class="text-stone text-[11px] h-6 inline-flex items-center">
                      No options configured
                    </span>
                  </div>
                </td>
                <td class="px-3 py-3 rounded-r-lg align-top">
                  <div class="flex justify-end items-center gap-1">
                    <button @click="openManageOptionsModal(attr)"
                      class="h-8 px-2.5 rounded-md bg-white text-ink-deep hover:bg-ink-deep hover:text-white text-[11px] font-medium flex items-center gap-1.5 cursor-pointer select-none transition-colors duration-150">
                      <ListBulletIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                      <span>Options</span>
                    </button>
                    <button @click="openEditAttrModal(attr)"
                      class="h-8 w-8 rounded-md text-steel hover:bg-white hover:text-ink-deep flex items-center justify-center cursor-pointer transition-colors duration-150"
                      title="Rename">
                      <PencilSquareIcon class="h-4 w-4 stroke-[1.5]" />
                    </button>
                    <button @click="handleDeleteAttr(attr)"
                      class="h-8 w-8 rounded-md text-steel hover:bg-critical-bg/10 hover:text-critical-bg flex items-center justify-center cursor-pointer transition-colors duration-150"
                      title="Delete">
                      <TrashIcon class="h-4 w-4 stroke-[1.5]" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <Modal :show="showAttrModal" max-width="md" @close="showAttrModal = false">
      <template #title>{{ isEditAttr ? 'Edit Attribute Name' : 'Add New Attribute' }}</template>

      <div class="flex flex-col gap-4">
        <TextInput v-model="attrForm.name" label="Attribute Name" placeholder="e.g. Size, Sugar, Ice..."
          :error="attrErrors.name" />
      </div>

      <template #footer>
        <Button variant="ghost" @click="showAttrModal = false">Cancel</Button>
        <Button variant="primary" :loading="isSubmitting" @click="handleSubmitAttr">
          Save
        </Button>
      </template>
    </Modal>

    <Modal :show="showOptionsModal" max-width="lg" @close="showOptionsModal = false">
      <template #title>Manage Options: {{ selectedAttribute?.name }}</template>

      <div v-if="selectedAttribute" class="flex flex-col gap-5">
        <div class="p-3 bg-surface-soft rounded-xl flex flex-col gap-3 [&_input]:bg-white">
          <div class="flex items-center gap-1.5 text-xs font-medium text-ink-deep">
            <PlusCircleIcon class="h-3.5 w-3.5 text-steel stroke-[1.5]" />
            <span>Add option</span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <TextInput v-model="newOptionForm.option_value" label="Option Value" placeholder="e.g. Less Sugar, Large..."
              :error="optionErrors.option_value" />
            <TextInput v-model="newOptionForm.additional_price" type="number" label="Additional Price (Rp)"
              placeholder="e.g. 3000" :error="optionErrors.additional_price" />
          </div>

          <div class="flex justify-end">
            <Button variant="primary" size="sm" :loading="isSubmittingOption" @click="handleAddOption">
              <PlusIcon class="h-3.5 w-3.5 stroke-2" />
              <span>Save option</span>
            </Button>
          </div>
        </div>

        <div class="flex flex-col gap-2">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-1.5 text-xs font-medium text-ink-deep">
              <ListBulletIcon class="h-3.5 w-3.5 text-steel stroke-[1.5]" />
              <span>Configured options</span>
            </div>
            <span class="text-[11px] text-steel tabular-nums">{{ selectedAttribute.options.length }} total</span>
          </div>

          <div v-if="selectedAttribute.options.length === 0"
            class="py-8 rounded-xl bg-surface-soft/70 text-stone flex flex-col items-center gap-1.5">
            <ListBulletIcon class="h-6 w-6 text-stone/50 stroke-[1.5]" />
            <span class="text-xs font-medium">No options configured</span>
          </div>

          <template v-else>
            <div v-for="opt in selectedAttribute.options" :key="opt.id"
              class="flex items-center justify-between gap-3 p-2.5 rounded-lg bg-surface-soft/70 hover:bg-surface-soft transition-colors">
              <div class="flex flex-col leading-tight min-w-0">
                <span class="text-xs font-medium text-ink-deep truncate">{{ opt.option_value }}</span>
                <span class="text-[11px] text-steel mt-0.5 tabular-nums">
                  Additional price {{ formatRupiah(opt.additional_price) }}
                </span>
              </div>

              <button @click="handleDeleteOption(opt.id)"
                class="h-8 w-8 shrink-0 rounded-md text-steel hover:bg-critical-bg/10 hover:text-critical-bg flex items-center justify-center cursor-pointer transition-colors duration-150"
                title="Delete">
                <TrashIcon class="h-4 w-4 stroke-[1.5]" />
              </button>
            </div>
          </template>
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showOptionsModal = false">Close</Button>
      </template>
    </Modal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Modal from '../../../Components/Modal.vue';
import Button from '../../../Components/Button.vue';
import TextInput from '../../../Components/TextInput.vue';
import { useCurrency } from '../../../Composables/useCurrency';
import {
  AdjustmentsHorizontalIcon,
  PlusIcon,
  PlusCircleIcon,
  ListBulletIcon,
  PencilSquareIcon,
  TrashIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  attributes: {
    type: Array,
    required: true
  }
});

const { formatRupiah } = useCurrency();

const attributes = computed(() => props.attributes);
const isLoading = computed(() => false);

// Attr Modal state variables
const showAttrModal = ref(false);
const isEditAttr = ref(false);
const editAttrId = ref(null);
const attrForm = ref({ name: '' });
const attrErrors = ref({});
const isSubmitting = ref(false);

// Options Modal state variables
const showOptionsModal = ref(false);
const selectedAttributeId = ref(null);
const selectedAttribute = computed(() => {
  if (!selectedAttributeId.value) return null;
  return props.attributes.find(a => a.id === selectedAttributeId.value);
});
const newOptionForm = ref({ option_value: '', additional_price: 0 });
const optionErrors = ref({});
const isSubmittingOption = ref(false);

// Attribute Actions
const openCreateAttrModal = () => {
  isEditAttr.value = false;
  editAttrId.value = null;
  attrForm.value = { name: '' };
  attrErrors.value = {};
  showAttrModal.value = true;
};

const openEditAttrModal = (attr) => {
  isEditAttr.value = true;
  editAttrId.value = attr.id;
  attrForm.value = { name: attr.name };
  attrErrors.value = {};
  showAttrModal.value = true;
};

const handleSubmitAttr = () => {
  isSubmitting.value = true;
  attrErrors.value = {};

  if (isEditAttr.value) {
    router.put(`/admin/attributes/${editAttrId.value}`, attrForm.value, {
      onSuccess: () => {
        showAttrModal.value = false;
      },
      onError: (errs) => {
        attrErrors.value = errs;
      },
      onFinish: () => {
        isSubmitting.value = false;
      }
    });
  } else {
    router.post('/admin/attributes', attrForm.value, {
      onSuccess: () => {
        showAttrModal.value = false;
      },
      onError: (errs) => {
        attrErrors.value = errs;
      },
      onFinish: () => {
        isSubmitting.value = false;
      }
    });
  }
};

const handleDeleteAttr = (attr) => {
  if (confirm(`Are you sure you want to delete attribute "${attr.name}"? This will delete all variation options inside it.`)) {
    router.delete(`/admin/attributes/${attr.id}`, {
      onError: () => {
        alert('Failed to delete attribute.');
      }
    });
  }
};

// Options Actions
const openManageOptionsModal = (attr) => {
  selectedAttributeId.value = attr.id;
  newOptionForm.value = { option_value: '', additional_price: 0 };
  optionErrors.value = {};
  showOptionsModal.value = true;
};

const handleAddOption = () => {
  isSubmittingOption.value = true;
  optionErrors.value = {};

  const payload = {
    options: [
      {
        option_value: newOptionForm.value.option_value,
        additional_price: parseFloat(newOptionForm.value.additional_price) || 0
      }
    ]
  };

  router.post(`/admin/attributes/${selectedAttributeId.value}/options`, payload, {
    onSuccess: () => {
      newOptionForm.value = { option_value: '', additional_price: 0 };
    },
    onError: (errs) => {
      optionErrors.value = errs;
    },
    onFinish: () => {
      isSubmittingOption.value = false;
    }
  });
};

const handleDeleteOption = (optionId) => {
  if (confirm('Are you sure you want to delete this option?')) {
    router.delete(`/admin/attribute-options/${optionId}`, {
      onError: () => {
        alert('Failed to delete option.');
      }
    });
  }
};
</script>
