<template>
  <AdminLayout :title="isEdit ? 'Edit Product' : 'Add New Product'">
    <div class="flex flex-col gap-4 max-w-full mx-auto">
      <div class="flex items-center justify-between">
        <Link href="/admin/products"
          class="inline-flex items-center gap-1.5 h-8 px-2.5 -ml-2.5 rounded-lg text-xs font-medium text-steel hover:text-ink-deep hover:bg-white transition-colors">
          <ArrowLeftIcon class="h-3.5 w-3.5 stroke-2" />
          <span>Back to products</span>
        </Link>
      </div>

      <div v-if="isLoading" class="bg-white rounded-xl p-10">
        <div class="animate-pulse flex flex-col gap-4">
          <div class="h-6 w-40 bg-surface-soft rounded-lg"></div>
          <div class="h-9 w-full bg-surface-soft rounded-lg"></div>
          <div class="h-9 w-full bg-surface-soft rounded-lg"></div>
          <div class="h-28 w-full bg-surface-soft rounded-lg"></div>
        </div>
      </div>

      <form v-else @submit.prevent="handleSubmit" class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="md:col-span-2 flex flex-col gap-4">
          <div class="bg-white rounded-xl p-5 flex flex-col gap-4">
            <div class="flex items-center gap-2.5">
              <div class="h-7 w-7 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
                <CubeIcon class="h-4 w-4 stroke-[1.5]" />
              </div>
              <h3 class="text-[13px] font-semibold text-ink-deep">Product information</h3>
            </div>

            <TextInput v-model="form.name" label="Product Name" placeholder="e.g. Ice Americano, Fried Rice..."
              :error="errors.name ? (Array.isArray(errors.name) ? errors.name[0] : errors.name) : ''" required />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <SelectInput v-model="form.category_id" label="Category" placeholder="Select Category"
                :options="categories"
                :error="errors.category_id ? (Array.isArray(errors.category_id) ? errors.category_id[0] : errors.category_id) : ''"
                required />

              <TextInput v-model="form.base_price" type="number" min="0" step="100" label="Base Price (Rp)"
                placeholder="e.g. 15000"
                :error="errors.base_price ? (Array.isArray(errors.base_price) ? errors.base_price[0] : errors.base_price) : ''"
                required />
            </div>

            <div class="flex flex-col gap-1.5 w-full">
              <label for="description" class="text-xs font-medium text-steel">
                Description
              </label>
              <textarea id="description" v-model="form.description" rows="4"
                placeholder="Short description of the product..."
                class="w-full px-3 py-2.5 text-xs text-ink-deep bg-surface-soft rounded-lg resize-none transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-ink-deep/15 disabled:opacity-50 placeholder:text-stone"
                :class="errors.description ? 'ring-2 ring-critical-bg/30 bg-critical-bg/5' : ''"></textarea>
              <span v-if="errors.description" class="text-[11px] text-critical-bg font-medium flex items-center gap-1">
                <ExclamationCircleIcon class="h-3.5 w-3.5 shrink-0 stroke-[1.5]" />
                {{ Array.isArray(errors.description) ? errors.description[0] : errors.description }}
              </span>
            </div>

            <div class="flex flex-col gap-3">
              <div class="flex flex-col gap-1.5 w-full">
                <label for="image" class="text-xs font-medium text-steel">
                  Product Image (optional)
                </label>
                <input id="image" type="file" accept="image/png,image/jpeg,image/webp" @change="handleImageChange"
                  class="w-full p-2 text-xs text-steel bg-surface-soft rounded-lg file:mr-3 file:h-7 file:px-3 file:rounded-md file:border-0 file:bg-white file:text-ink-deep file:text-xs file:font-medium file:cursor-pointer hover:file:bg-ink-deep hover:file:text-white file:transition-colors cursor-pointer"
                  :class="errors.image ? 'ring-2 ring-critical-bg/30 bg-critical-bg/5' : ''" />
                <span v-if="errors.image" class="text-[11px] text-critical-bg font-medium flex items-center gap-1">
                  <ExclamationCircleIcon class="h-3.5 w-3.5 shrink-0 stroke-[1.5]" />
                  {{ Array.isArray(errors.image) ? errors.image[0] : errors.image }}
                </span>
                <span class="text-[11px] text-stone">PNG, JPG, or WebP.</span>
              </div>

              <div v-if="imagePreview" class="rounded-xl p-2.5 bg-surface-soft flex items-center gap-3">
                <div class="h-14 w-14 bg-white rounded-lg overflow-hidden flex items-center justify-center shrink-0">
                  <img :src="imagePreview" class="h-full w-full object-cover" />
                </div>
                <div class="flex flex-col leading-tight">
                  <span class="text-xs font-medium text-ink-deep">Image preview</span>
                  <span class="text-[11px] text-steel mt-0.5">This is how the product will appear.</span>
                </div>
              </div>
            </div>

            <div class="flex items-center justify-between gap-4 p-3 bg-surface-soft rounded-xl">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="h-7 w-7 rounded-lg bg-white text-steel flex items-center justify-center shrink-0">
                  <CheckCircleIcon class="h-4 w-4 stroke-[1.5]" />
                </div>
                <div class="flex flex-col leading-tight min-w-0">
                  <span class="text-xs font-medium text-ink-deep">Availability</span>
                  <span class="text-[11px] text-steel mt-0.5">Allow this product to be ordered.</span>
                </div>
              </div>
              <label class="relative inline-flex items-center cursor-pointer select-none shrink-0">
                <input type="checkbox" v-model="form.is_available" class="sr-only peer" />
                <div
                  class="w-9 h-5 bg-stone/40 peer-focus-visible:ring-2 peer-focus-visible:ring-ink-deep/20 rounded-full peer peer-checked:after:translate-x-4 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-ink-deep transition-colors">
                </div>
              </label>
            </div>
          </div>
        </div>

        <div class="flex flex-col gap-4">
          <div class="bg-white rounded-xl p-5 flex flex-col gap-4 h-full">
            <div class="flex items-center gap-2.5">
              <div class="h-7 w-7 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
                <AdjustmentsHorizontalIcon class="h-4 w-4 stroke-[1.5]" />
              </div>
              <div class="leading-tight">
                <h3 class="text-[13px] font-semibold text-ink-deep">Variants</h3>
                <p class="text-[11px] text-steel mt-0.5">Choose options for this product.</p>
              </div>
            </div>

            <div v-if="attributes.length === 0"
              class="py-8 text-center rounded-xl bg-surface-soft text-stone flex flex-col gap-2 items-center justify-center">
              <AdjustmentsHorizontalIcon class="h-6 w-6 text-stone/50 stroke-[1.5]" />
              <span class="text-xs font-medium">No attributes registered</span>
              <Link href="/admin/attributes"
                class="h-7 px-2.5 rounded-md bg-white text-xs text-ink-deep font-medium flex items-center gap-1.5 hover:bg-ink-deep hover:text-white transition-colors">
                <span>Manage attributes</span>
                <ArrowRightIcon class="h-3 w-3 stroke-2" />
              </Link>
            </div>

            <div v-else class="flex flex-col gap-3 overflow-y-auto max-h-[28rem] pr-1">
              <div v-for="attr in attributes" :key="attr.id"
                class="rounded-xl p-2.5 bg-surface-soft flex flex-col gap-1.5">
                <span class="text-xs font-medium text-ink-deep px-1.5 pt-0.5">
                  {{ attr.name }}
                </span>

                <div v-if="!attr.options || attr.options.length === 0" class="text-[11px] text-stone px-1.5 pb-1">
                  No options configured
                </div>

                <div v-else class="flex flex-col gap-0.5">
                  <label v-for="opt in attr.options" :key="opt.id"
                    class="flex items-center justify-between gap-2.5 px-2 h-9 rounded-lg cursor-pointer select-none transition-colors"
                    :class="form.attribute_option_ids.includes(opt.id)
                      ? 'bg-white text-ink-deep'
                      : 'text-steel hover:bg-white/60 hover:text-ink-deep'">
                    <div class="flex items-center gap-2.5 min-w-0">
                      <input type="checkbox" :value="opt.id" v-model="form.attribute_option_ids"
                        class="rounded border-hairline text-ink-deep focus:ring-ink-deep/20 h-3.5 w-3.5 shrink-0" />
                      <span class="text-xs font-medium truncate">{{ opt.option_value }}</span>
                    </div>
                    <span v-if="parseFloat(opt.additional_price) > 0"
                      class="text-[11px] text-steel font-medium tabular-nums shrink-0">
                      +{{ formatRupiah(opt.additional_price) }}
                    </span>
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-span-1 md:col-span-3 bg-white rounded-xl p-4 flex justify-between items-center">
          <button type="button" @click="handleCancel" :disabled="isSubmitting"
            class="h-9 px-3.5 rounded-lg bg-surface-soft hover:bg-surface-soft/60 text-steel hover:text-ink-deep text-xs font-medium flex items-center gap-1.5 disabled:opacity-40 disabled:cursor-not-allowed select-none cursor-pointer transition-colors">
            <XMarkIcon class="h-3.5 w-3.5 stroke-2" />
            <span>Cancel</span>
          </button>
          <button type="submit" :disabled="isSubmitting"
            class="h-9 px-4 rounded-lg bg-ink-deep hover:bg-charcoal text-white text-xs font-medium flex items-center gap-1.5 disabled:opacity-60 disabled:cursor-not-allowed select-none cursor-pointer transition-colors">
            <ArrowPathIcon v-if="isSubmitting" class="h-3.5 w-3.5 stroke-2 animate-spin" />
            <CheckIcon v-else class="h-3.5 w-3.5 stroke-2" />
            <span>{{ isEdit ? 'Save changes' : 'Add product' }}</span>
          </button>
        </div>
      </form>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import TextInput from '../../../Components/TextInput.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import { useCurrency } from '../../../Composables/useCurrency';
