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
  <div class="min-h-screen bg-[#050505] text-white relative overflow-hidden">
    <!-- Background mesh gradient -->
    <div class="fixed inset-0 -z-10 opacity-30">
      <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-blue-600/20 blur-[120px]"></div>
      <div class="absolute bottom-[-10%] right-[-10%] w-[40%] h-[40%] rounded-full bg-purple-600/20 blur-[120px]"></div>
      <div class="absolute top-[40%] left-[50%] w-[30%] h-[30%] rounded-full bg-cyan-600/10 blur-[100px]"></div>
    </div>

    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm -z-10"></div>

    <!-- Navbar -->
    <nav class="relative z-20 flex items-center justify-between px-6 py-6">
      <div class="flex items-center gap-2">
        <div class="w-2.5 h-2.5 rounded-full bg-green-500 animate-pulse shadow-[0_0_10px_rgba(34,197,94,0.8)]"></div>
        <div class="flex flex-col">
          <span class="text-sm font-bold tracking-tighter text-white uppercase">CCTV</span>
          <span class="text-[10px] text-blue-400 font-semibold tracking-wider uppercase">Centralized Monitor</span>
        </div>
      </div>

      <div class="flex items-center gap-4">
        <button
          @click="handleGetStarted"
          class="px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-blue-600/30 transition-all transform hover:-translate-y-0.5 border border-blue-500/30"
        >
          Get Started
        </button>
        <button
          @click="handleLogin"
          class="px-5 py-2.5 text-sm font-semibold text-slate-300 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-xl border border-slate-700 transition-all"
        >
          Sign In
        </button>
      </div>
    </nav>

    <!-- Hero -->
    <header class="relative z-20 flex flex-col items-center justify-center text-center px-6 py-12 md:py-20 max-w-5xl mx-auto">
      <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-slate-900/50 backdrop-blur-md border border-slate-700/50 mb-8 text-xs font-medium text-blue-400 uppercase tracking-wider">
        <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
        System Operational
      </div>

      <h1 class="text-5xl md:text-7xl font-extrabold tracking-tight mb-6 leading-tight">
        Centralized
        <br />
        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-cyan-400 to-purple-400">CCTV Monitoring</span>
      </h1>

      <p class="text-lg md:text-xl text-slate-400 max-w-2xl mb-10 leading-relaxed">
        Manajemen kamera CCTV terpadu dengan streaming WebRTC, multi-view monitoring, dan playback rekaman DVR/NVR. Akses aman dari mana saja.
      </p>

      <div class="flex flex-col sm:flex-row gap-4 justify-center">
        <button
          @click="handleGetStarted"
          class="px-8 py-4 bg-blue-600 hover:bg-blue-500 text-white text-lg font-semibold rounded-2xl shadow-xl shadow-blue-600/30 transition-all transform hover:-translate-y-1 border border-blue-500/40 group"
        >
          <span class="flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
            Mulai Sekarang
          </span>
        </button>
        <button
          @click="handleLogin"
          class="px-8 py-4 text-lg font-semibold text-slate-300 hover:text-white bg-slate-900/50 hover:bg-slate-800 rounded-2xl border border-slate-700 transition-all transform hover:-translate-y-1 group"
        >
          <span class="flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v10a2 2 0 01-2 2H5z"></path></svg>
            Masuk ke Sistem
          </span>
        </button>
      </div>

      <!-- Trust indicators -->
      <div class="mt-16 flex items-center justify-center gap-8 text-xs text-slate-500 uppercase tracking-widest border-t border-slate-800 pt-8">
        <div class="flex items-center gap-2">
          <div class="w-3 h-3 rounded-full bg-green-500/30 border border-green-500/50"></div>
          <span>WebRTC Streaming</span>
        </div>
        <div class="flex items-center gap-2">
          <div class="w-3 h-3 rounded-full bg-blue-500/30 border border-blue-500/50"></div>
          <span>HLS Fallback</span>
        </div>
        <div class="flex items-center gap-2">
          <div class="w-3 h-3 rounded-full bg-purple-500/30 border border-purple-500/50"></div>
          <span>RBAC Access Control</span>
        </div>
        <div class="flex items-center gap-2">
          <div class="w-3 h-3 rounded-full bg-amber-500/30 border border-amber-500/50"></div>
          <span>DVR/NVR Playback</span>
        </div>
      </div>
    </header>

    <!-- Features preview -->
    <section class="relative z-20 px-6 py-20 max-w-7xl mx-auto">
      <div class="text-center mb-16">
        <h2 class="text-3xl font-bold tracking-tight mb-4">Everything you need</h2>
        <p class="text-slate-400 max-w-xl mx-auto">Professional CCTV management in one platform</p>
      </div>

      <div class="grid md:grid-cols-3 gap-6">
        <div class="group relative p-8 rounded-3xl bg-slate-900/50 backdrop-blur-md border border-slate-800 hover:border-blue-500/50 transition-all hover:-translate-y-1 hover:shadow-2xl hover:shadow-blue-500/10">
          <div class="w-12 h-12 rounded-2xl bg-blue-500/10 flex items-center justify-center mb-6 group-hover:bg-blue-500 group-hover:text-white transition-colors">
            <svg class="w-6 h-6 text-blue-400 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
            </svg>
          </div>
          <h3 class="text-xl font-semibold mb-3">Live Streaming</h3>
          <p class="text-sm text-slate-400 leading-relaxed">WebRTC primary with HLS fallback. Multi-view layouts 1×1, 2×2, 3×3, 4×4.</p>
        </div>

        <div class="group relative p-8 rounded-3xl bg-slate-900/50 backdrop-blur-md border border-slate-800 hover:border-purple-500/50 transition-all hover:-translate-y-1 hover:shadow-2xl hover:shadow-purple-500/10">
          <div class="w-12 h-12 rounded-2xl bg-purple-500/10 flex items-center justify-center mb-6 group-hover:bg-purple-500 group-hover:text-white transition-colors">
            <svg class="w-6 h-6 text-purple-400 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
          </div>
          <h3 class="text-xl font-semibold mb-3">DVR Playback</h3>
          <p class="text-sm text-slate-400 leading-relaxed">Search and playback recordings from ONVIF, Dahua, and Hikvision devices.</p>
        </div>

        <div class="group relative p-8 rounded-3xl bg-slate-900/50 backdrop-blur-md border border-slate-800 hover:border-emerald-500/50 transition-all hover:-translate-y-1 hover:shadow-2xl hover:shadow-emerald-500/10">
          <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 flex items-center justify-center mb-6 group-hover:bg-emerald-500 group-hover:text-white transition-colors">
            <svg class="w-6 h-6 text-emerald-400 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v1m-6 0a1 1 0 100-2 1 1 0 000 2zm7 0a1 1 0 100-2 1 1 0 000 2z"></path>
            </svg>
          </div>
          <h3 class="text-xl font-semibold mb-3">RBAC & Audit</h3>
          <p class="text-sm text-slate-400 leading-relaxed">Role-based access control, location/camera permissions, and full audit logging.</p>
        </div>
      </div>
    </section>

    <!-- CTA -->
    <section class="relative z-20 px-6 py-20">
      <div class="max-w-4xl mx-auto rounded-3xl bg-gradient-to-br from-blue-600 to-indigo-700 p-10 text-center shadow-2xl shadow-blue-900/20 overflow-hidden">
        <div class="relative z-10">
          <h2 class="text-3xl font-bold tracking-tight mb-4">Ready to monitor?</h2>
          <p class="text-blue-100 mb-8">Sign in with admin credentials and start managing your CCTV system.</p>
          <button
            @click="handleLogin"
            class="px-8 py-3 bg-white text-blue-700 hover:bg-blue-50 text-white font-semibold rounded-2xl shadow-lg transition-all transform hover:-translate-y-0.5"
          >
            Sign In to Dashboard
          </button>
        </div>
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-blue-500/20 rounded-full blur-[100px]"></div>
      </div>
    </section>

    <footer class="relative z-20 border-t border-slate-900 bg-black/20 py-8 px-6 text-center">
      <p class="text-xs text-slate-500">
        Centralized CCTV Management System &bull; Phase 3 &bull;
        <span class="text-blue-400">admin@cctv.local / admin123</span>
      </p>
    </footer>
  </div>
</template>