<script setup lang="ts">
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();
type PreviewKey = 'live' | 'recordings' | 'access';

const previews = [
    {
        id: 'live',
        label: 'Live view',
        detail: 'Pantau kamera di lokasi terpilih.',
        icon: 'video',
        hint: 'Tampilan langsung',
    },
    {
        id: 'recordings',
        label: 'Rekaman',
        detail: 'Cari dan putar rekaman sebelumnya.',
        icon: 'film',
        hint: 'Playback',
    },
    {
        id: 'access',
        label: 'Akses',
        detail: 'Kelola akun dan hak akses pengguna.',
        icon: 'users',
        hint: 'Manajemen pengguna',
    },
] as const;

const activePreview = ref<PreviewKey>('live');
const activePreviewData = computed(
    () => previews.find((preview) => preview.id === activePreview.value) ?? previews[0],
);

function handleLogin() {
    router.push('/login');
}
</script>

<template>
  <div class="relative min-h-screen overflow-hidden text-white">
    <div class="landing-background pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_72%_38%,rgba(255,255,255,0.13),transparent_38%),linear-gradient(135deg,#050505_0%,#171717_52%,#080808_100%)]"></div>
    <div class="ambient-glow pointer-events-none absolute -right-28 top-24 h-80 w-80 rounded-full bg-white/10 blur-[120px]"></div>

    <nav class="landing-enter landing-enter-1 relative z-10 mx-auto flex max-w-7xl items-center justify-between px-5 py-6 sm:px-8">
      <div class="flex items-center gap-3">
        <div class="flex h-10 w-10 items-center justify-center border-2 border-white bg-gradient-to-br from-white to-neutral-400 text-black shadow-[3px_3px_0_rgba(255,255,255,0.2)]">
          <font-awesome-icon icon="video" />
        </div>
        <div>
          <span class="block text-sm font-bold uppercase tracking-tight">CCTV</span>
          <span class="block text-[10px] font-semibold uppercase tracking-[0.16em] text-neutral-400">Centralized Monitor</span>
        </div>
      </div>
      <button class="neo-button-secondary px-4 py-2 text-sm" @click="handleLogin">
        Masuk
        <font-awesome-icon icon="arrow-right" />
      </button>
    </nav>

    <main class="relative z-10 mx-auto grid min-h-[calc(100vh-9rem)] max-w-7xl grid-cols-1 items-center gap-12 px-5 pb-12 pt-6 sm:px-8 lg:grid-cols-2 lg:gap-16 lg:pt-0">
      <section class="max-w-2xl">
        <div class="neo-kicker landing-enter landing-enter-2 mb-6">
          <font-awesome-icon icon="shield-halved" />
          Ruang kontrol CCTV
        </div>
        <h1 class="landing-enter landing-enter-3 mb-6 text-4xl font-extrabold leading-[1.05] tracking-tight sm:text-5xl xl:text-6xl">
          Semua kamera.
          <span class="gradient-text block bg-gradient-to-r from-white via-neutral-300 to-neutral-500 bg-clip-text text-transparent">Satu ruang pantau.</span>
        </h1>
        <p class="landing-enter landing-enter-4 mb-8 max-w-xl text-base leading-7 text-neutral-300 sm:text-lg">
          Kamera, perangkat, dan rekaman tertata dalam satu panel. Tim bisa melihat situasi, menemukan rekaman, dan mengelola akses dari tempat yang sama.
        </p>
        <div class="landing-enter landing-enter-5 flex flex-col gap-3 sm:flex-row">
          <button class="landing-cta neo-button px-6 py-3" @click="handleLogin">
            Buka dashboard
            <font-awesome-icon icon="arrow-right" />
          </button>
          <div class="flex items-center gap-2 px-1 text-sm text-neutral-400">
            <font-awesome-icon icon="lock" class="text-neutral-200" />
            Akses sesuai peran
          </div>
        </div>
        <div class="landing-enter landing-enter-6 mt-10 flex flex-wrap gap-x-6 gap-y-3 border-t border-white/15 pt-5 text-xs font-semibold uppercase tracking-wider text-neutral-400">
          <span class="flex items-center gap-2"><font-awesome-icon icon="video" /> Live view</span>
          <span class="flex items-center gap-2"><font-awesome-icon icon="film" /> Playback</span>
          <span class="flex items-center gap-2"><font-awesome-icon icon="users" /> User access</span>
        </div>
      </section>

      <section aria-label="Product preview" class="landing-enter landing-enter-3 relative mx-auto w-full max-w-xl">
        <div class="preview-glow absolute -inset-5 rounded-3xl bg-gradient-to-br from-white/20 via-neutral-500/10 to-transparent blur-2xl"></div>
        <div class="preview-card neo-panel relative overflow-hidden bg-gradient-to-br from-neutral-800 via-neutral-950 to-black p-5 sm:p-7">
          <div class="ambient-glow absolute -right-20 -top-20 h-56 w-56 rounded-full bg-white/10 blur-[90px]"></div>
          <div class="relative flex items-center justify-between gap-4 border-b border-white/15 pb-4">
            <div>
              <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-neutral-500">Centralized Monitor</p>
              <h2 class="mt-1 text-lg font-bold text-white">Ruang pantau</h2>
            </div>
            <span class="border border-white/30 bg-white/10 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-neutral-200">
              Pratinjau interaktif
            </span>
          </div>

          <div class="relative mt-5 aspect-[4/3] overflow-hidden border-2 border-white/20 bg-gradient-to-br from-neutral-700 via-neutral-900 to-black">
            <div class="screen-grid absolute inset-0 bg-[linear-gradient(rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.04)_1px,transparent_1px)] bg-[size:32px_32px]"></div>
            <div class="absolute inset-0 bg-gradient-to-br from-white/10 via-transparent to-black/80"></div>
            <div class="scan-line pointer-events-none absolute inset-x-0 top-0 z-10 h-px bg-gradient-to-r from-transparent via-white/80 to-transparent"></div>
            <div class="absolute left-4 top-4 flex items-center gap-2 border border-white/30 bg-black/70 px-3 py-2 text-xs font-semibold text-white">
              <span class="live-dot h-1.5 w-1.5 rounded-full bg-white"></span>
              {{ activePreviewData.hint }}
            </div>
            <div class="camera-mark absolute inset-0 flex items-center justify-center">
              <transition name="preview-change" mode="out-in">
                <div :key="activePreview" class="flex h-24 w-24 items-center justify-center rounded-full border border-white/20 bg-gradient-to-br from-white/20 to-black/40 shadow-[0_0_70px_rgba(255,255,255,0.12)] sm:h-32 sm:w-32">
                  <font-awesome-icon :icon="activePreviewData.icon" class="text-4xl text-white/80 sm:text-5xl" />
                </div>
              </transition>
            </div>
            <div class="absolute inset-x-0 bottom-0 flex items-end justify-between bg-gradient-to-t from-black/90 to-transparent p-4">
              <transition name="preview-change" mode="out-in">
                <div :key="activePreview" class="relative z-20">
                <p class="text-xs font-bold uppercase tracking-wider text-neutral-400">Monitoring</p>
                  <p class="mt-1 font-semibold text-white">{{ activePreviewData.detail }}</p>
                </div>
              </transition>
              <font-awesome-icon icon="expand" class="text-neutral-300" />
            </div>
          </div>

          <div class="mt-4 grid grid-cols-3 gap-2 sm:gap-3">
            <button
              v-for="preview in previews"
              :key="preview.id"
              class="preview-option border p-3 text-left"
              :class="activePreview === preview.id ? 'border-white/60 bg-white/10' : 'border-white/15 bg-white/[0.04]'"
              :aria-pressed="activePreview === preview.id"
              @click="activePreview = preview.id"
            >
              <font-awesome-icon :icon="preview.icon" class="mb-2 text-neutral-300" />
              <p class="text-xs font-semibold text-white">{{ preview.label }}</p>
              <p class="mt-1 text-[10px] text-neutral-500">{{ preview.detail }}</p>
            </button>
          </div>
        </div>
      </section>
    </main>

    <footer class="relative z-10 mx-auto flex max-w-7xl flex-col gap-2 border-t border-white/10 px-5 py-5 text-xs text-neutral-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
      <span>CCTV Centralized Monitor</span>
      <span>Dirancang untuk pemantauan yang lebih tertata.</span>
    </footer>
  </div>
