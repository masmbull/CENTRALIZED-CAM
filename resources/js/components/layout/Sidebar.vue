<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { computed } from 'vue';

const router = useRouter();
const auth = useAuthStore();

const isActive = (path: string) => router.currentRoute.value.path === path;

const navItems = [
    { path: '/dashboard', label: 'Dashboard', icon: '📊' },
    { path: '/live', label: 'Live Monitoring', icon: '📹' },
    { path: '/recordings', label: 'Recordings', icon: '💾' },
    { path: '/devices', label: 'Devices', icon: '🖥️' },
    { path: '/cameras', label: 'Cameras', icon: '🎥' },
    { path: '/locations', label: 'Locations', icon: '📍' },
];

const handleLogout = () => {
    auth.logout();
    router.push('/');
};
</script>

<template>
  <aside class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0f172a] border-r border-slate-700 transform -translate-x-full transition-transform duration-300 lg:relative lg:translate-x-0">
    <div class="flex h-full flex-col">
      <div class="flex items-center justify-between h-16 px-4 border-b border-slate-800">
        <div class="flex items-center gap-2">
          <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
          <span class="font-semibold tracking-tight uppercase text-xs text-slate-400">CCTV</span>
          <span class="font-semibold tracking-tight text-sm">Centralized</span>
        </div>
        <button
          @click="handleLogout"
          class="text-xs text-slate-400 hover:text-white transition"
        >
          Sign out
        </button>
      </div>

      <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
        <a
          v-for="item in navItems"
          :key="item.path"
          :href="item.path"
          @click.prevent="router.push(item.path)"
          :class="[
            'flex items-center gap-3 px-3 py-2 text-sm rounded-lg transition',
            isActive(item.path)
              ? 'bg-blue-600/20 text-blue-300 border-r-2 border-blue-500'
              : 'text-slate-400 hover:bg-slate-800 hover:text-white',
          ]"
        >
          <span>{{ item.icon }}</span>
          <span>{{ item.label }}</span>
        </a>
      </nav>
    </div>
  </aside>
</template>

<style scoped>
aside {
  box-shadow: 0 0 0 1px transparent;
}
</style>