<template>
  <AdminLayout :title="isEdit ? 'Edit Product' : 'Add New Product'">
    <div class="flex flex-col gap-6 max-w-5xl mx-auto">
      
      <!-- Back Link -->
      <div class="flex items-center justify-between">
        <Link 
          href="/admin/products" 
          class="inline-flex items-center text-xs font-bold text-steel hover:text-charcoal transition-colors gap-1.5"
        >
          <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
          Back to Product List
        </Link>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="bg-white rounded-xxl border border-hairline-soft p-12 text-center text-stone">
        <div class="animate-pulse flex flex-col items-center gap-4">
          <div class="h-8 w-48 bg-surface-soft rounded-lg"></div>
          <div class="h-32 w-full bg-surface-soft rounded-lg"></div>
        </div>
      </div>

      <!-- Form Grid -->
      <form v-else @submit.prevent="handleSubmit" class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- Left Side: Basic Product Details (2 cols) -->
        <div class="md:col-span-2 flex flex-col gap-6">
          <div class="bg-white border border-hairline-soft rounded-xxl p-6 flex flex-col gap-5 shadow-sm">
            <h3 class="font-sans font-bold text-sm text-ink-deep uppercase tracking-wider border-b border-hairline-soft pb-3">
              Product Information
            </h3>

            <!-- Product Name -->
            <TextInput
              v-model="form.name"
              label="Product Name"
              placeholder="e.g. Ice Americano, Fried Rice..."
              :error="errors.name ? (Array.isArray(errors.name) ? errors.name[0] : errors.name) : ''"
              required
            />

            <!-- Category Selector -->
            <SelectInput
              v-model="form.category_id"
              label="Category"
              placeholder="Select Category"
              :options="categories"
              :error="errors.category_id ? (Array.isArray(errors.category_id) ? errors.category_id[0] : errors.category_id) : ''"
              required
            />

            <!-- Base Price -->
            <TextInput
              v-model="form.base_price"
              type="number"
              min="0"
              step="100"
              label="Base Price (Rp)"
              placeholder="e.g. 15000"
              :error="errors.base_price ? (Array.isArray(errors.base_price) ? errors.base_price[0] : errors.base_price) : ''"
              required
            />

            <!-- Description -->
            <div class="flex flex-col gap-1.5 w-full">
              <label for="description" class="font-sans font-bold text-xs text-charcoal uppercase tracking-wider">
                Description
              </label>
              <textarea
                id="description"
                v-model="form.description"
                rows="4"
                placeholder="Short description of the product..."
                class="w-full p-4 font-sans text-sm text-ink bg-white border border-hairline rounded-lg transition-all duration-150 focus:outline-none focus:border-2 focus:border-ink-deep disabled:opacity-50 disabled:bg-surface-soft placeholder:text-stone"
                :class="errors.description ? 'border-critical-bg focus:border-critical-bg' : ''"
              ></textarea>
              <span v-if="errors.description" class="font-sans text-xs text-critical-bg mt-0.5 font-semibold">
                {{ Array.isArray(errors.description) ? errors.description[0] : errors.description }}
              </span>
            </div>

            <!-- Image Link & Preview -->
            <div class="flex flex-col gap-4">
              <TextInput
                v-model="form.image"
                label="Image URL / Path (Optional)"
                placeholder="e.g. https://example.com/image.jpg or /images/latte.jpg"
                :error="errors.image ? (Array.isArray(errors.image) ? errors.image[0] : errors.image) : ''"
              />
              
              <!-- Image Preview Box -->
              <div v-if="form.image" class="border border-hairline-soft rounded-xl p-3 bg-surface-soft/40 flex items-center gap-4">
                <div class="h-16 w-16 bg-surface-soft rounded-lg overflow-hidden flex items-center justify-center border border-hairline relative">
                  <img :src="form.image" class="h-full w-full object-cover" />
                </div>
                <div class="flex flex-col">
                  <span class="text-xs font-bold text-ink-deep">Image Preview</span>
                  <span class="text-[10px] text-stone truncate max-w-xs">{{ form.image }}</span>
                </div>
              </div>
            </div>

            <!-- Availability Switch -->
            <div class="flex items-center justify-between p-4 bg-surface-soft/30 rounded-xl border border-hairline-soft">
              <div class="flex flex-col gap-0.5">
                <span class="text-xs font-bold text-ink-deep">Product Availability</span>
                <span class="text-[10px] text-stone">Determine if this product is available for ordering.</span>
              </div>
              <label class="relative inline-flex items-center cursor-pointer select-none">
                <input 
                  type="checkbox" 
                  v-model="form.is_available" 
                  class="sr-only peer"
                />
                <div class="w-11 h-6 bg-stone/40 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-ink-deep"></div>
              </label>
            </div>

          </div>
        </div>

        <!-- Right Side: Customization & Variants (1 col) -->
        <div class="flex flex-col gap-6">
          <div class="bg-white border border-hairline-soft rounded-xl p-6 flex flex-col gap-5 shadow-sm h-full">
            <h3 class="font-sans font-bold text-sm text-ink-deep uppercase tracking-wider border-b border-hairline-soft pb-3">
              Custom Options / Variants
            </h3>
            
            <p class="text-xs text-charcoal leading-relaxed">
              Select customization options for this product grouped by their attributes.
            </p>

            <div class="py-6 text-center border border-dashed border-hairline rounded-xl text-stone flex flex-col gap-2 items-center justify-center" v-if="attributes.length === 0">
              <span class="text-xs font-semibold">No attributes registered</span>
              <Link href="/admin/attributes" class="text-xs text-ink-deep font-bold hover:underline">
                Manage Attributes →
              </Link>
            </div>

            <div v-else class="flex flex-col gap-5 overflow-y-auto max-h-100 pr-1">
              <div 
                v-for="attr in attributes" 
                :key="attr.id" 
                class="border border-hairline-soft rounded-xl p-4 flex flex-col gap-3"
              >
                <span class="text-[10px] font-bold text-charcoal uppercase tracking-wider pb-1.5 border-b border-hairline-soft/60">
                  {{ attr.name }}
                </span>

                <div v-if="!attr.options || attr.options.length === 0" class="text-[10px] text-stone italic">
                  No options configured for this attribute.
                </div>

                <div v-else class="flex flex-col gap-2">
                  <label 
                    v-for="opt in attr.options" 
                    :key="opt.id"
                    class="flex items-start gap-2.5 p-2 rounded-lg hover:bg-surface-soft/40 cursor-pointer select-none transition-colors border border-transparent"
                    :class="[
                      form.attribute_option_ids.includes(opt.id) 
                        ? 'bg-ink-deep/5 border-ink-deep/20 text-ink-deep' 
                        : 'text-charcoal'
                    ]"
                  >
                    <input 
                      type="checkbox" 
                      :value="opt.id" 
                      v-model="form.attribute_option_ids"
                      class="mt-0.5 rounded border-hairline text-ink-deep focus:ring-ink-deep h-3.5 w-3.5"
                    />
                    <div class="flex flex-col leading-tight">
                      <span class="text-xs font-bold">{{ opt.option_value }}</span>
                      <span v-if="parseFloat(opt.additional_price) > 0" class="text-[10px] text-ink-deep font-bold mt-0.5">
                        +{{ formatRupiah(opt.additional_price) }}
                      </span>
                    </div>
                  </label>
                </div>
              </div>
            </div>

          </div>
        </div>

        <!-- Form Actions Bar (spanning across all columns at the bottom) -->
        <div class="col-span-1 md:col-span-3 bg-white border border-hairline-soft rounded-xl p-5 flex justify-between items-center shadow-sm">
          <Button variant="ghost" size="sm" @click="handleCancel" :disabled="isSubmitting">
            Cancel
          </Button>
          <Button variant="ink" size="sm" type="submit" :loading="isSubmitting">
            {{ isEdit ? 'Save Changes' : 'Add Product' }}
          </Button>
        </div>

      </form>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Button from '../../../Components/Button.vue';
