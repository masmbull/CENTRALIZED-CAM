<script setup lang="ts">
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { computed, onMounted, ref } from 'vue';
import Sidebar from '@/components/layout/Sidebar.vue';

const router = useRouter();
const auth = useAuthStore();
const isSidebarOpen = ref(false);

const isAuthenticated = computed(() => !!auth.token);

onMounted(() => {
    if (auth.token && !auth.user?.permissions) {
        void auth.me().catch((error: unknown) => {
            console.error('Unable to load the signed-in user profile.', error);
        });
    }
});

async function handleLogout() {
    await auth.logout();
    isSidebarOpen.value = false;
    await router.replace('/');
}
</script>

<template>
  <div class="min-h-screen text-slate-200">
    <!-- Sidebar (authenticated only) -->
    <Sidebar
      v-if="isAuthenticated"
      :open="isSidebarOpen"
      @close="isSidebarOpen = false"
    />

    <main :class="[isAuthenticated ? 'lg:pl-64' : '', 'transition-all duration-300']">
      <header v-if="isAuthenticated" class="sticky top-0 z-40 flex h-14 items-center border-b-2 border-white/50 bg-black/85 px-4 backdrop-blur-md sm:px-6">
        <div class="mx-auto flex w-full max-w-7xl items-center justify-between">
          <button
            class="mr-3 rounded-lg border-2 border-white/70 px-3 py-2 text-sm font-semibold text-white hover:bg-white hover:text-black lg:hidden"
            aria-label="Open navigation menu"
            :aria-expanded="isSidebarOpen"
            @click="isSidebarOpen = true"
          >
            <font-awesome-icon icon="bars" />
            <span class="sr-only">Menu</span>
          </button>
          <div class="flex items-center gap-2">
            <font-awesome-icon icon="video" class="text-lg text-white" />
            <div class="flex flex-col">
              <span class="text-sm font-bold tracking-tight text-white uppercase">CCTV</span>
              <span class="text-[10px] font-semibold tracking-[0.18em] text-neutral-400 uppercase">Centralized Monitor</span>
            </div>
          </div>
          <div class="flex items-center gap-4">
            <span class="text-xs text-slate-400 hidden sm:block">
              {{ auth.user?.name }} ({{ auth.user?.email }})
            </span>
            <button
              @click="handleLogout"
              class="neo-button-secondary px-3 py-2 text-xs"
            >
              <font-awesome-icon icon="right-from-bracket" />
              Sign out
            </button>
          </div>
        </div>
      </header>

      <div class="p-6 sm:p-8 lg:p-10">
        <router-view v-slot="{ Component }">
          <transition name="fade" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </div>
    </main>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.15s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}
</style>