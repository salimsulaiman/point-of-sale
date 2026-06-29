<template>
  <div class="min-h-screen bg-surface-soft flex font-sans antialiased">
    <transition name="fade">
      <div
        v-if="sidebarOpen && isMobile"
        class="fixed inset-0 bg-black/40 z-30 lg:hidden"
        @click="sidebarOpen = false"
      />
    </transition>
 
    <aside
      class="bg-white flex flex-col h-screen z-40 transition-all duration-300 ease-in-out"
      :class="[
        sidebarOpen ? 'w-64 border-r border-hairline-soft' : 'w-0 lg:w-20 border-r-0 lg:border-r lg:border-hairline-soft',
        isMobile ? 'absolute left-0 top-0' : 'sticky top-0'
      ]"
      style="overflow: hidden;"
    >
      <div class="h-16 px-4 border-b border-hairline-soft flex items-center gap-3 min-w-0" :class="sidebarOpen ? 'px-6' : 'px-4 justify-center'">
        <div class="h-8 w-8 rounded-full bg-black flex items-center justify-center text-white font-bold text-base tracking-tight select-none shrink-0">
          C
        </div>
        <transition name="label-fade">
          <span v-if="sidebarOpen" class="font-extrabold text-2xl text-ink-deep tracking-tight whitespace-nowrap overflow-hidden">
            Caferia
          </span>
        </transition>
      </div>
 
      <div
        class="border-b border-hairline-soft bg-surface-soft/30 flex items-center min-w-0 transition-all duration-300"
        :class="sidebarOpen ? 'p-5 gap-3' : 'p-3 justify-center'"
      >
        <div class="h-10 w-10 rounded-full bg-charcoal text-white font-bold flex items-center justify-center select-none uppercase shrink-0">
          {{ userInitials }}
        </div>
        <transition name="label-fade">
          <div v-if="sidebarOpen" class="flex-1 min-w-0 overflow-hidden">
            <h4 class="font-bold text-sm text-ink-deep truncate">{{ userName }}</h4>
            <span class="inline-flex items-center text-[10px] font-bold text-primary uppercase tracking-wide">
              {{ userRole }}
            </span>
          </div>
        </transition>
      </div>
 
      <nav class="flex-1 p-4 flex flex-col gap-1 overflow-y-auto overflow-x-hidden">
        <template v-for="link in navLinks" :key="link.label">
          <button
            v-if="link.isAction"
            @click="openTaxModal"
            class="w-full flex items-center gap-3 px-3 py-3 font-bold text-sm text-charcoal hover:bg-surface-soft hover:text-ink-deep rounded-lg transition-all duration-150 select-none group cursor-pointer text-left"
            :class="[
              sidebarOpen ? 'px-4' : 'justify-center px-0'
            ]"
            :title="!sidebarOpen ? link.label : ''"
          >
            <component :is="link.icon" class="h-5 w-5 shrink-0 opacity-70 group-hover:opacity-100" />
            <transition name="label-fade">
              <span v-if="sidebarOpen" class="whitespace-nowrap overflow-hidden">{{ link.label }}</span>
            </transition>
          </button>

          <Link
            v-else
            :href="link.href"
            class="flex items-center gap-3 px-3 py-3 font-bold text-sm transition-all duration-150 select-none group rounded-lg"
            :class="[
              $page.component === link.component
                ? 'bg-ink-deep text-white shadow-sm'
                : 'text-charcoal hover:bg-surface-soft hover:text-ink-deep',
              sidebarOpen ? 'px-4' : 'justify-center px-0'
            ]"
            :title="!sidebarOpen ? link.label : ''"
          >
            <component :is="link.icon" class="h-5 w-5 shrink-0 opacity-70 group-hover:opacity-100" />
            <transition name="label-fade">
              <span v-if="sidebarOpen" class="whitespace-nowrap overflow-hidden">{{ link.label }}</span>
            </transition>
          </Link>
        </template>
      </nav>

      <div class="p-4 border-t border-hairline-soft">
        <button
          @click="handleLogout"
          class="w-full flex items-center gap-2 px-4 py-2.5 rounded-lg border border-hairline hover:bg-critical-bg/5 hover:border-critical-bg hover:text-critical-bg text-charcoal font-bold text-sm transition-all duration-150 select-none cursor-pointer"
          :class="sidebarOpen ? 'justify-center' : 'justify-center px-0'"
          :title="!sidebarOpen ? 'Logout' : ''"
        >
          <ArrowLeftOnRectangleIcon class="h-4 w-4 shrink-0" />
          <transition name="label-fade">
            <span v-if="sidebarOpen" class="whitespace-nowrap overflow-hidden">Logout</span>
          </transition>
        </button>
      </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
      <header class="sticky top-0 h-16 px-4 border-b border-hairline-soft bg-white flex items-center justify-between shrink-0 z-30 lg:px-8">
        <div class="flex items-center gap-3">
          <button
            @click="toggleSidebar"
            class="h-9 w-9 flex items-center justify-center rounded-lg hover:bg-surface-soft transition-colors duration-150 text-charcoal hover:text-ink-deep shrink-0"
          >
            <ChevronDoubleLeftIcon v-if="sidebarOpen" class="h-5 w-5 transition-transform duration-300" />
            <Bars3Icon v-else class="h-5 w-5 transition-transform duration-300" />
          </button>

          <h2 class="font-bold text-lg text-ink-deep">
            {{ title }}
          </h2>
        </div>

        <div class="flex items-center gap-4">
          <!-- Tax Rate display / Admin edit button -->
          <button
            v-if="userRole === 'admin'"
            @click="openTaxModal"
            class="text-xs font-bold text-charcoal bg-surface-soft hover:bg-surface-soft/80 px-3.5 py-1.5 rounded-lg border border-hairline-soft flex items-center gap-1.5 transition-colors cursor-pointer select-none"
          >
            <AdjustmentsHorizontalIcon class="h-3.5 w-3.5 text-stone" />
            <span>Tax: {{ currentTaxRate }}%</span>
          </button>
          <div
            v-else
            class="text-xs font-bold text-steel bg-surface-soft px-3.5 py-1.5 rounded-lg border border-hairline-soft flex items-center gap-1.5"
          >
            <span>Tax: {{ currentTaxRate }}%</span>
          </div>

          <div class="text-xs font-bold text-steel bg-surface-soft px-3.5 py-1.5 rounded-lg border border-hairline-soft hidden sm:block">
            {{ currentTime }}
          </div>
        </div>
      </header>

      <main class="flex-1 overflow-y-auto p-4 bg-surface-soft/40 lg:p-8">
        <slot />
      </main>
    </div>

    <!-- TAX ADJUSTMENT MODAL -->
    <Modal :show="showTaxModal" max-width="md" @close="showTaxModal = false">
      <template #title>Adjust Tax Rate</template>

      <div class="flex flex-col gap-4">
        <TextInput
          v-model="taxInput"
          type="number"
          step="0.1"
          min="0"
          max="100"
          label="Tax Rate (%)"
          placeholder="e.g. 10"
          :error="errors.tax_rate ? (Array.isArray(errors.tax_rate) ? errors.tax_rate[0] : errors.tax_rate) : ''"
        />
      </div>

      <template #footer>
        <Button variant="ghost" @click="showTaxModal = false">Cancel</Button>
        <Button variant="primary" :loading="isSubmittingTax" @click="handleSaveTax">
          Save Changes
        </Button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
  Squares2X2Icon,
  CubeIcon,
  TagIcon,
  AdjustmentsHorizontalIcon,
  TableCellsIcon,
  ClipboardDocumentListIcon,
  ComputerDesktopIcon,
  UsersIcon,
  ArrowLeftOnRectangleIcon,
  Bars3Icon,
  ChevronDoubleLeftIcon
} from '@heroicons/vue/24/outline';
import Modal from '../Components/Modal.vue';
import Button from '../Components/Button.vue';
import TextInput from '../Components/TextInput.vue';

