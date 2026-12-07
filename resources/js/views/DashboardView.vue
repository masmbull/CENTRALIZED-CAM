<script setup lang="ts">
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
</script>

<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-white">Dashboard</h1>
      <p class="text-sm text-slate-400">Centralized CCTV monitoring overview.</p>
    </div>

    <div v-if="auth.user" class="bg-[#111827] border border-slate-700 rounded p-4">
      <h2 class="text-sm font-semibold text-slate-300 mb-2">Signed in as</h2>
      <p class="text-sm text-white">{{ auth.user?.name }} ({{ auth.user?.email }})</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-[#111827] border border-slate-700 rounded p-4">
        <p class="text-xs text-slate-400 uppercase font-semibold">Total Locations</p>
        <p class="text-2xl font-bold text-white">--</p>
      </div>
      <div class="bg-[#111827] border border-slate-700 rounded p-4">
        <p class="text-xs text-slate-400 uppercase font-semibold">Total Devices</p>
        <p class="text-2xl font-bold text-white">--</p>
      </div>
      <div class="bg-[#111827] border border-slate-700 rounded p-4">
        <p class="text-xs text-slate-400 uppercase font-semibold">Total Cameras</p>
        <p class="text-2xl font-bold text-white">--</p>
      </div>
      <div class="bg-[#111827] border border-slate-700 rounded p-4">
        <p class="text-xs text-slate-400 uppercase font-semibold">Online Cameras</p>
        <p class="text-2xl font-bold text-white">--</p>
      </div>
    </div>
  </div>
</template>
