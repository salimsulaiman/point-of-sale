<template>
  <AdminLayout title="Manage Staff">
    <div class="flex flex-col gap-4">
      <div class="bg-white rounded-xl p-4 flex justify-between items-center gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
          <div class="h-8 w-8 rounded-lg bg-surface-soft text-steel flex items-center justify-center shrink-0">
            <UsersIcon class="h-4 w-4 stroke-[1.5]" />
          </div>
          <div class="leading-tight min-w-0">
            <h3 class="text-[13px] font-semibold text-ink-deep">Cashier and staff accounts</h3>
            <p class="text-[11px] text-steel mt-0.5 truncate">Manage login credentials, roles, and access rights.</p>
          </div>
        </div>

        <button @click="openCreateModal"
          class="h-9 px-3.5 rounded-lg bg-ink-deep hover:bg-charcoal text-white text-xs font-medium flex items-center gap-1.5 select-none cursor-pointer transition-colors duration-150 shrink-0">
          <UserPlusIcon class="h-3.5 w-3.5 stroke-[1.5]" />
          <span>Add staff</span>
        </button>
      </div>

      <div class="bg-white rounded-xl p-4 flex flex-col gap-3">
        <div class="flex flex-col md:flex-row gap-2 items-stretch md:items-center justify-between">
          <div class="relative w-full md:w-80">
            <MagnifyingGlassIcon
              class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-stone stroke-[1.5] pointer-events-none" />
            <input v-model="searchQuery" type="text" placeholder="Search name or email"
              class="w-full h-9 pl-9 pr-9 bg-surface-soft rounded-lg text-xs text-ink-deep placeholder:text-stone focus:outline-none focus:bg-surface-soft/60 focus:ring-2 focus:ring-ink-deep/10 transition-colors" />
            <button v-if="searchQuery" @click="searchQuery = ''"
              class="absolute right-2.5 top-1/2 -translate-y-1/2 h-5 w-5 rounded-full flex items-center justify-center text-stone hover:text-ink-deep hover:bg-white cursor-pointer">
              <XMarkIcon class="h-3 w-3 stroke-2" />
            </button>
          </div>

          <div class="flex items-center gap-2 w-full md:w-auto md:justify-end">
            <FunnelIcon class="h-3.5 w-3.5 text-stone stroke-[1.5] shrink-0" />
            <span class="text-xs text-steel font-medium whitespace-nowrap">Role</span>
            <div class="flex-1 md:flex-none md:w-40">
              <SelectInput v-model="roleFilter" :options="roleFilterOptions" />
            </div>
          </div>
        </div>

        <div v-if="isLoading" class="flex flex-col gap-2">
          <div v-for="n in 3" :key="n" class="h-14 bg-surface-soft/70 rounded-lg animate-pulse"></div>
        </div>

        <div v-else-if="filteredUsers.length === 0"
          class="py-16 text-center text-stone flex flex-col gap-2 items-center justify-center">
          <UsersIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
          <span class="text-xs font-medium">Staff member not found</span>
          <span class="text-[11px] text-stone/80">Try a different name, email, or role</span>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-separate border-spacing-y-1">
            <thead>
              <tr class="text-stone text-[11px] font-medium">
                <th class="py-2 px-3 font-medium">Staff name</th>
                <th class="py-2 px-3 font-medium">Email address</th>
                <th class="py-2 px-3 font-medium text-center">Role</th>
                <th class="py-2 px-3 font-medium">Date created</th>
                <th class="py-2 px-3 font-medium text-right">Action</th>
              </tr>
            </thead>
            <tbody class="text-xs text-charcoal">
              <tr v-for="u in filteredUsers" :key="u.id"
                class="bg-surface-soft/70 hover:bg-surface-soft transition-colors">
                <td class="py-2.5 px-3 rounded-l-lg">
                  <div class="flex items-center gap-2.5">
                    <div
                      class="h-8 w-8 rounded-full bg-white text-ink-deep text-[11px] font-semibold flex items-center justify-center select-none uppercase shrink-0">
                      {{ getUserInitials(u.name) }}
                    </div>
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="font-medium text-ink-deep truncate">{{ u.name }}</span>
                      <span v-if="currentUser && currentUser.id === u.id"
                        class="h-5 px-1.5 rounded bg-white text-[10px] font-medium text-steel inline-flex items-center shrink-0">
                        You
                      </span>
                    </div>
                  </div>
                </td>

                <td class="py-2.5 px-3 text-steel">
                  <span class="flex items-center gap-1.5">
                    <EnvelopeIcon class="h-3.5 w-3.5 text-stone stroke-[1.5] shrink-0" />
                    {{ u.email }}
                  </span>
                </td>

                <td class="py-2.5 px-3 text-center">
                  <Badge :variant="u.role === 'admin' ? 'success' : 'info'">
                    {{ u.role === 'admin' ? 'Administrator' : 'POS Cashier' }}
                  </Badge>
                </td>

                <td class="py-2.5 px-3 text-steel">
                  <span class="flex items-center gap-1.5 whitespace-nowrap">
                    <CalendarDaysIcon class="h-3.5 w-3.5 text-stone stroke-[1.5]" />
                    {{ formatDate(u.created_at) }}
                  </span>
                </td>

                <td class="py-2.5 px-3 rounded-r-lg">
                  <div class="flex justify-end gap-1">
                    <button @click="openEditModal(u)"
                      class="h-8 w-8 rounded-md text-steel hover:bg-white hover:text-ink-deep flex items-center justify-center cursor-pointer transition-colors duration-150"
                      title="Edit">
                      <PencilSquareIcon class="h-4 w-4 stroke-[1.5]" />
                    </button>
                    <button @click="handleDelete(u)" :disabled="currentUser && currentUser.id === u.id"
                      class="h-8 w-8 rounded-md text-steel hover:bg-critical-bg/10 hover:text-critical-bg disabled:opacity-30 disabled:pointer-events-none flex items-center justify-center cursor-pointer transition-colors duration-150"
                      title="Delete staff">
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
      <template #title>{{ isEdit ? 'Update Staff Account' : 'Add New Staff' }}</template>

      <div class="flex flex-col gap-4">
        <TextInput v-model="form.name" label="Full Name" placeholder="Enter staff name..." :error="errors.name" />

        <TextInput v-model="form.email" type="email" label="Email Address (Login ID)" placeholder="staff@restaurant.com"
          :error="errors.email" />

        <TextInput v-model="form.password" type="password" label="Password"
          :placeholder="isEdit ? 'Leave blank to keep current password...' : 'At least 6 characters...'"
          :error="errors.password" />

        <div class="w-full">
          <SelectInput v-model="form.role" label="Role (Access Level)" :options="roleOptions"
            :error="errors.role ? (Array.isArray(errors.role) ? errors.role[0] : errors.role) : ''" />
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showModal = false">Cancel</Button>
        <Button variant="ink" :loading="isSubmitting" @click="handleSubmit">
          {{ isEdit ? 'Save Changes' : 'Add Account' }}
        </Button>
      </template>
    </Modal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import AdminLayout from '../../../Layouts/AdminLayout.vue';
