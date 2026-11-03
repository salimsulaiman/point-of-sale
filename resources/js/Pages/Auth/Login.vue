<template>
  <div class="min-h-screen bg-surface-soft flex items-center justify-center font-sans antialiased p-4">
    <div class="w-full max-w-md bg-white rounded-xl p-6 flex flex-col gap-5">
      <div class="flex flex-col items-center gap-1 text-center">
        <div
          class="h-10 w-10 rounded-lg bg-ink-deep text-white text-base font-semibold flex items-center justify-center select-none">
          P
        </div>
        <h1 class="text-[15px] font-semibold text-ink-deep mt-2">Log in to POS App</h1>
        <p class="text-xs text-steel">Enter your credentials to access the cashier panel.</p>
      </div>

      <div v-if="form.errors.email"
        class="bg-critical-bg/10 text-critical-bg text-xs font-medium px-3 py-2.5 rounded-lg">
        {{ form.errors.email }}
      </div>

      <form @submit.prevent="handleSubmit" class="flex flex-col gap-4">
        <TextInput v-model="form.email" label="Email Address" type="email" placeholder="cashier@pos.com"
          :disabled="form.processing" />

        <TextInput v-model="form.password" label="Password" type="password" placeholder="••••••••"
          :disabled="form.processing" />

        <div class="pt-2">
          <Button type="submit" variant="ink" w-full size="lg" :loading="form.processing">
            Log In
          </Button>
        </div>
      </form>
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
