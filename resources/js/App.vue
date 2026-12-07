<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { computed } from 'vue';
import Sidebar from '@/components/layout/Sidebar.vue';

const router = useRouter();
const auth = useAuthStore();

const isAuthenticated = computed(() => !!auth.token);

function handleLogin() {
    router.push('/login');
}

function handleLogout() {
    auth.logout();
    router.push('/');
}
</script>

<template>
  <div class="min-h-screen bg-[#0a0a0a] text-slate-200">
    <!-- Sidebar (authenticated only) -->
    <Sidebar v-if="isAuthenticated" />

    <main :class="[isAuthenticated ? 'lg:pl-64' : '', 'transition-all duration-300']">
      <!-- Top bar (landing) -->
      <header v-if="!isAuthenticated" class="border-b border-slate-900 bg-[#0a0a0a]/80 backdrop-blur-md sticky top-0 z-40 px-6 py-4">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse shadow-[0_0_10px_rgba(34,197,94,0.8)]"></div>
            <div class="flex flex-col">
              <span class="text-sm font-bold tracking-tighter text-white uppercase">CCTV</span>
              <span class="text-[10px] text-blue-400 font-semibold tracking-wider uppercase">Centralized Monitor</span>
            </div>
          </div>
          <button
            @click="handleLogin"
            class="px-5 py-2 bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all border border-blue-500/30"
          >
            Sign In
          </button>
        </div>
      </header>

      <!-- Top bar (authenticated) -->
      <header v-else class="border-b border-slate-800 bg-[#0a0a0a]/80 backdrop-blur-md sticky top-0 z-40 px-6 py-4 hidden lg:block">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse shadow-[0_0_10px_rgba(34,197,94,0.8)]"></div>
            <div class="flex flex-col">
              <span class="text-sm font-bold tracking-tighter text-white uppercase">CCTV</span>
              <span class="text-[10px] text-blue-400 font-semibold tracking-wider uppercase">Centralized Monitor</span>
            </div>
          </div>
          <div class="flex items-center gap-4">
            <span class="text-xs text-slate-400 hidden sm:block">
              {{ auth.user?.name }} ({{ auth.user?.email }})
            </span>
            <button
              @click="handleLogout"
              class="text-xs text-slate-400 hover:text-white transition font-medium"
            >
              Sign out
            </button>
          </div>
        </div>
      </header>

      <div class="p-6 sm:p-8 lg:p-10">
        <router-view v-slot="{ Component }">
          <transition name="fade" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </div>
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