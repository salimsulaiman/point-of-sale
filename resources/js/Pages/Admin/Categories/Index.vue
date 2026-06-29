<template>
  <AdminLayout title="Manage Categories">
    <div class="flex flex-col gap-6">
      
      <!-- Toolbar -->
      <div class="bg-white rounded-xl border border-hairline-soft p-5 flex justify-between items-center">
        <span class="text-xs font-bold text-charcoal">Total: {{ categories.length }} Categories</span>
        <Button variant="primary" size="sm" @click="openCreateModal">
          Add Category
        </Button>
      </div>

      <!-- Categories Table -->
      <div class="bg-white rounded-xl border border-hairline-soft overflow-hidden shadow-sm">
        <div v-if="isLoading" class="p-8 flex flex-col gap-4">
          <div v-for="n in 3" :key="n" class="h-12 bg-surface-soft/60 rounded-xl animate-pulse"></div>
        </div>

        <div v-else-if="categories.length === 0" class="py-20 text-center text-stone flex flex-col gap-3 items-center justify-center">
          <svg class="h-12 w-12 text-stone/30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
          </svg>
          <span class="text-sm font-semibold">No categories configured</span>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-hairline-soft bg-surface-soft/40 text-[10px] text-charcoal font-bold uppercase tracking-wider">
                <th class="px-6 py-4">Category Name</th>
                <th class="px-6 py-4">Slug (URL)</th>
                <th class="px-6 py-4">Created At</th>
                <th class="px-6 py-4 text-center">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft text-xs text-ink">
              <tr 
                v-for="cat in categories" 
                :key="cat.id"
                class="hover:bg-surface-soft/20 transition-colors"
              >
                <td class="px-6 py-4 font-bold text-ink-deep">{{ cat.name }}</td>
                <td class="px-6 py-4 font-mono text-steel">{{ cat.slug }}</td>
                <td class="px-6 py-4 text-stone font-semibold">{{ formatDate(cat.created_at) }}</td>
                <td class="px-6 py-4 text-center flex justify-center gap-2">
                  <button 
                    @click="openEditModal(cat)"
                    class="px-3 py-1.5 rounded-full border border-hairline hover:bg-surface-soft text-charcoal font-bold text-[10px] cursor-pointer"
                  >
                    Edit
                  </button>
                  <button 
                    @click="handleDelete(cat)"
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

    <!-- CREATE/EDIT MODAL -->
    <Modal :show="showModal" max-width="md" @close="showModal = false">
      <template #title>{{ isEdit ? 'Edit Category' : 'Add New Category' }}</template>

      <div class="flex flex-col gap-4">
        <TextInput
          v-model="form.name"
          label="Category Name"
          placeholder="e.g. Desserts, Drinks..."
          :error="errors.name"
        />
        
        <TextInput
          v-model="form.slug"
          label="Slug (Optional)"
          placeholder="e.g. desserts-menu"
          :error="errors.slug"
        />
      </div>

      <template #footer>
        <Button variant="ghost" @click="showModal = false">Cancel</Button>
        <Button variant="primary" :loading="isSubmitting" @click="handleSubmit">
          {{ isEdit ? 'Save Changes' : 'Add Category' }}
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
import TextInput from '../../../Components/TextInput.vue';

const props = defineProps({
  categories: {
    type: Array,
    required: true
  }
});

const categories = computed(() => props.categories);
const isLoading = computed(() => false);
const showModal = ref(false);
const isEdit = ref(false);
const editId = ref(null);
const isSubmitting = ref(false);

const form = ref({
  name: '',
  slug: ''
});

const errors = ref({});

const openCreateModal = () => {
  isEdit.value = false;
  editId.value = null;
  form.value = { name: '', slug: '' };
  errors.value = {};
  showModal.value = true;
};

const openEditModal = (cat) => {
  isEdit.value = true;
  editId.value = cat.id;
  form.value = { name: cat.name, slug: cat.slug };
  errors.value = {};
  showModal.value = true;
};

const handleSubmit = () => {
  isSubmitting.value = true;
  errors.value = {};

  if (isEdit.value) {
    router.put(`/admin/categories/${editId.value}`, form.value, {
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
    router.post('/admin/categories', form.value, {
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

const handleDelete = (cat) => {
  if (confirm(`Are you sure you want to delete category "${cat.name}"? This will delete all products inside it.`)) {
    router.delete(`/admin/categories/${cat.id}`, {
      onError: () => {
        alert('Failed to delete category.');
      }
    });
  }
};

const formatDate = (dateStr) => {
  if (!dateStr) return '-';
  return new Date(dateStr).toLocaleDateString('en-US', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric'
  });
};
</script>
