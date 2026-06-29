<template>
  <AdminLayout title="Manage Staff">
    <div class="flex flex-col gap-6">
      
      <!-- HEADER BAR -->
      <div class="bg-white p-5 rounded-xl border border-hairline-soft shadow-sm flex flex-col sm:flex-row justify-between sm:items-center gap-4">
        <div>
          <h3 class="font-sans font-extrabold text-lg text-ink-deep leading-tight">Cashier & Staff Accounts</h3>
          <p class="font-sans text-xs text-stone mt-1">Manage login credentials, roles, and access rights for restaurant employees.</p>
        </div>
        <Button variant="ink" size="md" @click="openCreateModal">
          Add New Staff
        </Button>
      </div>

      <!-- FILTER TOOLBAR -->
      <div class="bg-white p-4 rounded-xl border border-hairline-soft shadow-sm flex flex-col md:flex-row gap-4 items-center justify-between">
        <!-- Search input -->
        <div class="relative w-full md:w-80">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Search name or email..."
            class="w-full h-10 pl-10 pr-4 bg-surface-soft/60 border border-hairline rounded-lg font-sans text-xs text-ink focus:outline-none focus:border-ink-deep placeholder:text-stone"
          />
          <span class="absolute left-3.5 top-3.5 text-stone">
            <MagnifyingGlassIcon class="h-4 w-4" />
          </span>
        </div>

        <!-- Role filter dropdown -->
        <div class="flex items-center gap-3 w-full md:w-auto justify-end">
          <span class="text-xs text-stone font-bold whitespace-nowrap">Filter Role:</span>
          <div class="w-36">
            <SelectInput
              v-model="roleFilter"
              :options="roleFilterOptions"
            />
          </div>
        </div>
      </div>

      <!-- LOADING STATE -->
      <div v-if="isLoading" class="flex flex-col gap-4">
        <div v-for="n in 3" :key="n" class="h-16 bg-surface-soft/60 rounded-xl animate-pulse"></div>
      </div>

      <!-- EMPTY STATE -->
      <div v-else-if="filteredUsers.length === 0" class="bg-white rounded-xl border border-hairline-soft py-20 text-center text-stone flex flex-col gap-3 items-center justify-center shadow-sm">
        <UsersIcon class="h-12 w-12 text-stone/30" />
        <span class="text-sm font-semibold">Staff member not found</span>
      </div>

      <!-- USERS TABLE LIST -->
      <div v-else class="bg-white rounded-xl border border-hairline-soft shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left font-sans border-collapse">
            <thead>
              <tr class="border-b border-hairline-soft text-stone font-bold text-[10px] uppercase tracking-wider bg-surface-soft/10">
                <th class="py-4 px-6">Staff Name</th>
                <th class="py-4 px-6">Email Address</th>
                <th class="py-4 px-6 text-center">Role</th>
                <th class="py-4 px-6">Date Created</th>
                <th class="py-4 px-6 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-hairline-soft text-xs text-charcoal font-semibold">
              <tr v-for="u in filteredUsers" :key="u.id" class="hover:bg-surface-soft/20 transition-colors">
                <!-- Avatar & Name -->
                <td class="py-4 px-6 flex items-center gap-3">
                  <div class="h-9 w-9 rounded-full bg-charcoal text-white font-bold flex items-center justify-center select-none uppercase shrink-0">
                    {{ getUserInitials(u.name) }}
                  </div>
                  <div>
                    <h5 class="font-bold text-ink-deep">{{ u.name }}</h5>
                    <span v-if="currentUser && currentUser.id === u.id" class="text-[9px] bg-ink-deep/10 text-ink-deep px-1.5 py-0.5 rounded font-black uppercase mt-0.5 inline-block">
                      Your Account
                    </span>
                  </div>
                </td>

                <!-- Email -->
                <td class="py-4 px-6 font-mono text-stone">
                  {{ u.email }}
                </td>

                <!-- Role Badge -->
                <td class="py-4 px-6 text-center">
                  <Badge :variant="u.role === 'admin' ? 'success' : 'primary'">
                    {{ u.role === 'admin' ? 'Administrator' : 'POS Cashier' }}
                  </Badge>
                </td>

                <!-- Joined date -->
                <td class="py-4 px-6 text-stone font-medium">
                  {{ formatDate(u.created_at) }}
                </td>

                <!-- Action buttons -->
                <td class="py-4 px-6 text-right">
                  <div class="flex justify-end gap-2">
                    <button 
                      @click="openEditModal(u)"
                      class="px-3.5 py-1.5 border border-hairline text-charcoal rounded-lg hover:bg-surface-soft font-bold text-xs select-none cursor-pointer transition-colors"
                    >
                      Edit
                    </button>
                    <button 
                      @click="handleDelete(u)"
                      :disabled="currentUser && currentUser.id === u.id"
                      class="px-3.5 py-1.5 border border-critical-bg/25 text-critical-bg rounded-lg hover:bg-critical-bg/5 hover:border-critical-bg disabled:opacity-30 disabled:pointer-events-none font-bold text-xs select-none cursor-pointer transition-colors"
                      title="Delete Staff"
                    >
                      Delete
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- CREATE/EDIT MODAL -->
    <Modal :show="showModal" max-width="md" @close="showModal = false">
      <template #title>{{ isEdit ? 'Update Staff Account' : 'Add New Staff' }}</template>

      <div class="flex flex-col gap-5">
        <!-- Name Input -->
        <TextInput
          v-model="form.name"
          label="Full Name"
          placeholder="Enter staff name..."
          :error="errors.name"
        />

        <!-- Email Input -->
        <TextInput
          v-model="form.email"
          type="email"
          label="Email Address (Login ID)"
          placeholder="staff@restaurant.com"
          :error="errors.email"
        />

        <!-- Password Input -->
        <TextInput
          v-model="form.password"
          type="password"
          label="Password"
          :placeholder="isEdit ? 'Leave blank to keep current password...' : 'At least 6 characters...'"
          :error="errors.password"
        />

        <!-- Role Selector -->
        <div class="w-full">
          <SelectInput
            v-model="form.role"
            label="Role (Access Level)"
            :options="roleOptions"
            :error="errors.role ? (Array.isArray(errors.role) ? errors.role[0] : errors.role) : ''"
          />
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
import { MagnifyingGlassIcon, ChevronDownIcon, UsersIcon } from '@heroicons/vue/24/outline';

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

<style scoped>
</style>
