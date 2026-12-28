import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from 'ziggy-js';
import AdminLayout from './Layouts/AdminLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'SEMAR';

// Graceful session handling: redirect cleanly on 419 (CSRF/Session Expired)
router.on('invalid', (event) => {
    if (event.detail.response?.status === 419) {
        event.preventDefault();
        window.location.href = '/login';
    }
});

createInertiaApp({
    title: (title) => (!title ? `${appName} by Bitrise` : (title.includes(appName) ? title : `${title} - ${appName}`)),
    resolve: (name) => {
        return resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        ).then((module) => {
            // Set Admin persistent layout if not defined and is in Admin / Dashboard scope
            if (module.default.layout === undefined) {
                if (name.startsWith('Admin/') || name === 'Dashboard') {
                    module.default.layout = AdminLayout;
                }
            }
            return module;
        });
    },
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#0284c7',
        showSpinner: true,
        delay: 50,
        includeCSS: true,
    },
});
