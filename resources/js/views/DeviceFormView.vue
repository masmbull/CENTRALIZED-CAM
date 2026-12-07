<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();

const isEdit = !!route.params.id;
interface LocationRecord {
    id: string;
    name: string;
    children?: unknown;
}

interface LocationOption {
    id: string;
    name: string;
    label: string;
}

function locationRows(value: unknown): LocationRecord[] {
    if (Array.isArray(value)) {
        return value.filter(
            (row): row is LocationRecord =>
                typeof row === 'object' &&
                row !== null &&
                'id' in row &&
                'name' in row &&
                typeof row.id === 'string' &&
                typeof row.name === 'string',
        );
    }

    if (typeof value === 'object' && value !== null && 'data' in value) {
        return locationRows(value.data);
    }

    return [];
}

function flattenLocations(value: unknown, parentLabel = ''): LocationOption[] {
    return locationRows(value).flatMap((location) => {
        const label = parentLabel ? `${parentLabel} / ${location.name}` : location.name;
        return [
            { id: location.id, name: location.name, label },
            ...flattenLocations(location.children, label),
        ];
    });
}

const device = ref({
    location_id: '',
    name: '',
    manufacturer: '',
    model: '',
    type: 'ipc',
    ip_address: '',
    port: 554,
    protocol: 'rtsp',
    onvif_supported: false,
    recording_capable: false,
    health_check_interval_sec: 60,
});
const credentials = ref({
    username: '',
    password: '',
    rtsp_url: '',
});
const credentialsConfigured = ref(false);
const createdDeviceId = ref<string | null>(null);
const locations = ref<LocationOption[]>([]);
const locationsLoading = ref(false);
const locationsError = ref('');
const manufacturers = ref<string[]>([]);
const manufacturersLoading = ref(false);
const manufacturersError = ref('');
const manufacturerChoice = ref('');
const customManufacturer = ref(false);
const loading = ref(false);
const saving = ref(false);
const error = ref('');
const popularManufacturers = [
    'Dahua',
    'Hikvision',
    'Uniview',
    'Axis',
    'Hanwha/Wisenet',
    'Bosch',
    'TP-Link VIGI',
    'Reolink',
    'HiLook',
];
const additionalManufacturers = computed(() => {
    const savedNames = new Set(manufacturers.value.map((name) => name.toLowerCase()));
    return popularManufacturers.filter((name) => !savedNames.has(name.toLowerCase()));
});

const portHelp = computed(() => {
    const manufacturer = device.value.manufacturer.toLowerCase();
    return ['dahua', 'hikvision'].some((name) => manufacturer.includes(name))
        ? 'This manufacturer uses its HTTP management port, commonly 80 or 8080.'
        : device.value.protocol === 'onvif'
            ? 'ONVIF commonly uses port 80 or 8080.'
            : 'RTSP commonly uses port 554.';
});

watch(
    [() => device.value.protocol, () => device.value.manufacturer],
    ([protocol, manufacturer]) => {
        if (isEdit) return;

        const usesVendorApi = ['dahua', 'hikvision'].some((name) =>
            manufacturer.toLowerCase().includes(name),
        );
        const defaultPort = usesVendorApi || protocol === 'onvif' ? 80 : 554;
        if ([80, 554].includes(device.value.port)) device.value.port = defaultPort;
    },
);

async function fetchLocations() {
    locationsLoading.value = true;
    locationsError.value = '';
    try {
        const response = await axiosInstance.get('/locations');
        locations.value = flattenLocations(response.data.data ?? response.data);
    } catch (e: any) {
        locationsError.value = e.response?.data?.message ?? 'Could not load locations.';
    } finally {
        locationsLoading.value = false;
    }
}

function syncManufacturerChoice() {
    if (!device.value.manufacturer) return;

    const knownName = [...manufacturers.value, ...popularManufacturers].find(
        (name) => name.toLowerCase() === device.value.manufacturer.toLowerCase(),
    );

    if (knownName) {
        manufacturerChoice.value = knownName;
        customManufacturer.value = false;
    } else {
        manufacturerChoice.value = '__custom__';
        customManufacturer.value = true;
    }
}

