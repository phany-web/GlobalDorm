import { STORAGE, isAdminPath } from '~/utils/constants';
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

/*
|--------------------------------------------------------------------------
| One answer per question
|--------------------------------------------------------------------------
| Nothing new is learned by asking the same thing twice, and the dashboard
| used to ask: two components mounting together both wanted `/app-settings`, a
| page remounted by a route change asked again while its first request was
| still in the air, and a tab was filled in before anybody clicked it.
|
|   - an identical GET that is already in flight is joined, not repeated;
|   - a GET that asked for `cacheFor` is answered from memory for that long.
|     Only things that do not change per visitor should ask for it (the dorm's
|     settings, whether Google sign-in is switched on);
|   - anything that writes forgets what was remembered, so a save is never
|     followed by a stale read;
|   - the bearer token is part of the key, so signing out and in as somebody
|     else never reads the previous person's answer.
|
| See scripts/check-api-cache.mjs for the checks that keep this honest.
*/
const inFlight = new Map(); // 'token /bills?page=1' -> Promise
const remembered = new Map(); // 'token /app-settings' -> { at, value }

/** Bumped by every write, so an answer that was already on its way is not remembered. */
let generation = 0;

function answerKey(path, query, token) {
    const pairs = Object.keys(query || {})
        .filter((key) => query[key] !== undefined && query[key] !== null)
        .sort()
        .map((key) => `${key}=${JSON.stringify(query[key])}`);

    return `${token || 'anonymous'} ${path}${pairs.length ? `?${pairs.join('&')}` : ''}`;
}

/** A caller is free to change what it was given; what is kept must not move. */
function copyOf(value) {
    if (value === null || typeof value !== 'object') return value;

    try {
        return structuredClone(value);
    } catch (error) {
        return value;
    }
}

/** Forget everything remembered - mainly for signing out. */
export function forgetApiAnswers() {
    generation += 1;
    inFlight.clear();
    remembered.clear();
}

export function useApi() {
    const config = useRuntimeConfig();
    const baseURL = config.public.apiBase;

    /**
     * One request. `path` is written from the API root: '/bills', not '/api/bills'.
     */
    async function request(path, options = {}) {
        const { method = 'GET', body, query, headers, responseType, cache, cacheFor = 0 } = options;
        const token = authToken();
        const read = String(method).toUpperCase() === 'GET' && !body;
        const key = read ? answerKey(path, query, token) : null;

        if (read) {
            const known = remembered.get(key);
            if (cacheFor > 0 && known && Date.now() - known.at < cacheFor) {
                return copyOf(known.value);
            }

            // Somebody is already asking this exact question: wait for their answer.
            if (inFlight.has(key)) return inFlight.get(key);
        } else {
            forgetApiAnswers();
        }

        const bornAt = generation;
        const send = (async () => {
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
        })();

        if (read) {
            inFlight.set(key, send);

            send.then(
                (value) => {
                    inFlight.delete(key);

                    if (cacheFor > 0 && bornAt === generation) {
                        remembered.set(key, { at: Date.now(), value: copyOf(value) });
                    }
                },
                () => inFlight.delete(key),
            );
        }

        return send;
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
            if (isAdminPath(path)) {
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
