<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useAuthStore } from '@/stores/auth';
import { useRouter } from 'vue-router';

interface CameraItem {
    id: string;
    name: string;
    device?: { name: string; manufacturer: string };
}

interface RecordingSegment {
    id: string;
    start: string;
    end: string;
    url: string | null;
    duration_sec: number | null;
}

interface RecordingSearchResult {
    camera_id: string;
    start: string;
    end: string;
    segments: RecordingSegment[];
    total: number;
    cached: boolean;
    unsupported?: boolean;
    error?: string;
    message?: string;
}

const auth = useAuthStore();
const router = useRouter();

const cameras = ref<CameraItem[]>([]);
const selectedCamera = ref<string>('');
const startDate = ref('');
const endDate = ref('');
const loading = ref(false);
const searching = ref(false);
const error = ref<string>('');
const result = ref<RecordingSearchResult | null>(null);
const activeSegment = ref<RecordingSegment | null>(null);
const playbackUrl = ref<string>('');
const playbackLoading = ref(false);

const videoRef = ref<HTMLVideoElement | null>(null);

const today = new Date().toISOString().split('T')[0];
const yesterday = new Date(Date.now() - 24 * 60 * 60 * 1000).toISOString().split('T')[0];

startDate.value = yesterday;
endDate.value = today;

async function fetchCameras() {
    loading.value = true;
    error.value = '';
    try {
        const response = await axiosInstance.get('/api/cameras');
        const raw = (response.data.data ?? response.data) as any[];
        cameras.value = raw.map((c) => ({
            id: c.id,
            name: c.name,
            device: c.device,
        }));
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load cameras';
    } finally {
        loading.value = false;
    }
}

async function searchRecordings() {
    if (!selectedCamera.value) {
        error.value = 'Please select a camera';
        return;
    }

    searching.value = true;
    error.value = '';
    result.value = null;
    activeSegment.value = null;
    playbackUrl.value = '';

    try {
        const start = startDate.value ? `${startDate.value}T00:00:00Z` : '';
        const end = endDate.value ? `${endDate.value}T23:59:59Z` : '';

        const response = await axiosInstance.get(`/api/cameras/${selectedCamera.value}/recordings`, {
            params: { start, end },
        });

        result.value = response.data;

        if (response.data.unsupported) {
            error.value = 'Recording playback is not supported by this device/adapter.';
        }
    } catch (e: any) {
        error.value = e.response?.data?.error ?? e.response?.data?.message ?? 'Recording search failed';
    } finally {
        searching.value = false;
    }
}

async function getPlaybackUrl(segment: RecordingSegment) {
    if (!segment.url) {
        error.value = 'No playback URL available for this segment';
        return;
    }

    activeSegment.value = segment;
    playbackLoading.value = true;

    try {
        const response = await axiosInstance.get(`/api/cameras/${selectedCamera.value}/playback-url`, {
            params: { segment_id: segment.id },
        });

        playbackUrl.value = response.data.url || '';

        if (response.data.unsupported) {
            error.value = 'Playback is not supported for this segment.';
        } else {
            error.value = '';
        }
    } catch (e: any) {
        error.value = e.response?.data?.error ?? e.response?.data?.message ?? 'Failed to get playback URL';
    } finally {
        playbackLoading.value = false;
    }
}

