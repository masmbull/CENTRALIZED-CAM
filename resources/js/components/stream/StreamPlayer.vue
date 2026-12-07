<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch } from 'vue';
import type Hls from 'hls.js';

interface Props {
    streamType?: 'main' | 'sub';
    webrtcUrl?: string | null;
    hlsUrl?: string | null;
    cameraName?: string;
    channel?: number;
    muted?: boolean;
}

interface Emits {
    (e: 'status', payload: { status: string; error?: string }): void;
    (e: 'error', payload: { error: string }): void;
}

const props = withDefaults(defineProps<Props>(), {
    streamType: 'main',
    muted: true,
});

const emit = defineEmits<Emits>();

const videoRef = ref<HTMLVideoElement | null>(null);
const hlsRef = ref<Hls | null>(null);
const pcRef = ref<RTCPeerConnection | null>(null);

type StreamStatus = 'idle' | 'connecting' | 'playing' | 'error' | 'offline';
const status = ref<StreamStatus>('idle');
const errorMsg = ref<string>('');
const isWebRtc = ref(false);

let abortCtrl: AbortController | null = null;

function setStatus(s: StreamStatus, err?: string) {
    status.value = s;
    errorMsg.value = err ?? '';
    emit('status', { status: s, error: err });
}

function statusLabel(s: StreamStatus): string {
    return s;
}

function statusClass(s: StreamStatus): string {
    switch (s) {
        case 'playing': return 'bg-green-900/60 text-green-200 border border-green-700/50';
        case 'connecting': return 'bg-amber-900/60 text-amber-200 border border-amber-700/50';
        case 'error': return 'bg-red-900/60 text-red-200 border border-red-700/50';
        case 'offline': return 'bg-slate-900/60 text-slate-400 border border-slate-700';
        default: return 'bg-slate-900/60 text-slate-400 border border-slate-700';
    }
}

function cleanup() {
    if (hlsRef.value) {
        hlsRef.value.destroy();
        hlsRef.value = null;
    }
    if (pcRef.value) {
        pcRef.value.close();
        pcRef.value = null;
    }
    if (abortCtrl) {
        abortCtrl.abort();
        abortCtrl = null;
    }
    const video = videoRef.value;
    if (video) {
        video.srcObject = null;
        video.src = '';
        video.load();
    }
}

async function play() {
    const video = videoRef.value;
    if (!video) return;

    cleanup();
    setStatus('connecting');

    const webrtc = props.webrtcUrl;
    const hls = props.hlsUrl;

    if (webrtc && typeof RTCPeerConnection !== 'undefined') {
        try {
            await startWebRtc(video, webrtc);
            return;
        } catch (e) {
            if (e instanceof DOMException && e.name === 'AbortError') {
                return;
            }
            console.warn('[StreamPlayer] WebRTC failed, falling back to HLS', e);
            setStatus('connecting');
        }
    }

    if (hls) {
        try {
            await startHls(video, hls);
        } catch (e) {
            const message = e instanceof Error ? e.message : 'Unable to initialize HLS playback';
            setStatus('error', message);
        }
        return;
    }

    setStatus('offline', 'No stream URL available');
}

async function startWebRtc(video: HTMLVideoElement, signalUrl: string) {
    const pc = new RTCPeerConnection({
        iceServers: [{ urls: 'stun:stun.l.google.com:19302' }],
    });
    pcRef.value = pc;

    pc.ontrack = (event) => {
        if (event.track && event.track.kind === 'video') {
            video.srcObject = event.streams[0];
        }
    };

    pc.oniceconnectionstatechange = () => {
        if (pc && pc.iceConnectionState === 'failed') {
            setStatus('error', 'WebRTC ICE connection failed');
        }
    };

    pc.onconnectionstatechange = () => {
        if (!pc) return;
        if (pc.connectionState === 'connected') {
            isWebRtc.value = true;
            setStatus('playing');
            video.play().catch(() => {});
        } else if (pc.connectionState === 'failed') {
            setStatus('error', 'WebRTC connection failed');
        }
    };

    abortCtrl = new AbortController();
    const offerRes = await fetch(signalUrl, { signal: abortCtrl.signal });
    if (!offerRes.ok) {
        throw new Error(`WebRTC offer failed: ${offerRes.status}`);
    }
    const offerSdp = await offerRes.text();

    await pc.setRemoteDescription({ type: 'offer', sdp: offerSdp });
    const answer = await pc.createAnswer();
    await pc.setLocalDescription(answer);

    const answerRes = await fetch(signalUrl, {
        method: 'POST',
        body: pc.localDescription?.sdp ?? '',
        headers: { 'Content-Type': 'application/sdp' },
        signal: abortCtrl.signal,
    });

    if (!answerRes.ok) {
        throw new Error(`WebRTC answer rejected: ${answerRes.status}`);
    }

    await new Promise((resolve) => setTimeout(resolve, 1500));
}

