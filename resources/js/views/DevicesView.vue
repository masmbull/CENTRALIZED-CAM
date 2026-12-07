<script setup lang="ts">
import axios from 'axios';
import { ref, onMounted } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter } from 'vue-router';

const router = useRouter();

const devices = ref<any[]>([]);
const loading = ref(true);
const error = ref('');
const actionDialog = ref<{ type: 'test' | 'discover' | 'delete'; device: any } | null>(null);
const actionLoading = ref(false);
const actionError = ref('');
const actionSuccess = ref('');

async function fetchDevices() {
    loading.value = true;
    try {
        const response = await axiosInstance.get('/devices');
        devices.value = response.data.data ?? response.data;
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load devices';
    } finally {
        loading.value = false;
    }
}

function editDevice(id: string) {
    router.push(`/devices/${id}`);
}

function openTestDialog(device: any) {
    actionDialog.value = { type: 'test', device };
    actionError.value = '';
    actionSuccess.value = '';
}

function openDiscoveryDialog(device: any) {
    actionDialog.value = { type: 'discover', device };
    actionError.value = '';
    actionSuccess.value = '';
}

function typeBadgeClass(type: string) {
    const base = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium';
    const fill = type === 'dvr' ? 'bg-white/15' : type === 'nvr' ? 'bg-white/10' : 'bg-white/5';
    return `${base} ${fill} text-white border border-white/30`;
}

function statusBadgeClass(status: string) {
    const base = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium';
    if (status === 'online') return base + ' bg-green-500/10 text-green-400 border border-green-500/20';
    return base + ' bg-red-500/10 text-red-400 border border-red-500/20';
}

function openDeleteDialog(device: any) {
    actionDialog.value = { type: 'delete', device };
    actionError.value = '';
    actionSuccess.value = '';
}

async function confirmDeviceAction() {
    if (!actionDialog.value) return;

    const { type, device } = actionDialog.value;
    actionLoading.value = true;
    actionError.value = '';

    try {
        if (type === 'test') {
            const response = await axiosInstance.post(`/devices/${device.id}/test-connection`);
            actionSuccess.value = response.data.message ?? 'Connection verified.';
            await fetchDevices();
        } else if (type === 'discover') {
            const response = await axiosInstance.post(`/devices/${device.id}/discover-channels`);
            actionSuccess.value =
                response.data.message ??
                'Channel discovery queued. Cameras will appear after the background job finishes.';
            await fetchDevices();
        } else {
            await axiosInstance.delete(`/devices/${device.id}`);
            actionDialog.value = null;
            await fetchDevices();
        }
    } catch (requestError) {
        actionError.value = axios.isAxiosError<{ message?: string }>(requestError)
            ? requestError.response?.data?.message ?? 'The requested action could not be completed.'
            : 'The requested action could not be completed.';
        if (type === 'test') await fetchDevices();
    } finally {
        actionLoading.value = false;
    }
}

onMounted(() => {
    fetchDevices();
});
</script>

