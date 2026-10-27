<template>
    <button type="button" class="btn btn-secondary w-full" :disabled="disabled || busy" @click="start">
        <Loader2 v-if="busy" class="h-4.5 w-4.5 animate-spin" />
        <svg v-else class="h-4.5 w-4.5" viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v8.51h12.69c-.58 2.9-2.2 5.36-4.67 7.01l7.76 6.02C43.94 37.13 46.98 31.36 46.98 24.55z" />
            <path fill="#FBBC05" d="M10.53 28.59A14.5 14.5 0 0 1 9.77 24c0-1.6.28-3.14.76-4.59l-7.98-6.19A23.94 23.94 0 0 0 0 24c0 3.88.93 7.54 2.56 10.78l7.97-6.19z" />
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.76-6.02c-2.15 1.45-4.92 2.3-8.13 2.3-6.26 0-11.57-4.22-13.47-9.88l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
        </svg>

        <span>{{ busy ? 'Talking to Google…' : label }}</span>
    </button>
</template>

<script setup>
import { ref } from 'vue';
import { Loader2 } from '@lucide/vue';
import { ADMIN_BASE } from '~/utils/constants';

/*
| "Continue with Google".
|
| The API runs the OAuth 2.0 flow itself (see backend GoogleAuthController):
| this button is a full page navigation to GET /api/auth/google/redirect, and
| Google's answer comes back to the front-end at /auth/google/callback, which
| picks the token up out of the query string.
|
| Google is only offered when the API says the client id and secret are
| configured, so a visitor is never sent into a redirect that cannot work.
*/
const props = defineProps({
    label: { type: String, default: 'Continue with Google' },
    /**
     * Where to land after signing in. The dashboard's own address unless a page
     * says otherwise - it is handed to the API and comes back on the callback
     * (see pages/auth/google/callback.vue), which checks it is a dashboard path.
     */
    next: { type: String, default: ADMIN_BASE },
});

const { baseURL } = useApi();
const { error } = useToast();

const busy = ref(false);
const disabled = ref(false);

// Ask the API whether Google sign-in is configured, once, in the background.
// The answer is a switch on the server, not something personal: five minutes of
// memory means signing in and out, or moving between the two pages the button is
// on, does not ask again.
onMounted(async () => {
    try {
        const status = await useApi().get('/auth/google/status', { cacheFor: 300000 });
        if (!status?.enabled) {
            disabled.value = true;
            if (status?.message) error('Google sign-in is off', status.message, { timeout: 0 });
        }
    } catch (e) {
        disabled.value = true;
    }
});

function start() {
    busy.value = true;

    const root = String(props.next || ADMIN_BASE);
    const url = `${baseURL}/auth/google/redirect?intent=login&next=${encodeURIComponent(root)}`;

    // A full navigation: the API answers with a 302 to Google.
    window.location.href = url;
}
</script>
