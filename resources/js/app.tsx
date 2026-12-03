import '../css/app.css';

import { syncDocumentLanguage } from '@/lib/locale';
import { type SharedData } from '@/types';
import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';
import { initializeTheme } from './hooks/use-appearance';

declare global {
    const route: typeof routeFn;
}

// The site's name comes from the identity settings (shared with every page), not from the build.
let siteName: string = import.meta.env.VITE_APP_NAME || '';
const nameOf = (props: unknown) => (props as Partial<SharedData>).identity?.name;

createInertiaApp({
    title: (title) => (title && siteName && title !== siteName ? `${title} · ${siteName}` : title || siteName),
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const root = createRoot(el);
        siteName = nameOf(props.initialPage.props) ?? siteName;

        router.on('navigate', (event) => {
            siteName = nameOf(event.detail.page.props) ?? siteName;
            syncDocumentLanguage(event.detail.page.props as unknown as SharedData);
        });

        root.render(<App {...props} />);
    },
    progress: {
        color: 'var(--primary)',
    },
});

// This will set light / dark mode on load...
initializeTheme();
