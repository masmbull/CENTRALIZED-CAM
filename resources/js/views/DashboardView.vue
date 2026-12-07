<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();

const stats = ref({
    locations: 0,
    devices: 0,
    cameras: 0,
    online: 0,
});
const loading = ref(true);

async function fetchStats() {
    loading.value = true;
    try {
        const [locs, devs, cams] = await Promise.all([
            axiosInstance.get('/api/locations'),
            axiosInstance.get('/api/devices'),
            axiosInstance.get('/api/cameras'),
        ]);

        stats.value.locations = locs.data.meta?.total ?? locs.data.data?.length ?? 0;
        stats.value.devices = devs.data.meta?.total ?? devs.data.data?.length ?? 0;
        stats.value.cameras = cams.data.meta?.total ?? cams.data.data?.length ?? 0;

        const cameraList = cams.data.data ?? cams.data;
        stats.value.online = cameraList.filter((c: any) => c.streaming_status === 'streaming').length;
    } catch {
        // keep zeros
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    fetchStats();
});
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
        <p class="text-2xl font-bold text-white">{{ stats.locations }}</p>
      </div>
      <div class="bg-[#111827] border border-slate-700 rounded p-4">
        <p class="text-xs text-slate-400 uppercase font-semibold">Total Devices</p>
        <p class="text-2xl font-bold text-white">{{ stats.devices }}</p>
      </div>
      <div class="bg-[#111827] border border-slate-700 rounded p-4">
        <p class="text-xs text-slate-400 uppercase font-semibold">Total Cameras</p>
        <p class="text-2xl font-bold text-white">{{ stats.cameras }}</p>
      </div>
      <div class="bg-[#111827] border border-slate-700 rounded p-4">
        <p class="text-xs text-slate-400 uppercase font-semibold">Online Cameras</p>
        <p class="text-2xl font-bold text-white">{{ stats.online }}</p>
      </div>
    </div>

    <div v-if="loading" class="text-slate-400 text-sm">Loading stats...</div>
  </div>
</template>