import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, DefineComponent, Fragment, h } from 'vue';
import PersonalOnboarding from '@/Components/Onboarding/PersonalOnboarding.vue';
import PwaNotice from '@/Components/Pwa/PwaNotice.vue';
import EmailFeedback from '@/Components/Account/EmailFeedback.vue';
import AppToast from '@/Components/AppToast.vue';
import NotificationBanners from '@/Components/Account/NotificationBanners.vue';
import NetworkBanner from '@/Components/State/NetworkBanner.vue';
import SessionExpired from '@/Components/State/SessionExpired.vue';
import SeoHead from '@/Components/SeoHead.vue';
import RealtimeBridge from '@/Components/RealtimeBridge.vue';
import { ZiggyVue } from 'ziggy-js';
import { createPinia } from 'pinia';

// Keep browser branding independent of legacy Laravel environment defaults.
const appName = 'Aadi';

createInertiaApp({
    title: (title) => title && title !== appName ? `${title} — ${appName}` : appName,
    // Keep provider URLs and server props stable while presenting the guided modal.
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name === 'Marketplace/ProviderApply' ? 'Onboarding/ProviderApplication' : name}.vue`,
            import.meta.glob<DefineComponent>('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(Fragment, null, [h(PwaNotice), h(App, props), h(SeoHead), h(RealtimeBridge), h(PersonalOnboarding), h(EmailFeedback), h(AppToast), h(NotificationBanners), h(NetworkBanner), h(SessionExpired)]) })
            .use(plugin)
            .use(ZiggyVue)
            .use(createPinia())
            .mount(el);
    },
    progress: false,
});
