<template>
  <AdminLayout title="Manage Products">
    <div class="flex flex-col gap-6">
      
      <!-- Toolbar -->
      <div class="bg-white rounded-xl border border-hairline-soft p-5 flex justify-between items-center">
        <span class="text-xs font-bold text-charcoal">Total: {{ products.length }} Registered Products</span>
        <Link href="/admin/products/create">
          <Button variant="primary" size="sm">
            Add New Product
          </Button>
        </Link>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="n in 3" :key="n" class="h-44 bg-surface-soft/60 rounded-xl animate-pulse"></div>
      </div>

      <div v-else-if="products.length === 0" class="bg-white rounded-xl border border-hairline-soft py-20 text-center text-stone flex flex-col gap-3 items-center justify-center">
        <svg class="h-12 w-12 text-stone/30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
        <span class="text-sm font-semibold">No products configured</span>
      </div>

      <!-- Products Grid -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div 
          v-for="product in products" 
          :key="product.id"
          class="bg-white border border-hairline-soft rounded-xl p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition-shadow relative"
        >
          <div>
            <!-- Header (Category & Availability) -->
            <div class="flex justify-between items-center mb-3">
              <span class="text-[9px] font-bold text-primary bg-primary/5 px-2.5 py-1 rounded-full border border-primary/10 uppercase tracking-wide">
                {{ product.category_name || 'Uncategorized' }}
              </span>

              <Badge :variant="product.is_available ? 'success' : 'danger'">
                {{ product.is_available ? 'Available' : 'Unavailable' }}
              </Badge>
            </div>

            <!-- Image preview or initial -->
            <div class="w-full aspect-16/10 bg-surface-soft rounded-xl flex items-center justify-center text-stone font-bold text-lg overflow-hidden mb-4 relative">
              <img v-if="product.image" :src="product.image" class="h-full w-full object-cover" />
              <span v-else class="opacity-35 uppercase tracking-widest text-sm">{{ product.name.substr(0, 2) }}</span>
            </div>

            <!-- Details -->
            <h4 class="font-sans font-bold text-base text-ink-deep leading-snug truncate">{{ product.name }}</h4>
            <p class="font-sans text-xs text-charcoal mt-1 line-clamp-2 leading-relaxed">
              {{ product.description || 'No product description available.' }}
            </p>

            <!-- Price -->
            <div class="mt-3 font-sans font-extrabold text-sm text-ink-deep">
              {{ formatRupiah(product.base_price) }}
            </div>

            <!-- Active Options list -->
            <div class="mt-4 border-t border-hairline-soft pt-3 flex flex-col gap-1.5">
              
              <div v-if="product.variants.length === 0" class="text-[10px] text-stone italic">
                No variants/options linked
              </div>
              
              <div v-else class="flex flex-col gap-1">
                <div v-for="variant in product.variants" :key="variant.attribute_id" class="text-[10px] text-charcoal">
                  <span class="font-bold">{{ variant.name }}: </span> 
                  <span class="text-stone font-semibold">
                    {{ variant.options.map(o => o.value).join(', ') }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div class="mt-6 flex justify-end gap-2 border-t border-hairline-soft pt-4">
            <Link :href="`/admin/products/${product.id}/edit`">
              <button 
                class="px-4 py-2 border border-hairline text-charcoal rounded-full hover:bg-surface-soft font-bold text-xs select-none cursor-pointer"
              >
                Edit
              </button>
            </Link>
            <button 
              @click="handleDelete(product)"
              class="px-4 py-2 border border-critical-bg/25 text-critical-bg rounded-full hover:bg-critical-bg/5 hover:border-critical-bg font-bold text-xs select-none cursor-pointer"
            >
              Delete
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
import Button from '../../../Components/Button.vue';
import Badge from '../../../Components/Badge.vue';
import { useCurrency } from '../../../Composables/useCurrency';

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
