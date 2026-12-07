/* eslint-disable */
import './bootstrap.ts';
import '../css/app.css';
import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import { pinia } from './stores';
import { library } from '@fortawesome/fontawesome-svg-core';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';
import '@fontsource-variable/space-grotesk';
import {
    faArrowLeft,
    faArrowRight,
    faBars,
    faBolt,
    faCamera,
    faCheck,
    faChartLine,
    faCircleExclamation,
    faCircleInfo,
    faExpand,
    faEye,
    faEyeSlash,
    faFilm,
    faLocationDot,
    faListCheck,
    faLock,
    faMagnifyingGlass,
    faPenToSquare,
    faPlay,
    faRightFromBracket,
    faRotateRight,
    faServer,
    faShieldHalved,
    faStop,
    faTrash,
    faUser,
    faUserPlus,
    faUsers,
    faVideo,
    faWifi,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';

const app = createApp(App);

library.add(
    faArrowLeft,
    faArrowRight,
    faBars,
    faBolt,
    faCamera,
    faCheck,
    faChartLine,
    faCircleExclamation,
    faCircleInfo,
    faExpand,
    faEye,
    faEyeSlash,
    faFilm,
    faLocationDot,
    faListCheck,
    faLock,
    faMagnifyingGlass,
    faPenToSquare,
    faPlay,
    faRightFromBracket,
    faRotateRight,
    faServer,
    faShieldHalved,
    faStop,
    faTrash,
    faUser,
    faUserPlus,
    faUsers,
    faVideo,
    faWifi,
    faXmark,
);

app.use(pinia);
app.use(router);
app.component('font-awesome-icon', FontAwesomeIcon);

app.mount('#app');