function updateManufacturerChoice() {
    customManufacturer.value = manufacturerChoice.value === '__custom__';
    device.value.manufacturer = customManufacturer.value ? '' : manufacturerChoice.value;
}

function updateProtocol() {
    device.value.onvif_supported = device.value.protocol === 'onvif';
}

function updateOnvifSelection() {
    device.value.protocol = device.value.onvif_supported ? 'onvif' : 'rtsp';
}

async function fetchManufacturers() {
    manufacturersLoading.value = true;
    manufacturersError.value = '';
    try {
        const response = await axiosInstance.get('/devices/manufacturers');
        const values: unknown = response.data.data ?? response.data;
        manufacturers.value = Array.isArray(values)
            ? [...new Set(values.filter((value): value is string => typeof value === 'string' && value.trim().length > 0))]
            : [];
        syncManufacturerChoice();
    } catch (e: any) {
        manufacturersError.value = e.response?.data?.message ?? 'Could not load saved manufacturers.';
        syncManufacturerChoice();
    } finally {
        manufacturersLoading.value = false;
    }
}

async function fetchDevice() {
    if (!route.params.id) return;
    loading.value = true;
    try {
        const response = await axiosInstance.get(`/devices/${route.params.id}`);
        device.value = {
            location_id: response.data.location_id ?? '',
            name: response.data.name ?? '',
            manufacturer: response.data.manufacturer ?? '',
            model: response.data.model ?? '',
            type: response.data.type ?? 'ipc',
            ip_address: response.data.ip_address ?? '',
            port: response.data.port ?? 554,
            protocol: response.data.protocol ?? 'rtsp',
            onvif_supported: response.data.onvif_supported ?? false,
            recording_capable: response.data.recording_capable ?? false,
            health_check_interval_sec: response.data.health_check_interval_sec ?? 60,
        };
        syncManufacturerChoice();
        credentialsConfigured.value = response.data.credentials_configured ?? false;
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Failed to load device';
    } finally {
        loading.value = false;
    }
}

async function save() {
    saving.value = true;
    error.value = '';

    const hasCredentialInput = Boolean(
        credentials.value.username || credentials.value.password || credentials.value.rtsp_url,
    );

    if ((!isEdit || !credentialsConfigured.value || hasCredentialInput) &&
        (!credentials.value.username.trim() || !credentials.value.password)) {
        error.value = 'Isi username dan password perangkat untuk menyimpan akses.';
        saving.value = false;
        return;
    }

    try {
        let deviceId = isEdit ? String(route.params.id) : createdDeviceId.value;

        if (!deviceId) {
            const response = await axiosInstance.post('/devices', device.value);
            deviceId = response.data.id;
            createdDeviceId.value = deviceId;
        } else {
            await axiosInstance.put(`/devices/${deviceId}`, device.value);
        }

        if (!credentialsConfigured.value || hasCredentialInput) {
            await axiosInstance.post(`/devices/${deviceId}/credentials`, credentials.value);
            credentialsConfigured.value = true;
        }

        router.push('/devices');
    } catch (e: any) {
        error.value = e.response?.data?.message ?? 'Could not save device details or credentials.';
    } finally {
        saving.value = false;
    }
}

onMounted(() => {
    fetchLocations();
    fetchManufacturers();
    if (isEdit) fetchDevice();
});
</script>

