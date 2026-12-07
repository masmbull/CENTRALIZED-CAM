<script setup lang="ts">
defineProps<{ title?: string }>();
</script>

<template>
  <div class="space-y-4">
    <h1 class="text-2xl font-bold text-white">{{ title || 'Coming Soon' }}</h1>
    <p class="text-sm text-slate-400">
      This module is being implemented in the next phase. Backend API endpoints are ready.
    </p>
  </div>
</template>
