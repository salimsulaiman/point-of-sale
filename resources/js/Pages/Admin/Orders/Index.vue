<template>
  <AdminLayout title="Order History">
    <div class="flex flex-col gap-6">
      
      <!-- Filter Toolbar -->
      <div class="bg-white rounded-xl border border-hairline-soft p-5 flex flex-wrap gap-4 items-center justify-between">
        <div class="flex gap-2">
          <!-- Status select filter -->
          <div class="w-36">
            <SelectInput 
              v-model="statusFilter"
              :options="statusOptions"
              placeholder="All Statuses"
            />
          </div>

          <!-- Type filter -->
          <div class="w-36">
            <SelectInput 
              v-model="typeFilter"
              :options="typeOptions"
              placeholder="All Methods"
            />
          </div>
        </div>

        <button 
          @click="loadOrders"
          class="h-10 px-4 border border-hairline rounded-lg font-sans font-bold text-xs text-charcoal hover:bg-surface-soft active:bg-surface-soft cursor-pointer select-none"
        >
          Reload
        </button>
      </div>

      <!-- Orders Table -->
      <div class="bg-white rounded-xl border border-hairline-soft overflow-hidden shadow-sm">
        <div v-if="isLoading" class="p-8 flex flex-col gap-4">
          <div v-for="n in 3" :key="n" class="h-14 bg-surface-soft/60 rounded-xl animate-pulse"></div>
        </div>

        <div v-else-if="orders.length === 0" class="py-20 text-center text-stone flex flex-col gap-3 items-center justify-center">
          <ClipboardDocumentListIcon class="h-12 w-12 text-stone/30" />
          <span class="text-sm font-semibold">No orders history available</span>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-hairline-soft bg-surface-soft/40 text-[10px] text-charcoal font-bold uppercase tracking-wider">
                <th class="px-6 py-4">Invoice Ref</th>
                <th class="px-6 py-4">Type</th>
                <th class="px-6 py-4">Table</th>
                <th class="px-6 py-4">Payment Method</th>
                <th class="px-6 py-4 text-right">Total Price</th>
                <th class="px-6 py-4 text-center">Status</th>
                <th class="px-6 py-4">Date / Time</th>
                <th class="px-6 py-4 text-center">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft text-xs text-ink">
              <tr 
                v-for="order in filteredOrders" 
                :key="order.id"
                class="hover:bg-surface-soft/20 transition-colors"
              >
                <td class="px-6 py-4 font-bold text-ink-deep">{{ order.order_reference }}</td>
                <td class="px-6 py-4">
                  <span class="capitalize">{{ order.order_type.replace('_', ' ') }}</span>
                </td>
                <td class="px-6 py-4 font-semibold text-charcoal">
                  {{ order.table ? 'Table ' + order.table.table_number : '-' }}
                </td>
                <td class="px-6 py-4 uppercase font-bold text-steel">{{ order.payment_method.replace('_', ' ') }}</td>
                <td class="px-6 py-4 text-right font-extrabold text-ink-deep">{{ formatRupiah(order.total_price) }}</td>
                <td class="px-6 py-4 text-center">
                  <Badge :variant="badgeVariantMap[order.payment_status]">
                    {{ order.payment_status }}
                  </Badge>
                </td>
                <td class="px-6 py-4 text-stone font-semibold">
                  {{ formatDate(order.created_at) }}
                </td>
                <td class="px-6 py-4 text-center">
                  <button 
                    @click="openDetails(order)"
                    class="px-3 py-1.5 rounded-lg border border-hairline hover:bg-surface-soft active:bg-surface-soft text-charcoal font-bold text-[10px] cursor-pointer"
                  >
                    Detail
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ORDER DETAIL DIALOG MODAL -->
    <Modal :show="showDetailModal" max-width="md" @close="showDetailModal = false">
      <template #title>Order Details</template>

      <div v-if="selectedOrder" class="flex flex-col gap-6">
        <!-- Invoice summary card -->
        <div class="p-5 bg-surface-soft/40 border border-hairline-soft rounded-xl flex flex-col gap-3 text-xs">
          <div class="flex justify-between">
            <span class="text-charcoal font-semibold">Invoice Ref:</span>
            <span class="text-ink-deep font-extrabold">{{ selectedOrder.order_reference }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-charcoal font-semibold">Dining Option:</span>
            <span class="text-ink-deep font-bold capitalize">{{ selectedOrder.order_type.replace('_', ' ') }}</span>
          </div>
          <div class="flex justify-between" v-if="selectedOrder.table">
            <span class="text-charcoal font-semibold">Table Number:</span>
            <span class="text-ink-deep font-bold">Table {{ selectedOrder.table.table_number }}</span>
          </div>
          <div class="flex justify-between" v-if="selectedOrder.customer_name">
            <span class="text-charcoal font-semibold">Customer Name:</span>
            <span class="text-ink-deep font-bold capitalize">{{ selectedOrder.customer_name }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-charcoal font-semibold">Payment Method:</span>
            <span class="text-ink-deep font-bold uppercase">{{ selectedOrder.payment_method.replace('_', ' ') }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-charcoal font-semibold">Order Time:</span>
            <span class="text-ink-deep font-semibold">{{ formatDate(selectedOrder.created_at) }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-charcoal font-semibold">Status:</span>
            <Badge :variant="badgeVariantMap[selectedOrder.payment_status]">
              {{ selectedOrder.payment_status }}
            </Badge>
          </div>
        </div>

        <!-- Items log -->
        <div class="flex flex-col gap-3">
          <span class="text-[10px] font-bold text-charcoal uppercase tracking-wider">Order Items</span>
          
          <div 
            v-for="item in selectedOrder.items" 
            :key="item.id"
            class="p-4 border border-hairline-soft rounded-xl flex flex-col gap-2 bg-white"
          >
            <div class="flex justify-between items-start text-xs">
              <div class="flex flex-col gap-0.5">
                <span class="font-bold text-ink-deep">{{ item.product.name }} (x{{ item.quantity }})</span>
                <!-- custom options selections -->
                <span v-if="item.options && item.options.length > 0" class="text-[10px] text-stone font-semibold">
                  {{ item.options.map(o => o.attribute_option.option_value).join(' / ') }}
                </span>
                <span v-if="item.notes" class="text-[10px] text-attention-bg bg-attention-bg/5 border border-attention-bg/10 rounded px-2 py-0.5 mt-1 self-start">
                  Note: "{{ item.notes }}"
                </span>
              </div>
              <span class="font-extrabold text-ink-deep">{{ formatRupiah(item.subtotal) }}</span>
            </div>
          </div>
        </div>

        <!-- Order Subtotal, Tax, Rounding, Total -->
        <div class="flex flex-col gap-2 border-t border-hairline-soft pt-4 text-xs bg-white">
          <div class="flex justify-between">
            <span class="text-charcoal font-semibold">Subtotal:</span>
            <span class="text-ink-deep font-bold">{{ formatRupiah(selectedOrder.subtotal) }}</span>
          </div>
          <div class="flex justify-between" v-if="parseFloat(selectedOrder.tax_rate) > 0">
            <span class="text-charcoal font-semibold">Tax ({{ parseFloat(selectedOrder.tax_rate) }}%):</span>
            <span class="text-ink-deep font-bold">{{ formatRupiah(selectedOrder.tax_amount) }}</span>
          </div>
          <div class="flex justify-between text-stone">
            <span class="font-semibold">Rounding:</span>
            <span class="font-bold">{{ formatRupiah(selectedOrder.total_price - (parseFloat(selectedOrder.subtotal) + parseFloat(selectedOrder.tax_amount))) }}</span>
          </div>
          <div class="flex justify-between items-center font-bold border-t border-dashed border-hairline-soft pt-2 mt-1">
            <span class="text-charcoal">Total Price (Rounded):</span>
            <span class="font-sans font-extrabold text-base text-ink-deep">{{ formatRupiah(selectedOrder.total_price) }}</span>
          </div>
        </div>
      </div>

      <template #footer>
        <div class="flex gap-2 w-full justify-between">
          <div class="flex gap-2">
            <!-- Allow cashier/admin to approve cash payment directly -->
            <button 
              v-if="selectedOrder && selectedOrder.payment_status === 'pending' && selectedOrder.payment_method === 'cash'"
              @click="handleApprovePayment"
              class="px-4 py-2 bg-success-bg text-white rounded-lg font-bold text-xs tracking-tight hover:bg-success-bg/95 active:scale-95 transition-all select-none cursor-pointer animate-fade-in"
            >
              Confirm Paid (Cash)
            </button>
            
            <!-- Allow cashier/admin to edit order items for unpaid cash orders -->
            <button 
              v-if="selectedOrder && selectedOrder.payment_status === 'pending' && selectedOrder.payment_method === 'cash'"
              @click="startEditing"
              class="px-4 py-2 border border-ink-deep text-ink-deep rounded-lg font-bold text-xs tracking-tight hover:bg-ink-deep/5 active:scale-95 transition-all select-none cursor-pointer flex items-center gap-1.5"
            >
              <PencilIcon class="h-4 w-4 shrink-0" />
              Edit Items
            </button>
            
            <!-- Print Receipt Button -->
            <button
              v-if="selectedOrder"
              @click="handlePrintReceipt(selectedOrder)"
              class="px-4 py-2 border border-ink-deep text-ink-deep rounded-lg font-bold text-xs tracking-tight hover:bg-ink-deep/5 active:scale-95 transition-all select-none cursor-pointer flex items-center gap-1.5"
            >
              <PrinterIcon class="h-4 w-4 shrink-0" />
              Print Receipt
            </button>
          </div>

          <Button variant="ghost" @click="showDetailModal = false">Close</Button>
        </div>
      </template>
    </Modal>

    <!-- EDIT ORDER ITEMS MODAL -->
    <Modal :show="showEditModal" max-width="lg" @close="showEditModal = false">
      <template #title>Edit Order Items</template>

      <div class="flex flex-col gap-5">
        <!-- Item List -->
        <div class="flex flex-col gap-4 max-h-[350px] overflow-y-auto pr-1">
          <div 
            v-for="(item, idx) in editItems" 
            :key="idx" 
            class="p-4 border border-hairline-soft rounded-xl bg-white flex flex-col gap-2"
          >
            <div class="flex justify-between items-start">
              <span class="font-bold text-ink-deep text-xs">{{ item.name }}</span>
            </div>

            <!-- Variant Option Selectors -->
            <div v-if="item.variants && item.variants.length > 0" class="flex flex-wrap gap-2 mt-1">
              <div v-for="v in item.variants" :key="v.attribute_id" class="flex flex-col gap-1 w-36">
                <span class="text-[9px] text-stone font-bold uppercase">{{ v.name }}</span>
                <SelectInput 
                  v-model="item.selectedOptions[v.name]" 
                  :options="getVariantOptions(v)"
                  placeholder="Select..."
                />
              </div>
            </div>

            <!-- Quantity, Notes & Remove -->
            <div class="flex justify-between items-center mt-2 bg-surface-soft/40 p-2 rounded-lg border border-hairline-soft">
              <div class="flex items-center gap-2">
                <button 
                  type="button"
                  @click="item.quantity = Math.max(1, item.quantity - 1)"
                  class="h-6 w-6 bg-white border border-hairline-soft rounded flex items-center justify-center font-bold text-xs select-none cursor-pointer"
                >
                  -
                </button>
                <span class="text-xs font-bold w-4 text-center">{{ item.quantity }}</span>
                <button 
                  type="button"
                  @click="item.quantity++"
                  class="h-6 w-6 bg-white border border-hairline-soft rounded flex items-center justify-center font-bold text-xs select-none cursor-pointer"
                >
                  +
                </button>
              </div>
              
              <input 
                v-model="item.notes" 
                type="text" 
                placeholder="Special notes..."
                class="flex-1 mx-3 h-8 px-2 border border-hairline rounded-lg text-[10px] focus:outline-none focus:border-ink-deep placeholder:text-stone bg-white"
              />

              <button 
                type="button" 
                @click="removeEditItem(idx)"
                class="text-critical-bg hover:text-critical-bg/85 font-bold text-xs cursor-pointer"
              >
                Remove
              </button>
            </div>
          </div>
        </div>

        <!-- Add New Product section -->
        <div class="border-t border-hairline-soft pt-4 flex flex-col gap-2">
          <span class="text-[10px] font-bold text-charcoal uppercase tracking-wider">Add New Menu Item</span>
          <div class="flex gap-2">
            <div class="flex-1">
              <SelectInput 
                v-model="productToAddId"
                :options="productOptions"
                placeholder="Select product to add..."
              />
            </div>
            <button 
              type="button" 
              @click="addProductToEditList" 
              class="px-4 bg-ink-deep text-white text-xs font-bold rounded-lg hover:bg-charcoal active:scale-95 cursor-pointer"
            >
              Add
            </button>
          </div>
        </div>

        <!-- Total Price -->
        <div class="flex justify-between items-center border-t border-hairline-soft pt-4 text-xs">
          <span class="text-charcoal font-bold">New Total Price:</span>
          <span class="font-sans font-extrabold text-base text-ink-deep">{{ formatRupiah(editTotalPrice) }}</span>
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showEditModal = false">Cancel</Button>
        <Button variant="ink" :loading="isEditingSubmitting" @click="saveEditedItems">
          Save Changes
        </Button>
      </template>
    </Modal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { ClipboardDocumentListIcon, ChevronDownIcon, PrinterIcon, PencilIcon } from '@heroicons/vue/24/outline';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Modal from '../../../Components/Modal.vue';
import Button from '../../../Components/Button.vue';
import Badge from '../../../Components/Badge.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import { useCurrency } from '../../../Composables/useCurrency';

const props = defineProps({
  orders: {
    type: Array,
    required: true
  },
  products: {
    type: Array,
    required: true
  }
});

const { formatRupiah } = useCurrency();

const orders = computed(() => props.orders);
const products = computed(() => props.products);
const isLoading = ref(false);
const statusFilter = ref('');
const typeFilter = ref('');

const statusOptions = [
  { value: '', label: 'All Statuses' },
  { value: 'pending', label: 'Pending' },
  { value: 'paid', label: 'Paid' },
  { value: 'failed', label: 'Failed' },
  { value: 'expired', label: 'Expired' }
];

const typeOptions = [
  { value: '', label: 'All Methods' },
  { value: 'dine_in', label: 'Dine In' },
  { value: 'takeaway', label: 'Takeaway' }
];

// Modal details
const showDetailModal = ref(false);
const selectedOrderId = ref(null);
const selectedOrder = computed(() => {
  if (!selectedOrderId.value) return null;
  return props.orders.find(o => o.id === selectedOrderId.value);
});

// Edit items modal state
const showEditModal = ref(false);
const editItems = ref([]);
const isEditingSubmitting = ref(false);
const productToAddId = ref('');

const productOptions = computed(() => {
  return products.value
    .filter(p => p.is_available)
    .map(p => ({
      value: p.id,
      label: p.name + ' - ' + formatRupiah(p.base_price)
    }));
});

const badgeVariantMap = {
  paid: 'success',
  pending: 'warning',
  failed: 'danger',
  expired: 'danger'
};

const loadOrders = () => {
  isLoading.value = true;
  router.reload({
    only: ['orders'],
    onFinish: () => {
      isLoading.value = false;
    }
  });
};

const filteredOrders = computed(() => {
  let result = orders.value;

  if (statusFilter.value !== '') {
    result = result.filter(o => o.payment_status === statusFilter.value);
  }

  if (typeFilter.value !== '') {
    result = result.filter(o => o.order_type === typeFilter.value);
  }

  return result;
});

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  const date = new Date(dateStr);
  return date.toLocaleDateString('en-US', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
};

const openDetails = (order) => {
  selectedOrderId.value = order.id;
  showDetailModal.value = true;
};

// Cashier confirm cash payment lunas
const handleApprovePayment = () => {
  if (!selectedOrder.value) return;

  router.post(`/admin/orders/${selectedOrder.value.id}/pay`, {}, {
    onSuccess: () => {
      alert('Order successfully marked as PAID.');
      showDetailModal.value = false;
    },
    onError: (errs) => {
      alert(errs.message || 'Failed to confirm payment.');
    }
  });
};

// Edit Items modal handlers
const startEditing = () => {
  editItems.value = selectedOrder.value.items.map(item => {
    const prodInCatalog = products.value.find(p => p.id === item.product_id);
    const variants = prodInCatalog ? prodInCatalog.variants : [];

    const selectedOpts = {};
    if (item.options) {
      item.options.forEach(o => {
        const matchingVariant = variants.find(v => v.options.some(opt => opt.id === o.attribute_option_id));
        if (matchingVariant) {
          selectedOpts[matchingVariant.name] = o.attribute_option_id;
        }
      });
    }

    return {
      product_id: item.product_id,
      name: item.product.name,
      base_price: prodInCatalog ? prodInCatalog.base_price : parseFloat(item.price_at_sale),
      quantity: item.quantity,
      notes: item.notes || '',
      variants: variants,
      selectedOptions: selectedOpts
    };
  });
  showEditModal.value = true;
};

const removeEditItem = (index) => {
  editItems.value.splice(index, 1);
};

const addProductToEditList = () => {
  if (!productToAddId.value) return;
  const prod = products.value.find(p => p.id === parseInt(productToAddId.value));
  if (!prod) return;

  // Check if product already exists in edit list
  const existing = editItems.value.find(i => i.product_id === prod.id);
  if (existing) {
    existing.quantity += 1;
    productToAddId.value = '';
    return;
  }

  // Pre-select first options
  const selectedOpts = {};
  prod.variants.forEach(v => {
    if (v.options.length > 0) {
      selectedOpts[v.name] = v.options[0].id;
    }
  });

  editItems.value.push({
    product_id: prod.id,
    name: prod.name,
    base_price: prod.base_price,
    quantity: 1,
    notes: '',
    variants: prod.variants,
    selectedOptions: selectedOpts
  });

  productToAddId.value = '';
};

const editTotalPrice = computed(() => {
  return editItems.value.reduce((total, item) => {
    let price = item.base_price;
    if (item.selectedOptions && item.variants) {
      Object.keys(item.selectedOptions).forEach(vName => {
        const optId = item.selectedOptions[vName];
        const v = item.variants.find(v => v.name === vName);
        if (v) {
          const opt = v.options.find(o => o.id === optId);
          if (opt) {
            price += parseFloat(opt.additional_price || 0);
          }
        }
      });
    }
    return total + (price * item.quantity);
  }, 0);
});

const getVariantOptions = (v) => {
  if (!v || !v.options) return [];
  return v.options.map(opt => ({
    value: opt.id,
    label: opt.value + (parseFloat(opt.additional_price) > 0 ? ` (+${formatRupiah(opt.additional_price)})` : '')
  }));
};

const saveEditedItems = () => {
  if (editItems.value.length === 0) {
    alert('Please add at least one item.');
    return;
  }
  
  isEditingSubmitting.value = true;
  
  const payload = {
    items: editItems.value.map(item => ({
      product_id: item.product_id,
      quantity: item.quantity,
      notes: item.notes || null,
      attribute_option_ids: Object.values(item.selectedOptions)
    }))
  };

  router.put(`/admin/orders/${selectedOrder.value.id}/items`, payload, {
    onSuccess: () => {
      alert('Order items updated successfully.');
      showEditModal.value = false;
    },
    onError: (errs) => {
      alert(errs.message || 'Failed to update order items.');
    },
    onFinish: () => {
      isEditingSubmitting.value = false;
    }
  });
};

const handlePrintReceipt = (order) => {
  const iframe = document.createElement('iframe');
  iframe.style.position = 'fixed';
  iframe.style.right = '0';
  iframe.style.bottom = '0';
  iframe.style.width = '0';
  iframe.style.height = '0';
  iframe.style.border = '0';
  document.body.appendChild(iframe);

  const itemsHtml = order.items.map(item => `
    <div style="margin-bottom: 8px;">
      <div style="display: flex; justify-content: space-between;">
        <span>${item.product.name} (x${item.quantity})</span>
        <span>${formatRupiah(item.subtotal)}</span>
      </div>
      ${item.options && item.options.length > 0 ? `
        <div style="font-size: 10px; color: #8595a4; margin-left: 8px;">
          + ${item.options.map(o => o.attribute_option?.option_value || o.attribute_option?.value).join(', ')}
        </div>
      ` : ''}
      ${item.notes ? `
        <div style="font-size: 10px; color: #f2a918; margin-left: 8px; font-style: italic;">
          "${item.notes}"
        </div>
      ` : ''}
    </div>
  `).join('');

  const tableInfo = order.table ? `<p style="margin: 2px 0 0 0;">Table: ${order.table.table_number}</p>` : '';
  const customerInfo = order.customer_name ? `<p style="margin: 2px 0 0 0;">Customer: ${order.customer_name}</p>` : '';
  const dateFormatted = formatDate(order.created_at);

  const htmlContent = `
    <html>
      <head>
        <title>Print Invoice - ${order.order_reference}</title>
        <style>
          body {
            font-family: monospace;
            font-size: 12px;
            color: #1c1e21;
            margin: 0;
            padding: 20px;
            width: 280px;
          }
          .text-center { text-align: center; }
          .border-b-dashed { border-bottom: 1px dashed #ced0d4; }
          .py-4 { padding-top: 12px; padding-bottom: 12px; }
          .mb-4 { margin-bottom: 12px; }
          .font-bold { font-weight: bold; }
          .flex { display: flex; }
          .justify-between { justify-content: space-between; }
        </style>
      </head>
      <body>
        <div class="text-center border-b-dashed py-4 mb-4">
          <h3 style="margin: 0 0 4px 0; font-size: 14px;">POS RESTAURANT APP</h3>
          <p style="margin: 0; font-size: 10px;">POS System</p>
          <p style="margin: 4px 0 0 0; font-size: 9px;">${dateFormatted}</p>
        </div>
        
        <div class="border-b-dashed py-4 mb-4" style="line-height: 1.4;">
          <p style="margin: 0;">Inv: ${order.order_reference}</p>
          <p style="margin: 0;">Type: ${order.order_type === 'dine_in' ? 'DINE IN' : 'TAKEAWAY'}</p>
          ${tableInfo}
          ${customerInfo}
        </div>

        <div class="border-b-dashed py-4 mb-4">
          ${itemsHtml}
        </div>

        <div class="py-4 font-bold border-b-dashed mb-4" style="line-height: 1.5; font-size: 11px;">
          <div class="flex justify-between" style="font-weight: normal;">
            <span>Subtotal:</span>
            <span>${formatRupiah(order.subtotal)}</span>
          </div>
          ${parseFloat(order.tax_rate) > 0 ? `
            <div class="flex justify-between" style="font-weight: normal;">
              <span>Tax (${parseFloat(order.tax_rate)}%):</span>
              <span>${formatRupiah(order.tax_amount)}</span>
            </div>
          ` : ''}
          <div class="flex justify-between" style="font-weight: normal; color: #8595a4;">
            <span>Rounding:</span>
            <span>${formatRupiah(order.total_price - (parseFloat(order.subtotal) + parseFloat(order.tax_amount)))}</span>
          </div>
          <div class="flex justify-between" style="font-size: 13px; font-weight: bold; margin-top: 4px;">
            <span>TOTAL (ROUNDED):</span>
            <span>${formatRupiah(order.total_price)}</span>
          </div>
          <div class="flex justify-between" style="font-size: 11px; margin-top: 6px; font-weight: normal;">
            <span>Method:</span>
            <span style="text-transform: uppercase;">${order.payment_method.replace('_', ' ')}</span>
          </div>
          <div class="flex justify-between" style="font-size: 11px; margin-top: 2px; font-weight: normal;">
            <span>Status:</span>
            <span style="text-transform: uppercase; color: ${order.payment_status === 'paid' ? '#31a24c' : '#e41e3f'}">${order.payment_status}</span>
          </div>
        </div>

        <div class="text-center" style="font-size: 10px; padding-top: 8px;">
          Thank you for your visit!
        </div>

        <script>
          window.onload = function() {
            window.print();
            setTimeout(function() {
              window.frameElement.remove();
            }, 100);
          };
        <\/script>
      </body>
    </html>
  `;

  iframe.contentDocument.write(htmlContent);
  iframe.contentDocument.close();
};
</script>
