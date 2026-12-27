import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, Link, Head } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'FinQuest';

// Bila browser masih membuka tab lama saat deploy baru mengganti hash chunk Vite, muat ulang sekali secara otomatis.
if (typeof window !== 'undefined') {
    window.addEventListener('vite:preloadError', (event) => {
        event.preventDefault();
        try {
            const key = 'fq_chunk_reload_at';
            const last = Number(sessionStorage.getItem(key) || 0);
            if (Date.now() - last > 15000) {
                sessionStorage.setItem(key, String(Date.now()));
                window.location.reload();
            }
        } catch {
            window.location.reload();
        }
    });
}

createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .component('Link', Link)
            .component('Head', Head)
            .mount(el);
    },
    progress: {
        color: '#0f5c5c',
    },
});

// Daftarkan Service Worker PWA secara progresif (hanya HTTPS atau localhost).
if (typeof window !== 'undefined' && 'serviceWorker' in navigator) {
    const isLocal =
        window.location.hostname === 'localhost' ||
        window.location.hostname === '127.0.0.1';
    if (window.location.protocol === 'https:' || isLocal) {
        window.addEventListener('load', () => {
            const basePath = typeof window.__FQ_BASE_PATH__ === 'string' ? window.__FQ_BASE_PATH__ : '';
            const swUrl = window.__FQ_SW_URL__ || `${basePath}/sw.js`;
            navigator.serviceWorker.register(swUrl, { scope: `${basePath}/` }).catch(() => {
                // Registrasi SW bersifat progresif dan tidak boleh menghalangi aplikasi.
            });
        });
    }
}
