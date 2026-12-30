import '../css/app.css';

import type { SharedData } from '@/types';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import Swal from 'sweetalert2';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { initializeTheme } from './composables/useAppearance';

// Extend ImportMetaEnv for Vite...
declare global {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
    }
}

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    background: '#ffffff',
    color: '#0f2342',
    iconColor: '#0284c7',
    customClass: {
        popup: 'aurora-swal-toast',
        icon: 'aurora-swal-toast-icon',
        title: 'aurora-swal-toast-title',
        timerProgressBar: 'aurora-swal-toast-progress',
    },
    didOpen: (toast) => {
        toast.onmouseenter = Swal.stopTimer;
        toast.onmouseleave = Swal.resumeTimer;
    },
});

function showFlashSuccess(flash?: SharedData['flash']) {
    if (flash?.success) {
        Toast.fire({
            icon: 'success',
            title: flash.success,
        });
    } else if (flash?.error) {
        Toast.fire({
            icon: 'error',
            iconColor: '#e11d48',
            title: flash.error,
        });
    }
}

const pages = import.meta.glob<DefineComponent>('./pages/**/*.vue');
const lowerPages = Object.fromEntries(Object.entries(pages).map(([key, loader]) => [key.toLowerCase(), loader]));

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name.toLowerCase()}.vue`, lowerPages),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);

        showFlashSuccess((props.initialPage.props as unknown as SharedData).flash);
    },
    progress: {
        color: '#4B5563',
    },
});

router.on('success', (event) => {
    showFlashSuccess((event.detail.page.props as unknown as SharedData).flash);
});

// This will set light / dark mode on page load...
initializeTheme();

if ('serviceWorker' in navigator && document.querySelector('link[rel="manifest"]')) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
