<template>
  <AdminLayout title="Manage Tables">
    <div class="flex flex-col gap-6">
      
      <!-- Toolbar -->
      <div class="bg-white rounded-xl border border-hairline-soft p-5 flex justify-between items-center">
        <span class="text-xs font-bold text-charcoal">Total: {{ tables.length }} Dining Tables</span>
        <Button variant="ink" size="sm" @click="openCreateModal">
          Add New Table
        </Button>
      </div>

      <!-- Tables list grid -->
      <div v-if="isLoading" class="p-8 flex flex-col gap-4">
        <div v-for="n in 3" :key="n" class="h-14 bg-surface-soft/60 rounded-xl animate-pulse"></div>
      </div>

      <div v-else-if="tables.length === 0" class="bg-white rounded-xl border border-hairline-soft py-20 text-center text-stone flex flex-col gap-3 items-center justify-center">
        <TableCellsIcon class="h-12 w-12 text-stone/30" />
        <span class="text-sm font-semibold">No tables configured</span>
      </div>

      <!-- Table registers -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div 
          v-for="t in tables" 
          :key="t.id"
          class="bg-white border border-hairline-soft rounded-xl p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition-shadow relative overflow-hidden"
        >
          <!-- Table number header -->
          <div class="flex justify-between items-start">
            <div class="flex flex-col gap-1">
              <span class="text-[10px] font-bold text-stone uppercase tracking-widest">Table Number</span>
              <h3 class="font-sans font-extrabold text-2xl text-ink-deep leading-none">
                {{ t.table_number }}
              </h3>
            </div>
            
            <Badge :variant="t.status === 'occupied' ? 'danger' : 'success'">
              {{ t.status === 'occupied' ? 'Occupied' : 'Empty' }}
            </Badge>
          </div>

          <!-- QR details -->
          <div class="mt-6 p-4 bg-surface-soft/40 border border-hairline-soft rounded-xl flex items-center gap-4">
            <!-- QR preview thumbnail -->
            <div class="h-16 w-16 bg-white border border-hairline p-1 rounded-lg flex-shrink-0 flex items-center justify-center cursor-pointer hover:scale-105 transition-transform" @click="openQrPreview(t)">
              <img 
                :src="`https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${encodeURIComponent(getQrUrl(t))}`"
                class="w-full h-full object-contain"
                alt="Table QR"
              />
            </div>

            <div class="flex-1 min-w-0 flex flex-col gap-0.5">
              <span class="text-[9px] font-bold text-charcoal uppercase tracking-wide">Dynamic QR Scan Link</span>
              <a :href="getQrUrl(t)" target="_blank" class="text-xs text-ink-deep font-bold truncate hover:underline block">
                {{ getQrUrl(t) }}
              </a>
              <span class="text-[9px] text-stone truncate font-semibold mt-1">Token: {{ t.qr_code_token }}</span>
            </div>
          </div>

          <!-- Actions -->
          <div class="mt-6 flex justify-between items-center border-t border-hairline-soft pt-4">
            <button 
              @click="handleRegenerateQr(t)"
              class="text-xs font-bold text-ink-deep hover:underline cursor-pointer select-none flex items-center gap-1.5"
            >
              <ArrowPathIcon class="h-3.5 w-3.5" />
              Refresh Token
            </button>

            <div class="flex gap-2">
              <button 
                @click="openEditModal(t)"
                class="px-4 py-2 border border-hairline text-charcoal rounded-lg hover:bg-surface-soft font-bold text-xs select-none cursor-pointer"
              >
                Edit
              </button>
              <button 
                @click="handleDelete(t)"
                class="px-4 py-2 border border-critical-bg/25 text-critical-bg rounded-lg hover:bg-critical-bg/5 hover:border-critical-bg font-bold text-xs select-none cursor-pointer"
              >
                Delete
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- CREATE/EDIT TABLE NUMBER MODAL -->
    <Modal :show="showModal" max-width="md" @close="showModal = false">
      <template #title>{{ isEdit ? 'Edit Table Number' : 'Add New Table' }}</template>

      <div class="flex flex-col gap-4">
        <TextInput
          v-model="form.table_number"
          label="Table Number"
          placeholder="e.g. 04, 05, VIP-1..."
          :error="errors.table_number"
        />

        <div v-if="isEdit" class="w-full">
          <SelectInput 
            v-model="form.status"
            label="Table Status"
            :options="statusOptions"
          />
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showModal = false">Cancel</Button>
        <Button variant="ink" :loading="isSubmitting" @click="handleSubmit">
          {{ isEdit ? 'Save Changes' : 'Add Table' }}
        </Button>
      </template>
    </Modal>

    <!-- PRINT PREVIEW QR CODE MODAL -->
    <Modal :show="showQrModal" max-width="sm" @close="showQrModal = false">
      <template #title>Print QR Code: Table {{ selectedTable?.table_number }}</template>

      <div v-if="selectedTable" class="flex flex-col items-center justify-center gap-6 p-4 text-center bg-white border border-hairline rounded-xl">
        <!-- Print layout container -->
        <div id="qr-print-block" class="flex flex-col items-center p-6 border-2 border-dashed border-hairline rounded-xl bg-white w-full max-w-[280px]">
          <span class="font-bold text-sm tracking-tight text-charcoal mb-1">TABLE REFERENCE CODE</span>
          <h2 class="font-extrabold text-2xl text-ink-deep mb-4">TABLE {{ selectedTable.table_number }}</h2>

          <div class="w-48 h-48 border border-hairline p-2 rounded-lg bg-white flex items-center justify-center overflow-hidden">
            <img 
              :src="`https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(getQrUrl(selectedTable))}`"
              class="w-full h-full object-contain"
              alt="Table QR"
            />
          </div>
          
          <span class="text-[9px] text-stone font-mono mt-4 leading-none truncate w-full">Token: {{ selectedTable.qr_code_token }}</span>
        </div>
        
        <p class="text-xs text-charcoal max-w-xs">
          This QR Code represents table number {{ selectedTable.table_number }}. Cashiers can use this code for table identification.
        </p>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showQrModal = false">Close</Button>
        <Button variant="ink" @click="handlePrintQr">Print QR</Button>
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
import Badge from '../../../Components/Badge.vue';
import TextInput from '../../../Components/TextInput.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import { TableCellsIcon, ArrowPathIcon, ChevronDownIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  tables: {
    type: Array,
    required: true
  }
});

