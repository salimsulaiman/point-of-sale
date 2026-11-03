<template>
  <AdminLayout title="Manage Tables">
    <div class="flex flex-col gap-4">
      <div class="bg-white rounded-xl p-4 flex justify-between items-center gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="h-8 w-8 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
            <TableCellsIcon class="h-4 w-4 stroke-[1.5]" />
          </div>
          <div class="leading-tight min-w-0">
            <h3 class="text-[13px] font-semibold text-ink-deep">Dining tables</h3>
            <p class="text-[11px] text-steel mt-0.5">{{ tables.length }} registered</p>
          </div>
        </div>

        <button @click="openCreateModal"
          class="h-9 px-3.5 rounded-lg bg-ink-deep hover:bg-charcoal text-white text-xs font-medium flex items-center gap-1.5 select-none cursor-pointer transition-colors duration-150 shrink-0">
          <PlusIcon class="h-3.5 w-3.5 stroke-2" />
          <span>Add table</span>
        </button>
      </div>

      <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="n in 2" :key="n" class="h-52 bg-white/70 rounded-xl animate-pulse"></div>
      </div>

      <div v-else-if="tables.length === 0"
        class="bg-white rounded-xl py-20 text-center text-stone flex flex-col gap-2 items-center justify-center">
        <TableCellsIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
        <span class="text-xs font-medium">No tables configured</span>
        <span class="text-[11px] text-stone/80">Add a table to generate its QR code</span>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div v-for="t in tables" :key="t.id"
          class="bg-white rounded-xl p-4 flex flex-col gap-4 transition-shadow duration-150 hover:shadow-md hover:shadow-ink-deep/5">
          <div class="flex justify-between items-center gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
              <div class="h-9 w-9 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
                <TableCellsIcon class="h-4 w-4 stroke-[1.5]" />
              </div>
              <div class="leading-tight min-w-0">
                <span class="text-[11px] text-steel">Table number</span>
                <h3 class="text-base font-semibold text-ink-deep mt-0.5 truncate">
                  {{ t.table_number }}
                </h3>
              </div>
            </div>

            <Badge :variant="t.status === 'occupied' ? 'warning' : 'success'">
              {{ t.status === 'occupied' ? 'Occupied' : 'Empty' }}
            </Badge>
          </div>

          <div class="p-3 bg-surface-soft rounded-xl flex items-center gap-3">
            <button type="button"
              class="h-16 w-16 bg-white p-1 rounded-lg shrink-0 flex items-center justify-center cursor-pointer hover:scale-105 transition-transform duration-150"
              title="Preview QR" @click="openQrPreview(t)">
              <img
                :src="`https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${encodeURIComponent(getQrUrl(t))}`"
                class="w-full h-full object-contain" alt="Table QR" />
            </button>

            <div class="flex-1 min-w-0 flex flex-col gap-1">
              <span class="text-[11px] text-steel flex items-center gap-1">
                <QrCodeIcon class="h-3 w-3 stroke-[1.5]" />
                QR scan link
              </span>
              <a :href="getQrUrl(t)" target="_blank"
                class="text-xs text-ink-deep font-medium truncate hover:underline block">
                {{ getQrUrl(t) }}
              </a>
              <span class="text-[11px] text-stone truncate flex items-center gap-1">
                <KeyIcon class="h-3 w-3 stroke-[1.5] shrink-0" />
                <span class="truncate">{{ t.qr_code_token }}</span>
              </span>
            </div>
          </div>

          <div class="flex justify-between items-center gap-2">
            <button @click="handleRegenerateQr(t)"
              class="h-8 px-2.5 rounded-md bg-surface-soft text-steel hover:bg-ink-deep hover:text-white text-[11px] font-medium flex items-center gap-1.5 cursor-pointer select-none transition-colors duration-150">
              <ArrowPathIcon class="h-3.5 w-3.5 stroke-[1.5]" />
              <span>Refresh token</span>
            </button>

            <div class="flex gap-1">
              <button @click="openEditModal(t)"
                class="h-8 w-8 rounded-md text-steel hover:bg-surface-soft hover:text-ink-deep flex items-center justify-center cursor-pointer transition-colors duration-150"
                title="Edit">
                <PencilSquareIcon class="h-4 w-4 stroke-[1.5]" />
              </button>
              <button @click="handleDelete(t)"
                class="h-8 w-8 rounded-md text-steel hover:bg-critical-bg/10 hover:text-critical-bg flex items-center justify-center cursor-pointer transition-colors duration-150"
                title="Delete">
                <TrashIcon class="h-4 w-4 stroke-[1.5]" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <Modal :show="showModal" max-width="md" @close="showModal = false">
      <template #title>{{ isEdit ? 'Edit Table Number' : 'Add New Table' }}</template>

      <div class="flex flex-col gap-4">
        <TextInput v-model="form.table_number" label="Table Number" placeholder="e.g. 04, 05, VIP-1..."
          :error="errors.table_number" />

        <div v-if="isEdit" class="w-full">
          <SelectInput v-model="form.status" label="Table Status" :options="statusOptions" />
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showModal = false">Cancel</Button>
        <Button variant="ink" :loading="isSubmitting" @click="handleSubmit">
          {{ isEdit ? 'Save Changes' : 'Add Table' }}
        </Button>
      </template>
    </Modal>

    <Modal :show="showQrModal" max-width="sm" @close="showQrModal = false">
      <template #title>Print QR Code: Table {{ selectedTable?.table_number }}</template>

      <div v-if="selectedTable" class="flex flex-col items-center gap-4 p-4 text-center bg-surface-soft rounded-xl">
        <div id="qr-print-block"
          class="flex flex-col items-center p-5 border border-dashed border-hairline rounded-xl bg-white w-full max-w-[260px]">
          <span class="font-medium text-xs text-steel mb-1">Table reference code</span>
          <h2 class="font-semibold text-xl text-ink-deep mb-4">Table {{ selectedTable.table_number }}</h2>

          <div class="w-44 h-44 p-2 rounded-lg bg-white flex items-center justify-center overflow-hidden">
            <img
              :src="`https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(getQrUrl(selectedTable))}`"
              class="w-full h-full object-contain" alt="Table QR" />
          </div>

          <span class="text-[10px] text-stone font-mono mt-4 leading-none truncate w-full">
            Token: {{ selectedTable.qr_code_token }}
          </span>
        </div>

        <p class="text-[11px] text-steel max-w-xs leading-relaxed">
          This QR code identifies table {{ selectedTable.table_number }}. Cashiers can use it for table identification.
        </p>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showQrModal = false">Close</Button>
        <Button variant="ink" @click="handlePrintQr">
          <PrinterIcon class="h-3.5 w-3.5 stroke-[1.5]" />
          <span>Print QR</span>
        </Button>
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
import {
  TableCellsIcon,
  PlusIcon,
  QrCodeIcon,
  KeyIcon,
  ArrowPathIcon,
  PencilSquareIcon,
  TrashIcon,
  PrinterIcon,
} from '@heroicons/vue/24/outline';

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