defineProps({
  title: {
    type: String,
    default: 'Dashboard'
  }
});

const page = usePage();

// Sidebar state
const sidebarOpen = ref(true);
const isMobile = ref(false);

const checkMobile = () => {
  isMobile.value = window.innerWidth < 1024;
  // Auto-collapse on mobile, auto-expand on desktop
  if (isMobile.value) {
    sidebarOpen.value = false;
  } else {
    sidebarOpen.value = true;
  }
};

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value;
};

// Safely get user info from page props
const userName = computed(() => page.props.auth?.user?.name || 'Restaurant Cashier');
const userRole = computed(() => page.props.auth?.user?.role || 'cashier');
const userInitials = computed(() => {
  const names = userName.value.split(' ');
  if (names.length >= 2) {
    return (names[0][0] + names[1][0]).toUpperCase();
  }
  return (userName.value[0] || 'K').toUpperCase();
});

// Sidebar links based on role
const navLinks = computed(() => {
  const links = [
    {
      label: 'Cashier POS',
      href: '/pos',
      component: 'Cashier/POS',
      icon: ComputerDesktopIcon,
    },
  ];

  if (userRole.value === 'admin') {
    links.push(
      {
        label: 'Dashboard',
        href: '/admin/dashboard',
        component: 'Dashboard',
        icon: Squares2X2Icon,
      },
      {
        label: 'Manage Products',
        href: '/admin/products',
        component: 'Admin/Products/Index',
        icon: CubeIcon,
      },
      {
        label: 'Manage Categories',
        href: '/admin/categories',
        component: 'Admin/Categories/Index',
        icon: TagIcon,
      },
      {
        label: 'Manage Variants',
        href: '/admin/attributes',
        component: 'Admin/Attributes/Index',
        icon: AdjustmentsHorizontalIcon,
      },
      {
        label: 'Manage Tables',
        href: '/admin/tables',
        component: 'Admin/Tables/Index',
        icon: TableCellsIcon,
      },
      {
        label: 'Manage Cashiers',
        href: '/admin/cashiers',
        component: 'Admin/Cashiers/Index',
        icon: UsersIcon,
      },
      {
        label: 'Order History',
        href: '/admin/orders',
        component: 'Admin/Orders/Index',
        icon: ClipboardDocumentListIcon,
      },
      {
        label: 'Adjust Tax',
        href: '#',
        component: '',
        icon: AdjustmentsHorizontalIcon,
        isAction: true,
      }
    );
  } else {
    links.push({
      label: 'Order History',
      href: '/admin/orders',
      component: 'Admin/Orders/Index',
      icon: ClipboardDocumentListIcon,
    });
  }

  return links;
});

