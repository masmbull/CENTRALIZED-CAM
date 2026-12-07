<script setup lang="ts">
import axios from 'axios';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { axiosInstance } from '@/bootstrap';

interface CameraSummaryResponse {
    data?: unknown[];
    meta?: {
        total?: number;
    };
}

const router = useRouter();
const auth = useAuthStore();
defineProps<{ open: boolean }>();
const emit = defineEmits<{ close: [] }>();
const visibleCameraCount = ref<number | null>(null);
const streamingCameraCount = ref<number | null>(null);
const summaryLoading = ref(false);
const summaryError = ref('');
let refreshTimer: ReturnType<typeof setInterval> | undefined;

const isActive = (path: string) => router.currentRoute.value.path === path;

const navItems = computed(() => [
    { path: '/dashboard', label: 'Dashboard', icon: 'chart-line' },
    { path: '/live', label: 'Live Monitoring', icon: 'video' },
    { path: '/recordings', label: 'Recordings', icon: 'film' },
    { path: '/devices', label: 'DVR & CCTV', icon: 'server' },
    { path: '/device-guide', label: 'Panduan DVR/NVR', icon: 'circle-info' },
    { path: '/cameras', label: 'Cameras', icon: 'camera' },
    { path: '/locations', label: 'Locations', icon: 'location-dot' },
    ...(auth.user?.permissions?.includes('user.view')
        ? [{ path: '/users', label: 'Users', icon: 'users' }]
        : []),
]);

const handleLogout = async () => {
    await auth.logout();
    emit('close');
    await router.replace('/');
};

function navigate(path: string) {
    router.push(path);
    emit('close');
}

async function refreshCameraSummary() {
    summaryLoading.value = true;
    summaryError.value = '';

    try {
        const [allCameras, streamingCameras] = await Promise.all([
            axiosInstance.get<CameraSummaryResponse>('/cameras'),
            axiosInstance.get<CameraSummaryResponse>('/cameras', {
                params: { streaming_status: 'streaming' },
            }),
        ]);

        visibleCameraCount.value =
            allCameras.data.meta?.total ?? allCameras.data.data?.length ?? 0;
        streamingCameraCount.value =
            streamingCameras.data.meta?.total ?? streamingCameras.data.data?.length ?? 0;
    } catch (error) {
        summaryError.value = axios.isAxiosError<{ message?: string }>(error)
            ? error.response?.data?.message ?? 'Camera summary is unavailable.'
            : 'Camera summary is unavailable.';
    } finally {
        summaryLoading.value = false;
    }
}

onMounted(() => {
    void refreshCameraSummary();
    refreshTimer = setInterval(() => void refreshCameraSummary(), 30_000);
});

onUnmounted(() => {
    if (refreshTimer) clearInterval(refreshTimer);
});
</script>