async function startHls(video: HTMLVideoElement, hlsUrl: string) {
    const HlsModule = await import('hls.js');
    const HlsConstructor = HlsModule.default;

    if (!HlsConstructor.isSupported()) {
        if (video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = hlsUrl;
            video.addEventListener('loadedmetadata', () => {
                setStatus('playing');
                video.play().catch(() => {});
            }, { once: true });
            video.addEventListener('error', () => {
                setStatus('error', 'Native HLS playback error');
            }, { once: true });
        } else {
            setStatus('offline', 'HLS not supported in this browser');
        }
        return;
    }

    const hls = new HlsConstructor({
        liveSyncDurationCount: 3,
        maxMaxBufferLength: 60,
    });
    hlsRef.value = hls;
    hls.loadSource(hlsUrl);
    hls.attachMedia(video);

    hls.on(HlsConstructor.Events.MANIFEST_PARSED, () => {
        setStatus('playing');
        video.play().catch(() => {});
    });

    hls.on(HlsConstructor.Events.ERROR, (_, data) => {
        if (data.fatal) {
            setStatus('error', `HLS error: ${data.type} ${data.details}`);
        }
    });
}

watch(
    [() => props.webrtcUrl, () => props.hlsUrl],
    ([webrtcUrl, hlsUrl]) => {
        if (webrtcUrl || hlsUrl) {
            void play();
        } else {
            cleanup();
            setStatus('offline', 'No stream URL available');
        }
    }
);

onMounted(() => {
    if (props.webrtcUrl || props.hlsUrl) {
        void play();
    } else {
        setStatus('offline', 'No stream URL available');
    }
});

onUnmounted(() => {
    cleanup();
});

defineExpose({
    play,
    cleanup,
    status,
    errorMsg,
});
</script>

<template>
  <div class="stream-player group relative flex h-full w-full items-center justify-center overflow-hidden rounded-lg border border-white/20 bg-black">
    <video
      ref="videoRef"
      class="w-full h-full object-cover"
      :muted="props.muted"
      playsinline
      autoplay
    ></video>

    <div class="absolute inset-0 flex items-end pb-2 pt-2 pl-2">
      <div class="flex gap-2">
        <span
          :class="[
            'text-xs font-medium px-2 py-1 rounded uppercase tracking-wider',
            statusClass(status),
          ]"
        >
          {{ statusLabel(status) }}
        </span>
        <span class="text-xs font-semibold uppercase tracking-wider text-slate-300">{{ props.streamType }}</span>
      </div>
    </div>

    <div class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-0 transition-opacity group-hover:opacity-100">
      <button
        @click="play"
        class="pointer-events-auto px-4 py-2 bg-white/10 hover:bg-white/20 text-white text-sm rounded border border-white/20 backdrop-blur"
      >
        <font-awesome-icon icon="rotate-right" class="mr-2" />
        Reconnect
      </button>
    </div>

    <div
      v-if="status === 'error'"
      class="absolute inset-0 flex flex-col items-center justify-center bg-black/80 text-white"
    >
      <p class="text-sm mb-2">{{ errorMsg }}</p>
      <button @click="play" class="neo-button px-4 py-2 text-sm">
        <font-awesome-icon icon="rotate-right" />
        Retry
      </button>
    </div>

    <div v-if="status === 'offline'" class="absolute inset-0 flex flex-col items-center justify-center bg-black text-slate-400">
      <p class="text-sm">Stream offline</p>
    </div>
  </div>
</template>
