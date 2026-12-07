<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();

const isEdit = !!route.params.id;
const camera = ref({
    device_id: '',
    location_id: '',
    name: '',
    channel: 1,
    mainstream_url_ref: '',
    substream_url_ref: '',
    recording_capable: false,
    supported_protocols: ['rtsp'],
    notes: '',
});
const devices = ref<any[]>([]);
const locations = ref<any[]>([]);
const loading = ref(false);
const saving = ref(false);
const error = ref('');

const title = computed(() => (isEdit ? 'Edit Camera' : 'Add Camera'));

async function fetchDevices() {
    const response = await axiosInstance.get('/api/devices');
    devices.value = response.data.data ?? response.data;
}

async function fetchLocations() {
    const response = await axiosInstance.get('/api/locations');
    locations.value = response.data.data ?? response.data;
}

async function fetchCamera() {
    if (!route.params.id) return;
    loading.value = true;
    try {
        const response = await axiosInstance.get(`/api/cameras/${route.params.id}`);
        camera.value = { ...response.data };
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load camera';
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    error.value = '';
    try {
        if (isEdit) {
            await axiosInstance.put(`/api/cameras/${route.params.id}`, camera.value);
        } else {
            await axiosInstance.post('/api/cameras', camera.value);
        }
        router.push('/cameras');
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to save camera';
        saving.value = false;
    }
}

onMounted(() => {
    fetchDevices();
    fetchLocations();
    if (isEdit) fetchCamera();
});
</script>

<template>
  <div class="max-w-2xl mx-auto p-6 sm:p-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">{{ title }}</h1>
        <p class="text-slate-400 mt-1">{{ isEdit ? 'Modify camera settings' : 'Add a new camera channel' }}</p>
      </div>
      <button
        @click="router.push('/cameras')"
        class="px-5 py-2.5 text-sm text-slate-400 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-xl border border-slate-700 transition-colors"
      >
        ← Back to Cameras
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm mb-6">
      {{ error }}
    </div>

    <form @submit.prevent="save" class="space-y-6">
      <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6">
        <h3 class="text-sm font-semibold text-slate-300 uppercase tracking-wider mb-6">Camera Information</h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Name -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Camera Name</label>
            <input
              v-model="camera.name"
              type="text"
              required
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
              placeholder="e.g. Lobby Entrance"
            />
          </div>

          <!-- Device -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Device</label>
            <select
              v-model="camera.device_id"
              required
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            >
              <option value="">Select device</option>
              <option v-for="dev in devices" :key="dev.id" :value="dev.id">{{ dev.name }} ({{ dev.ip_address }})</option>
            </select>
          </div>

          <!-- Location -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Location</label>
            <select
              v-model="camera.location_id"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            >
              <option value="">Select location</option>
              <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.name }}</option>
            </select>
          </div>

          <!-- Channel -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Channel Number</label>
            <input
              v-model="camera.channel"
              type="number"
              min="1"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
              placeholder="1"
            />
          </div>

          <!-- Mainstream URL -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Mainstream RTSP URL</label>
            <input
              v-model="camera.mainstream_url_ref"
              type="text"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors font-mono text-xs"
              placeholder="rtsp://192.168.1.100:554/stream"
            />
          </div>

          <!-- Substream URL -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Substream RTSP URL</label>
            <input
              v-model="camera.substream_url_ref"
              type="text"
              class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors font-mono text-xs"
              placeholder="rtsp://192.168.1.100:554/stream?subtype=1"
            />
          </div>
        </div>

        <!-- Options -->
        <div class="mt-6 pt-6 border-t border-slate-800">
          <h4 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-4">Options</h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex items-center gap-3">
              <input
                v-model="camera.recording_capable"
                type="checkbox"
                class="w-5 h-5 rounded bg-slate-900 border-slate-600 text-blue-600 focus:ring-blue-500"
              />
              <label class="text-sm text-slate-300">Recording Capable</label>
            </div>
          </div>
        </div>

        <!-- Notes -->
        <div>
          <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Notes</label>
          <textarea
            v-model="camera.notes"
            rows="3"
            class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            placeholder="Optional notes about this camera"
          ></textarea>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex flex-col sm:flex-row justify-end gap-3 pt-6">
        <button
          type="button"
          @click="router.push('/cameras')"
          class="px-6 py-3 text-sm font-medium text-slate-400 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-xl border border-slate-700 transition-colors"
        >
          Cancel
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="px-8 py-3 bg-blue-600 hover:bg-blue-500 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all flex items-center gap-2"
        >
          <span v-if="!saving">{{ isEdit ? 'Update Camera' : 'Create Camera' }}</span>
          <span v-else>Saving...</span>
        </button>
      </div>
    </form>
  </div>
</template>