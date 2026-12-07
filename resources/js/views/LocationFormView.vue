<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();

const isEdit = !!route.params.id;
const location = ref({
    name: '',
    type: 'company',
    address: '',
});
const loading = ref(false);
const saving = ref(false);
const error = ref('');

const title = computed(() => (isEdit ? 'Edit Location' : 'Add Location'));

const locationTypes = [
    { value: 'company', label: 'Company' },
    { value: 'building', label: 'Building' },
    { value: 'floor', label: 'Floor' },
    { value: 'area', label: 'Area' },
];

async function fetchLocation() {
    if (!route.params.id) return;
    loading.value = true;
    try {
        const response = await axiosInstance.get(`/api/locations/${route.params.id}`);
        location.value = { ...response.data };
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load location';
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    error.value = '';
    try {
        if (isEdit) {
            await axiosInstance.put(`/api/locations/${route.params.id}`, location.value);
        } else {
            await axiosInstance.post('/api/locations', location.value);
        }
        router.push('/locations');
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to save location';
        saving.value = false;
    }
}

onMounted(() => {
    if (isEdit) fetchLocation();
});
</script>

<template>
  <div class="max-w-lg mx-auto p-6 sm:p-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">{{ title }}</h1>
        <p class="text-slate-400 mt-1">{{ isEdit ? 'Modify location settings' : 'Add a new site location' }}</p>
      </div>
      <button
        @click="router.push('/locations')"
        class="px-5 py-2.5 text-sm text-slate-400 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-xl border border-slate-700 transition-colors"
      >
        ← Back to Locations
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm mb-6">
      {{ error }}
    </div>

    <form @submit.prevent="save" class="space-y-6">
      <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6">
        <h3 class="text-sm font-semibold text-slate-300 uppercase tracking-wider mb-6">Location Details</h3>

        <div>
          <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Location Name</label>
          <input
            v-model="location.name"
            type="text"
            required
            class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            placeholder="e.g. Headquarters"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Location Type</label>
          <select
            v-model="location.type"
            required
            class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
          >
            <option v-for="t in locationTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Address</label>
          <input
            v-model="location.address"
            type="text"
            class="w-full px-4 py-3 bg-slate-900 border border-slate-700 rounded-xl text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-colors"
            placeholder="e.g. Jl. Sudirman No. 1, Jakarta"
          />
        </div>
      </div>

      <!-- Actions -->
      <div class="flex flex-col sm:flex-row justify-end gap-3 pt-6">
        <button
          type="button"
          @click="router.push('/locations')"
          class="px-6 py-3 text-sm font-medium text-slate-400 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-xl border border-slate-700 transition-colors"
        >
          Cancel
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="px-8 py-3 bg-blue-600 hover:bg-blue-500 disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all flex items-center gap-2"
        >
          <span v-if="!saving">{{ isEdit ? 'Update Location' : 'Create Location' }}</span>
          <span v-else>Saving...</span>
        </button>
      </div>
    </form>
  </div>
</template>