import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import AdminLayout from './Layouts/AdminLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Rukunin RT 02/03';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => {
        const page = resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue')
        );

        page.then((module) => {
            // Set Admin persistent layout if not defined and is in Admin / Dashboard scope
            if (module.default.layout === undefined) {
                if (name.startsWith('Admin/') || name === 'Dashboard') {
                    module.default.layout = AdminLayout;
                }
            }
        });

        return page;
    },
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: { color: '#2563EB' },
});