import {
  ArrowLeftIcon,
  ArrowRightIcon,
  ArrowPathIcon,
  CubeIcon,
  AdjustmentsHorizontalIcon,
  CheckCircleIcon,
  CheckIcon,
  XMarkIcon,
  ExclamationCircleIcon,
} from '@heroicons/vue/24/outline';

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
  image: null,
  is_available: props.product ? Boolean(props.product.is_available) : true,
  attribute_option_ids: props.product?.attribute_options?.map(o => o.id) || []
});

const imagePreview = ref(props.product?.image_url || null);

const handleImageChange = (e) => {
  const file = e.target.files[0];
  if (!file) return;
  if (imagePreview.value?.startsWith('blob:')) URL.revokeObjectURL(imagePreview.value);
  form.value.image = file;
  imagePreview.value = URL.createObjectURL(file);
};

onBeforeUnmount(() => {
  if (imagePreview.value?.startsWith('blob:')) URL.revokeObjectURL(imagePreview.value);
});

const handleSubmit = () => {
  isSubmitting.value = true;
  errors.value = {};

  const payload = {
    ...form.value,
    base_price: parseFloat(form.value.base_price) || 0,
    is_available: form.value.is_available ? 1 : 0,
  };

  if (!(payload.image instanceof File)) {
    delete payload.image;
  }

  const options = {
    forceFormData: true,
    onError: (errs) => {
      errors.value = errs;
    },
    onFinish: () => {
      isSubmitting.value = false;
    },
  };

  if (props.isEdit) {
    router.post(`/admin/products/${props.id}`, { ...payload, _method: 'put' }, options);
  } else {
    router.post('/admin/products', payload, options);
  }
};

const handleCancel = () => {
  router.visit('/admin/products');
};
</script>
