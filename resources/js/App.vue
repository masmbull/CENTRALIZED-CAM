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
  <div class="min-h-screen bg-[#0f172a] text-slate-100">
    <!-- Sidebar (authenticated only) -->
    <Sidebar v-if="isAuthenticated" />

    <!-- Main content -->
    <main
      :class="[
        'transition-all duration-300',
        isAuthenticated ? 'lg:pl-64' : '',
      ]"
    >
      <!-- Top nav for landing page -->
      <header v-if="!isAuthenticated" class="border-b border-slate-800 bg-[#0f172a]/80 backdrop-blur sticky top-0 z-40 px-4 py-3">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
            <span class="font-semibold tracking-tight uppercase text-xs text-slate-400">CCTV</span>
            <span class="font-semibold tracking-tight text-sm">Centralized Monitor</span>
          </div>
          <button
            @click="handleLogin"
            class="px-3 py-1.5 text-xs bg-blue-600 hover:bg-blue-500 text-white rounded transition"
          >
            Masuk
          </button>
        </div>
      </header>

      <!-- Top bar for authenticated views -->
      <header v-else class="border-b border-slate-700 bg-[#0f172a]/80 backdrop-blur sticky top-0 z-40 px-4 py-3 hidden lg:block">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
          <div class="flex items-center gap-2">
            <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
            <span class="font-semibold tracking-tight uppercase text-xs text-slate-400">CCTV</span>
            <span class="font-semibold tracking-tight text-sm">Centralized Monitor</span>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-xs text-slate-400">
              {{ auth.user?.name }} ({{ auth.user?.email }})
            </span>
            <button
              @click="handleLogout"
              class="text-xs text-slate-400 hover:text-white transition"
            >
              Sign out
            </button>
          </div>
        </div>
      </header>

      <div class="p-4 sm:p-6 lg:p-8">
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