</template>

<style scoped>
.landing-background {
  animation: background-breathe 14s ease-in-out infinite alternate;
}

.ambient-glow {
  animation: glow-drift 12s ease-in-out infinite alternate;
}

.landing-enter {
  animation: enter-up 700ms cubic-bezier(0.2, 0.75, 0.25, 1) both;
}

.landing-enter-1 { animation-delay: 80ms; }
.landing-enter-2 { animation-delay: 160ms; }
.landing-enter-3 { animation-delay: 240ms; }
.landing-enter-4 { animation-delay: 320ms; }
.landing-enter-5 { animation-delay: 400ms; }
.landing-enter-6 { animation-delay: 480ms; }

.gradient-text {
  background-size: 180% 100%;
  animation: gradient-sweep 7s ease-in-out infinite alternate;
}

.preview-card {
  animation: card-arrive 850ms cubic-bezier(0.2, 0.75, 0.25, 1) 220ms both;
}

.preview-glow {
  animation: glow-pulse 5s ease-in-out infinite alternate;
}

.screen-grid {
  animation: grid-breathe 5s ease-in-out infinite alternate;
}

.scan-line {
  animation: scan 6s linear infinite;
}

.camera-mark {
  animation: camera-bob 5s ease-in-out infinite;
}

.live-dot {
  box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.55);
  animation: dot-pulse 2s ease-out infinite;
}