function formatTime(isoString: string | null): string {
    if (!isoString) return '--';
    try {
        return new Date(isoString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } catch {
        return isoString;
    }
}

function formatDate(isoString: string | null): string {
    if (!isoString) return '--';
    try {
        return new Date(isoString).toLocaleDateString();
    } catch {
        return isoString;
    }
}

function durationLabel(sec: number | null): string {
    if (!sec) return '--';
    const m = Math.floor(sec / 60);
    const s = Math.floor(sec % 60);
    return `${m}:${s.toString().padStart(2, '0')}`;
}

watch(playbackUrl, (url) => {
    if (url && videoRef.value) {
        videoRef.value.src = url;
        videoRef.value.load();
    }
});

onMounted(() => {
    fetchCameras();
});
</script>

<template>
  <div class="recording-view w-full h-full flex flex-col bg-[#0f172a] text-slate-100">
    <header class="border-b border-slate-700 bg-[#0f172a]/80 backdrop-blur sticky top-0 z-20 px-4 py-3">
      <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <h1 class="text-lg font-semibold text-white">Recording Playback</h1>
          <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
        </div>

        <button
          @click="router.push('/live')"
          class="px-3 py-1.5 text-xs bg-slate-800 border border-slate-600 text-white rounded hover:bg-slate-700 transition"
        >
          ← Back to Live
        </button>
      </div>
    </header>

    <div class="flex-1 overflow-auto">
      <div class="max-w-7xl mx-auto w-full p-4">
        <!-- Search Form -->
        <div class="bg-slate-800/50 border border-slate-700 rounded-lg p-4 mb-6">
          <div class="mb-4">
            <label class="block text-xs text-slate-400 mb-1 uppercase tracking-wider font-semibold">Camera</label>
            <select
              v-model="selectedCamera"
              class="w-full bg-slate-900 border border-slate-600 text-xs text-white rounded px-3 py-2 focus:ring-1 focus:ring-blue-500 outline-none"
            >
              <option value="">Select camera</option>
              <option v-for="cam in cameras" :key="cam.id" :value="cam.id">
                {{ cam.name }} ({{ cam.device?.name }})
              </option>
            </select>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
              <label class="block text-xs text-slate-400 mb-1 uppercase tracking-wider font-semibold">Start Date</label>
              <input
                type="date"
                v-model="startDate"
                class="w-full bg-slate-900 border border-slate-600 text-xs text-white rounded px-3 py-2 focus:ring-1 focus:ring-blue-500 outline-none"
              />
            </div>
            <div>
              <label class="block text-xs text-slate-400 mb-1 uppercase tracking-wider font-semibold">End Date</label>
              <input
                type="date"
                v-model="endDate"
                class="w-full bg-slate-900 border border-slate-600 text-xs text-white rounded px-3 py-2 focus:ring-1 focus:ring-blue-500 outline-none"
              />
            </div>
            <div class="flex items-end">
              <button
                @click="searchRecordings"
                :disabled="searching || !selectedCamera"
                class="w-full bg-blue-600 hover:bg-blue-500 text-white text-xs font-medium py-2 rounded disabled:opacity-50 disabled:cursor-not-allowed transition"
              >
                {{ searching ? 'Searching...' : 'Search Recordings' }}
              </button>
            </div>
          </div>
        </div>

        <!-- Error -->
        <div v-if="error" class="mb-4">
          <div class="bg-red-900/20 border border-red-500/30 text-red-400 text-sm px-3 py-2 rounded">
            {{ error }}
          </div>
        </div>

        <!-- Results -->
        <div v-if="result" class="space-y-4">
          <div class="flex items-center justify-between">
            <div>
              <h2 class="text-sm font-semibold text-slate-300">Recording Segments</h2>
              <p class="text-xs text-slate-500">
                {{ result.total }} segment{{ result.total !== 1 ? 's' : '' }}
                {{ result.cached ? '(cached)' : '' }}
              </p>
            </div>
          </div>

          <div v-if="result.total === 0" class="bg-slate-800/50 border border-slate-700 rounded-lg p-8 text-center">
            <p class="text-slate-400 text-sm">No recording segments found for the selected time range.</p>
          </div>

          <div v-else class="bg-slate-800/50 border border-slate-700 rounded-lg overflow-hidden">
            <table class="w-full text-left">
              <thead>
                <tr class="bg-slate-900 border-b border-slate-700">
                  <th class="px-4 py-2 text-xs text-slate-400 font-semibold uppercase">Start Time</th>
                  <th class="px-4 py-2 text-xs text-slate-400 font-semibold uppercase">End Time</th>
                  <th class="px-4 py-2 text-xs text-slate-400 font-semibold uppercase">Duration</th>
                  <th class="px-4 py-2 text-xs text-slate-400 font-semibold uppercase">Action</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-700">
                <tr
                  v-for="segment in result.segments"
                  :key="segment.id"
                  @click="getPlaybackUrl(segment)"
                  :class="[
                    activeSegment?.id === segment.id ? 'bg-blue-900/30' : 'hover:bg-slate-800/50 cursor-pointer',
                    'transition-colors',
                  ]"
                >
                  <td class="px-4 py-3 text-xs text-slate-300">{{ formatTime(segment.start) }}</td>
                  <td class="px-4 py-3 text-xs text-slate-300">{{ formatTime(segment.end) }}</td>
                  <td class="px-4 py-3 text-xs text-slate-300">{{ durationLabel(segment.duration_sec) }}</td>
                  <td class="px-4 py-3 text-xs">
                    <span
                      class="px-2 py-1 rounded text-[10px] font-semibold uppercase"
                      :class="segment.url ? 'bg-green-900/30 text-green-400 border border-green-700/50' : 'bg-slate-900/30 text-slate-500 border border-slate-600/50'"
                    >
                      {{ segment.url ? 'Play' : 'No URL' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Unsupported notice -->
        <div v-if="result?.unsupported" class="bg-amber-900/20 border border-amber-500/30 text-amber-400 text-sm px-3 py-2 rounded mt-4">
          <p class="font-semibold">Recording playback not supported</p>
          <p class="text-xs mt-1">This device/adapter does not support recording search or playback.</p>
        </div>
      </div>
    </div>

    <!-- Playback Player -->
    <div v-if="playbackUrl" class="border-t border-slate-700 bg-black/80 p-4">
      <div class="max-w-7xl mx-auto">
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-2">
            <h2 class="text-sm font-semibold text-white">Playback</h2>
            <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
            <span class="text-xs text-slate-400 ml-1">{{ activeSegment?.start }}</span>
          </div>
          <button
            @click="playbackUrl = ''; activeSegment = null"
            class="px-3 py-1 text-xs text-slate-400 hover:text-white"
          >
            Close
          </button>
        </div>

        <div class="relative w-full h-[400px] bg-black rounded overflow-hidden flex items-center justify-center">
          <video
            ref="videoRef"
            class="w-full h-full object-cover"
            controls
            autoplay
            :src="playbackUrl"
          ></video>
          <div v-if="playbackLoading" class="absolute inset-0 flex items-center justify-center bg-black/80 text-white">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-white"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>