// Clock
const currentTime = ref('');
let timer = null;
const updateClock = () => {
  const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' };
  currentTime.value = new Date().toLocaleDateString('en-US', options);
};

const currentTaxRate = computed(() => page.props.tax_rate);
const showTaxModal = ref(false);
const taxInput = ref(10);
const isSubmittingTax = ref(false);
const errors = ref({});

const openTaxModal = () => {
  taxInput.value = currentTaxRate.value;
  errors.value = {};
  showTaxModal.value = true;
};

const handleSaveTax = () => {
  isSubmittingTax.value = true;
  errors.value = {};
  router.put('/admin/settings/tax-rate', {
    tax_rate: parseFloat(taxInput.value)
  }, {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => {
      showTaxModal.value = false;
      alert('Tax rate updated successfully.');
    },
    onError: (errs) => {
      errors.value = errs;
    },
    onFinish: () => {
      isSubmittingTax.value = false;
    }
  });
};

onMounted(() => {
  updateClock();
  timer = setInterval(updateClock, 1000);
  checkMobile();
  window.addEventListener('resize', checkMobile);
});

onUnmounted(() => {
  clearInterval(timer);
  window.removeEventListener('resize', checkMobile);
});

// Logout handler
const handleLogout = () => {
  router.post('/logout');
};
</script>

<style scoped>
/* Label fade transition for text appearing/disappearing */
.label-fade-enter-active {
  transition: opacity 0.2s ease 0.1s, max-width 0.3s ease;
}
.label-fade-leave-active {
  transition: opacity 0.1s ease, max-width 0.3s ease;
}
.label-fade-enter-from,
.label-fade-leave-to {
  opacity: 0;
  max-width: 0;
}
.label-fade-enter-to,
.label-fade-leave-from {
  opacity: 1;
  max-width: 200px;
}

/* Backdrop fade */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>