.landing-cta {
  transition: transform 180ms ease, box-shadow 180ms ease, background-color 180ms ease;
}

.landing-cta:hover {
  transform: translateY(-3px);
  box-shadow: 5px 7px 0 rgba(255, 255, 255, 0.28);
}

.preview-option {
  min-width: 0;
  transition: transform 180ms ease, border-color 180ms ease, background-color 180ms ease;
}

.preview-option:hover {
  transform: translateY(-3px);
  border-color: rgba(255, 255, 255, 0.6);
}

.preview-change-enter-active,
.preview-change-leave-active {
  transition: opacity 160ms ease, transform 160ms ease;
}

.preview-change-enter-from {
  opacity: 0;
  transform: translateY(5px) scale(0.96);
}

.preview-change-leave-to {
  opacity: 0;
  transform: translateY(-5px) scale(0.96);
}

@keyframes enter-up {
  from { opacity: 0; transform: translateY(18px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes background-breathe {
  from { filter: brightness(0.85); }
  to { filter: brightness(1.08); }
}

@keyframes glow-drift {
  from { transform: translate3d(0, 0, 0) scale(0.92); }
  to { transform: translate3d(-34px, 28px, 0) scale(1.12); }
}

@keyframes gradient-sweep {
  from { background-position: 0% 50%; }
  to { background-position: 100% 50%; }
}

@keyframes card-arrive {
  from { opacity: 0; transform: translateY(16px) scale(0.985); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}

@keyframes glow-pulse {
  from { opacity: 0.45; }
  to { opacity: 0.9; }
}

@keyframes grid-breathe {
  from { opacity: 0.35; }
  to { opacity: 0.8; }
}

@keyframes scan {
  from { transform: translateY(-20px); opacity: 0; }
  15%, 80% { opacity: 0.8; }
  to { transform: translateY(45vh); opacity: 0; }
}

@keyframes camera-bob {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-5px); }
}

@keyframes dot-pulse {
  70% { box-shadow: 0 0 0 7px rgba(255, 255, 255, 0); }
  100% { box-shadow: 0 0 0 0 rgba(255, 255, 255, 0); }
}

@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    animation-iteration-count: 1 !important;
    scroll-behavior: auto !important;
    transition-duration: 0.01ms !important;
  }
}
</style>