import Modal from '../../../Components/Modal.vue';
import Button from '../../../Components/Button.vue';
import Badge from '../../../Components/Badge.vue';
import TextInput from '../../../Components/TextInput.vue';
import SelectInput from '../../../Components/SelectInput.vue';
import {
  UsersIcon,
  UserPlusIcon,
  MagnifyingGlassIcon,
  XMarkIcon,
  FunnelIcon,
  EnvelopeIcon,
  CalendarDaysIcon,
  PencilSquareIcon,
  TrashIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  users: {
    type: Array,
    required: true
  }
});

const page = usePage();
const currentUser = computed(() => page.props.auth?.user);

const users = computed(() => props.users);
const isLoading = computed(() => false);
const showModal = ref(false);
const isEdit = ref(false);
const editId = ref(null);
const isSubmitting = ref(false);

const searchQuery = ref('');
const roleFilter = ref('all');

const roleFilterOptions = [
  { value: 'all', label: 'All Roles' },
  { value: 'admin', label: 'Administrator' },
  { value: 'cashier', label: 'POS Cashier' }
];

const roleOptions = [
  { value: 'cashier', label: 'POS Cashier (POS & History only)' },
  { value: 'admin', label: 'Administrator (Full Management)' }
];

const form = ref({
  name: '',
  email: '',
  password: '',
  role: 'cashier'
});

const errors = ref({});

// Search & Role Filtering
const filteredUsers = computed(() => {
  let result = users.value;

  if (roleFilter.value !== 'all') {
    result = result.filter(u => u.role === roleFilter.value);
  }

  if (searchQuery.value.trim() !== '') {
    const query = searchQuery.value.toLowerCase();
    result = result.filter(u =>
      u.name.toLowerCase().includes(query) ||
      u.email.toLowerCase().includes(query)
    );
  }

  return result;
});

// UI Helpers
const getUserInitials = (name) => {
  const names = name.split(' ');
  if (names.length >= 2) {
    return (names[0][0] + names[1][0]).toUpperCase();
  }
  return (name[0] || 'K').toUpperCase();
};

const formatDate = (dateString) => {
  if (!dateString) return '-';
  const options = { year: 'numeric', month: 'short', day: 'numeric' };
  return new Date(dateString).toLocaleDateString('en-US', options);
};

// Modal Open Methods
const openCreateModal = () => {
  isEdit.value = false;
  editId.value = null;
  form.value = { name: '', email: '', password: '', role: 'cashier' };
  errors.value = {};
  showModal.value = true;
};

const openEditModal = (user) => {
  isEdit.value = true;
  editId.value = user.id;
  form.value = {
    name: user.name,
    email: user.email,
    password: '',
    role: user.role
  };
  errors.value = {};
  showModal.value = true;
};

// Submit Add/Edit Action
const handleSubmit = () => {
  isSubmitting.value = true;
  errors.value = {};

  const payload = { ...form.value };
  if (isEdit.value && !payload.password) delete payload.password; // Do not send empty password field

  if (isEdit.value) {
    router.put(`/admin/cashiers/${editId.value}`, payload, {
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
    router.post('/admin/cashiers', form.value, {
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

// Delete user account
const handleDelete = (user) => {
  if (currentUser.value && currentUser.value.id === user.id) {
    alert('You cannot delete your own account.');
    return;
  }

  if (confirm(`Are you sure you want to delete the staff account for "${user.name}" (${user.email})?`)) {
    router.delete(`/admin/cashiers/${user.id}`, {
      onError: (errs) => {
        alert(errs.message || 'Failed to delete account.');
      }
    });
  }
};
</script>

<style scoped></style>
