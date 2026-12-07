<script setup lang="ts">
import axios from 'axios';
import { computed, onMounted, reactive, ref } from 'vue';
import { axiosInstance } from '@/bootstrap';
import { useAuthStore } from '@/stores/auth';

interface UserRecord {
    id: string;
    name: string;
    email: string;
    role_id: string | null;
    role: { id: string; name: string } | null;
    is_active: boolean;
    last_login_at: string | null;
}

interface RoleOption {
    id: string;
    name: string;
}

interface UsersResponse {
    data: UserRecord[];
    roles: RoleOption[];
    meta: { total: number };
}

const auth = useAuthStore();
const users = ref<UserRecord[]>([]);
const roles = ref<RoleOption[]>([]);
const loading = ref(true);
const saving = ref(false);
const deletingId = ref<string | null>(null);
const error = ref('');
const modalError = ref('');
const search = ref('');
const dialogOpen = ref(false);
const editingId = ref<string | null>(null);
const form = reactive({
    name: '',
    email: '',
    password: '',
    role_id: '',
    is_active: true,
});

const canCreate = computed(() => auth.user?.permissions?.includes('user.create') ?? false);
const canEdit = computed(() => auth.user?.permissions?.includes('user.edit') ?? false);
const canDelete = computed(() => auth.user?.permissions?.includes('user.delete') ?? false);
const activeCount = computed(() => users.value.filter((user) => user.is_active).length);
const filteredUsers = computed(() => {
    const query = search.value.trim().toLowerCase();
    if (!query) return users.value;

    return users.value.filter((user) =>
        [user.name, user.email, user.role?.name ?? '']
            .some((value) => value.toLowerCase().includes(query)),
    );
});

function messageFromError(value: unknown, fallback: string): string {
    return axios.isAxiosError<{ message?: string }>(value)
        ? value.response?.data?.message ?? fallback
        : fallback;
}

async function loadUsers() {
    loading.value = true;
    error.value = '';

    try {
        const response = await axiosInstance.get<UsersResponse>('/users');
        users.value = response.data.data;
        roles.value = response.data.roles;
    } catch (requestError) {
        error.value = messageFromError(requestError, 'Could not load users.');
    } finally {
        loading.value = false;
    }
}

function openCreateDialog() {
    editingId.value = null;
    modalError.value = '';
    Object.assign(form, { name: '', email: '', password: '', role_id: roles.value[0]?.id ?? '', is_active: true });
    dialogOpen.value = true;
}

function openEditDialog(user: UserRecord) {
    editingId.value = user.id;
    modalError.value = '';
    Object.assign(form, {
        name: user.name,
        email: user.email,
        password: '',
        role_id: user.role_id ?? '',
        is_active: user.is_active,
    });
    dialogOpen.value = true;
}

async function saveUser() {
    saving.value = true;
    modalError.value = '';
    const payload = { ...form };

    if (!payload.password) delete (payload as Partial<typeof payload>).password;

    try {
        if (editingId.value) {
            await axiosInstance.put(`/users/${editingId.value}`, payload);
        } else {
            await axiosInstance.post('/users', payload);
        }

        dialogOpen.value = false;
        await loadUsers();
    } catch (requestError) {
        modalError.value = messageFromError(requestError, 'Could not save this user.');
    } finally {
        saving.value = false;
    }
}

async function deleteUser(user: UserRecord) {
    if (!confirm(`Delete the account for ${user.name}?`)) return;

    deletingId.value = user.id;
    error.value = '';
    try {
        await axiosInstance.delete(`/users/${user.id}`);
        await loadUsers();
    } catch (requestError) {
        error.value = messageFromError(requestError, 'Could not delete this user.');
    } finally {
        deletingId.value = null;
    }
}