<template>
  <div
    v-if="open"
    class="fixed inset-0 z-40 bg-black/60 lg:hidden"
    aria-hidden="true"
    @click="emit('close')"
  ></div>
  <aside
    class="fixed inset-y-0 left-0 z-50 w-64 transform border-r-2 border-white/50 bg-black shadow-[8px_0_0_rgba(255,255,255,0.12)] transition-transform duration-300 lg:translate-x-0"
    :class="open ? 'translate-x-0' : '-translate-x-full'"
    aria-label="Main navigation"
  >
    <div class="flex h-full flex-col">
      <!-- Brand -->
      <div class="flex h-14 shrink-0 items-center gap-2 border-b-2 border-white/40 px-4">
        <font-awesome-icon icon="video" class="text-lg text-white" />
        <div class="flex flex-col">
          <span class="text-xs font-bold tracking-tight text-white uppercase">CCTV</span>
          <span class="text-[9px] font-semibold tracking-[0.16em] text-neutral-400 uppercase">Centralized</span>
        </div>
        <button
          class="ml-auto rounded-lg border border-white/50 px-2 py-1 text-sm text-slate-300 hover:bg-white hover:text-black lg:hidden"
          aria-label="Close navigation menu"
          @click="emit('close')"
        >
          <font-awesome-icon icon="xmark" />
        </button>
      </div>

      <!-- Nav -->
      <nav class="flex-1 px-2 py-3 space-y-1 overflow-y-auto">
        <a
          v-for="item in navItems"
          :key="item.path"
          :href="item.path"
          @click.prevent="navigate(item.path)"
          :class="[
            'flex items-center gap-3 border-2 border-transparent px-3 py-2.5 text-sm font-semibold transition-all',
            isActive(item.path)
              ? 'border-white bg-white text-black shadow-[3px_3px_0_rgba(255,255,255,0.25)]'
              : 'text-neutral-400 hover:border-white/50 hover:bg-neutral-900 hover:text-white',
          ]"
        >
          <font-awesome-icon :icon="item.icon" class="w-5 text-center" />
          <span>{{ item.label }}</span>
        </a>

        <section class="mt-5 border-t border-white/20 pt-4" aria-label="Camera shortcuts">
          <div class="mb-3 flex items-center justify-between px-2">
            <h2 class="text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-500">
              Ringkasan Kamera
            </h2>
            <button
              @click="refreshCameraSummary"
              :disabled="summaryLoading"
              class="rounded p-1 text-neutral-400 transition hover:bg-white/10 hover:text-white disabled:opacity-50"
              aria-label="Refresh camera summary"
              title="Refresh camera summary"
            >
              <font-awesome-icon icon="rotate-right" :class="{ 'animate-spin': summaryLoading }" />
            </button>
          </div>

          <div class="border-2 border-white/40 bg-white/5 p-3 shadow-[3px_3px_0_rgba(255,255,255,0.12)]">
            <div v-if="summaryError" role="status" class="text-xs text-neutral-300">
              <p>{{ summaryError }}</p>
              <button
                @click="refreshCameraSummary"
                class="mt-2 font-semibold text-white underline underline-offset-2"
              >
                Try again
              </button>
            </div>
            <div v-else class="grid grid-cols-2 gap-2">
              <div>
                <p class="text-xl font-bold text-white">
                  {{ summaryLoading && visibleCameraCount === null ? '—' : visibleCameraCount ?? 0 }}
                </p>
                <p class="text-[10px] uppercase tracking-wider text-neutral-500">Cameras</p>
              </div>
              <div class="border-l border-white/20 pl-3">
                <p class="flex items-center gap-1.5 text-xl font-bold text-white">
                  <span class="h-1.5 w-1.5 rounded-full bg-green-400"></span>
                  {{ summaryLoading && streamingCameraCount === null ? '—' : streamingCameraCount ?? 0 }}
                </p>
                <p class="text-[10px] uppercase tracking-wider text-neutral-500">Streaming</p>
              </div>
            </div>
            <button
              @click="navigate('/live')"
              class="mt-3 flex w-full items-center justify-between border-t border-white/20 pt-2 text-xs font-bold text-white transition hover:text-neutral-300"
            >
              Open live view
              <font-awesome-icon icon="arrow-right" />
            </button>
            <p class="mt-2 text-[10px] leading-4 text-neutral-500">
              Jumlah kamera terdaftar dan yang sedang live.
            </p>
          </div>

          <div class="mt-3 grid grid-cols-2 gap-2">
            <button
              @click="navigate('/cameras/new')"
              class="flex items-center gap-2 border border-white/20 px-2 py-2 text-left text-[11px] font-semibold text-neutral-300 transition hover:border-white hover:bg-white/10 hover:text-white"
            >
              <font-awesome-icon icon="camera" />
              Add camera
            </button>
            <button
              @click="navigate('/devices/new')"
              class="flex items-center gap-2 border border-white/20 px-2 py-2 text-left text-[11px] font-semibold text-neutral-300 transition hover:border-white hover:bg-white/10 hover:text-white"
            >
              <font-awesome-icon icon="server" />
              Connect device
            </button>
            <button
              @click="navigate('/locations/new')"
              class="col-span-2 flex items-center gap-2 border border-white/20 px-2 py-2 text-left text-[11px] font-semibold text-neutral-300 transition hover:border-white hover:bg-white/10 hover:text-white"
            >
              <font-awesome-icon icon="location-dot" />
              Add location
            </button>
          </div>
        </section>
      </nav>

      <!-- Footer -->
      <div class="shrink-0 border-t-2 border-white/30 px-2 py-4">
        <button
          @click="handleLogout"
          class="flex w-full items-center gap-2 border-2 border-transparent px-3 py-2 text-sm font-semibold text-slate-300 transition-colors hover:border-white/50 hover:bg-neutral-900 hover:text-white"
        >
          <font-awesome-icon icon="right-from-bracket" />
          <span>Sign out</span>
        </button>
      </div>
    </div>
  </aside>
</template>