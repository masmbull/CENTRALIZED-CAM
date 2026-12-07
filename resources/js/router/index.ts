import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import LoginView from '@/views/LoginView.vue';
import LandingView from '@/views/LandingView.vue';
import DashboardView from '@/views/DashboardView.vue';
import DeviceFormView from '@/views/DeviceFormView.vue';
import CameraFormView from '@/views/CameraFormView.vue';
import LocationFormView from '@/views/LocationFormView.vue';

const routes = [
    {
        path: '/',
        name: 'landing',
        component: LandingView,
        meta: { guest: true },
    },
    {
        path: '/login',
        name: 'login',
        component: LoginView,
        meta: { guest: true },
    },
    {
        path: '/dashboard',
        name: 'dashboard',
        component: DashboardView,
        meta: { requiresAuth: true },
    },
    {
        path: '/live',
        name: 'live',
        component: () => import('@/views/LiveView.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/locations',
        name: 'locations',
        component: () => import('@/views/LocationsView.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/locations/new',
        name: 'locations-new',
        component: LocationFormView,
        meta: { requiresAuth: true },
    },
    {
        path: '/locations/:id',
        name: 'locations-edit',
        component: LocationFormView,
        meta: { requiresAuth: true },
    },
    {
        path: '/users',
        name: 'users',
        component: () => import('@/views/UsersView.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/devices',
        name: 'devices',
        component: () => import('@/views/DevicesView.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/device-guide',
        name: 'device-guide',
        component: () => import('@/views/DeviceGuideView.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/devices/new',
        name: 'devices-new',
        component: DeviceFormView,
        meta: { requiresAuth: true },
    },
    {
        path: '/devices/:id',
        name: 'devices-edit',
        component: DeviceFormView,
        meta: { requiresAuth: true },
    },
    {
        path: '/cameras',
        name: 'cameras',
        component: () => import('@/views/CamerasView.vue'),
        meta: { requiresAuth: true },
    },
    {
        path: '/cameras/new',
        name: 'cameras-new',
        component: CameraFormView,
        meta: { requiresAuth: true },
    },
    {
        path: '/cameras/:id',
        name: 'cameras-edit',
        component: CameraFormView,
        meta: { requiresAuth: true },
    },
    {
        path: '/recordings',
        name: 'recordings',
        component: () => import('@/views/RecordingView.vue'),
        meta: { requiresAuth: true },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ left: 0, top: 0 }),
});

router.beforeEach((to, from, next) => {
    const auth = useAuthStore();

    if (to.meta.requiresAuth && !auth.token) {
        return next({ name: 'login', query: { redirect: to.fullPath } });
    }
    if (to.meta.guest && auth.token) {
        return next({ name: 'dashboard' });
    }

    next();
});

export default router;
