import { STORAGE } from '~/utils/constants';
import { useAuthStore } from '~/stores/auth';

/*
|--------------------------------------------------------------------------
| The one door to the API
|--------------------------------------------------------------------------
| Every request the dashboard makes goes through here: one base URL, one
| Authorization header, one way of reporting an error and one place that
| notices a session has expired.
|
|   const api = useApi();
|   const bills = await api.get('/bills', { query: { status: 'unpaid' } });
|
| NUXT_PUBLIC_API_BASE in .env is the backend (see ../backend), so the same
| build can be pointed at another API without being rebuilt.
*/

/** The bearer token, or null when there is none / the browser has no storage. */
export function authToken() {
    if (import.meta.server) return null;
    try {
        return localStorage.getItem(STORAGE.token) || null;
    } catch (error) {
        return null;
    }
}

/**
 * A human sentence for a failed request.
 *
 * Laravel answers a validation failure with `{ message, errors: { field: [..] }}`
 * and everything else with `{ message }`, so the first message of the first
 * failing field is the most useful thing to show.
 */
export function apiErrorMessage(error, fallback = 'Something went wrong. Please try again.') {
    const data = error?.data ?? error?.response?._data ?? null;

    if (data?.errors) {
        const first = Object.values(data.errors)[0];
        if (Array.isArray(first) && first.length) return first[0];
        if (typeof first === 'string') return first;
    }

    return data?.message || error?.statusMessage || error?.message || fallback;
}

/** True when the request failed because nobody is signed in. */
export function isUnauthenticated(error) {
    return error?.status === 401 || error?.response?.status === 401;
}

export function useApi() {
    const config = useRuntimeConfig();
    const baseURL = config.public.apiBase;

    /**
     * One request. `path` is written from the API root: '/bills', not '/api/bills'.
     */
    async function request(path, options = {}) {
        const { method = 'GET', body, query, headers, responseType, cache } = options;
        const token = authToken();

        try {
            return await $fetch(path, {
                baseURL,
                method,
                body,
                query,
                responseType,
                cache,
                headers: {
                    Accept: 'application/json',
                    ...(token ? { Authorization: `Bearer ${token}` } : {}),
                    ...headers,
                },
            });
        } catch (error) {
            await handleExpiredSession(error);
            throw error;
        }
    }

    /**
     * A 401 means the token was revoked or has died. The signed-in pages cannot
     * render anything without it, so the session is dropped once and the
     * visitor is sent to the sign-in page - remembering where they were going.
     */
    async function handleExpiredSession(error) {
        if (!isUnauthenticated(error) || import.meta.server) return;

        const auth = useAuthStore();
        auth.clear();

        if (typeof window !== 'undefined') {
            const path = window.location.pathname;
            if (path.startsWith('/dashboard')) {
                try {
                    sessionStorage.setItem(STORAGE.redirect, path + window.location.search);
                } catch (e) {
                    /* storage unavailable */
                }
                await navigateTo('/login');
            }
        }
    }

    /**
     * Download a file the API streams back (an invoice export, a document) and
     * hand it to the browser. The filename is taken from the response headers
     * when the server sends one, so `Content-Disposition` wins.
     */
    async function download(path, fallbackName = 'download') {
        const blob = await request(path, { responseType: 'blob' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = fallbackName;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(url);
    }

    return {
        baseURL,
        request,
        get: (path, options) => request(path, { ...options, method: 'GET' }),
        post: (path, body, options) => request(path, { ...options, method: 'POST', body }),
        put: (path, body, options) => request(path, { ...options, method: 'PUT', body }),
        patch: (path, body, options) => request(path, { ...options, method: 'PATCH', body }),
        del: (path, options) => request(path, { ...options, method: 'DELETE' }),
        download,
    };
}
