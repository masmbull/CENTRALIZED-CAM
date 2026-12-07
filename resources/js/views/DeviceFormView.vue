<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();

const isEdit = !!route.params.id;
const device = ref({
    location_id: '',
    name: '',
    manufacturer: '',
    model: '',
    type: 'ipc',
    ip_address: '',
    port: 80,
    protocol: 'rtsp',
    onvif_supported: false,
    recording_capable: false,
    health_check_interval_sec: 60,
});
const locations = ref<any[]>([]);
const loading = ref(false);
const saving = ref(false);
const error = ref('');

const title = computed(() => (isEdit ? 'Edit Device' : 'Add Device'));

async function fetchLocations() {
    const response = await axiosInstance.get('/api/locations');
    locations.value = response.data.data ?? response.data;
}

async function fetchDevice() {
    if (!route.params.id) return;
    loading.value = true;
    try {
        const response = await axiosInstance.get(`/api/devices/${route.params.id}`);
        device.value = { ...response.data };
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load device';
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    error.value = '';
    try {
        if (isEdit) {
            await axiosInstance.put(`/api/devices/${route.params.id}`, device.value);
        } else {
            await axiosInstance.post('/api/devices', device.value);
        }
        router.push('/devices');
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to save device';
        saving.value = false;
    }
}

onMounted(() => {
    fetchLocations();
    if (isEdit) fetchDevice();
});
</script>

<template>
  <div class="max-w-2xl mx-auto p-6 sm:p-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">{{ title }}</h1>
        <p class="text-slate-400 mt-1">{{ isEdit ? 'Modify device settings' : 'Add a new DVR, NVR, IPC, or encoder device' }}</p>
      </div>
      <button
        @click="router.push('/devices')"
        class="px-5 py-2.5 text-sm text-slate-400 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-xl border border-slate-700 transition-colors"
      >
        ← Back to Devices
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm mb-6">
      {{ error }}
    </div>

    <form @submit.prevent="save" class="space-y-6">
      <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6">
        <h3 class="text-sm font-semibold text-slate-300 uppercase tracking-wider mb-6">Device Information</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Name -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Device Name</label>
            <input
              v-model="device.name"
              type="text"
              required
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
              placeholder="e.g. DVR Main Building"
            />
          </div>

          <!-- Manufacturer -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Manufacturer</label>
            <input
              v-model="device.manufacturer"
              type="text"
              required
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
              placeholder="e.g. Dahua"
            />
          </div>

          <!-- Model -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Model</label>
            <input
              v-model="device.model"
              type="text"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
              placeholder="e.g. NVR4216"
            />
          </div>

          <!-- Type -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Device Type</label>
            <select
              v-model="device.type"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            >
              <option value="dvr">DVR</option>
              <option value="nvr">NVR</option>
              <option value="ipc">IPC (Camera)</option>
              <option value="encoder">Encoder</option>
            </select>
          </div>

          <!-- IP Address -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">IP Address</label>
            <input
              v-model="device.ip_address"
              type="text"
              required
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
              placeholder="e.g. 192.168.1.100"
            />
          </div>

          <!-- Port -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Port</label>
            <input
              v-model="device.port"
              type="number"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
              placeholder="80"
            />
          </div>

          <!-- Protocol -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Protocol</label>
            <select
              v-model="device.protocol"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            >
              <option value="rtsp">RTSP</option>
              <option value="onvif">ONVIF</option>
              <option value="vendor">Vendor</option>
            </select>
          </div>

          <!-- Location -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Location</label>
            <select
              v-model="device.location_id"
              required
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            >
              <option value="">Select location</option>
              <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
            </select>
          </div>
        </div>

        <!-- Boolean toggles -->
        <div class="mt-6 pt-6 border-t border-slate-800">
          <h4 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-4">Options</h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex items-center gap-3">
              <input
                v-model="device.onvif_supported"
                type="checkbox"
                class="w-5 h-5 rounded bg-slate-900 border-slate-600 text-blue-600 focus:ring-blue-500"
              />
              <label class="text-sm text-slate-300">ONVIF Supported</label>
            </div>
            <div class="flex items-center gap-3">
              <input
                v-model="device.recording_capable"
                type="checkbox"
                class="w-5 h-5 rounded bg-slate-900 border-slate-600 text-blue-600 focus:ring-blue-500"
              />
              <label class="text-sm text-slate-300">Recording Capable</label>
            </div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex flex-col sm:flex-row justify-end gap-3 pt-6">
        <button
          type="button"
          @click="router.push('/devices')"
          class="px-6 py-3 text-sm font-medium text-slate-400 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-xl border border-slate-700 transition-colors"
        >
          Cancel
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="px-8 py-3 bg-blue-600 hover:bg-blue-500 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all flex items-center gap-2"
        >
          <span v-if="!saving">{{ isEdit ? 'Update Device' : 'Create Device' }}</span>
          <span v-else>Saving...</span>
        </button>
      </div>
    </form>
  </div>
</template>