<template>
  <AdminLayout title="Manage Categories">
    <div class="flex flex-col gap-4">
      <div class="bg-white rounded-xl p-4 flex justify-between items-center gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="h-8 w-8 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
            <TagIcon class="h-4 w-4 stroke-[1.5]" />
          </div>
          <div class="leading-tight min-w-0">
            <h3 class="text-[13px] font-semibold text-ink-deep">Categories</h3>
            <p class="text-[11px] text-steel mt-0.5">{{ categories.length }} registered</p>
          </div>
        </div>

        <button @click="openCreateModal"
          class="h-9 px-3.5 rounded-lg bg-ink-deep hover:bg-charcoal text-white text-xs font-medium flex items-center gap-1.5 select-none cursor-pointer transition-colors duration-150 shrink-0">
          <PlusIcon class="h-3.5 w-3.5 stroke-2" />
          <span>Add category</span>
        </button>
      </div>

      <div class="bg-white rounded-xl p-4 overflow-hidden">
        <div v-if="isLoading" class="flex flex-col gap-2">
          <div v-for="n in 3" :key="n" class="h-12 bg-surface-soft/70 rounded-lg animate-pulse"></div>
        </div>

        <div v-else-if="categories.length === 0"
          class="py-16 text-center text-stone flex flex-col gap-2 items-center justify-center">
          <TagIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
          <span class="text-xs font-medium">No categories configured</span>
          <span class="text-[11px] text-stone/80">Add a category to group your products</span>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-separate border-spacing-y-1">
            <thead>
              <tr class="text-stone text-[11px] font-medium">
                <th class="px-3 py-2 font-medium">Category name</th>
                <th class="px-3 py-2 font-medium">Slug</th>
                <th class="px-3 py-2 font-medium">Created at</th>
                <th class="px-3 py-2 font-medium text-right">Action</th>
              </tr>
            </thead>
            <tbody class="text-xs text-charcoal">
              <tr v-for="cat in categories" :key="cat.id"
                class="bg-surface-soft/70 hover:bg-surface-soft transition-colors">
                <td class="px-3 py-2.5 rounded-l-lg">
                  <div class="flex items-center gap-2.5">
                    <div class="h-7 w-7 rounded-md bg-white text-steel flex items-center justify-center shrink-0">
                      <TagIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                    </div>
                    <span class="font-medium text-ink-deep truncate">{{ cat.name }}</span>
                  </div>
                </td>
                <td class="px-3 py-2.5">
                  <span class="h-6 px-2 rounded-md bg-white text-[11px] text-steel inline-flex items-center">
                    {{ cat.slug }}
                  </span>
                </td>
                <td class="px-3 py-2.5 text-steel">
                  <span class="flex items-center gap-1.5 whitespace-nowrap">
                    <CalendarDaysIcon class="h-3.5 w-3.5 text-stone stroke-[1.5]" />
                    {{ formatDate(cat.created_at) }}
                  </span>
                </td>
                <td class="px-3 py-2.5 rounded-r-lg">
                  <div class="flex justify-end gap-1">
                    <button @click="openEditModal(cat)"
                      class="h-8 w-8 rounded-md text-steel hover:bg-white hover:text-ink-deep flex items-center justify-center cursor-pointer transition-colors duration-150"
                      title="Edit">
                      <PencilSquareIcon class="h-4 w-4 stroke-[1.5]" />
                    </button>
                    <button @click="handleDelete(cat)"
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

    <Modal :show="showModal" max-width="md" @close="showModal = false">
      <template #title>{{ isEdit ? 'Edit Category' : 'Add New Category' }}</template>

      <div class="flex flex-col gap-4">
        <TextInput v-model="form.name" label="Category Name" placeholder="e.g. Desserts, Drinks..."
          :error="errors.name" />

        <TextInput v-model="form.slug" label="Slug (Optional)" placeholder="e.g. desserts-menu" :error="errors.slug" />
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
import {
  TagIcon,
  PlusIcon,
  CalendarDaysIcon,
  PencilSquareIcon,
  TrashIcon,
} from '@heroicons/vue/24/outline';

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
