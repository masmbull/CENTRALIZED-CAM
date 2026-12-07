<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useAuthStore } from '@/stores/auth';
import VideoWall from '@/components/layout/VideoWall.vue';

interface CameraItem {
    id: string;
    name: string;
    channel?: number;
    device?: {
        name: string;
        manufacturer: string;
    };
    stream?: {
        stream_type: string;
        is_active: boolean;
        webrtc_endpoint: string | null;
        hls_endpoint: string | null;
    } | null;
}

interface StreamItem {
    id: string;
    cameraId: string;
    cameraName: string;
    channel?: number;
    streamType: 'main' | 'sub';
    webrtcUrl: string | null;
    hlsUrl: string | null;
}

const auth = useAuthStore();
const cameras = ref<CameraItem[]>([]);
const loading = ref(true);
const error = ref<string>('');
const layout = ref<'1x1' | '2x2' | '3x3' | '4x4'>('2x2');
const streamType = ref<'main' | 'sub'>('main');

const streams = computed<StreamItem[]>(() =>
    cameras.value.map((cam) => {
        const s = cam.stream;
        return {
            id: cam.id,
            cameraId: cam.id,
            cameraName: cam.name,
            channel: cam.channel,
            streamType: (s?.stream_type === 'sub' ? 'sub' : 'main') as 'main' | 'sub',
            webrtcUrl: s?.webrtc_endpoint ?? null,
            hlsUrl: s?.hls_endpoint ?? null,
        };
    })
);

const layoutBtnClass = (l: '1x1' | '2x2' | '3x3' | '4x4') =>
    layout.value === l
        ? 'px-2 py-1 rounded text-xs border transition bg-blue-600 text-white border-blue-500'
        : 'px-2 py-1 rounded text-xs border transition bg-slate-800 text-slate-400 border-slate-600 hover:bg-slate-700';

const streamBtnClass = (cam: CameraItem) =>
    cam.stream?.is_active
        ? 'px-3 py-1.5 text-xs rounded border transition bg-green-900/30 text-green-400 border-green-700/50 cursor-not-allowed'
        : 'px-3 py-1.5 text-xs rounded border transition bg-slate-800 text-slate-300 border-slate-600 hover:bg-slate-700';

async function fetchCameras() {
    loading.value = true;
    error.value = '';
    try {
        const response = await axiosInstance.get('/api/cameras');
        const raw = (response.data.data ?? response.data) as any[];
        const list: CameraItem[] = raw.map((c) => ({
            id: c.id,
            name: c.name,
            channel: c.channel,
            device: c.device,
            stream: null,
        }));
        cameras.value = list;

        await Promise.all(
            list.map(async (cam) => {
                try {
                    const res = await axiosInstance.get(
                        `/api/cameras/${cam.id}/stream/status`
                    );
                    const found = cameras.value.find((x) => x.id === cam.id);
                    if (found && res.data.streams) {
                        found.stream = res.data.streams[0] ?? null;
                    }
                } catch {
                    // stream status not available yet
                }
            })
        );
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load cameras';
    } finally {
        loading.value = false;
    }
}

async function startStream(cam: CameraItem) {
    try {
        await axiosInstance.post(`/api/cameras/${cam.id}/stream/start`, {
            stream_type: streamType.value,
        });
        const res = await axiosInstance.get(
            `/api/cameras/${cam.id}/stream/status`
        );
        const found = cameras.value.find((x) => x.id === cam.id);
        if (found && res.data.streams) {
            found.stream = res.data.streams[0] ?? null;
        }
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to start stream';
    }
}

async function stopStream(cam: CameraItem) {
    try {
        await axiosInstance.post(`/api/cameras/${cam.id}/stream/stop`, {
            stream_type: streamType.value,
        });
        const found = cameras.value.find((x) => x.id === cam.id);
        if (found) {
            found.stream = null;
        }
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to stop stream';
    }
}

onMounted(() => {
    fetchCameras();
});
</script>

<template>
  <div class="live-view w-full h-full flex flex-col bg-[#0f172a] text-slate-100">
    <header class="border-b border-slate-700 bg-[#0f172a]/80 backdrop-blur sticky top-0 z-20 px-4 py-3">
      <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
          <h1 class="text-lg font-semibold text-white">Live Monitoring</h1>
          <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
        </div>

        <div class="flex items-center gap-3">
          <div class="flex items-center gap-2 text-sm text-slate-300">
            <span>Layout</span>
            <button
              v-for="l in ['1x1', '2x2', '3x3', '4x4'] as const"
              :key="l"
              @click="layout = l"
              :class="layoutBtnClass(l)"
            >
              {{ l }}
            </button>
          </div>

          <div class="flex items-center gap-2 text-sm text-slate-300">
            <span>Stream</span>
            <select
              v-model="streamType"
              class="bg-slate-800 border border-slate-600 text-xs text-white rounded px-2 py-1 focus:ring-1 focus:ring-blue-500 outline-none"
            >
              <option value="main">Mainstream</option>
              <option value="sub">Substream</option>
            </select>
          </div>

          <button
            v-if="error"
            @click="error = ''"
            class="px-3 py-1 text-xs text-red-400 hover:text-red-300"
          >
            Dismiss
          </button>
        </div>
      </div>

      <div v-if="error" class="max-w-7xl mx-auto px-4 mb-3">
        <div class="bg-red-900/20 border border-red-500/30 text-red-400 text-sm px-3 py-2 rounded">
          {{ error }}
        </div>
      </div>
    </header>

    <div class="flex-1 overflow-auto relative">
      <div class="max-w-[1600px] mx-auto w-full p-4">
        <div class="mb-4 flex items-center justify-between">
          <div class="text-sm text-slate-400">
            {{ cameras.length }} camera{{ cameras.length !== 1 ? 's' : '' }}
          </div>
          <div class="flex gap-2">
            <button
              v-for="cam in cameras"
              :key="cam.id"
              @click="startStream(cam)"
              :class="streamBtnClass(cam)"
            >
              ▶ {{ cam.name }}
            </button>
          </div>
        </div>

        <VideoWall
          :streams="streams"
          v-model:layout="layout"
          :preferred-stream-type="streamType"
          class="min-h-[60vh]"
        />
      </div>
    </div>
  </div>
</template>