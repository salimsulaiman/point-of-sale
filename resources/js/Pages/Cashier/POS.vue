<template>
  <AdminLayout title="Cashier POS">
    <div class="h-[calc(100vh-7rem)] lg:h-[calc(100vh-10rem)] flex flex-col gap-4 lg:gap-6">

      <!-- Mobile/Tablet Tabs Toggle -->
      <div class="lg:hidden flex bg-white p-1 rounded-xl border border-hairline-soft shrink-0">
        <button @click="activeTab = 'products'" type="button"
          class="flex-1 py-2.5 rounded-lg text-xs font-bold transition-all duration-150 flex items-center justify-center gap-2 cursor-pointer"
          :class="[
            activeTab === 'products'
              ? 'bg-ink-deep text-white shadow-sm'
              : 'text-charcoal hover:bg-surface-soft'
          ]">
          <Bars3Icon class="h-4 w-4" />
          Menu ({{ filteredProducts.length }})
        </button>
        <button @click="activeTab = 'cart'" type="button"
          class="flex-1 py-2.5 rounded-lg text-xs font-bold transition-all duration-150 flex items-center justify-center gap-2 relative cursor-pointer"
          :class="[
            activeTab === 'cart'
              ? 'bg-ink-deep text-white shadow-sm'
              : 'text-charcoal hover:bg-surface-soft'
          ]">
          <ShoppingBagIcon class="h-4 w-4" />
          Cart
          <span v-if="cartStore.totalItemsCount.value > 0"
            class="px-1.5 py-0.5 text-[9px] font-extrabold rounded-full min-w-[18px] text-center"
            :class="[activeTab === 'cart' ? 'bg-white text-ink-deep' : 'bg-ink-deep text-white']">
            {{ cartStore.totalItemsCount.value }}
          </span>
        </button>
      </div>

      <!-- Main Layout Workspace Container -->
      <div class="flex-1 flex gap-4 min-h-0">
        <div :class="[
          activeTab === 'products' ? 'flex' : 'hidden lg:flex',
          'flex-1 flex-col min-w-0 bg-white rounded-xl overflow-hidden'
        ]">
          <div class="p-4 flex flex-col gap-3 bg-white">
            <div class="relative w-full">
              <MagnifyingGlassIcon
                class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-stone stroke-[1.5] pointer-events-none" />
              <input v-model="searchQuery" type="text" placeholder="Search food or drinks"
                class="w-full h-9 pl-9 pr-9 bg-surface-soft rounded-lg text-[13px] text-ink-deep placeholder:text-stone focus:outline-none focus:bg-surface-soft/70 focus:ring-2 focus:ring-ink-deep/10 transition-colors" />
              <button v-if="searchQuery" @click="searchQuery = ''"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 h-5 w-5 rounded-full flex items-center justify-center text-stone hover:text-ink-deep hover:bg-white cursor-pointer">
                <XMarkIcon class="h-3 w-3 stroke-2" />
              </button>
            </div>

            <div class="flex gap-1.5 overflow-x-auto no-scrollbar">
              <button
                class="px-3 h-8 rounded-lg text-xs font-medium whitespace-nowrap cursor-pointer select-none transition-colors duration-150"
                :class="activeCategory === null ? 'bg-ink-deep text-white' : 'bg-surface-soft text-steel hover:text-ink-deep hover:bg-surface-soft/60'"
                @click="activeCategory = null">
                All Items
              </button>
              <button v-for="cat in categories" :key="cat.id"
                class="px-3 h-8 rounded-lg text-xs font-medium whitespace-nowrap cursor-pointer select-none transition-colors duration-150"
                :class="activeCategory === cat.id ? 'bg-ink-deep text-white' : 'bg-surface-soft text-steel hover:text-ink-deep hover:bg-surface-soft/60'"
                @click="activeCategory = cat.id">
                {{ cat.name }}
              </button>
            </div>
          </div>

          <div class="flex-1 overflow-y-auto p-4 bg-surface-soft/70"
            :class="{ 'pb-24 lg:pb-4': cartStore.totalItemsCount.value > 0 }">
            <div v-if="isLoading"
              class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4 gap-3">
              <div v-for="n in 8" :key="n" class="h-52 bg-white/70 rounded-xl animate-pulse"></div>
            </div>

            <div v-else-if="filteredProducts.length === 0"
              class="flex flex-col items-center justify-center py-20 text-center text-stone gap-2">
              <InboxIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
              <span class="text-xs font-medium">No products found</span>
            </div>

            <div v-else class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4 gap-3">
              <div v-for="product in filteredProducts" :key="product.id"
                class="group bg-white rounded-xl p-2.5 flex flex-col select-none transition-all duration-150"
                :class="product.is_available ? 'cursor-pointer hover:shadow-md hover:shadow-ink-deep/5 active:scale-[0.99]' : 'cursor-not-allowed'"
                @click="product.is_available && openCustomizer(product)">
                <div
                  class="relative w-full aspect-[4/3] bg-surface-soft rounded-lg flex items-center justify-center overflow-hidden">
                  <img v-if="product.image_url" :src="product.image_url"
                    class="h-full w-full object-cover transition-transform duration-300"
                    :class="product.is_available ? 'group-hover:scale-105' : 'grayscale opacity-60'" />
                  <span v-else class="text-sm font-semibold text-stone/50 uppercase tracking-wider">
                    {{ product.name.substr(0, 2) }}
                  </span>

                  <div v-if="!product.is_available"
                    class="absolute inset-0 bg-white/50 flex items-center justify-center">
                    <span class="px-2 h-5 rounded-md bg-ink-deep text-white text-[10px] font-medium flex items-center">
                      Sold out
                    </span>
                  </div>
                </div>

                <div class="flex-1 flex flex-col gap-0.5 px-1 pt-2.5">
                  <span v-if="product.category && product.category.name"
                    class="text-[10px] font-medium text-stone truncate">
                    {{ product.category.name }}
                  </span>
                  <h4 class="text-[13px] font-semibold text-ink-deep leading-snug truncate">{{ product.name }}</h4>
                  <p class="text-[11px] text-steel line-clamp-2 leading-relaxed min-h-[2.4em]">
                    {{ product.description || 'Ready to serve.' }}
                  </p>
                </div>

                <div class="flex items-center justify-between px-1 pt-2.5 pb-0.5">
                  <span class="text-[13px] font-semibold text-ink-deep tabular-nums">
                    {{ formatRupiah(product.base_price) }}
                  </span>
                  <span class="h-6 w-6 rounded-md flex items-center justify-center transition-colors duration-150"
                    :class="product.is_available ? 'bg-surface-soft text-ink-deep group-hover:bg-ink-deep group-hover:text-white' : 'bg-surface-soft text-stone/50'">
                    <PlusIcon class="h-3.5 w-3.5 stroke-2" />
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div :class="[
          activeTab === 'cart' ? 'flex w-full' : 'hidden lg:flex',
          'lg:w-96 bg-white rounded-xl overflow-hidden flex-col'
        ]">
          <div class="px-5 h-14 flex items-center justify-between bg-white shrink-0">
            <div class="flex items-center gap-2">
              <ShoppingBagIcon class="h-4 w-4 text-ink-deep stroke-[1.5]" />
              <h3 class="text-sm font-semibold text-ink-deep">Cart</h3>
              <span
                class="h-5 min-w-5 px-1.5 bg-surface-soft text-ink-deep text-[11px] font-semibold rounded-md flex items-center justify-center tabular-nums">
                {{ cartStore.totalItemsCount.value }}
              </span>
            </div>

            <div class="flex items-center gap-1.5">
              <button @click="showTablesModal = true"
                class="h-7 px-2.5 rounded-md bg-surface-soft text-[11px] font-medium text-steel hover:text-ink-deep flex items-center gap-1.5 cursor-pointer select-none transition-colors">
                <TableCellsIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                <span>Tables {{ occupiedTablesCount }}</span>
              </button>
              <button @click="showHeldCartsModal = true"
                class="h-7 px-2.5 rounded-md bg-surface-soft text-[11px] font-medium text-steel hover:text-ink-deep flex items-center gap-1.5 cursor-pointer select-none transition-colors">
                <ClockIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                <span>Queue {{ cartStore.state.heldCarts.length }}</span>
              </button>
            </div>
          </div>

          <div class="mx-4 p-3 rounded-xl bg-surface-soft flex flex-col gap-2 shrink-0">
            <div class="grid gap-2" :class="cartStore.state.orderType === 'dine_in' ? 'grid-cols-2' : 'grid-cols-1'">
              <SelectInput v-model="cartStore.state.orderType" :options="orderTypes" placeholder="Order Type" />
              <SelectInput v-if="cartStore.state.orderType === 'dine_in'" v-model="selectedTableId"
                :options="tableOptions" placeholder="Select Table" empty-text="No tables available" />
            </div>

            <div class="relative">
              <UserIcon
                class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-stone stroke-[1.5] pointer-events-none" />
              <input v-model="cartStore.state.customerName" type="text" placeholder="Customer name (optional)"
                class="w-full h-9 pl-9 pr-3 bg-white rounded-lg text-xs text-ink-deep placeholder:text-stone focus:outline-none focus:ring-2 focus:ring-ink-deep/10" />
            </div>
          </div>

          <div class="flex-1 overflow-y-auto px-4 py-3 flex flex-col gap-2">
            <div v-if="cartStore.state.items.length === 0"
              class="flex-1 flex flex-col items-center justify-center text-center text-stone gap-2">
              <ShoppingBagIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
              <span class="text-xs font-medium">Cart is empty</span>
              <span class="text-[11px] text-stone/80">Select a menu item to start an order</span>
            </div>

            <div v-else v-for="item in cartStore.state.items" :key="item.id"
              class="flex items-center justify-between gap-3 p-2.5 rounded-lg bg-surface-soft/70 group transition-colors">
              <div class="flex-1 min-w-0 flex flex-col gap-0.5">
                <h5 class="text-xs font-semibold text-ink-deep leading-tight truncate">{{ item.product.name }}</h5>
                <span v-if="item.selectedOptions.length > 0" class="text-[10px] text-steel leading-tight truncate">
                  {{item.selectedOptions.map(o => o.value || o.option_value).join(', ')}}
                </span>
                <span v-if="item.notes" class="text-[10px] text-attention-bg leading-tight truncate">
                  "{{ item.notes }}"
                </span>
              </div>

              <div class="flex items-center gap-2">
                <div class="flex items-center gap-1 bg-white p-0.5 rounded-md">
                  <button @click="cartStore.updateQuantity(item.id, item.quantity - 1)"
                    class="h-5 w-5 rounded text-steel hover:bg-surface-soft hover:text-ink-deep flex items-center justify-center select-none cursor-pointer transition-colors">
                    <MinusIcon class="h-3 w-3 stroke-2" />
                  </button>
                  <span class="text-[11px] font-semibold w-4 text-center text-ink-deep tabular-nums">{{ item.quantity
                    }}</span>
                  <button @click="cartStore.updateQuantity(item.id, item.quantity + 1)"
                    class="h-5 w-5 rounded text-steel hover:bg-surface-soft hover:text-ink-deep flex items-center justify-center select-none cursor-pointer transition-colors">
                    <PlusIcon class="h-3 w-3 stroke-2" />
                  </button>
                </div>

                <button @click="cartStore.removeFromCart(item.id)"
                  class="h-6 w-6 rounded-md text-stone hover:text-critical-bg hover:bg-critical-bg/5 flex items-center justify-center cursor-pointer transition-colors">
                  <TrashIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                </button>
              </div>
            </div>
          </div>

          <div class="p-4 flex flex-col gap-3 bg-white shrink-0">
            <div class="p-3 rounded-xl bg-surface-soft flex flex-col gap-2">
              <div class="flex justify-between items-center text-[11px] text-steel">
                <span>Subtotal</span>
                <span class="font-medium text-ink-deep tabular-nums">{{ formatRupiah(cartStore.totalPrice.value)
                  }}</span>
              </div>
              <div class="flex justify-between items-center text-[11px] text-steel">
                <span>Tax ({{ taxRate }}%)</span>
                <span class="font-medium text-ink-deep tabular-nums">{{ formatRupiah(taxAmount) }}</span>
              </div>
              <div class="flex justify-between items-center pt-2 mt-0.5">
                <span class="text-xs font-semibold text-ink-deep">Total</span>
                <span class="text-base font-semibold text-ink-deep tabular-nums">{{ formatRupiah(finalTotal) }}</span>
              </div>
            </div>

            <div class="grid grid-cols-3 gap-2">
              <button @click="handleHoldCart" :disabled="cartStore.state.items.length === 0"
                class="h-10 rounded-lg bg-surface-soft text-steel hover:text-ink-deep hover:bg-surface-soft/60 disabled:opacity-40 disabled:cursor-not-allowed select-none text-xs font-medium flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                <PauseIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                <span>Hold</span>
              </button>

              <button @click="openCashPayment" :disabled="cartStore.state.items.length === 0"
                class="col-span-2 h-10 bg-ink-button hover:bg-charcoal text-white rounded-lg disabled:opacity-40 disabled:cursor-not-allowed select-none text-xs font-medium flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
                <BanknotesIcon class="h-4 w-4 stroke-[1.5]" />
                <span>Pay Cash</span>
              </button>
            </div>

            <button @click="handleQrisPayment" :disabled="cartStore.state.items.length === 0"
              class="w-full h-10 rounded-lg bg-surface-soft text-ink-deep hover:bg-surface-soft/60 disabled:opacity-40 disabled:cursor-not-allowed select-none text-xs font-medium flex items-center justify-center gap-1.5 cursor-pointer transition-colors">
              <QrCodeIcon class="h-4 w-4 stroke-[1.5]" />
              <span>Pay QRIS (Xendit)</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Floating Cart Banner -->
      <div v-if="activeTab === 'products' && cartStore.totalItemsCount.value > 0"
        class="lg:hidden fixed bottom-4 left-4 right-4 z-20 bg-ink-deep text-white p-4 rounded-xl shadow-lg flex items-center justify-between animate-fade-in">
        <div class="flex flex-col">
          <span class="text-[10px] text-stone uppercase font-bold tracking-wider">Total Order ({{
            cartStore.totalItemsCount.value }} items)</span>
          <span class="font-sans font-extrabold text-sm text-white">{{ formatRupiah(cartStore.totalPrice.value)
          }}</span>
        </div>
        <button @click="activeTab = 'cart'" type="button"
          class="px-4 py-2 bg-white text-ink-deep font-sans font-bold text-xs rounded-lg flex items-center gap-2 transition-colors cursor-pointer">
          <span>Cart Details</span>
          <ChevronRightIcon class="h-4 w-4" />
        </button>
      </div>

    </div>

    <!-- PRODUCT VARIANT SELECTOR MODAL -->
    <Modal :show="showCustomizer" max-width="md" @close="showCustomizer = false">
      <template #title>Customize Item</template>

      <div v-if="selectedProduct" class="flex flex-col gap-5">
        <!-- Details -->
        <div class="flex gap-4 items-center">
          <div
            class="h-12 w-12 bg-surface-soft rounded-lg flex items-center justify-center text-stone font-bold uppercase">
            {{ selectedProduct.name.substr(0, 2) }}
          </div>
          <div>
            <h4 class="font-sans font-bold text-sm text-ink-deep leading-tight">{{ selectedProduct.name }}</h4>
            <span class="text-xs text-charcoal font-semibold">{{ formatRupiah(selectedProduct.base_price) }}</span>
          </div>
        </div>

        <!-- Variants -->
        <div class="flex flex-col gap-4 border-t border-hairline-soft pt-4">
          <div v-for="variant in selectedProduct.variants" :key="variant.attribute_id" class="flex flex-col gap-1.5">
            <span class="text-[10px] font-bold text-charcoal uppercase tracking-wider">{{ variant.name }}</span>
            <div class="grid grid-cols-2 gap-2">
              <button v-for="opt in variant.options" :key="opt.id"
                class="py-2.5 px-3 rounded-lg border text-center text-xs transition-all select-none cursor-pointer"
                :class="[
                  isSelected(variant.name, opt.id)
                    ? 'border-2 border-ink-deep bg-ink-deep/5 text-ink-deep font-bold'
                    : 'border-hairline-soft bg-white text-charcoal hover:bg-surface-soft'
                ]" @click="selectOption(variant.name, opt)">
                {{ opt.value }}
                <span v-if="opt.additional_price > 0" class="text-[9px] text-stone font-normal block mt-0.5">
                  +{{ formatRupiah(opt.additional_price) }}
                </span>
              </button>
            </div>
          </div>
        </div>

        <!-- Notes -->
        <div class="border-t border-hairline-soft pt-4">
          <TextInput v-model="itemNotes" label="Special Notes" placeholder="e.g. Less ice..." />
        </div>

        <!-- Quantity -->
        <div class="flex items-center justify-between border-t border-hairline-soft pt-4">
          <span class="text-xs font-bold text-charcoal uppercase tracking-wider">Quantity</span>
          <div class="flex items-center gap-3 bg-surface-soft p-0.5 rounded-lg border border-hairline-soft">
            <button @click="qty = Math.max(1, qty - 1)"
              class="h-7 w-7 rounded-lg bg-white text-ink font-bold text-xs flex items-center justify-center shadow-sm select-none cursor-pointer">
              -
            </button>
            <span class="font-extrabold text-xs w-4 text-center text-ink">{{ qty }}</span>
            <button @click="qty++"
              class="h-7 w-7 rounded-lg bg-white text-ink font-bold text-xs flex items-center justify-center shadow-sm select-none cursor-pointer">
              +
            </button>
          </div>
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showCustomizer = false">Cancel</Button>
        <Button variant="ink" @click="handleAddToCart">
          Add - {{ formatRupiah(computedPrice) }}
        </Button>
      </template>
    </Modal>

    <!-- HELD CARTS (QUEUE) MODAL -->
    <Modal :show="showHeldCartsModal" max-width="md" @close="showHeldCartsModal = false">
      <template #title>Suspended Orders</template>

      <div class="flex flex-col gap-2 max-h-[55vh] overflow-y-auto">
        <div v-if="cartStore.state.heldCarts.length === 0"
          class="py-10 flex flex-col items-center text-center text-stone gap-2">
          <ClockIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
          <span class="text-xs font-medium">No suspended orders</span>
          <span class="text-[11px] text-stone/80">Orders you hold will appear here</span>
        </div>

        <div v-else v-for="held in cartStore.state.heldCarts" :key="held.id"
          class="p-3 rounded-xl bg-surface-soft flex items-center justify-between gap-3">
          <div class="flex items-center gap-3 min-w-0">
            <div class="h-9 w-9 rounded-lg bg-white text-steel flex items-center justify-center shrink-0">
              <ShoppingBagIcon class="h-4 w-4 stroke-[1.5]" />
            </div>

            <div class="flex flex-col gap-1 min-w-0">
              <h4 class="text-[13px] font-semibold text-ink-deep truncate leading-tight">
                {{ held.customerName || 'Guest' }}
              </h4>
              <div class="flex items-center flex-wrap gap-x-3 gap-y-0.5 text-[11px] text-steel">
                <span class="flex items-center gap-1">
                  <ClockIcon class="h-3 w-3 stroke-[1.5]" />
                  {{ held.time }}
                </span>
                <span class="flex items-center gap-1">
                  <ShoppingBagIcon class="h-3 w-3 stroke-[1.5]" />
                  {{held.items.reduce((sum, i) => sum + i.quantity, 0)}} items
                </span>
                <span v-if="held.tableNumber" class="flex items-center gap-1">
                  <TableCellsIcon class="h-3 w-3 stroke-[1.5]" />
                  Table {{ held.tableNumber }}
                </span>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-1.5 shrink-0">
            <button @click="cartStore.deleteHeldCart(held.id)"
              class="h-8 w-8 rounded-lg text-stone hover:text-critical-bg hover:bg-critical-bg/5 flex items-center justify-center cursor-pointer transition-colors duration-150"
              title="Delete">
              <TrashIcon class="h-4 w-4 stroke-[1.5]" />
            </button>
            <button @click="handleResumeCart(held.id)"
              class="h-8 px-3 text-xs bg-ink-deep text-white rounded-lg font-medium hover:bg-charcoal cursor-pointer transition-colors duration-150 flex items-center gap-1.5 select-none">
              <span>Open</span>
              <ArrowRightIcon class="h-3.5 w-3.5 stroke-2" />
            </button>
          </div>
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showHeldCartsModal = false">Close</Button>
      </template>
    </Modal>

    <!-- CASH PAYMENT CHECKOUT MODAL -->
    <Modal :show="showCashModal" max-width="md" :close-on-backdrop="false" @close="showCashModal = false">
      <template #title>Cash Payment</template>

      <div class="flex flex-col gap-6">
        <!-- Totals details -->
        <div class="flex justify-between items-center bg-surface-soft/40 p-4 border border-hairline-soft rounded-xl">
          <span class="text-xs text-charcoal font-semibold">Billing Amount</span>
          <span class="font-sans font-extrabold text-lg text-ink-deep">{{ formatRupiah(finalTotal) }}</span>
        </div>

        <!-- Cash input fields -->
        <div class="flex flex-col gap-4">
          <TextInput v-model="cashReceived" type="number" label="Cash Received (Rp)" placeholder="e.g. 50000"
            :error="cashError" />

          <!-- Quick Cash shortcuts -->
          <div class="grid grid-cols-3 gap-2">
            <button v-for="amt in quickCashAmounts" :key="amt" @click="cashReceived = amt"
              class="py-2 px-3 border border-hairline rounded-lg text-xs font-semibold text-charcoal hover:bg-surface-soft active:bg-surface-soft select-none cursor-pointer">
              {{ formatRupiah(amt) }}
            </button>
            <button @click="cashReceived = finalTotal"
              class="col-span-3 py-2 px-3 border border-ink-deep bg-ink-deep/5 rounded-lg text-xs font-bold text-ink-deep hover:bg-ink-deep/10 active:bg-ink-deep/15 select-none cursor-pointer">
              Exact Cash ({{ formatRupiah(finalTotal) }})
            </button>
          </div>
        </div>

        <!-- Change Due calculate indicator -->
        <div class="flex justify-between items-center border-t border-hairline-soft pt-4 text-sm">
          <span class="text-charcoal font-semibold">Change Due</span>
          <span class="font-sans font-extrabold text-lg"
            :class="changeDue >= 0 ? 'text-success-bg' : 'text-critical-bg'">
            {{ formatRupiah(changeDue) }}
          </span>
        </div>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showCashModal = false">Cancel</Button>
        <Button variant="ink" :disabled="changeDue < 0 || isSubmitting" :loading="isSubmitting"
          @click="submitCashCheckout">
          Process Payment
        </Button>
      </template>
    </Modal>

    <!-- QRIS PAYMENT DIALOG MODAL -->
    <Modal :show="showQrisModal" max-width="md" :close-on-backdrop="false" @close="showQrisModal = false">
      <template #title>QRIS Payment (Xendit)</template>

      <div class="flex flex-col items-center justify-center gap-5 text-center py-4">
        <!-- Loading states -->
        <div v-if="isSubmitting" class="flex flex-col items-center justify-center gap-4 py-8">
          <div class="h-8 w-8 border-3 border-ink-deep border-t-transparent rounded-full animate-spin"></div>
          <span class="text-xs font-semibold text-charcoal">Connecting to Xendit...</span>
        </div>

        <template v-else-if="qrisPayload">
          <div class="flex flex-col gap-1">
            <span class="text-[10px] font-bold text-stone uppercase tracking-widest">Total Payment</span>
            <span class="font-sans font-extrabold text-xl text-ink-deep">{{ formatRupiah(finalTotal) }}</span>
          </div>

          <!-- QR code -->
          <div
            class="w-60 h-60 border border-hairline p-3 rounded-xl bg-white shadow-sm flex items-center justify-center overflow-hidden">
            <img
              :src="`https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(qrisPayload)}`"
              class="w-full h-full object-contain" alt="QRIS Code" />
          </div>

          <div
            class="flex items-center gap-2 px-3.5 py-1.5 bg-ink-deep/5 rounded-lg border border-ink-deep/10 select-none animate-pulse">
            <span class="h-2 w-2 rounded-full bg-ink-deep"></span>
            <span class="text-[9px] font-bold text-ink-deep uppercase tracking-wide">Waiting for Customer Payment</span>
          </div>
        </template>
      </div>

      <template #footer>
        <Button variant="ghost" :disabled="isSubmitting" @click="handleCancelQris">Cancel</Button>
      </template>
    </Modal>

    <!-- PRINT RECEIPT MODAL -->
    <Modal :show="showReceiptModal" max-width="sm" :show-close="false" :close-on-backdrop="false">
      <template #title>Transaction Successful</template>

      <div v-if="receiptData" class="flex flex-col gap-6 font-mono text-xs text-charcoal leading-relaxed p-2 bg-white">
        <!-- Receipt Layout -->
        <div class="text-center flex flex-col gap-1 border-b border-dashed border-hairline pb-4">
          <h3 class="font-extrabold text-sm text-ink-deep">POS RESTAURANT APP</h3>
          <p class="text-[10px]">POS System</p>
          <p class="text-[9px] mt-1">{{ receiptData.date }}</p>
        </div>

        <div class="flex flex-col gap-1 border-b border-dashed border-hairline pb-4">
          <p>Inv: {{ receiptData.reference }}</p>
          <p>Type: {{ receiptData.type === 'dine_in' ? 'DINE IN' : 'TAKEAWAY' }}</p>
          <p v-if="receiptData.table">Table: {{ receiptData.table }}</p>
          <p v-if="receiptData.customer">Customer: {{ receiptData.customer }}</p>
        </div>

        <!-- Items list -->
        <div class="flex flex-col gap-3 border-b border-dashed border-hairline pb-4">
          <div v-for="item in receiptData.items" :key="item.id" class="flex flex-col">
            <div class="flex justify-between">
              <span>{{ item.product.name }} (x{{ item.quantity }})</span>
              <span>{{ formatRupiah(item.subtotal) }}</span>
            </div>
            <span v-if="item.selectedOptions.length > 0" class="text-[10px] text-stone">
              + {{item.selectedOptions.map(o => o.option_value).join(', ')}}
            </span>
          </div>
        </div>

        <div class="flex flex-col gap-1 border-b border-dashed border-hairline pb-4">
          <div class="flex justify-between">
            <span>Subtotal:</span>
            <span>{{ formatRupiah(receiptData.subtotal) }}</span>
          </div>
          <div class="flex justify-between">
            <span>Tax ({{ receiptData.tax_rate }}%):</span>
            <span>{{ formatRupiah(receiptData.tax_amount) }}</span>
          </div>
          <div class="flex justify-between text-stone">
            <span>Rounding:</span>
            <span>{{ formatRupiah(receiptData.total - (receiptData.subtotal + receiptData.tax_amount)) }}</span>
          </div>
          <div class="flex justify-between font-bold text-ink-deep border-t border-dashed border-hairline pt-2 mt-1">
            <span>TOTAL (ROUNDED):</span>
            <span>{{ formatRupiah(receiptData.total) }}</span>
          </div>
          <div class="flex justify-between">
            <span>Method:</span>
            <span class="uppercase font-bold text-ink-deep">{{ receiptData.method }}</span>
          </div>
          <template v-if="receiptData.method === 'cash'">
            <div class="flex justify-between">
              <span>Received:</span>
              <span>{{ formatRupiah(receiptData.cash) }}</span>
            </div>
            <div class="flex justify-between font-bold text-success-bg">
              <span>Change:</span>
              <span>{{ formatRupiah(receiptData.change) }}</span>
            </div>
          </template>
        </div>

        <div class="text-center text-[10px] pt-2">
          Thank you for your visit!
        </div>
      </div>

      <template #footer>
        <Button variant="ink" w-full size="md" @click="closeReceipt">Done / New Transaction</Button>
      </template>
    </Modal>

    <!-- TABLES STATUS MODAL -->
    <Modal :show="showTablesModal" max-width="md" @close="showTablesModal = false">
      <template #title>Table Management</template>

      <div class="flex flex-col gap-3">
        <div v-if="tables.length === 0" class="py-10 flex flex-col items-center text-center text-stone gap-2">
          <TableCellsIcon class="h-8 w-8 text-stone/50 stroke-[1.5]" />
          <span class="text-xs font-medium">No tables configured</span>
        </div>

        <template v-else>
          <div class="flex items-center gap-2">
            <span
              class="h-6 px-2.5 rounded-md bg-attention-bg/10 text-attention-bg text-[11px] font-medium flex items-center gap-1.5">
              <span class="h-1.5 w-1.5 rounded-full bg-attention-bg"></span>
              {{tables.filter(t => t.status === 'occupied').length}} occupied
            </span>
            <span
              class="h-6 px-2.5 rounded-md bg-surface-soft text-steel text-[11px] font-medium flex items-center gap-1.5">
              <span class="h-1.5 w-1.5 rounded-full bg-stone"></span>
              {{tables.filter(t => t.status !== 'occupied').length}} empty
            </span>
          </div>

          <div class="grid grid-cols-2 gap-2.5 max-h-[55vh] overflow-y-auto">
            <div v-for="table in tables" :key="table.id"
              class="p-3 rounded-xl flex flex-col gap-3 transition-colors duration-150"
              :class="table.status === 'occupied' ? 'bg-attention-bg/10' : 'bg-surface-soft'">
              <div class="flex items-center gap-2.5">
                <div class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0"
                  :class="table.status === 'occupied' ? 'bg-white text-attention-bg' : 'bg-white text-stone'">
                  <TableCellsIcon class="h-4 w-4 stroke-[1.5]" />
                </div>
                <div class="min-w-0 leading-tight">
                  <h4 class="text-[13px] font-semibold text-ink-deep truncate">Table {{ table.table_number }}</h4>
                  <span class="text-[11px] font-medium"
                    :class="table.status === 'occupied' ? 'text-attention-bg' : 'text-steel'">
                    {{ table.status === 'occupied' ? 'Occupied' : 'Empty' }}
                  </span>
                </div>
              </div>

              <button v-if="table.status === 'occupied'" @click="releaseTable(table)"
                class="w-full h-8 text-xs bg-ink-deep text-white hover:bg-charcoal rounded-lg font-medium transition-colors duration-150 cursor-pointer flex items-center justify-center gap-1.5 select-none">
                <CheckIcon class="h-3.5 w-3.5 stroke-2" />
                <span>Mark empty</span>
              </button>
              <button v-else @click="occupyTable(table)"
                class="w-full h-8 text-xs bg-white text-ink-deep hover:bg-ink-deep hover:text-white rounded-lg font-medium transition-colors duration-150 cursor-pointer flex items-center justify-center gap-1.5 select-none">
                <UserGroupIcon class="h-3.5 w-3.5 stroke-[1.5]" />
                <span>Mark occupied</span>
              </button>
            </div>
          </div>
        </template>
      </div>

      <template #footer>
        <Button variant="ghost" @click="showTablesModal = false">Close</Button>
      </template>
    </Modal>
  </AdminLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
  ShoppingBagIcon,
  TrashIcon,
  Bars3Icon,
  MagnifyingGlassIcon,
  InboxIcon,
  ChevronRightIcon,
  XMarkIcon,
  PlusIcon,
  MinusIcon,
  TableCellsIcon,
  ClockIcon,
  UserIcon,
  PauseIcon,
  BanknotesIcon,
  QrCodeIcon,
  CheckIcon,
  UserGroupIcon,
  ArrowRightIcon
} from '@heroicons/vue/24/outline';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Modal from '../../Components/Modal.vue';
import Button from '../../Components/Button.vue';
import TextInput from '../../Components/TextInput.vue';
import SelectInput from '../../Components/SelectInput.vue';
import { useCurrency } from '../../Composables/useCurrency';
import { useXendit } from '../../Composables/useXendit';
import { cartStore } from '../../Stores/cartStore';

