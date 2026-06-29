<template>
  <AdminLayout title="Manage Variants">
    <div class="flex flex-col gap-6">
      
      <!-- Toolbar -->
      <div class="bg-white rounded-xl border border-hairline-soft p-5 flex justify-between items-center">
        <span class="text-xs font-bold text-charcoal">Total: {{ attributes.length }} Attributes</span>
        <Button variant="primary" size="sm" @click="openCreateAttrModal">
          Add Variant Attribute
        </Button>
      </div>

      <!-- Attributes Table -->
      <div class="bg-white rounded-xl border border-hairline-soft overflow-hidden shadow-sm">
        <div v-if="isLoading" class="p-8 flex flex-col gap-4">
          <div v-for="n in 3" :key="n" class="h-12 bg-surface-soft/60 rounded-xl animate-pulse"></div>
        </div>

        <div v-else-if="attributes.length === 0" class="py-20 text-center text-stone flex flex-col gap-3 items-center justify-center">
          <svg class="h-12 w-12 text-stone/30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
          </svg>
          <span class="text-sm font-semibold">No attributes configured</span>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-hairline-soft bg-surface-soft/40 text-[10px] text-charcoal font-bold uppercase tracking-wider">
                <th class="px-6 py-4">Attribute Name</th>
                <th class="px-6 py-4">Configured Options</th>
                <th class="px-6 py-4 text-center">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft text-xs text-ink">
              <tr 
                v-for="attr in attributes" 
                :key="attr.id"
                class="hover:bg-surface-soft/20 transition-colors"
              >
                <td class="px-6 py-4 font-bold text-ink-deep">{{ attr.name }}</td>
                <td class="px-6 py-4">
                  <div class="flex flex-wrap gap-1.5">
                    <span 
                      v-for="opt in attr.options" 
                      :key="opt.id"
                      class="px-2.5 py-1 bg-surface-soft text-charcoal rounded-full font-semibold text-[10px]"
                    >
                      {{ opt.option_value }}
                      <span v-if="parseFloat(opt.additional_price) > 0" class="text-primary font-bold">
                        (+{{ formatRupiah(opt.additional_price) }})
                      </span>
                    </span>
                    <span v-if="!attr.options || attr.options.length === 0" class="text-stone font-normal italic">
                      No options configured
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4 text-center flex justify-center gap-2">
                  <button 
                    @click="openManageOptionsModal(attr)"
                    class="px-3 py-1.5 rounded-full border border-primary bg-primary/5 text-primary font-bold text-[10px] cursor-pointer"
                  >
                    Manage Options
                  </button>
                  <button 
                    @click="openEditAttrModal(attr)"
                    class="px-3 py-1.5 rounded-full border border-hairline hover:bg-surface-soft text-charcoal font-bold text-[10px] cursor-pointer"
                  >
                    Rename
                  </button>
                  <button 
                    @click="handleDeleteAttr(attr)"
                    class="px-3 py-1.5 rounded-full border border-critical-bg/20 hover:bg-critical-bg/5 hover:border-critical-bg text-critical-bg font-bold text-[10px] cursor-pointer"
                  >
                    Delete
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- CREATE/EDIT ATTRIBUTE NAME MODAL -->
    <Modal :show="showAttrModal" max-width="md" @close="showAttrModal = false">
      <template #title>{{ isEditAttr ? 'Edit Attribute Name' : 'Add New Attribute' }}</template>

      <div class="flex flex-col gap-4">
        <TextInput
          v-model="attrForm.name"
          label="Attribute Name"
          placeholder="e.g. Size, Sugar, Ice..."
          :error="attrErrors.name"
        />
      </div>

      <template #footer>
        <Button variant="ghost" @click="showAttrModal = false">Cancel</Button>
        <Button variant="primary" :loading="isSubmitting" @click="handleSubmitAttr">
          Save
        </Button>
      </template>
    </Modal>

    <!-- MANAGE OPTIONS MODAL -->
    <Modal :show="showOptionsModal" max-width="lg" @close="showOptionsModal = false">
      <template #title>Manage Options: {{ selectedAttribute?.name }}</template>

      <div v-if="selectedAttribute" class="flex flex-col gap-6">
        <!-- Add Option Inline Form -->
        <div class="p-4 bg-surface-soft/40 rounded-xl border border-hairline-soft flex flex-col gap-3">
          <span class="text-[10px] font-bold text-charcoal uppercase tracking-wider">Add Option</span>
          <div class="grid grid-cols-2 gap-3">
            <TextInput
              v-model="newOptionForm.option_value"
              label="Option Value"
              placeholder="e.g. Less Sugar, Large..."
              :error="optionErrors.option_value"
            />
            <TextInput
              v-model="newOptionForm.additional_price"
              type="number"
              label="Additional Price (Rp)"
              placeholder="e.g. 3000"
              :error="optionErrors.additional_price"
            />
          </div>
          <div class="flex justify-end mt-2">
            <Button variant="primary" size="sm" :loading="isSubmittingOption" @click="handleAddOption">
              Save Option
            </Button>
          </div>
        </div>

        <!-- Options List -->
        <div class="flex flex-col gap-2">
          <span class="text-[10px] font-bold text-charcoal uppercase tracking-wider">Configured Options List</span>
          
          <div v-if="selectedAttribute.options.length === 0" class="text-center py-6 text-stone text-xs">
            No options configured for this attribute.
          </div>

          <div 
            v-else
            v-for="opt in selectedAttribute.options"
            :key="opt.id"
            class="flex items-center justify-between p-3 border border-hairline-soft rounded-lg hover:bg-surface-soft/10"
          >
            <div class="flex flex-col">
              <span class="font-bold text-xs text-ink-deep">{{ opt.option_value }}</span>
              <span class="text-[10px] text-stone">Additional Price: {{ formatRupiah(opt.additional_price) }}</span>
            </div>

            <div class="flex gap-2">
              <button 
                @click="handleDeleteOption(opt.id)"
                class="px-3 py-1.5 border border-critical-bg/25 text-critical-bg text-[10px] font-bold hover:bg-critical-bg/5 hover:border-critical-bg rounded-full cursor-pointer"
              >
                Delete
              </button>
            </div>
          </div>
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
