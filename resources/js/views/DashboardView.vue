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
const error = ref('');

async function fetchStats() {
    loading.value = true;
    error.value = '';
    try {
        const [locs, devs, cams] = await Promise.all([
            axiosInstance.get('/locations'),
            axiosInstance.get('/devices'),
            axiosInstance.get('/cameras'),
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
                id: c.id,
                camera: c.name,
                device: c.device?.name,
                status: 'Streaming',
            }));
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Unable to load dashboard data. Please try again.';
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    fetchStats();
});

const router = useRouter();

const statCards = computed(() => [
    { label: 'Total Locations', value: stats.value.locations, color: 'text-white', bg: 'bg-white/10', icon: 'location-dot' },
    { label: 'Total Devices', value: stats.value.devices, color: 'text-white', bg: 'bg-white/10', icon: 'server' },
    { label: 'Total Cameras', value: stats.value.cameras, color: 'text-white', bg: 'bg-white/10', icon: 'camera' },
    { label: 'Online Cameras', value: stats.value.online, color: 'text-white', bg: 'bg-white/10', icon: 'wifi' },
]);
</script>

<template>
  <div class="space-y-8">
    <!-- Header -->
    <div>
      <h1 class="text-3xl font-bold text-white tracking-tight">Dashboard</h1>
      <p class="text-slate-400 mt-1">Centralized CCTV monitoring overview</p>
    </div>

    <div
      v-if="error"
      role="alert"
      class="flex flex-col gap-3 rounded-xl border border-red-500/30 bg-red-900/20 px-4 py-3 text-sm text-red-300 sm:flex-row sm:items-center sm:justify-between"
    >
      <span>{{ error }}</span>
      <button @click="fetchStats" class="font-semibold hover:text-white">Retry</button>
    </div>

    <!-- User info -->
    <div v-if="auth.user" class="neo-panel p-5">
      <div class="flex items-center gap-3">
        <div class="flex h-8 w-8 items-center justify-center rounded-full border border-white/50 bg-white/10 text-white">
          <font-awesome-icon icon="user" />
        </div>
        <div>
          <h2 class="text-sm font-semibold text-white">Signed in as</h2>
          <p class="text-xs text-slate-400">{{ auth.user?.name }} ({{ auth.user?.email }})</p>
        </div>
      </div>
    </div>

    <!-- Stat cards -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
      <div
        v-for="(card, idx) in statCards"
        :key="idx"
        class="neo-panel group p-6 transition-colors hover:border-white"
      >
        <div class="flex items-center justify-between mb-4">
          <div>
            <p class="text-xs text-slate-500 uppercase font-semibold tracking-wider">{{ card.label }}</p>
            <p :class="['text-3xl font-bold', card.color]">{{ loading ? '—' : card.value }}</p>
          </div>
          <div :class="['w-10 h-10 rounded-xl flex items-center justify-center group-hover:scale-110 transition-transform', card.bg]">
            <font-awesome-icon :icon="card.icon" />
          </div>
        </div>
        <div class="h-px bg-slate-800 mt-4"></div>
        <p class="text-xs text-slate-500 mt-3">{{ loading ? 'Loading status…' : 'Current inventory' }}</p>
      </div>
    </div>

    <!-- Activity feed -->
    <div class="neo-panel p-6">
      <div class="flex items-center justify-between mb-6">
        <h3 class="text-sm font-semibold text-slate-300 uppercase tracking-wider">Streaming Cameras</h3>
        <span class="text-xs text-slate-500">Currently active</span>
      </div>

      <div v-if="loading" class="text-center py-8">
        <p class="text-slate-500 text-sm">Loading camera status…</p>
      </div>

      <div v-else-if="recentActivity.length === 0" class="text-center py-8">
        <p class="text-slate-500 text-sm">No cameras are streaming right now.</p>
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="activity in recentActivity"
          :key="activity.id"
          class="flex cursor-default items-center gap-4 rounded-lg border border-white/15 bg-white/5 p-3 transition-colors hover:bg-white/10"
        >
          <div class="w-2 h-2 rounded-full bg-green-500"></div>
          <div class="flex-1 min-w-0">
            <p class="text-sm text-slate-200 truncate">{{ activity.camera }}</p>
            <p class="text-xs text-slate-500 truncate">{{ activity.device }} &bull; {{ activity.status }}</p>
          </div>
          <span class="text-xs text-green-400 font-medium">{{ activity.status }}</span>
        </div>
      </div>
    </div>

    <!-- Quick actions -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
      <button
        @click="() => router.push('/live')"
        class="neo-panel group cursor-pointer p-6 transition-colors hover:border-white"
      >
        <div class="mb-4 flex h-10 w-10 items-center justify-center border-2 border-white bg-white text-black transition-colors group-hover:bg-neutral-300">
          <font-awesome-icon icon="video" />
        </div>
        <h4 class="text-sm font-semibold text-white mb-2">Start Live Stream</h4>
        <p class="text-xs text-slate-500">Monitor cameras in real-time</p>
      </button>

      <button
        @click="() => router.push('/recordings')"
        class="neo-panel group cursor-pointer p-6 transition-colors hover:border-white"
      >
        <div class="mb-4 flex h-10 w-10 items-center justify-center border-2 border-white bg-white text-black transition-colors group-hover:bg-neutral-300">
          <font-awesome-icon icon="film" />
        </div>
        <h4 class="text-sm font-semibold text-white mb-2">Recording Playback</h4>
        <p class="text-xs text-slate-500">Search and playback DVR recordings</p>
      </button>

      <button
        @click="() => router.push('/devices')"
        class="neo-panel group cursor-pointer p-6 transition-colors hover:border-white"
      >
        <div class="mb-4 flex h-10 w-10 items-center justify-center border-2 border-white bg-white text-black transition-colors group-hover:bg-neutral-300">
          <font-awesome-icon icon="server" />
        </div>
        <h4 class="text-sm font-semibold text-white mb-2">Manage Devices</h4>
        <p class="text-xs text-slate-500">Configure DVR/NVR/IPC devices</p>
      </button>
    </div>
  </div>
</template>