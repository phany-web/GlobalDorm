import './composables/useNuxtCompat';
import { setCompatRouter } from './composables/useNuxtCompat';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import router from './router';
import App from './App.vue';
import { NuxtLink, NuxtPage, NuxtLayout, NuxtLoadingIndicator } from './nuxt-compat';
import { useAuthStore } from './stores/auth';
import { useNotificationsStore } from './stores/notifications';
import { useSettings } from './composables/useSettings';
import { useTheme } from './composables/useTheme';
import { useLocale } from './composables/useLocale';
import { installDomTranslation } from './i18n/domTranslate';

setCompatRouter(router);

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

// Register Nuxt compatibility components globally
app.component('NuxtLink', NuxtLink);
app.component('NuxtPage', NuxtPage);
app.component('NuxtLayout', NuxtLayout);
app.component('NuxtLoadingIndicator', NuxtLoadingIndicator);

// Start-up initialization
const auth = useAuthStore();
auth.hydrate();

useSettings().restoreCurrency();
useTheme().watchSystem();
useLocale().apply();

if (auth.isAuthenticated) {
    const settings = useSettings();
    const notifications = useNotificationsStore();
    settings.load();
    notifications.refreshCount();
    notifications.startPolling();
}

app.mount('#app');

// Khmer for the copy written straight into templates - see i18n/domTranslate.js.
installDomTranslation(useLocale().locale);
