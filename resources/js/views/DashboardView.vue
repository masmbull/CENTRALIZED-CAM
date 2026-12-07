<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useAuthStore } from '@/stores/auth';
import { useRouter } from 'vue-router';

const auth = useAuthStore();

const stats = ref({
    locations: 0,
    devices: 0,
    cameras: 0,
    online: 0,
});
const recentActivity = ref<any[]>([]);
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

        recentActivity.value = cameraList
            .filter((c: any) => c.streaming_status === 'streaming')
            .slice(0, 5)
            .map((c: any) => ({
                camera: c.name,
                device: c.device?.name,
                status: 'Streaming',
                time: 'Just now',
            }));
    } catch {
        // keep zeros
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    fetchStats();
});

const router = useRouter();

const statCards = computed(() => [
    { label: 'Total Locations', value: stats.value.locations, color: 'text-blue-400', bg: 'bg-blue-500/10', icon: '📍' },
    { label: 'Total Devices', value: stats.value.devices, color: 'text-purple-400', bg: 'bg-purple-500/10', icon: '🖥️' },
    { label: 'Total Cameras', value: stats.value.cameras, color: 'text-emerald-400', bg: 'bg-emerald-500/10', icon: '🎥' },
    { label: 'Online Cameras', value: stats.value.online, color: 'text-green-400', bg: 'bg-green-500/10', icon: '📹' },
]);
</script>

<template>
  <div class="space-y-8">
    <!-- Header -->
    <div>
      <h1 class="text-3xl font-bold text-white tracking-tight">Dashboard</h1>
      <p class="text-slate-400 mt-1">Centralized CCTV monitoring overview</p>
    </div>

    <!-- User info -->
    <div v-if="auth.user" class="bg-[#111827] border border-slate-800 rounded-2xl p-5">
      <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-full bg-blue-600/20 flex items-center justify-center text-blue-400 font-bold">
          {{ auth.user?.name?.charAt(0) }}
        </div>
        <div>
          <h2 class="text-sm font-semibold text-white">Signed in as</h2>
          <p class="text-xs text-slate-400">{{ auth.user?.name }} ({{ auth.user?.email }})</p>
        </div>
      </div>
    </div>

    <!-- Stat cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <div
        v-for="(card, idx) in statCards"
        :key="idx"
        class="bg-[#111827] border border-slate-800 rounded-2xl p-6 hover:border-slate-600 transition-colors group"
      >
        <div class="flex items-center justify-between mb-4">
          <div>
            <p class="text-xs text-slate-500 uppercase font-semibold tracking-wider">{{ card.label }}</p>
            <p class="text-3xl font-bold text-white">{{ card.value }}</p>
          </div>
          <div class="w-10 h-10 rounded-xl {{ card.bg }} flex items-center justify-center group-hover:scale-110 transition-transform">
            <span>{{ card.icon }}</span>
          </div>
        </div>
        <div class="h-px bg-slate-800 mt-4"></div>
        <p class="text-xs text-slate-500 mt-3">All systems operational</p>
      </div>
    </div>

    <!-- Activity feed -->
    <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-sm font-semibold text-slate-300 uppercase tracking-wider">Recent Activity</h3>
        <span class="text-xs text-slate-500">Last 24 hours</span>
      </div>

      <div v-if="recentActivity.length === 0" class="text-center py-8">
        <p class="text-slate-500 text-sm">No recent activity</p>
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="activity in recentActivity"
          :key="activity.camera"
          class="flex items-center gap-4 p-3 rounded-xl bg-slate-900/30 hover:bg-slate-800/50 transition-colors cursor-default"
        >
          <div class="w-2 h-2 rounded-full bg-green-500"></div>
          <div class="flex-1 min-w-0">
            <p class="text-sm text-slate-200 truncate">{{ activity.camera }}</p>
            <p class="text-xs text-slate-500 truncate">{{ activity.device }} &bull; {{ activity.status }}</p>
          </div>
          <span class="text-xs text-green-400 font-medium">{{ activity.time }}</span>
        </div>
      </div>
    </div>

    <!-- Quick actions -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <button
        @click="() => router.push('/live')"
        class="bg-[#111827] border border-slate-800 rounded-2xl p-6 hover:border-blue-500/50 transition-colors group cursor-pointer"
      >
        <div class="w-10 h-10 rounded-xl bg-blue-500/10 flex items-center justify-center mb-4 group-hover:bg-blue-500 group-hover:text-white transition-colors">
          <span>📹</span>
        </div>
        <h4 class="text-sm font-semibold text-white mb-2">Start Live Stream</h4>
        <p class="text-xs text-slate-500">Monitor cameras in real-time</p>
      </button>

      <button
        @click="() => router.push('/recordings')"
        class="bg-[#111827] border border-slate-800 rounded-2xl p-6 hover:border-purple-500/50 transition-colors group cursor-pointer"
      >
        <div class="w-10 h-10 rounded-xl bg-purple-500/10 flex items-center justify-center mb-4 group-hover:bg-purple-500 group-hover:text-white transition-colors">
          <span>💾</span>
        </div>
        <h4 class="text-sm font-semibold text-white mb-2">Recording Playback</h4>
        <p class="text-xs text-slate-500">Search and playback DVR recordings</p>
      </button>

      <button
        @click="() => router.push('/devices')"
        class="bg-[#111827] border border-slate-800 rounded-2xl p-6 hover:border-emerald-500/50 transition-colors group cursor-pointer"
      >
        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 flex items-center justify-center mb-4 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
          <span>🖥️</span>
        </div>
        <h4 class="text-sm font-semibold text-white mb-2">Manage Devices</h4>
        <p class="text-xs text-slate-500">Configure DVR/NVR/IPC devices</p>
      </button>
    </div>
  </div>
</template>