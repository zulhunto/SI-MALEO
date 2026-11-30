import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

import { useDarkMode } from './Composables/useDarkMode';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Enforce: Dark mode ONLY applies to authenticated sessions, NEVER before login (Welcome, Login, etc.)
router.on('navigate', (event) => {
    const user = event.detail.page.props.auth?.user;
    if (!user) {
        document.documentElement.classList.remove('dark');
    } else {
        const theme = localStorage.getItem('maleo_theme');
        if (theme === 'dark') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    }
});

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        // Initial page load check
        const initialUser = props.initialPage.props.auth?.user;
        if (!initialUser) {
            document.documentElement.classList.remove('dark');
        } else {
            const { initDarkMode } = useDarkMode();
            initDarkMode();
        }

        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});
