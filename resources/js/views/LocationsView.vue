<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter } from 'vue-router';

const router = useRouter();

const locations = ref<any[]>([]);
const loading = ref(true);
const error = ref('');

async function fetchLocations() {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/api/locations');
        locations.value = response.data.data ?? response.data;
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load locations';
    } finally {
        loading.value = false;
    }
}

function editLocation(id: string) {
    router.push(`/locations/${id}`);
}

function deleteLocation(id: string, name: string) {
    if (confirm(`Delete location "${name}"?`)) {
        axiosInstance.delete(`/api/locations/${id}`).then(() => {
            fetchLocations();
        });
    }
}

onMounted(() => {
    fetchLocations();
});
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">Locations</h1>
        <p class="text-slate-400 mt-1">Manage site locations (company, building, floor, area)</p>
      </div>

      <button
        @click="router.push('/locations/new')"
        class="px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all flex items-center gap-2"
      >
        <span>📍</span>
        <span>Add Location</span>
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm">
      {{ error }}
    </div>

    <!-- Table -->
    <div v-if="loading" class="flex items-center justify-center py-20">
      <div class="text-slate-500 text-sm">Loading locations...</div>
    </div>

    <div v-else-if="locations.length === 0" class="bg-[#111827] border border-slate-800 rounded-2xl p-12 text-center">
      <div class="text-4xl mb-4">📍</div>
      <h3 class="text-lg font-semibold text-white mb-2">No locations found</h3>
      <p class="text-slate-500 text-sm">Add your first location to organize devices and cameras.</p>
      <button
        @click="router.push('/locations/new')"
        class="mt-6 px-6 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl transition-colors"
      >
        Add Location
      </button>
    </div>

    <div v-else class="bg-[#111827] border border-slate-800 rounded-2xl overflow-hidden">
      <table class="w-full text-left">
        <thead>
          <tr class="border-b border-slate-800 bg-[#0a0a0a]">
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Name</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Type</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Address</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          <tr v-for="location in locations" :key="location.id" class="hover:bg-slate-800/30 transition-colors group">
            <td class="px-6 py-4">
              <div class="font-medium text-white">{{ location.name }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-slate-300 capitalize">{{ location.type }}</td>
            <td class="px-6 py-4 text-sm text-slate-300">{{ location.address || 'Not set' }}</td>
            <td class="px-6 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button
                  @click="editLocation(location.id)"
                  class="text-xs text-purple-400 hover:text-purple-300 hover:underline px-3 py-1.5 rounded-md hover:bg-purple-500/10 transition-colors"
                >
                  Edit
                </button>
                <button
                  @click="deleteLocation(location.id, location.name)"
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