const tables = computed(() => props.tables);
const isLoading = computed(() => false);
const showModal = ref(false);
const isEdit = ref(false);
const editId = ref(null);
const isSubmitting = ref(false);

const statusOptions = [
  { value: 'empty', label: 'Empty' },
  { value: 'occupied', label: 'Occupied' }
];

const form = ref({
  table_number: '',
  status: 'empty'
});

const errors = ref({});

// QR Modal
const showQrModal = ref(false);
const selectedTable = ref(null);

const getQrUrl = (table) => {
  const domain = window.location.origin;
  return `${domain}/table/${table.table_number}?token=${table.qr_code_token}`;
};

const openCreateModal = () => {
  isEdit.value = false;
  editId.value = null;
  form.value = { table_number: '', status: 'empty' };
  errors.value = {};
  showModal.value = true;
};

const openEditModal = (table) => {
  isEdit.value = true;
  editId.value = table.id;
  form.value = { table_number: table.table_number, status: table.status };
  errors.value = {};
  showModal.value = true;
};

const handleSubmit = () => {
  isSubmitting.value = true;
  errors.value = {};

  if (isEdit.value) {
    router.put(`/admin/tables/${editId.value}`, form.value, {
      onSuccess: () => {
        showModal.value = false;
      },
      onError: (errs) => {
        errors.value = errs;
      },
      onFinish: () => {
        isSubmitting.value = false;
      }
    });
  } else {
    router.post('/admin/tables', form.value, {
      onSuccess: () => {
        showModal.value = false;
      },
      onError: (errs) => {
        errors.value = errs;
      },
      onFinish: () => {
        isSubmitting.value = false;
      }
    });
  }
};

const handleRegenerateQr = (table) => {
  if (confirm(`Are you sure you want to regenerate the QR token for Table ${table.table_number}? The old QR code link will be deactivated.`)) {
    router.post(`/admin/tables/${table.id}/regenerate-qr`, {}, {
      onError: () => {
        alert('Failed to regenerate token.');
      }
    });
  }
};

const handleDelete = (table) => {
  if (confirm(`Are you sure you want to delete Table ${table.table_number}?`)) {
    router.delete(`/admin/tables/${table.id}`, {
      onError: () => {
        alert('Failed to delete table.');
      }
    });
  }
};

const openQrPreview = (table) => {
  selectedTable.value = table;
  showQrModal.value = true;
};

const handlePrintQr = () => {
  // Simple print command for printable element
  const printContent = document.getElementById('qr-print-block').innerHTML;
  
  document.body.innerHTML = `
    <div style="display: flex; justify-content: center; align-items: center; height: 100vh; font-family: monospace;">
      ${printContent}
    </div>
  `;
  window.print();
  
  // Restore document
  window.location.reload();
};
</script>