<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">DVR &amp; CCTV</h1>
        <p class="mt-1 text-slate-400">Connect the recorders and cameras you’re authorized to manage.</p>
      </div>

      <div class="flex flex-col gap-3 sm:flex-row">
        <button
          @click="router.push('/device-guide')"
          class="neo-button-secondary"
        >
          <font-awesome-icon icon="circle-info" />
          <span>Setup guide</span>
        </button>
        <button
          @click="router.push('/devices/new')"
          class="neo-button"
        >
          <font-awesome-icon icon="server" />
          <span>Connect a device</span>
        </button>
      </div>
    </div>

    <section class="neo-panel p-5 sm:p-6">
      <div class="flex items-start gap-3">
        <font-awesome-icon icon="circle-info" class="mt-1 text-lg text-white" />
        <div>
          <h2 class="font-bold text-white">How to bring your DVR/CCTV online</h2>
          <p class="mt-1 max-w-4xl text-sm leading-6 text-neutral-400">
            Add the device’s reachable IP and connection port, save the login you’re authorized to use, test access, then discover its camera channels.
            Credentials are encrypted at rest. The application server must be able to reach the device’s network address; this page does not scan your network.
            Channel discovery runs in the background, so a Laravel queue worker must be running for discovered cameras to appear.
          </p>
        </div>
      </div>
      <ol class="mt-5 grid gap-3 sm:grid-cols-3">
        <li class="border border-white/15 bg-white/[0.03] p-3">
          <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">01 / Register</span>
          <p class="mt-1 text-sm font-semibold text-white">Enter device and location</p>
        </li>
        <li class="border border-white/15 bg-white/[0.03] p-3">
          <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">02 / Verify</span>
          <p class="mt-1 text-sm font-semibold text-white">Save credentials and test</p>
        </li>
        <li class="border border-white/15 bg-white/[0.03] p-3">
          <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">03 / Add channels</span>
          <p class="mt-1 text-sm font-semibold text-white">Discover cameras to monitor</p>
        </li>
      </ol>
    </section>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm">
      {{ error }}
    </div>

    <!-- Table -->
    <div v-if="loading" class="flex items-center justify-center py-20">
      <div class="text-slate-500 text-sm">Loading devices...</div>
    </div>

    <div v-else-if="devices.length === 0" class="neo-panel p-12 text-center">
      <font-awesome-icon icon="server" class="mb-4 text-4xl text-neutral-300" />
      <h3 class="text-lg font-semibold text-white mb-2">No DVR or CCTV devices connected yet</h3>
      <p class="text-slate-500 text-sm">Start with a device whose address and login you’re authorized to use.</p>
      <button
        @click="router.push('/devices/new')"
        class="neo-button mt-6"
      >
        Connect your first device
      </button>
    </div>

    <div v-else class="neo-panel overflow-hidden">
      <div class="overflow-x-auto">
      <table class="w-full min-w-[980px] text-left">
        <thead>
          <tr class="border-b border-white/20 bg-black">
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Name</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Type</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">IP Address</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Protocol</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Status</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider">Access</th>
            <th class="px-6 py-4 text-xs font-semibold text-slate-400 uppercase tracking-wider text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          <tr v-for="device in devices" :key="device.id" class="hover:bg-slate-800/30 transition-colors group">
            <td class="px-6 py-4">
              <div class="font-medium text-white">{{ device.name }}</div>
              <div class="text-xs text-slate-500">{{ device.manufacturer }} {{ device.model }}</div>
              <div class="mt-1 text-[10px] text-neutral-500">{{ device.location?.name ?? 'No location set' }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-slate-300">
              <span
                class="text-xs font-medium"
                :class="typeBadgeClass(device.type)"
              >
                {{ device.type.toUpperCase() }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm text-slate-300">{{ device.ip_address }}:{{ device.port }}</td>
            <td class="px-6 py-4 text-sm text-slate-300 capitalize">{{ device.protocol }}</td>
            <td class="px-6 py-4 text-sm">
              <span
                class="text-xs font-medium"
                :class="statusBadgeClass(device.status)"
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="device.status === 'online' ? 'bg-green-500' : 'bg-red-500'"></span>
                {{ device.status }}
              </span>
            </td>
            <td class="px-6 py-4 text-xs">
              <span :class="device.credentials_configured ? 'text-neutral-200' : 'text-amber-300'">
                {{ device.credentials_configured ? 'Credentials saved' : 'Set up required' }}
              </span>
            </td>
            <td class="px-6 py-4 text-right">
              <div class="flex items-center justify-end gap-2">
                <button
                  @click="openTestDialog(device)"
                  class="neo-button-secondary px-3 py-1.5 text-xs"
                  :disabled="!device.credentials_configured"
                  :title="device.credentials_configured ? 'Test connection using saved credentials' : 'Save credentials before testing'"
                >
                  <font-awesome-icon icon="wifi" />
                  Test
                </button>
                <button
                  @click="openDiscoveryDialog(device)"
                  class="neo-button-secondary px-3 py-1.5 text-xs"
                  :disabled="!device.credentials_configured"
                  :title="device.credentials_configured ? 'Discover camera channels' : 'Save credentials before discovering channels'"
                >
                  <font-awesome-icon icon="magnifying-glass" />
                  Find cameras
                </button>
                <button
                  @click="editDevice(device.id)"
                  class="neo-button-secondary px-3 py-1.5 text-xs"
                  title="Edit device"
                >
                  <font-awesome-icon icon="pen-to-square" />
                  Edit
                </button>
                <button
                  @click="openDeleteDialog(device)"
                  class="neo-button-secondary px-3 py-1.5 text-xs"
                  title="Delete device"
                >
                  <font-awesome-icon icon="trash" />
                  Delete
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
      </div>
    </div>
  </div>

  <div
    v-if="actionDialog"
    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
    @click.self="!actionLoading && (actionDialog = null)"
  >
    <section
      role="dialog"
      aria-modal="true"
      aria-labelledby="device-action-title"
      class="neo-panel w-full max-w-md p-6 sm:p-8"
    >
      <div class="mb-5 flex items-start gap-4">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center border-2 border-white/40 bg-white/10 text-lg text-white">
          <font-awesome-icon :icon="actionDialog.type === 'test' ? 'wifi' : actionDialog.type === 'discover' ? 'magnifying-glass' : 'trash'" />
        </div>
        <div>
          <p class="mb-1 text-[10px] font-bold uppercase tracking-[0.18em] text-neutral-500">
            {{ actionDialog.type === 'test' ? 'Device diagnostics' : actionDialog.type === 'discover' ? 'Camera setup' : 'Device management' }}
          </p>
          <h2 id="device-action-title" class="text-xl font-bold text-white">
            {{ actionDialog.type === 'test' ? 'Test this connection?' : actionDialog.type === 'discover' ? 'Find camera channels?' : 'Delete this device?' }}
          </h2>
        </div>
      </div>

      <p class="text-sm leading-6 text-neutral-300">
        <template v-if="actionDialog.type === 'test'">
          Run a connection check for
          <strong class="text-white">{{ actionDialog.device.name }}</strong>
          <span class="text-neutral-400">({{ actionDialog.device.ip_address }}:{{ actionDialog.device.port }})</span>?
          The saved credentials will be used. This contacts only the device you added.
        </template>
        <template v-else-if="actionDialog.type === 'discover'">
          Look for camera channels on
          <strong class="text-white">{{ actionDialog.device.name }}</strong>?
          The discovery uses its saved credentials. Found channels will be added to Cameras when the background job finishes.
        </template>
        <template v-else>
          Remove <strong class="text-white">{{ actionDialog.device.name }}</strong> from this workspace?
          This may affect camera channels linked to the device.
        </template>
      </p>

      <p v-if="actionError" role="alert" class="mt-4 border border-red-400/50 bg-red-950/30 px-4 py-3 text-sm text-red-200">
        {{ actionError }}
      </p>
      <p v-if="actionSuccess" role="status" class="mt-4 border border-white/30 bg-white/10 px-4 py-3 text-sm text-white">
        <font-awesome-icon icon="check" class="mr-2" />
        {{ actionSuccess }}
      </p>

      <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <button
          v-if="!actionSuccess"
          class="neo-button-secondary"
          :disabled="actionLoading"
          @click="actionDialog = null"
        >
          Cancel
        </button>
        <button
          v-if="actionError && actionDialog.type === 'test'"
          class="neo-button-secondary"
          :disabled="actionLoading"
          @click="editDevice(actionDialog.device.id)"
        >
          Edit device / login
        </button>
        <button
          v-if="!actionSuccess"
          class="neo-button"
          :class="actionDialog.type === 'delete' ? 'border-red-300 bg-red-200 text-black hover:bg-red-100' : ''"
          :disabled="actionLoading"
          @click="confirmDeviceAction"
        >
          <font-awesome-icon :icon="actionDialog.type === 'test' ? 'wifi' : actionDialog.type === 'discover' ? 'magnifying-glass' : 'trash'" />
          {{ actionLoading ? 'Working…' : actionDialog.type === 'test' ? 'Run test' : actionDialog.type === 'discover' ? 'Find cameras' : 'Delete device' }}
        </button>
        <button v-else class="neo-button" @click="actionDialog = null">Done</button>
      </div>
    </section>
  </div>
</template>