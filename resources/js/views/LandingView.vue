<script setup lang="ts">
import { useRouter } from 'vue-router';

const router = useRouter();

function handleLogin() {
    router.push('/login');
}

function handleGetStarted() {
    router.push('/login');
}
</script>

<template>
  <div class="min-h-screen bg-[#0f172a] text-slate-100">
    <!-- Hero -->
    <header class="relative py-20 px-4 overflow-hidden">
      <div class="absolute inset-0 bg-[radial-gradient(ellipse_60%_50%_at_50%_0%,rgba(59,130,246,0.15),transparent)]"></div>
      <div class="relative max-w-7xl mx-auto text-center z-10">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-800 border border-slate-700 mb-6">
          <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
          <span class="text-xs font-semibold text-slate-300 uppercase tracking-wider">Live</span>
        </div>
        <h1 class="text-5xl md:text-7xl font-bold tracking-tight mb-6">
          Centralized <br />
          <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 to-cyan-400">CCTV Monitoring</span>
        </h1>
        <p class="text-lg md:text-xl text-slate-400 max-w-2xl mx-auto mb-10">
          Manajemen kamera CCTV terpadu dengan streaming WebRTC, monitoring multi-view, dan playback rekaman DVR/NVR. Akses dari mana saja, aman dan terpadu.
        </p>
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
          <button
            @click="handleGetStarted"
            class="px-8 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl shadow-lg shadow-blue-500/25 transition-all"
          >
            Mulai Sekarang
          </button>
          <button
            @click="handleLogin"
            class="px-8 py-3 bg-slate-800 hover:bg-slate-700 border border-slate-600 text-white font-semibold rounded-xl transition-all"
          >
            Masuk
          </button>
        </div>
      </div>
    </header>

    <!-- Features -->
    <section class="py-20 px-4 border-t border-slate-800">
      <div class="max-w-7xl mx-auto">
        <div class="text-center mb-16">
          <h2 class="text-3xl font-bold mb-4">Fitur Utama</h2>
          <p class="text-slate-400 max-w-2xl mx-auto">Semua yang Anda butuhkan untuk monitoring CCTV terpusat</p>
        </div>

        <div class="grid md:grid-cols-3 gap-6">
          <div class="bg-slate-800/50 border border-slate-700 rounded-2xl p-8 hover:bg-slate-800 transition-colors">
            <div class="w-12 h-12 rounded-xl bg-blue-500/10 flex items-center justify-center mb-6">
              <svg class="w-6 h-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
              </svg>
            </div>
            <h3 class="text-xl font-semibold mb-3">Live Streaming</h3>
            <p class="text-sm text-slate-400">WebRTC primary dengan HLS fallback. Layout 1×1, 2×2, 3×3, 4×4 untuk multi-kamera.</p>
          </div>

          <div class="bg-slate-800/50 border border-slate-700 rounded-2xl p-8 hover:bg-slate-800 transition-colors">
            <div class="w-12 h-12 rounded-xl bg-amber-500/10 flex items-center justify-center mb-6">
              <svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <h3 class="text-xl font-semibold mb-3">Recording Playback</h3>
            <p class="text-sm text-slate-400">Cari dan putar kembali rekaman dari DVR/NVR melalui ONVIF, Dahua, dan Hikvision adapter.</p>
          </div>

          <div class="bg-slate-800/50 border border-slate-700 rounded-2xl p-8 hover:bg-slate-800 transition-colors">
            <div class="w-12 h-12 rounded-xl bg-green-500/10 flex items-center justify-center mb-6">
              <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v1m-6 0a1 1 0 100-2 1 1 0 000 2zm7 0a1 1 0 100-2 1 1 0 000 2z"></path>
              </svg>
            </div>
            <h3 class="text-xl font-semibold mb-3">RBAC & Audit</h3>
            <p class="text-sm text-slate-400">Role-based access control, lokasi dan kamera-level permission, serta audit log lengkap untuk setiap aksi.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="py-20 px-4">
      <div class="max-w-4xl mx-auto bg-blue-600/10 border border-blue-500/20 rounded-2xl p-8 text-center">
        <h2 class="text-3xl font-bold mb-4">Siap memulai monitoring?</h2>
        <p class="text-slate-300 mb-8">Masuk dengan akun admin dan kelola kamera CCTV Anda.</p>
        <button
          @click="handleLogin"
          class="px-8 py-3 bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-xl shadow-lg transition-all"
        >
          Masuk ke Sistem
        </button>
      </div>
    </section>

    <footer class="border-t border-slate-800 py-8 px-4 text-center">
      <p class="text-xs text-slate-500">
        Centralized CCTV Management System &mdash; Phase 3 &bull;
        <span class="text-blue-400">admin@cctv.local / admin123</span>
      </p>
    </footer>
  </div>
</template>