const props = defineProps({
  initialCategories: {
    type: Array,
    required: true
  },
  initialProducts: {
    type: Array,
    required: true
  },
  initialTables: {
    type: Array,
    required: true
  }
});

const page = usePage();

const { formatRupiah } = useCurrency();
const { startPolling, stopPolling } = useXendit();

const categories = computed(() => props.initialCategories);
const products = computed(() => props.initialProducts);
const tables = computed(() => props.initialTables);
const searchQuery = ref('');
const activeCategory = ref(null);
const isLoading = ref(false);

// Responsive Tab for mobile/tablet POS
const activeTab = ref('products');

// Select options
const orderTypes = [
  { value: 'dine_in', label: 'Dine In' },
  { value: 'takeaway', label: 'Takeaway' }
];
const tableOptions = computed(() => {
  return tables.value
    .filter(t => t.status === 'empty')
    .map(t => ({
      value: t.id,
      label: 'Table ' + t.table_number
    }));
});

// Target selections
const selectedTableId = ref(null);

// Modal customizer state
const showCustomizer = ref(false);
const selectedProduct = ref(null);
const selectedOptionsMap = ref({});
const qty = ref(1);
const itemNotes = ref('');

// Tables status modal state
const showTablesModal = ref(false);
const occupiedTablesCount = computed(() => tables.value.filter(t => t.status === 'occupied').length);

