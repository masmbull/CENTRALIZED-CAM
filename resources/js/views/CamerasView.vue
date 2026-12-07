<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter } from 'vue-router';

const router = useRouter();

const cameras = ref<any[]>([]);
const loading = ref(true);
const error = ref('');

async function fetchCameras() {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/cameras');
        cameras.value = response.data.data ?? response.data;
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load cameras';
    } finally {
        loading.value = false;
    }
}

function startStream(camera: any) {
    axiosInstance.post(`/api/cameras/${camera.id}/stream/start`, { stream_type: 'main' }).then(() => {
        alert('Stream started');
        fetchCameras();
    }).catch(() => alert('Failed to start stream'));
}

function stopStream(camera: any) {
    axiosInstance.post(`/api/cameras/${camera.id}/stream/stop`, { stream_type: 'main' }).then(() => {
        alert('Stream stopped');
        fetchCameras();
    }).catch(() => alert('Failed to stop stream'));
}

function editCamera(id: string) {
    router.push(`/cameras/${id}`);
}

function deleteCamera(id: string, name: string) {
    if (confirm(`Delete camera "${name}"?`)) {
        axiosInstance.delete(`/api/cameras/${id}`).then(() => {
            fetchCameras();
        });
    }
}

onMounted(() => {
    fetchCameras();
});
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">Cameras</h1>
        <p class="text-slate-400 mt-1">Manage camera channels and streaming</p>
      </div>

      <button
        @click="router.push('/cameras/new')"
        class="px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all flex items-center gap-2"
      >
        <span>🎥</span>
        <span>Add Camera</span>
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm">
      {{ error }}
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
      <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5">
        <p class="text-xs text-slate-500 uppercase font-semibold">Total</p>
        <p class="text-2xl font-bold text-white">{{ cameras.length }}</p>
      </div>
      <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5">
        <p class="text-xs text-slate-500 uppercase font-semibold">Streaming</p>
        <p class="text-2xl font-bold text-green-400">{{ cameras.filter((c: any) => c.streaming_status === 'streaming').length }}</p>
      </div>
      <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5">
        <p class="text-xs text-slate-500 uppercase font-semibold">Stopped</p>
        <p class="text-2xl font-bold text-slate-400">{{ cameras.filter((c: any) => c.streaming_status === 'stopped').length }}</p>
      </div>
      <div class="bg-[#111827] border border-slate-800 rounded-2xl p-5">
        <p class="text-xs text-slate-500 uppercase font-semibold">Error</p>
        <p class="text-2xl font-bold text-red-400">{{ cameras.filter((c: any) => c.connection_status === 'error').length }}</p>
      </div>
    </div>

    <!-- Table -->
    <div v-if="loading" class="flex items-center justify-center py-20">
      <div class="text-slate-500 text-sm">Loading cameras...</div>
    </div>

    <div v-else-if="cameras.length === 0" class="bg-[#111827] border border-slate-800 rounded-2xl p-12 text-center">
      <div class="text-4xl mb-4">🎥</div>
      <h3 class="text-lg font-semibold text-white mb-2">No cameras found</h3>
      <p class="text-slate-500 text-sm">Add cameras from your devices first.</p>
      <button
        @click="router.push('/cameras/new')"
        class="mt-6 px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl transition-colors"
      >
        Add Camera
      </button>
    </div>

    <div v-else class="bg-[#111827] border border-slate-800 rounded-2xl overflow-hidden">
      <table class="w-full text-left">
        <thead>
          <tr class="border-b border-slate-800 bg-[#0a0a0a]">
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Name</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Device</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Channel</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Status</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Stream</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          <tr v-for="camera in cameras" :key="camera.id" class="hover:bg-slate-800/30 transition-colors group">
            <td class="px-6 py-4">
              <div class="font-medium text-white">{{ camera.name }}</div>
              <div class="text-xs text-slate-500">Channel {{ camera.channel }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-slate-300">{{ camera.device?.name || 'Unknown' }}</td>
            <td class="px-6 py-4 text-sm text-slate-300">{{ camera.channel }}</td>
            <td class="px-6 py-4 text-sm">
              <span
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium"
                :class="
                  camera.connection_status === 'online'
                    ? 'bg-green-500/10 text-green-400 border border-green-500/20'
                    : 'bg-red-500/10 text-red-400 border border-red-500/20'
                "
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="camera.connection_status === 'online' ? 'bg-green-500' : 'bg-red-500'"></span>
                {{ camera.connection_status }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm">
              <span
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium"
                :class="
                  camera.streaming_status === 'streaming'
                    ? 'bg-green-500/10 text-green-400 border border-green-500/20'
                    : 'bg-slate-700 text-slate-400 border border-slate-600'
                "
              >
                {{ camera.streaming_status }}
              </span>
            </td>
            <td class="px-6 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button
                  v-if="camera.streaming_status === 'streaming'"
                  @click="stopStream(camera)"
                  class="text-xs text-red-400 hover:text-red-300 hover:underline px-3 py-1.5 rounded-md hover:bg-red-500/10 transition-colors"
                >
                  Stop Stream
                </button>
                <button
                  v-else
                  @click="startStream(camera)"
                  class="text-xs text-green-400 hover:text-green-300 hover:underline px-3 py-1.5 rounded-md hover:bg-green-500/10 transition-colors"
                >
                  Start Stream
                </button>
                <button
                  @click="editCamera(camera.id)"
                  class="ml-2 text-xs text-purple-400 hover:text-purple-300 hover:underline px-3 py-1.5 rounded-md hover:bg-purple-500/10 transition-colors"
                >
                  Edit
                </button>
                <button
                  @click="deleteCamera(camera.id, camera.name)"
                  class="ml-2 text-xs text-red-500 hover:text-red-400 hover:underline px-3 py-1.5 rounded-md hover:bg-red-500/10 transition-colors"
                >
                  Delete
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>