import { defineStore } from 'pinia';
import { axiosInstance } from '@/bootstrap';
import type { User } from '@/types/auth';

export interface AuthState {
    token: string | null;
    user: User | null;
}

export const useAuthStore = defineStore('auth', {
    state: (): AuthState => ({
        token: localStorage.getItem('cctv_token') ?? null,
        user: null,
    }),

    getters: {
        isAuthenticated: (state) => !!state.token,
    },

    actions: {
        async login(credentials: { email: string; password: string }) {
            const response = await axiosInstance.post('/auth/login', credentials);
            this.token = response.data.token;
            this.user = response.data.user;
            localStorage.setItem('cctv_token', this.token!);
            return response.data;
        },

        async logout() {
            try {
                await axiosInstance.post('/auth/logout');
            } catch {
                // ignore logout errors; always clear local state
            }
            this.token = null;
            this.user = null;
            localStorage.removeItem('cctv_token');
        },

        async me() {
            const response = await axiosInstance.get('/auth/me');
            this.user = response.data;
            return response.data;
        },
    },
});
