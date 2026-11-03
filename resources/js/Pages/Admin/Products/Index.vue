<template>
  <AdminLayout title="Manage Products">
    <div class="flex flex-col gap-4">
      <div class="bg-white rounded-xl p-4 flex justify-between items-center gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="h-8 w-8 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
            <CubeIcon class="h-4 w-4 stroke-[1.5]" />
          </div>
          <div class="leading-tight min-w-0">
            <h3 class="text-[13px] font-semibold text-ink-deep">Products</h3>
            <p class="text-[11px] text-steel mt-0.5">{{ products.length }} registered</p>
          </div>
        </div>

        <Link href="/admin/products/create"
          class="h-9 px-3.5 rounded-lg bg-ink-deep hover:bg-charcoal text-white text-xs font-medium flex items-center gap-1.5 select-none cursor-pointer transition-colors duration-150 shrink-0">
          <PlusIcon class="h-3.5 w-3.5 stroke-2" />
          <span>Add product</span>
        </Link>
      </div>

      <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div v-for="n in 3" :key="n" class="h-80 bg-white/70 rounded-xl animate-pulse"></div>
      </div>

      <div v-else-if="products.length === 0"
        class="bg-white rounded-xl py-20 text-center text-stone flex flex-col gap-2 items-center justify-center">
        <CubeIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
        <span class="text-xs font-medium">No products configured</span>
        <span class="text-[11px] text-stone/80">Add your first product to start selling</span>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div v-for="product in products" :key="product.id"
          class="group bg-white rounded-xl p-3 flex flex-col justify-between gap-4 transition-shadow duration-150 hover:shadow-md hover:shadow-ink-deep/5">
          <div class="flex flex-col gap-3">
            <div
              class="relative w-full aspect-[16/10] bg-surface-soft rounded-lg flex items-center justify-center overflow-hidden">
              <img v-if="product.image_url" :src="product.image_url" class="h-full w-full object-cover"
                :class="product.is_available ? '' : 'grayscale opacity-60'" />
              <span v-else class="text-sm font-semibold text-stone/50 uppercase tracking-wider">
                {{ product.name.substr(0, 2) }}
              </span>

              <span
                class="absolute top-2 left-2 h-6 px-2 rounded-md bg-white/90 backdrop-blur text-[11px] font-medium text-ink-deep flex items-center gap-1">
                <TagIcon class="h-3 w-3 text-steel stroke-[1.5]" />
                {{ product.category_name || 'Uncategorized' }}
              </span>
            </div>

            <div class="px-1 flex flex-col gap-1">
              <div class="flex items-start justify-between gap-3">
                <h4 class="text-sm font-semibold text-ink-deep leading-snug truncate">{{ product.name }}</h4>
                <span class="text-[13px] font-semibold text-ink-deep tabular-nums shrink-0">
                  {{ formatRupiah(product.base_price) }}
                </span>
              </div>

              <p class="text-[11px] text-steel line-clamp-2 leading-relaxed min-h-[2.6em]">
                {{ product.description || 'No product description available.' }}
              </p>

              <span v-if="!product.is_available" class="text-[11px] font-medium text-critical-bg">
                Currently unavailable
              </span>
            </div>

            <div class="p-2.5 rounded-lg bg-surface-soft/70 flex flex-col gap-2">
              <div class="flex items-center gap-1.5 text-[11px] font-medium text-ink-deep">
                <AdjustmentsHorizontalIcon class="h-3.5 w-3.5 text-steel stroke-[1.5]" />
                <span>Variants</span>
              </div>

              <div v-if="product.variants.length === 0" class="text-[11px] text-stone">
                No variants linked
              </div>

              <div v-else class="flex flex-col gap-2">
                <div v-for="variant in product.variants" :key="variant.attribute_id" class="flex flex-col gap-1">
                  <span class="text-[11px] text-steel">{{ variant.name }}</span>
                  <div class="flex flex-wrap gap-1">
                    <span v-for="option in variant.options" :key="option.value"
                      class="h-5 px-2 rounded bg-white text-[10px] font-medium text-charcoal flex items-center">
                      {{ option.value }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-[1fr_auto] gap-2">
            <Link :href="`/admin/products/${product.id}/edit`"
              class="h-9 rounded-lg bg-surface-soft hover:bg-ink-deep hover:text-white text-ink-deep text-xs font-medium flex items-center justify-center gap-1.5 select-none cursor-pointer transition-colors duration-150">
              <PencilSquareIcon class="h-3.5 w-3.5 stroke-[1.5]" />
              <span>Edit</span>
            </Link>
            <button @click="handleDelete(product)"
              class="h-9 w-9 rounded-lg bg-surface-soft text-steel hover:bg-critical-bg/10 hover:text-critical-bg flex items-center justify-center select-none cursor-pointer transition-colors duration-150"
              title="Delete">
              <TrashIcon class="h-4 w-4 stroke-[1.5]" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import { useCurrency } from '../../../Composables/useCurrency';
import {
  CubeIcon,
  PlusIcon,
  TagIcon,
  AdjustmentsHorizontalIcon,
  PencilSquareIcon,
  TrashIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  products: {
    type: Array,
    required: true
  }
});

const { formatRupiah } = useCurrency();

const products = computed(() => props.products);
const isLoading = computed(() => false);

const handleDelete = (prod) => {
  if (confirm(`Are you sure you want to delete product "${prod.name}"?`)) {
    router.delete(`/admin/products/${prod.id}`, {
      onError: () => {
        alert('Failed to delete product.');
      }
    });
  }
};</script>
