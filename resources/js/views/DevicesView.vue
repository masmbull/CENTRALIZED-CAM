<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter } from 'vue-router';

const router = useRouter();

const devices = ref<any[]>([]);
const loading = ref(true);
const error = ref('');

async function fetchDevices() {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/devices');
        devices.value = response.data.data ?? response.data;
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load devices';
    } finally {
        loading.value = false;
    }
}

function editDevice(id: string) {
    router.push(`/devices/${id}`);
}

function testConnection(device: any) {
    if (confirm(`Test connection to ${device.name} (${device.ip_address})?`)) {
        axiosInstance.post(`/api/devices/${device.id}/test-connection`).then(() => {
            alert('Connection test queued');
            fetchDevices();
        });
    }
}

function typeBadgeClass(type: string) {
    const base = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium';
    if (type === 'dvr') return base + ' bg-blue-500/10 text-blue-400 border border-blue-500/20';
    if (type === 'nvr') return base + ' bg-purple-500/10 text-purple-400 border border-purple-500/20';
    if (type === 'ipc') return base + ' bg-emerald-500/10 text-emerald-400 border border-emerald-500/20';
    return base + ' bg-amber-500/10 text-amber-400 border border-amber-500/20';
}

function statusBadgeClass(status: string) {
    const base = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium';
    if (status === 'online') return base + ' bg-green-500/10 text-green-400 border border-green-500/20';
    return base + ' bg-red-500/10 text-red-400 border border-red-500/20';
}

function deleteDevice(id: string, name: string) {
    if (confirm(`Delete device "${name}"?`)) {
        axiosInstance.delete(`/api/devices/${id}`).then(() => {
            fetchDevices();
        });
    }
}

onMounted(() => {
    fetchDevices();
});
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">Devices</h1>
        <p class="text-slate-400 mt-1">Manage DVR, NVR, IPC, and encoder devices</p>
      </div>

      <button
        @click="router.push('/devices/new')"
        class="px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all flex items-center gap-2"
      >
        <span>🖥️</span>
        <span>Add Device</span>
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm">
      {{ error }}
    </div>

    <!-- Table -->
    <div v-if="loading" class="flex items-center justify-center py-20">
      <div class="text-slate-500 text-sm">Loading devices...</div>
    </div>

    <div v-else-if="devices.length === 0" class="bg-[#111827] border border-slate-800 rounded-2xl p-12 text-center">
      <div class="text-4xl mb-4">🖥️</div>
      <h3 class="text-lg font-semibold text-white mb-2">No devices found</h3>
      <p class="text-slate-500 text-sm">Add your first DVR, NVR, or IPC device to get started.</p>
      <button
        @click="router.push('/devices/new')"
        class="mt-6 px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl transition-colors"
      >
        Add Device
      </button>
    </div>

    <div v-else class="bg-[#111827] border border-slate-800 rounded-2xl overflow-hidden">
      <table class="w-full text-left">
        <thead>
          <tr class="border-b border-slate-800 bg-[#0a0a0a]">
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Name</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Type</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">IP Address</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Protocol</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Status</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          <tr v-for="device in devices" :key="device.id" class="hover:bg-slate-800/30 transition-colors group">
            <td class="px-6 py-4">
              <div class="font-medium text-white">{{ device.name }}</div>
              <div class="text-xs text-slate-500">{{ device.manufacturer }} {{ device.model }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-slate-300">
              <span
                class="text-xs font-medium"
                :class="typeBadgeClass(device.type)"
              >
                {{ device.type.toUpperCase() }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm text-slate-300">{{ device.ip_address }}:{{ device.port }}</td>
            <td class="px-6 py-4 text-sm text-slate-300 capitalize">{{ device.protocol }}</td>
            <td class="px-6 py-4 text-sm">
              <span
                class="text-xs font-medium"
                :class="statusBadgeClass(device.status)"
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="device.status === 'online' ? 'bg-green-500' : 'bg-red-500'"></span>
                {{ device.status }}
              </span>
            </td>
            <td class="px-6 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button
                  @click="testConnection(device)"
                  class="text-xs text-blue-400 hover:text-blue-300 hover:underline px-3 py-1.5 rounded-md hover:bg-blue-500/10 transition-colors"
                  title="Test connection"
                >
                  Test
                </button>
                <button
                  @click="editDevice(device.id)"
                  class="text-xs text-purple-400 hover:text-purple-300 hover:underline px-3 py-1.5 rounded-md hover:bg-purple-500/10 transition-colors"
                  title="Edit device"
                >
                  Edit
                </button>
                <button
                  @click="deleteDevice(device.id, device.name)"
                  class="text-xs text-red-400 hover:text-red-300 hover:underline px-3 py-1.5 rounded-md hover:bg-red-500/10 transition-colors"
                  title="Delete device"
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