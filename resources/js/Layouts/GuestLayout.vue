<template>
  <div class="min-h-screen bg-surface-soft flex items-center justify-center font-sans antialiased">
    <!-- Centered phone-width container -->
    <div class="w-full max-w-md min-h-screen md:min-h-[85vh] md:max-h-[90vh] md:rounded-xxl md:shadow-lg bg-white overflow-hidden flex flex-col border border-hairline-soft relative">
      <!-- Top header bar -->
      <header class="h-16 px-5 flex items-center justify-between border-b border-hairline-soft sticky top-0 bg-white z-45">
        <div class="flex items-center gap-2">
          <!-- Small brand logo -->
          <div class="h-7 w-7 rounded-full bg-primary flex items-center justify-center text-white font-bold text-sm tracking-tight select-none">
            P
          </div>
          <span class="font-bold text-sm text-ink-deep tracking-tight">POS SelfOrder</span>
        </div>

        <div v-if="cartStore.state.tableNumber" class="flex items-center gap-1.5 bg-surface-soft px-3 py-1.5 rounded-full border border-hairline-soft">
          <span class="h-2 w-2 rounded-full bg-success-bg"></span>
          <span class="text-xs font-bold text-charcoal">Meja {{ cartStore.state.tableNumber }}</span>
        </div>
      </header>

      <!-- Content Area -->
      <main class="flex-1 overflow-y-auto flex flex-col bg-white">
        <slot />
      </main>

      <!-- Bottom sticky navigation (if any) -->
      <slot name="footer" />
    </div>
  </div>
</template>

<script setup>
import { cartStore } from '../Stores/cartStore';
</script>
