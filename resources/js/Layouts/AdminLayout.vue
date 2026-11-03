<template>
  <div class="min-h-screen bg-surface-soft flex font-sans antialiased text-charcoal">
    <transition name="fade">
      <div v-if="sidebarOpen && isMobile" class="fixed inset-0 bg-black/30 z-30 lg:hidden"
        @click="sidebarOpen = false" />
    </transition>

    <aside class="bg-white flex flex-col h-screen z-40 transition-all duration-300 ease-in-out" :class="[
      sidebarOpen ? 'w-60 border-r border-hairline-soft' : 'w-0 lg:w-16 border-r-0 lg:border-r lg:border-hairline-soft',
      isMobile ? 'absolute left-0 top-0' : 'sticky top-0'
    ]" style="overflow: hidden;">
      <div class="h-14 border-b border-hairline-soft flex items-center gap-2.5 min-w-0"
        :class="sidebarOpen ? 'px-5' : 'px-3 justify-center'">
        <div
          class="h-7 w-7 rounded-md bg-ink-deep flex items-center justify-center text-white font-semibold text-xs select-none shrink-0">
          C
        </div>
        <transition name="label-fade">
          <span v-if="sidebarOpen"
            class="font-semibold text-base text-ink-deep tracking-tight whitespace-nowrap overflow-hidden">
            Caferia
          </span>
        </transition>
      </div>

      <nav class="flex-1 px-3 py-3 flex flex-col gap-4 overflow-y-auto overflow-x-hidden">
        <div v-for="group in groupedNavLinks" :key="group.category" class="flex flex-col gap-0.5">
          <p v-if="sidebarOpen" class="px-3 pb-1 text-[11px] font-medium text-stone whitespace-nowrap overflow-hidden">
            {{ group.category }}
          </p>
          <div v-else class="mx-3 mb-1 border-t border-hairline-soft"></div>

          <template v-for="link in group.links" :key="link.label">
            <button v-if="link.isAction" @click="openTaxModal"
              class="w-full flex items-center gap-2.5 py-2 text-[13px] font-medium text-steel hover:bg-surface-soft hover:text-ink-deep rounded-md transition-colors duration-150 select-none group cursor-pointer text-left"
              :class="sidebarOpen ? 'px-3' : 'justify-center px-0'" :title="!sidebarOpen ? link.label : ''">
              <component :is="link.icon" class="h-4 w-4 shrink-0 stroke-[1.5]" />
              <transition name="label-fade">
                <span v-if="sidebarOpen" class="whitespace-nowrap overflow-hidden">{{ link.label }}</span>
              </transition>
            </button>

            <Link v-else :href="link.href"
              class="flex items-center gap-2.5 py-2 text-[13px] font-medium transition-colors duration-150 select-none group rounded-md"
              :class="[
                $page.component === link.component
                  ? 'bg-surface-soft text-ink-deep'
                  : 'text-steel hover:bg-surface-soft/70 hover:text-ink-deep',
                sidebarOpen ? 'px-3' : 'justify-center px-0'
              ]" :title="!sidebarOpen ? link.label : ''">
              <component :is="link.icon" class="h-4 w-4 shrink-0 stroke-[1.5]" />
              <transition name="label-fade">
                <span v-if="sidebarOpen" class="whitespace-nowrap overflow-hidden">{{ link.label }}</span>
              </transition>
            </Link>
          </template>
        </div>
      </nav>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
      <header
        class="sticky top-0 h-14 px-4 border-b border-hairline-soft bg-white/90 backdrop-blur flex items-center justify-between shrink-0 z-30 lg:px-8">
        <div class="flex items-center gap-2">
          <button @click="toggleSidebar"
            class="h-8 w-8 flex items-center justify-center rounded-md hover:bg-surface-soft transition-colors duration-150 text-steel hover:text-ink-deep shrink-0">
            <ChevronDoubleLeftIcon v-if="sidebarOpen" class="h-4 w-4 stroke-[1.5]" />
            <Bars3Icon v-else class="h-4 w-4 stroke-[1.5]" />
          </button>

          <h2 class="font-semibold text-[15px] text-ink-deep tracking-tight">
            {{ title }}
          </h2>
        </div>

        <div class="flex items-center gap-2">
          <button v-if="userRole === 'admin'" @click="openTaxModal"
            class="text-xs font-medium text-charcoal hover:bg-surface-soft px-2.5 py-1.5 rounded-md border border-hairline-soft flex items-center gap-1.5 transition-colors cursor-pointer select-none">
            <ReceiptPercentIcon class="h-3.5 w-3.5 text-stone stroke-[1.5]" />
            <span>Tax {{ currentTaxRate }}%</span>
            <PencilSquareIcon class="h-3 w-3 text-stone stroke-[1.5]" />
          </button>
          <div v-else
            class="text-xs font-medium text-steel px-2.5 py-1.5 rounded-md border border-hairline-soft flex items-center gap-1.5">
            <ReceiptPercentIcon class="h-3.5 w-3.5 text-stone stroke-[1.5]" />
            <span>Tax {{ currentTaxRate }}%</span>
          </div>

          <div
            class="text-xs font-medium text-steel px-2.5 py-1.5 rounded-md border border-hairline-soft hidden sm:flex items-center gap-1.5 tabular-nums">
            <ClockIcon class="h-3.5 w-3.5 text-stone stroke-[1.5]" />
            <span>{{ currentTime }}</span>
          </div>

          <div ref="userMenuRef" class="relative ml-1">
            <button @click="showUserMenu = !showUserMenu"
              class="flex items-center gap-1 rounded-full pr-1.5 hover:bg-surface-soft transition-colors cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-ink-deep">
              <span
                class="h-8 w-8 rounded-full bg-ink-deep text-white text-xs font-semibold flex items-center justify-center uppercase">
                {{ userInitials }}
              </span>
              <ChevronDownIcon class="h-3 w-3 text-stone stroke-2 transition-transform duration-200"
                :class="showUserMenu ? 'rotate-180' : ''" />
            </button>

            <transition name="fade">
              <div v-if="showUserMenu"
                class="absolute right-0 mt-2 w-56 bg-white border border-hairline-soft rounded-lg shadow-lg overflow-hidden z-50">
                <div class="px-3.5 py-3 border-b border-hairline-soft flex items-center gap-2.5">
                  <div
                    class="h-8 w-8 rounded-full bg-surface-soft border border-hairline-soft flex items-center justify-center shrink-0">
                    <UserIcon class="h-4 w-4 text-steel stroke-[1.5]" />
                  </div>
                  <div class="min-w-0 leading-tight">
                    <p class="text-[13px] font-medium text-ink-deep truncate">{{ userName }}</p>
                    <p class="text-[11px] text-steel capitalize mt-0.5 flex items-center gap-1">
                      <ShieldCheckIcon class="h-3 w-3 stroke-[1.5]" />
                      {{ userRole }}
                    </p>
                  </div>
                </div>

                <div class="p-1.5">
                  <button v-if="userRole === 'admin'" @click="openTaxModal(); showUserMenu = false"
                    class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-md text-[13px] font-medium text-steel hover:bg-surface-soft hover:text-ink-deep transition-colors duration-150 cursor-pointer select-none">
                    <ReceiptPercentIcon class="h-4 w-4 shrink-0 stroke-[1.5]" />
                    <span>Adjust tax</span>
                  </button>

                  <button @click="handleLogout"
                    class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-md text-[13px] font-medium text-steel hover:bg-critical-bg/5 hover:text-critical-bg transition-colors duration-150 cursor-pointer select-none">
                    <ArrowLeftOnRectangleIcon class="h-4 w-4 shrink-0 stroke-[1.5]" />
                    <span>Logout</span>
                  </button>
                </div>
              </div>
            </transition>
          </div>
        </div>
      </header>

      <main class="flex-1 overflow-y-auto p-4 lg:p-8">
        <div class="mx-auto w-full max-w-full">
          <slot />
        </div>
      </main>
    </div>

    <Modal :show="showTaxModal" max-width="md" @close="showTaxModal = false">
      <template #title>Adjust Tax Rate</template>

      <div class="flex flex-col gap-4">
        <TextInput v-model="taxInput" type="number" step="0.1" min="0" max="100" label="Tax Rate (%)"
          placeholder="e.g. 10"
          :error="errors.tax_rate ? (Array.isArray(errors.tax_rate) ? errors.tax_rate[0] : errors.tax_rate) : ''" />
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
import { computed, ref, onMounted, onUnmounted, onBeforeUnmount } from 'vue';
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
  ChevronDoubleLeftIcon,
  ReceiptPercentIcon,
  PencilSquareIcon,
  ClockIcon,
  ChevronDownIcon,
  UserIcon,
  ShieldCheckIcon,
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

