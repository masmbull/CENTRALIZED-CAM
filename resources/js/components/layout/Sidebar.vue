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
  <aside class="fixed inset-y-0 left-0 z-50 w-60 bg-[#0a0a0a] border-r border-slate-800 transform -translate-x-full transition-transform duration-300 lg:relative lg:translate-x-0">
    <div class="flex h-full flex-col">
      <!-- Brand -->
      <div class="flex items-center gap-2 h-14 px-4 border-b border-slate-800 shrink-0">
        <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse shadow-[0_0_10px_rgba(34,197,94,0.6)]"></div>
        <div class="flex flex-col">
          <span class="text-xs font-bold tracking-tighter text-white uppercase">CCTV</span>
          <span class="text-[9px] text-blue-400 font-semibold tracking-wider uppercase">Centralized</span>
        </div>
      </div>

      <!-- Nav -->
      <nav class="flex-1 px-2 py-3 space-y-1 overflow-y-auto">
        <a
          v-for="item in navItems"
          :key="item.path"
          :href="item.path"
          @click.prevent="router.push(item.path)"
          :class="[
            'flex items-center gap-3 px-3 py-2.5 text-sm rounded-xl transition-all',
            isActive(item.path)
              ? 'bg-blue-600/15 text-blue-300 border-r-2 border-blue-500 shadow-sm shadow-blue-500/10'
              : 'text-slate-500 hover:bg-slate-800/50 hover:text-white',
          ]"
        >
          <span class="w-5 text-center">{{ item.icon }}</span>
          <span>{{ item.label }}</span>
        </a>
      </nav>

      <!-- Footer -->
      <div class="px-2 py-4 border-t border-slate-800 shrink-0">
        <button
          @click="handleLogout"
          class="w-full flex items-center gap-2 px-3 py-2 text-sm text-slate-400 hover:text-white hover:bg-slate-800/50 rounded-xl transition-colors font-medium"
        >
          <span>🚪</span>
          <span>Sign out</span>
        </button>
      </div>
    </div>
  </aside>
</template>