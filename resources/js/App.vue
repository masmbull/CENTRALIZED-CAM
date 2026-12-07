<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { computed } from 'vue';

const router = useRouter();
const auth = useAuthStore();

const isLanding = computed(() => router.currentRoute.value.name === 'landing');

function handleLogin() {
    router.push('/login');
}

function handleLogout() {
    auth.logout();
    router.push('/');
}
</script>

<template>
  <div class="min-h-screen bg-[#0f172a] text-slate-100">
    <nav
      v-if="!isLanding"
      class="border-b border-slate-700 bg-[#0f172a]/80 backdrop-blur sticky top-0 z-50"
    >
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
          <div class="flex items-center gap-2">
            <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
            <span class="font-semibold tracking-tight uppercase text-xs text-slate-400">CCTV</span>
            <span class="font-semibold tracking-tight text-sm">Centralized Monitor</span>
          </div>
          <div class="flex items-center gap-3">
            <button
              v-if="auth.user"
              @click="handleLogout"
              class="px-3 py-1.5 text-xs border border-slate-600 rounded hover:bg-slate-800 transition"
            >
              Sign out
            </button>
            <button
              v-else
              @click="handleLogin"
              class="px-3 py-1.5 text-xs bg-blue-600 hover:bg-blue-500 text-white rounded transition"
            >
              Masuk
            </button>
          </div>
        </div>
      </div>
    </nav>

    <main>
      <router-view v-slot="{ Component }">
        <transition name="fade" mode="out-in">
          <component :is="Component" class="p-4 sm:p-6 lg:p-8" />
        </transition>
      </router-view>
    </main>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.15s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}
</style>