const showUserMenu = ref(false);
const userMenuRef = ref(null);
const closeUserMenu = (event) => {
  if (userMenuRef.value && !userMenuRef.value.contains(event.target)) {
    showUserMenu.value = false;
  }
};

onMounted(() => document.addEventListener('click', closeUserMenu));
onBeforeUnmount(() => document.removeEventListener('click', closeUserMenu));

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
      category: 'Main',
    },
  ];

  if (userRole.value === 'admin') {
    links.push(
      {
        label: 'Dashboard',
        href: '/admin/dashboard',
        component: 'Dashboard',
        icon: Squares2X2Icon,
        category: 'Main',
      },
      {
        label: 'Manage Products',
        href: '/admin/products',
        component: 'Admin/Products/Index',
        icon: CubeIcon,
        category: 'Catalog',
      },
      {
        label: 'Manage Categories',
        href: '/admin/categories',
        component: 'Admin/Categories/Index',
        icon: TagIcon,
        category: 'Catalog',
      },
      {
        label: 'Manage Variants',
        href: '/admin/attributes',
        component: 'Admin/Attributes/Index',
        icon: AdjustmentsHorizontalIcon,
        category: 'Catalog',
      },
      {
        label: 'Manage Tables',
        href: '/admin/tables',
        component: 'Admin/Tables/Index',
        icon: TableCellsIcon,
        category: 'Operations',
      },
      {
        label: 'Manage Cashiers',
        href: '/admin/cashiers',
        component: 'Admin/Cashiers/Index',
        icon: UsersIcon,
        category: 'Operations',
      },
      {
        label: 'Order History',
        href: '/admin/orders',
        component: 'Admin/Orders/Index',
        icon: ClipboardDocumentListIcon,
        category: 'Operations',
      },
      {
        label: 'Adjust Tax',
        href: '#',
        component: '',
        icon: AdjustmentsHorizontalIcon,
        isAction: true,
        category: 'Settings',
      }
    );
  } else {
    links.push({
      label: 'Order History',
      href: '/admin/orders',
      component: 'Admin/Orders/Index',
      icon: ClipboardDocumentListIcon,
      category: 'Operations',
    });
  }

  return links;
});

const groupedNavLinks = computed(() => {
  const map = new Map()
  navLinks.value.forEach((link) => {
    const category = link.category || 'Lainnya'
    if (!map.has(category)) map.set(category, [])
    map.get(category).push(link)
  })
  return Array.from(map, ([category, links]) => ({ category, links }))
})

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