const releaseTable = (table) => {
  router.put(`/admin/tables/${table.id}/status`, { status: 'empty' }, {
    preserveScroll: true,
    preserveState: true,
    onError: (err) => {
      console.error('Failed to release table:', err);
      alert('Failed to update table status.');
    }
  });
};

const occupyTable = (table) => {
  router.put(`/admin/tables/${table.id}/status`, { status: 'occupied' }, {
    preserveScroll: true,
    preserveState: true,
    onError: (err) => {
      console.error('Failed to occupy table:', err);
      alert('Failed to update table status.');
    }
  });
};

// Held carts state
const showHeldCartsModal = ref(false);

// Cash checkout state
const showCashModal = ref(false);
const cashReceived = ref('');
const cashError = ref('');
const isSubmitting = ref(false);
const quickCashAmounts = [20000, 50000, 100000];

// QRIS checkout state
const showQrisModal = ref(false);
const qrisPayload = ref('');
const activeQrisReference = ref('');

// Receipt details
const showReceiptModal = ref(false);
const receiptData = ref(null);

const taxRate = computed(() => page.props.tax_rate);
const taxAmount = computed(() => {
  return cartStore.totalPrice.value * (taxRate.value / 100);
});
const finalTotal = computed(() => {
  const sum = cartStore.totalPrice.value + taxAmount.value;
  const amt = Math.round(sum);
  const remainder = amt % 1000;
  if (remainder === 0) return amt;
  if (remainder <= 500) return amt - remainder + 500;
  return amt - remainder + 1000;
});