function formatLastLogin(value: string | null): string {
    if (!value) return 'Never';

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

onMounted(() => {
    void loadUsers();
});
</script>

<template>
  <div class="space-y-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-neutral-500">Access &amp; accounts</p>
        <h1 class="text-3xl font-bold tracking-tight">Users</h1>
        <p class="mt-2 text-sm text-neutral-400">Manage who can access the CCTV workspace.</p>
      </div>
      <button v-if="canCreate" class="neo-button" @click="openCreateDialog">
        <font-awesome-icon icon="user-plus" />
        Add user
      </button>
    </header>

    <div v-if="error" role="alert" class="flex items-center justify-between gap-4 border-2 border-red-400/60 bg-red-950/30 px-4 py-3 text-sm text-red-200">
      <span>{{ error }}</span>
      <button class="font-bold underline underline-offset-4" @click="loadUsers">Try again</button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <section class="neo-panel p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-neutral-500">Accounts</p>
        <p class="mt-2 text-3xl font-bold text-white">{{ users.length }}</p>
      </section>
      <section class="neo-panel p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-neutral-500">Active</p>
        <p class="mt-2 text-3xl font-bold text-white">{{ activeCount }}</p>
      </section>
    </div>

    <section class="neo-panel overflow-hidden">
      <div class="flex flex-col gap-3 border-b border-white/15 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h2 class="font-bold text-white">Account directory</h2>
          <p class="mt-1 text-xs text-neutral-500">Roles control access to cameras and system tools.</p>
        </div>
        <label class="relative block w-full sm:max-w-xs">
          <span class="sr-only">Search users</span>
          <font-awesome-icon icon="magnifying-glass" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-500" />
          <input v-model="search" class="neo-input py-2 pl-9 text-sm" placeholder="Search name, email or role" />
        </label>
      </div>

      <div v-if="loading" class="p-12 text-center text-sm text-neutral-400">Loading user accounts…</div>
      <div v-else-if="!users.length" class="p-12 text-center">
        <font-awesome-icon icon="users" class="mb-4 text-3xl text-neutral-400" />
        <h3 class="font-bold text-white">No user accounts yet</h3>
        <p class="mt-1 text-sm text-neutral-500">Add an account to give a teammate access.</p>
        <button v-if="canCreate" class="neo-button mt-5" @click="openCreateDialog">Add user</button>
      </div>
      <div v-else-if="!filteredUsers.length" class="p-12 text-center text-sm text-neutral-400">
        No accounts match “{{ search }}”.
      </div>
      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-left">
          <thead class="bg-white/[0.03]">
            <tr class="border-b border-white/15">
              <th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-neutral-500">User</th>
              <th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-neutral-500">Role</th>
              <th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-neutral-500">Last sign in</th>
              <th class="px-5 py-3 text-xs font-bold uppercase tracking-wider text-neutral-500">Status</th>
              <th v-if="canEdit || canDelete" class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-neutral-500">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-white/10">
            <tr v-for="user in filteredUsers" :key="user.id" class="transition-colors hover:bg-white/[0.03]">
              <td class="px-5 py-4">
                <p class="font-semibold text-white">{{ user.name }}</p>
                <p class="mt-1 text-xs text-neutral-500">{{ user.email }}</p>
              </td>
              <td class="px-5 py-4 text-sm text-neutral-300">{{ user.role?.name ?? 'No role' }}</td>
              <td class="px-5 py-4 text-sm text-neutral-400">{{ formatLastLogin(user.last_login_at) }}</td>
              <td class="px-5 py-4">
                <span
                  class="inline-flex items-center gap-2 border px-2.5 py-1 text-xs font-bold"
                  :class="user.is_active ? 'border-white/30 text-white' : 'border-neutral-700 text-neutral-500'"
                >
                  <span class="h-1.5 w-1.5 rounded-full" :class="user.is_active ? 'bg-white' : 'bg-neutral-600'"></span>
                  {{ user.is_active ? 'Active' : 'Inactive' }}
                </span>
              </td>
              <td v-if="canEdit || canDelete" class="px-5 py-4">
                <div class="flex justify-end gap-2">
                  <button
                    v-if="canEdit"
                    class="neo-button-secondary px-3 py-2 text-xs"
                    :aria-label="`Edit ${user.name}`"
                    @click="openEditDialog(user)"
                  >
                    <font-awesome-icon icon="pen-to-square" />
                    Edit
                  </button>
                  <button
                    v-if="canDelete && user.id !== auth.user?.id"
                    class="neo-button-secondary px-3 py-2 text-xs"
                    :disabled="deletingId === user.id"
                    :aria-label="`Delete ${user.name}`"
                    @click="deleteUser(user)"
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
    </section>
  </div>

  <div
    v-if="dialogOpen"
    class="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-black/80 p-4 backdrop-blur-sm"
    @click.self="dialogOpen = false"
  >
    <section role="dialog" aria-modal="true" aria-labelledby="user-dialog-title" class="neo-panel my-auto w-full max-w-xl p-6 sm:p-8">
      <div class="mb-6 flex items-start justify-between gap-4">
        <div>
          <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-neutral-500">Account details</p>
          <h2 id="user-dialog-title" class="text-2xl font-bold">{{ editingId ? 'Edit user' : 'Add user' }}</h2>
        </div>
        <button class="neo-button-secondary px-3 py-2" aria-label="Close dialog" @click="dialogOpen = false">
          <font-awesome-icon icon="xmark" />
        </button>
      </div>

      <p v-if="modalError" role="alert" class="mb-5 border border-red-400/50 bg-red-950/30 px-4 py-3 text-sm text-red-200">
        {{ modalError }}
      </p>

      <form class="space-y-4" @submit.prevent="saveUser">
        <div>
          <label for="user-name" class="mb-2 block text-xs font-bold uppercase tracking-wider text-neutral-400">Full name</label>
          <input id="user-name" v-model="form.name" class="neo-input" autocomplete="name" required maxlength="255" />
        </div>
        <div>
          <label for="user-email" class="mb-2 block text-xs font-bold uppercase tracking-wider text-neutral-400">Email address</label>
          <input id="user-email" v-model="form.email" type="email" class="neo-input" autocomplete="email" required maxlength="255" />
        </div>
        <div>
          <label for="user-role" class="mb-2 block text-xs font-bold uppercase tracking-wider text-neutral-400">Role</label>
          <select id="user-role" v-model="form.role_id" class="neo-input" required>
            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
          </select>
          <p v-if="!roles.length" class="mt-2 text-xs text-amber-200">No assignable roles are available for your account.</p>
        </div>
        <div>
          <label for="user-password" class="mb-2 block text-xs font-bold uppercase tracking-wider text-neutral-400">
            {{ editingId ? 'New password (optional)' : 'Password' }}
          </label>
          <input
            id="user-password"
            v-model="form.password"
            type="password"
            class="neo-input"
            autocomplete="new-password"
            :required="!editingId"
            minlength="8"
          />
          <p v-if="editingId" class="mt-2 text-xs text-neutral-500">Leave blank to keep the current password.</p>
        </div>
        <label class="flex items-center gap-3 border border-white/20 px-4 py-3 text-sm text-neutral-300">
          <input v-model="form.is_active" type="checkbox" class="h-4 w-4 accent-white" />
          Account is active
        </label>
        <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
          <button type="button" class="neo-button-secondary" @click="dialogOpen = false">Cancel</button>
          <button type="submit" class="neo-button" :disabled="saving || !roles.length">
            <font-awesome-icon :icon="editingId ? 'check' : 'user-plus'" />
            {{ saving ? 'Saving…' : editingId ? 'Save changes' : 'Create user' }}
          </button>
        </div>
      </form>
    </section>
  </div>
</template>
