<script setup lang="ts">
import { computed } from 'vue';
import StreamPlayer from '@/components/stream/StreamPlayer.vue';

interface StreamItem {
    id: string;
    cameraId: string;
    cameraName: string;
    channel?: number;
    streamType: 'main' | 'sub';
    webrtcUrl: string | null;
    hlsUrl: string | null;
}

const props = defineProps<{
    streams?: StreamItem[];
    layout?: '1x1' | '2x2' | '3x3' | '4x4' | 'custom';
    preferredStreamType?: 'main' | 'sub';
}>();

const emit = defineEmits<{
    (e: 'update:layout', value: '1x1' | '2x2' | '3x3' | '4x4'): void;
}>();

const model = defineModel<'1x1' | '2x2' | '3x3' | '4x4'>('layout', {
    default: '2x2',
});

const layouts: Record<string, { cols: number; rows: number; classes: string }> = {
    '1x1': { cols: 1, rows: 1, classes: 'grid-cols-1' },
    '2x2': { cols: 2, rows: 2, classes: 'grid-cols-2' },
    '3x3': { cols: 3, rows: 3, classes: 'grid-cols-3' },
    '4x4': { cols: 4, rows: 4, classes: 'grid-cols-4' },
};

const activeLayout = computed(() => layouts[model.value] ?? layouts['2x2']);

const visibleSlots = computed(() => {
    const { cols, rows } = activeLayout.value;
    const total = cols * rows;
    const slots: { index: number; stream: StreamItem | null }[] = [];

    for (let i = 0; i < total; i++) {
        const stream = (props.streams ?? [])[i] ?? null;
        slots.push({ index: i, stream });
    }

    return slots;
});

const tileClass = computed(() => {
    const { cols } = activeLayout.value;
    switch (cols) {
        case 1: return 'w-full h-[calc(100vh-160px)]';
        case 2: return 'w-full h-[45vh]';
        case 3: return 'w-full h-[30vh]';
        case 4: return 'w-full h-[22vh]';
        default: return 'w-full h-[30vh]';
    }
});

function setLayout(key: string) {
    if (key in layouts) {
        model.value = key as '1x1' | '2x2' | '3x3' | '4x4';
    }
}
</script>

<template>
  <div class="video-wall w-full h-full">
    <div
      class="grid gap-2"
      :class="activeLayout.classes"
      style="height: 100%"
    >
      <div
        v-for="slot in visibleSlots"
        :key="slot.index"
        class="relative flex items-center justify-center overflow-hidden rounded-lg border-2 border-white/40 bg-black"
        :class="tileClass"
      >
        <div v-if="slot.stream" class="w-full h-full flex flex-col">
          <div class="absolute top-2 left-2 z-10 flex items-center gap-1 px-2 py-1 rounded bg-black/60 backdrop-blur-sm border border-slate-600">
            <span class="text-[10px] font-semibold text-slate-200 uppercase tracking-wider">
              {{ slot.stream.cameraName }}
            </span>
            <span
              class="w-1.5 h-1.5 rounded-full animate-pulse"
              :class="[
                slot.stream.webrtcUrl || slot.stream.hlsUrl
                  ? 'bg-green-500'
                  : 'bg-amber-500',
              ]"
            ></span>
          </div>
          <StreamPlayer
            :stream-type="slot.stream.streamType"
            :webrtc-url="slot.stream.webrtcUrl"
            :hls-url="slot.stream.hlsUrl"
            :camera-name="slot.stream.cameraName"
            :channel="slot.stream.channel"
            :muted="true"
            class="flex-1"
          />
        </div>
        <div v-else class="flex h-full w-full flex-col items-center justify-center text-slate-500">
          <font-awesome-icon icon="video" class="mb-2 text-2xl text-neutral-700" />
          <p class="text-xs font-semibold uppercase tracking-wider">Empty slot</p>
        </div>
      </div>
    </div>

    <div class="mt-4 flex flex-wrap gap-2">
      <button
        v-for="(label, key) in Object.entries(layouts)"
        :key="key"
        @click="setLayout(String(key))"
        :class="[
          'rounded border-2 px-3 py-1 text-xs font-semibold transition',
          model === String(key)
            ? 'border-white bg-white text-black'
            : 'border-neutral-600 bg-black text-slate-300 hover:border-white',
        ]"
      >
        {{ label }}
      </button>
      <span class="ml-auto px-3 py-1 text-xs text-slate-400">
        Stream type: {{ props.preferredStreamType }}
      </span>
    </div>
  </div>
</template>