onMounted(() => {
  isLoading.value = false;
});

// Filters
const filteredProducts = computed(() => {
  let result = products.value;

  if (activeCategory.value !== null) {
    result = result.filter(p => p.category_id === activeCategory.value);
  }

  if (searchQuery.value.trim() !== '') {
    const q = searchQuery.value.toLowerCase();
    result = result.filter(p => p.name.toLowerCase().includes(q));
  }

  return result;
});

// Customizer modal helper selections
const openCustomizer = (product) => {
  selectedProduct.value = product;
  qty.value = 1;
  itemNotes.value = '';
  selectedOptionsMap.value = {};

  product.variants.forEach(variant => {
    if (variant.options.length > 0) {
      selectedOptionsMap.value[variant.name] = variant.options[0];
    }
  });

  showCustomizer.value = true;
};

const isSelected = (variantName, optId) => {
  return selectedOptionsMap.value[variantName]?.id === optId;
};

const selectOption = (variantName, option) => {
  selectedOptionsMap.value[variantName] = option;
};

const computedPrice = computed(() => {
  if (!selectedProduct.value) return 0;
  const base = selectedProduct.value.base_price;
  const additional = Object.values(selectedOptionsMap.value).reduce((sum, opt) => {
    return sum + opt.additional_price;
  }, 0);
  return (base + additional) * qty.value;
});

