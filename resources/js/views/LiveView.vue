<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { axiosInstance } from '@/bootstrap';
import VideoWall from '@/components/layout/VideoWall.vue';

interface CameraItem {
    id: string;
    name: string;
    channel?: number;
    device?: {
        name: string;
        manufacturer: string;
    };
    streams: {
        stream_type: 'main' | 'sub';
        is_active: boolean;
        webrtc_endpoint: string | null;
        hls_endpoint: string | null;
    }[];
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

const cameras = ref<CameraItem[]>([]);
const loading = ref(true);
const error = ref<string>('');
const layout = ref<'1x1' | '2x2' | '3x3' | '4x4'>('2x2');
const streamType = ref<'main' | 'sub'>('main');

const streams = computed<StreamItem[]>(() =>
    cameras.value.map((cam) => {
        const s = cam.streams.find((item) => item.stream_type === streamType.value);
        return {
            id: cam.id,
            cameraId: cam.id,
            cameraName: cam.name,
            channel: cam.channel,
            streamType: streamType.value,
            webrtcUrl: s?.webrtc_endpoint ?? null,
            hlsUrl: s?.hls_endpoint ?? null,
        };
    })
);

const layoutBtnClass = (l: '1x1' | '2x2' | '3x3' | '4x4') =>
    layout.value === l
        ? 'rounded border-2 border-white bg-white px-2 py-1 text-xs font-bold text-black transition'
        : 'rounded border-2 border-neutral-600 bg-black px-2 py-1 text-xs text-neutral-300 transition hover:border-white';

const streamBtnClass = (cam: CameraItem) =>
    isStreamActive(cam)
        ? 'neo-button-secondary border-white px-3 py-1.5 text-xs'
        : 'neo-button-secondary px-3 py-1.5 text-xs';

function isStreamActive(cam: CameraItem) {
    return cam.streams.some(
        (stream) => stream.stream_type === streamType.value && stream.is_active
    );
}

async function updateStreamStatus(cam: CameraItem) {
    const response = await axiosInstance.get(`/cameras/${cam.id}/stream/status`);
    cam.streams = response.data.streams ?? [];
}

async function fetchCameras() {
    loading.value = true;
    error.value = '';
    try {
        const response = await axiosInstance.get('/cameras');
        const raw = (response.data.data ?? response.data) as any[];
        const list: CameraItem[] = raw.map((c) => ({
            id: c.id,
            name: c.name,
            channel: c.channel,
            device: c.device,
            streams: [],
        }));
        cameras.value = list;

        await Promise.all(
            list.map(async (cam) => {
                try {
                    await updateStreamStatus(cam);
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
        await axiosInstance.post(`/cameras/${cam.id}/stream/start`, {
            stream_type: streamType.value,
        });
        await updateStreamStatus(cam);
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to start stream';
    }
}

async function stopStream(cam: CameraItem) {
    try {
        await axiosInstance.post(`/cameras/${cam.id}/stream/stop`, {
            stream_type: streamType.value,
        });
        cam.streams = cam.streams.map((stream) =>
            stream.stream_type === streamType.value
                ? { ...stream, is_active: false }
                : stream
        );
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to stop stream';
    }
}

onMounted(() => {
    fetchCameras();
});
</script>

<template>
  <div class="live-view flex h-full w-full flex-col text-slate-100">
    <header class="sticky top-0 z-20 border-b-2 border-white/30 bg-black/80 px-4 py-3 backdrop-blur">
      <div class="mx-auto flex max-w-7xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="text-lg font-semibold text-white">Live Monitoring</h1>
          <font-awesome-icon icon="wifi" class="text-sm text-neutral-300" />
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
              class="neo-input w-auto px-2 py-1 text-xs"
            >
              <option value="main">Mainstream</option>
              <option value="sub">Substream</option>
            </select>
          </div>

          <button
            v-if="error"
            @click="error = ''"
            class="neo-button-secondary px-3 py-1 text-xs"
          >
            <font-awesome-icon icon="xmark" />
            Dismiss
          </button>
        </div>
      </div>

      <div v-if="error" class="max-w-7xl mx-auto px-4 mb-3">
        <div role="alert" class="rounded-lg border-2 border-red-500/60 bg-red-950/40 px-3 py-2 text-sm text-red-300">
          {{ error }}
        </div>
      </div>
    </header>

    <div class="flex-1 overflow-auto relative">
      <div class="max-w-[1600px] mx-auto w-full p-4">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div class="text-sm text-slate-400">
            {{ cameras.length }} camera{{ cameras.length !== 1 ? 's' : '' }}
          </div>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="cam in cameras"
              :key="cam.id"
              @click="isStreamActive(cam) ? stopStream(cam) : startStream(cam)"
              :class="streamBtnClass(cam)"
            >
              <font-awesome-icon :icon="isStreamActive(cam) ? 'stop' : 'play'" />
              {{ cam.name }}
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