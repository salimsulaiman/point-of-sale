<template>
  <div class="min-h-screen bg-surface-soft flex items-center justify-center font-sans antialiased p-4">
    <!-- Login Card -->
    <div class="w-full max-w-md bg-white border border-hairline-soft rounded-xxl shadow-sm overflow-hidden p-8 flex flex-col gap-6">
      
      <!-- Brand Header -->
      <div class="flex flex-col items-center gap-2 text-center">
        <div class="h-10 w-10 rounded-full bg-primary flex items-center justify-center text-white font-black text-xl tracking-tight select-none">
          P
        </div>
        <h1 class="font-extrabold text-xl text-ink-deep tracking-tight mt-2">Log In to POS App</h1>
        <p class="text-xs text-charcoal">Enter your credentials to access the cashier panel.</p>
      </div>

      <!-- Error Alert Banner -->
      <div v-if="form.errors.email" class="bg-critical-bg/10 border border-critical-bg/20 text-critical-bg text-xs font-semibold px-4 py-3 rounded-xl">
        {{ form.errors.email }}
      </div>

      <!-- Login Form -->
      <form @submit.prevent="handleSubmit" class="flex flex-col gap-4">
        <TextInput
          v-model="form.email"
          label="Email Address"
          type="email"
          placeholder="cashier@pos.com"
          :disabled="form.processing"
        />

        <TextInput
          v-model="form.password"
          label="Password"
          type="password"
          placeholder="••••••••"
          :disabled="form.processing"
        />

        <div class="pt-4">
          <Button 
            type="submit" 
            variant="primary" 
            w-full 
            size="lg"
            :loading="form.processing"
          >
            Log In
          </Button>
        </div>
      </form>

      <!-- Help info -->
      <div class="text-center border-t border-hairline-soft pt-5 text-[10px] text-stone">
        <p>Default cashier: <span class="font-semibold text-charcoal">cashier@pos.com</span> / <span class="font-semibold text-charcoal">password123</span></p>
        <p class="mt-1">Default admin: <span class="font-semibold text-charcoal">admin@pos.com</span> / <span class="font-semibold text-charcoal">password123</span></p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3';
import TextInput from '../../Components/TextInput.vue';
import Button from '../../Components/Button.vue';

const form = useForm({
  email: '',
  password: ''
});

const handleSubmit = () => {
  form.post('/login', {
    onFinish: () => form.reset('password')
  });
};
</script>