const handleAddToCart = () => {
  const selectedOptionsList = Object.values(selectedOptionsMap.value);
  cartStore.addToCart(selectedProduct.value, qty.value, selectedOptionsList, itemNotes.value.trim());
  showCustomizer.value = false;
};

// Cashier held carts
const handleHoldCart = () => {
  const table = tables.value.find(t => t.id === selectedTableId.value);
  const tableNumber = table ? table.table_number : '';

  if (tableNumber) {
    cartStore.state.tableNumber = tableNumber;
    cartStore.state.tableId = selectedTableId.value;
  }

  const name = cartStore.state.customerName || (tableNumber ? `Table ${tableNumber}` : '');
  const success = cartStore.holdCurrentCart(name);

  if (success) {
    selectedTableId.value = null;
    alert('Order successfully suspended.');
  }
};

const handleResumeCart = (id) => {
  const success = cartStore.resumeCart(id);
  if (success) {
    selectedTableId.value = cartStore.state.tableId;
    showHeldCartsModal.value = false;
  }
};

// Cash Payments logic calculations
const openCashPayment = () => {
  cashReceived.value = '';
  cashError.value = '';
  showCashModal.value = true;
};

const changeDue = computed(() => {
  const received = parseFloat(cashReceived.value) || 0;
  return received - finalTotal.value;
});

