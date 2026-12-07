<script setup lang="ts">
import { useAuthStore } from '@/stores/auth';
import { useRouter } from 'vue-router';
import { ref } from 'vue';

const router = useRouter();
const auth = useAuthStore();

const email = ref('');
const password = ref('');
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
  <div class="min-h-screen flex items-center justify-center bg-[#0f172a]">
    <div class="w-full max-w-md p-6 space-y-6">
      <div class="flex items-center gap-2 mb-8">
        <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
        <span class="font-semibold tracking-tight text-sm uppercase text-slate-400">CCTV</span>
        <span class="font-semibold text-sm">Centralized Monitor</span>
      </div>

      <h1 class="text-2xl font-bold text-white">Sign in</h1>
      <p class="text-sm text-slate-400">Access the centralized CCTV management system.</p>

      <form @submit.prevent="handleLogin" class="space-y-4">
        <div>
          <label class="block text-xs font-medium text-slate-400 mb-1">Email address</label>
          <input
            v-model="email"
            type="email"
            required
            class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded text-sm text-white focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
            placeholder="you@company.local"
          />
        </div>

        <div>
          <label class="block text-xs font-medium text-slate-400 mb-1">Password</label>
          <input
            v-model="password"
            type="password"
            required
            class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded text-sm text-white focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
          />
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-500 disabled:bg-slate-700 disabled:cursor-not-allowed text-white text-sm font-medium rounded transition"
        >
          Sign in
        </button>
      </form>

      <p v-if="error" class="text-sm text-red-400">{{ error }}</p>

      <p class="text-xs text-slate-500 text-center">
        Demo credentials: admin@cctv.local / admin123
      </p>
    </div>
  </div>
</template>
