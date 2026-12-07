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
        const response = await axiosInstance.get('/locations');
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
        axiosInstance.delete(`/locations/${id}`).then(() => {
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
        class="neo-button"
      >
        <font-awesome-icon icon="location-dot" />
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

    <div v-else-if="locations.length === 0" class="neo-panel p-12 text-center">
      <font-awesome-icon icon="location-dot" class="mb-4 text-4xl text-neutral-300" />
      <h3 class="text-lg font-semibold text-white mb-2">No locations found</h3>
      <p class="text-slate-500 text-sm">Add your first location to organize devices and cameras.</p>
      <button
        @click="router.push('/locations/new')"
        class="neo-button mt-6"
      >
        Add Location
      </button>
    </div>

    <div v-else class="neo-panel overflow-hidden">
      <div class="overflow-x-auto">
      <table class="w-full min-w-[640px] text-left">
        <thead>
          <tr class="border-b border-white/20 bg-black">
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
                  class="neo-button-secondary px-3 py-1.5 text-xs"
                >
                  <font-awesome-icon icon="pen-to-square" />
                  Edit
                </button>
                <button
                  @click="deleteLocation(location.id, location.name)"
                  class="neo-button-secondary ml-2 px-3 py-1.5 text-xs"
                >
                  <font-awesome-icon icon="trash" />
                  Delete
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</template>