const submitCashCheckout = async () => {
  if (changeDue.value < 0) {
    cashError.value = 'Cash received is less than total price.';
    return;
  }

  isSubmitting.value = true;
  cashError.value = '';

  const table = tables.value.find(t => t.id === selectedTableId.value);
  const payload = {
    order_type: cartStore.state.orderType,
    order_method: 'cashier',
    table_id: cartStore.state.orderType === 'dine_in' ? selectedTableId.value : null,
    customer_name: cartStore.state.customerName || null,
    payment_method: 'cash',
    mark_as_paid_immediately: true,
    items: cartStore.state.items.map(i => ({
      product_id: i.product.id,
      quantity: i.quantity,
      notes: i.notes,
      attribute_option_ids: i.selectedOptions.map(o => o.id)
    }))
  };

  try {
    const res = await axios.post('/pos/orders', payload);
    const order = res.data.order;

    // Build receipt layout details
    receiptData.value = {
      date: new Date().toLocaleDateString('en-US', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' }),
      reference: order.order_reference,
      type: order.order_type,
      table: table ? table.table_number : null,
      customer: cartStore.state.customerName || null,
      items: cartStore.state.items.map(i => ({
        product: i.product,
        quantity: i.quantity,
        selectedOptions: i.selectedOptions,
        subtotal: cartStore.calculateItemPrice(i.product, i.selectedOptions) * i.quantity
      })),
      subtotal: parseFloat(order.subtotal),
      tax_rate: parseFloat(order.tax_rate),
      tax_amount: parseFloat(order.tax_amount),
      total: order.total_price,
      method: 'cash',
      cash: parseFloat(cashReceived.value),
      change: changeDue.value
    };

    // Close payment modal, clear cart, open print receipt modal
    showCashModal.value = false;
    cartStore.clearCart();
    selectedTableId.value = null;
    showReceiptModal.value = true;
  } catch (err) {
    console.error('Cash checkout failed:', err);
    cashError.value = err.response?.data?.message || 'Transaction processing failed.';
  } finally {
    isSubmitting.value = false;
  }
};

// QRIS payment logic
const handleQrisPayment = async () => {
  isSubmitting.value = true;
  qrisPayload.value = '';
  showQrisModal.value = true;

  const table = tables.value.find(t => t.id === selectedTableId.value);
  const payload = {
    order_type: cartStore.state.orderType,
    order_method: 'cashier',
    table_id: cartStore.state.orderType === 'dine_in' ? selectedTableId.value : null,
    customer_name: cartStore.state.customerName || null,
    payment_method: 'xendit_qris',
    items: cartStore.state.items.map(i => ({
      product_id: i.product.id,
      quantity: i.quantity,
      notes: i.notes,
      attribute_option_ids: i.selectedOptions.map(o => o.id)
    }))
  };

  try {
    const res = await axios.post('/pos/orders', payload);
    const order = res.data.order;

    qrisPayload.value = order.xendit_qr_url;
    activeQrisReference.value = order.order_reference;
    isSubmitting.value = false;

    // Start polling status check
    startPolling(
      order.order_reference,
      (statusData) => {
        // Success callback
        receiptData.value = {
          date: new Date().toLocaleDateString('en-US', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' }),
          reference: order.order_reference,
          type: order.order_type,
          table: table ? table.table_number : null,
          customer: cartStore.state.customerName || null,
          items: cartStore.state.items.map(i => ({
            product: i.product,
            quantity: i.quantity,
            selectedOptions: i.selectedOptions,
            subtotal: cartStore.calculateItemPrice(i.product, i.selectedOptions) * i.quantity
          })),
          subtotal: parseFloat(order.subtotal),
          tax_rate: parseFloat(order.tax_rate),
          tax_amount: parseFloat(order.tax_amount),
          total: order.total_price,
          method: 'qris'
        };

        stopPolling();
        showQrisModal.value = false;
        cartStore.clearCart();
        selectedTableId.value = null;
        showReceiptModal.value = true;
      },
      (failedData) => {
        alert('QRIS expired or payment failed.');
        stopPolling();
        showQrisModal.value = false;
      }
    );

  } catch (err) {
    console.error('QRIS cashier order failed:', err);
    alert(err.response?.data?.message || 'Failed to generate QRIS.');
    showQrisModal.value = false;
  } finally {
    isSubmitting.value = false;
  }
};

const handleCancelQris = () => {
  stopPolling();
  showQrisModal.value = false;
};

// Receipt Close / Refresh items list
const closeReceipt = () => {
  showReceiptModal.value = false;
  receiptData.value = null;

  router.reload({ only: ['initialTables'] });
};

onUnmounted(() => {
  stopPolling();
});
</script>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }

  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-fade-in {
  animation: fadeIn 0.2s ease-out forwards;
}
</style>