<template>
  <div class="max-w-2xl mx-auto p-6 sm:p-8">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
      <div>
        <h1 class="text-3xl font-bold text-white tracking-tight">{{ isEdit ? 'Device settings' : 'Connect a DVR / CCTV' }}</h1>
        <p class="text-slate-400 mt-1">
          Enter a device you’re authorized to manage. The application server needs network access to its address and port.
        </p>
      </div>
      <button
        @click="router.push('/devices')"
        class="neo-button-secondary px-5 py-2.5 text-sm"
      >
        <font-awesome-icon icon="arrow-left" />
        Back to Devices
      </button>
    </div>

    <!-- Error -->
    <div v-if="error" class="bg-red-900/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-xl text-sm mb-6">
      {{ error }}
    </div>

    <form @submit.prevent="save" class="space-y-6">
      <div class="neo-panel p-6">
        <h3 class="text-sm font-semibold text-slate-300 uppercase tracking-wider mb-2">1. Device information</h3>
        <p class="mb-6 text-xs leading-5 text-neutral-500">
          One record represents a DVR, NVR, or standalone IP camera. Camera channels are added in the next step.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Name -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Device Name</label>
            <input
              v-model="device.name"
              type="text"
              required
              class="neo-input"
              placeholder="e.g. DVR Main Building"
            />
          </div>

          <!-- Manufacturer -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Manufacturer</label>
            <select
              v-model="manufacturerChoice"
              required
              class="neo-input appearance-auto cursor-pointer"
              @change="updateManufacturerChoice"
            >
              <option value="" disabled>
                {{ manufacturersLoading ? 'Loading manufacturers…' : 'Choose a manufacturer' }}
              </option>
              <optgroup v-if="manufacturers.length" label="Already used">
                <option v-for="name in manufacturers" :key="`saved-${name}`" :value="name">{{ name }}</option>
              </optgroup>
              <optgroup label="Common brands">
                <option v-for="name in additionalManufacturers" :key="`common-${name}`" :value="name">{{ name }}</option>
              </optgroup>
              <option value="__custom__">Other / enter custom brand…</option>
            </select>
            <input
              v-if="customManufacturer"
              v-model="device.manufacturer"
              type="text"
              required
              class="neo-input mt-3"
              placeholder="Type the exact manufacturer name"
            />
            <p v-if="manufacturersLoading" class="mt-2 text-[11px] text-neutral-500">
              Loading manufacturer names from existing devices…
            </p>
            <p v-else-if="manufacturersError" class="mt-2 text-[11px] leading-4 text-amber-300">
              Saved brands could not be loaded. Common brands and custom entry are still available.
            </p>
          </div>

          <!-- Model -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Model</label>
            <input
              v-model="device.model"
              type="text"
              class="neo-input"
              placeholder="e.g. NVR4216"
            />
          </div>

          <!-- Type -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Device Type</label>
            <select
              v-model="device.type"
              class="neo-input"
            >
              <option value="dvr">DVR</option>
              <option value="nvr">NVR</option>
              <option value="ipc">IPC (Camera)</option>
              <option value="encoder">Encoder</option>
            </select>
          </div>

          <!-- IP Address -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">IP Address</label>
            <input
              v-model="device.ip_address"
              type="text"
              required
              class="neo-input"
              placeholder="e.g. 192.168.1.100"
            />
          </div>

          <!-- Port -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Port</label>
            <input
              v-model="device.port"
              type="number"
              min="1"
              max="65535"
              required
              class="neo-input"
              placeholder="554"
            />
            <p class="mt-2 text-[11px] leading-4 text-neutral-500">{{ portHelp }}</p>
          </div>

          <!-- Protocol -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Protocol</label>
            <select
              v-model="device.protocol"
              class="neo-input"
              @change="updateProtocol"
            >
              <option value="rtsp">RTSP</option>
              <option value="onvif">ONVIF</option>
              <option value="vendor">Vendor</option>
            </select>
          </div>

          <!-- Location -->
          <div>
            <label class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Location</label>
            <select
              v-model="device.location_id"
              required
              :disabled="locationsLoading || locations.length === 0"
              class="neo-input appearance-auto cursor-pointer disabled:cursor-not-allowed disabled:opacity-50"
            >
              <option value="" disabled>
                {{ locationsLoading ? 'Loading locations…' : locations.length ? 'Select location' : 'No location available' }}
              </option>
              <option v-for="loc in locations" :key="loc.id" :value="loc.id">{{ loc.label }}</option>
            </select>
            <p v-if="locationsError" role="alert" class="mt-2 text-[11px] leading-4 text-red-300">
              {{ locationsError }}
              <button type="button" class="ml-1 font-semibold underline" @click="fetchLocations">Try again</button>
            </p>
            <div v-else-if="!locationsLoading && locations.length === 0" class="mt-2 border border-amber-300/30 bg-amber-300/5 p-3">
              <p class="text-[11px] leading-4 text-amber-200">
                Belum ada lokasi. Buat lokasi terlebih dahulu agar device punya penempatan.
              </p>
              <button
                type="button"
                class="mt-2 text-xs font-semibold text-white underline underline-offset-2"
                @click="router.push('/locations/new')"
              >
                Add a location
              </button>
            </div>
          </div>
        </div>

        <!-- Boolean toggles -->
        <div class="mt-6 pt-6 border-t border-slate-800">
          <h4 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-4">Options</h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="flex items-center gap-3">
              <input
                v-model="device.onvif_supported"
                type="checkbox"
                class="h-5 w-5 rounded border-white bg-black text-white focus:ring-white"
                @change="updateOnvifSelection"
              />
              <label class="text-sm text-slate-300">Use ONVIF for connection</label>
            </div>
            <div class="flex items-center gap-3">
              <input
                v-model="device.recording_capable"
                type="checkbox"
                class="h-5 w-5 rounded border-white bg-black text-white focus:ring-white"
              />
              <label class="text-sm text-slate-300">Recording Capable</label>
            </div>
            <p class="mt-3 text-[11px] leading-4 text-neutral-500">
              When enabled, connection checks use ONVIF Digest and channel discovery uses ONVIF automatically.
            </p>
          </div>
        </div>
      </div>

      <div class="neo-panel p-6">
        <div class="mb-5 flex items-start gap-3">
          <font-awesome-icon icon="lock" class="mt-0.5 text-neutral-300" />
          <div>
            <h3 class="text-sm font-semibold uppercase tracking-wider text-white">2. Device login</h3>
            <p class="mt-2 text-xs leading-5 text-neutral-400">
              Use the account you’re authorized to access this device with. Credentials are encrypted before storage and are never sent back to the browser.
            </p>
          </div>
        </div>

        <div v-if="credentialsConfigured" class="mb-5 border border-white/20 bg-white/[0.04] px-4 py-3 text-xs text-neutral-300">
          <font-awesome-icon icon="check" class="mr-2" />
          Credentials are saved. Leave both login fields empty to keep them, or fill both to replace them.
        </div>

        <div class="grid gap-5 md:grid-cols-2">
          <div>
            <label for="device-username" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-400">
              Username
            </label>
            <input
              id="device-username"
              v-model="credentials.username"
              type="text"
              class="neo-input"
              autocomplete="username"
              :required="!credentialsConfigured"
              placeholder="Device account"
            />
          </div>
          <div>
            <label for="device-password" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-400">
              {{ credentialsConfigured ? 'New password (optional)' : 'Password' }}
            </label>
            <input
              id="device-password"
              v-model="credentials.password"
              type="password"
              class="neo-input"
              autocomplete="new-password"
              :required="!credentialsConfigured"
              placeholder="Device password"
            />
          </div>
          <div class="md:col-span-2">
            <label for="device-rtsp-url" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-neutral-400">
              RTSP URL override (optional)
            </label>
            <input
              id="device-rtsp-url"
              v-model="credentials.rtsp_url"
              type="url"
              class="neo-input font-mono text-xs"
              placeholder="rtsp://192.168.1.100:554/stream"
            />
            <p class="mt-2 text-[11px] leading-4 text-neutral-500">
              Don’t include a username or password in this URL. Leave it blank to use the selected device’s default stream path.
            </p>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="flex flex-col sm:flex-row justify-end gap-3 pt-6">
        <button
          type="button"
          @click="router.push('/devices')"
          class="neo-button-secondary px-6 py-3 text-sm"
        >
          Cancel
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="neo-button px-8 py-3"
        >
          <span v-if="!saving">{{ isEdit ? 'Save connection' : 'Save device & access' }}</span>
          <span v-else>Saving...</span>
        </button>
      </div>
    </form>
  </div>
</template>