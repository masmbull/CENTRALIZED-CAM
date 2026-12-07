<script setup lang="ts">
import { useAuthStore } from '@/stores/auth';
import { useRouter } from 'vue-router';
import { ref } from 'vue';

const router = useRouter();
const auth = useAuthStore();

const email = ref('');
const password = ref('');
const passwordVisible = ref(false);
const loading = ref(false);
const error = ref('');

async function handleLogin() {
    loading.value = true;
    error.value = '';
    try {
        await auth.login({ email: email.value, password: password.value });
        const redirect = router.currentRoute.value.query.redirect || '/';
        await router.push(redirect as string);
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Login failed';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
  <div class="flex min-h-[calc(100vh-7rem)] items-center justify-center">
    <div class="neo-panel w-full max-w-md space-y-6 p-7 sm:p-9">
      <div class="mb-8 flex items-center gap-3">
        <font-awesome-icon icon="video" class="text-2xl text-white" />
        <div>
          <span class="block text-sm font-bold tracking-tight uppercase">CCTV</span>
          <span class="block text-[10px] font-semibold tracking-[0.18em] text-neutral-400 uppercase">Centralized Monitor</span>
        </div>
      </div>

      <div>
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.2em] text-neutral-400">Secure access</p>
        <h1 class="text-3xl font-bold">Sign in</h1>
        <p class="mt-2 text-sm text-slate-400">Access your centralized camera workspace.</p>
      </div>

      <form @submit.prevent="handleLogin" class="space-y-4">
        <div>
          <label for="login-email" class="mb-2 block text-xs font-bold uppercase tracking-wider text-neutral-300">Email address</label>
          <input
            id="login-email"
            v-model="email"
            type="email"
            required
            autocomplete="username"
            class="neo-input text-sm"
            placeholder="you@company.local"
          />
        </div>

        <div>
          <label for="login-password" class="mb-2 block text-xs font-bold uppercase tracking-wider text-neutral-300">Password</label>
          <div class="relative">
            <input
              id="login-password"
              v-model="password"
              :type="passwordVisible ? 'text' : 'password'"
              required
              autocomplete="current-password"
              class="neo-input pr-12 text-sm"
            />
            <button
              type="button"
              class="absolute inset-y-0 right-0 flex items-center px-4 text-neutral-400 transition hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
              :aria-label="passwordVisible ? 'Hide password' : 'Show password'"
              :aria-pressed="passwordVisible"
              @click="passwordVisible = !passwordVisible"
            >
              <font-awesome-icon :icon="passwordVisible ? 'eye-slash' : 'eye'" />
            </button>
          </div>
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="neo-button w-full text-sm"
        >
          <font-awesome-icon icon="arrow-right" />
          Sign in
        </button>
      </form>

      <p v-if="error" role="alert" class="flex items-start gap-2 text-sm text-red-400">
        <font-awesome-icon icon="circle-exclamation" class="mt-0.5 shrink-0" />
        {{ error }}
      </p>
    </div>
  </div>
</template>