import TextInput from '../../../Components/TextInput.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import { useCurrency } from '../../../Composables/useCurrency';

const props = defineProps({
  isEdit: {
    type: Boolean,
    default: false
  },
  id: {
    type: [String, Number],
    default: null
  },
  categories: {
    type: Array,
    required: true
  },
  attributes: {
    type: Array,
    required: true
  },
  product: {
    type: Object,
    default: null
  }
});

const { formatRupiah } = useCurrency();

const categories = computed(() => props.categories);
const attributes = computed(() => props.attributes);
const isLoading = computed(() => false);
const isSubmitting = ref(false);
const errors = ref({});

const form = ref({
  category_id: props.product?.category_id || '',
  name: props.product?.name || '',
  description: props.product?.description || '',
  base_price: props.product?.base_price ? parseFloat(props.product.base_price) : '',
  image: props.product?.image || '',
  is_available: props.product ? Boolean(props.product.is_available) : true,
  attribute_option_ids: props.product?.attribute_options?.map(o => o.id) || []
});

const handleSubmit = () => {
  isSubmitting.value = true;
  errors.value = {};

  const payload = {
    ...form.value,
    base_price: parseFloat(form.value.base_price) || 0,
  };

  if (props.isEdit) {
    router.put(`/admin/products/${props.id}`, payload, {
      onError: (errs) => {
        errors.value = errs;
      },
      onFinish: () => {
        isSubmitting.value = false;
      }
    });
  } else {
    router.post('/admin/products', payload, {
      onError: (errs) => {
        errors.value = errs;
      },
      onFinish: () => {
        isSubmitting.value = false;
      }
    });
  }
};

const handleCancel = () => {
  router.visit('/admin/products');
};
</script>
