import './bootstrap';
import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import { DesignProvider } from '@/design';

const appName = 'CasaPro OS';

interface InertiaPageModule {
    default: React.ComponentType;
}

createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob<InertiaPageModule>('./Pages/**/*.tsx', { eager: true });
        const page = pages[`./Pages/${name}.tsx`];
        if (!page) {
            throw new Error(`Inertia page not found: ${name}`);
        }
        return page.default;
    },
    setup({ el, App, props }) {
        // Root-level provider so theme/density/text-scale/reduce-motion persist
        // across Inertia visits (B7 request; shells' own wrappers nest harmlessly).
        createRoot(el).render(
            <DesignProvider>
                <App {...props} />
            </DesignProvider>,
        );
    },
    progress: {
        color: '#C9A961',
    },
});
