import { defineStore } from 'pinia';
import { ROLES, STORAGE, ADMIN_BASE } from '~/utils/constants';
import { forgetApiAnswers } from '~/composables/useApi';

/*
|--------------------------------------------------------------------------
| Who is signed in
|--------------------------------------------------------------------------
| The API hands out a Sanctum plain-text token. It lives in localStorage, the
| same way the built-in Laravel SPA kept it, so a page reload does not sign
| anybody out. The user next to it is only a cache - `/me` is the truth, and
| it is re-read when the dashboard needs it (see router/index.js).
|
| Every dashboard page reads this store; the pages themselves never touch the
| token.
*/

function storage() {
    if (import.meta.server) return null;
    try {
        return window.localStorage;
    } catch (error) {
        return null;
    }
}

function readToken() {
    return storage()?.getItem(STORAGE.token) || null;
}

/**
 * Read the cached user.
 *
 * `JSON.stringify(undefined)` is `undefined`, and storing that writes the
 * literal string "undefined" - which used to throw on every boot. Anything
 * that will not parse is treated as a signed-out session instead.
 */
function readUser() {
    const store = storage();
    if (!store) return null;

    const raw = store.getItem(STORAGE.user);
    if (!raw || raw === 'undefined' || raw === 'null') return null;

    try {
        const parsed = JSON.parse(raw);
        return parsed && typeof parsed === 'object' ? parsed : null;
    } catch (error) {
        return null;
    }
}

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: null,
        token: null,
        /** True once localStorage has been read - not "signed in". */
        ready: false,
        loading: false,
    }),

    getters: {
        isAuthenticated: (state) => Boolean(state.token),
        role: (state) => state.user?.role ?? null,
        isSuperAdmin: (state) => state.user?.role === ROLES.SUPER_ADMIN,
        isAdmin: (state) => state.user?.role === ROLES.ADMIN || state.user?.role === ROLES.SUPER_ADMIN,
        isLeader: (state) => state.user?.role === ROLES.LEADER,
        isStudent: (state) => state.user?.role === ROLES.STUDENT,
        /** The office: a super admin, an admin or a leader. */
        isStaff: (state) =>
            state.user?.role === ROLES.SUPER_ADMIN ||
            state.user?.role === ROLES.ADMIN ||
            state.user?.role === ROLES.LEADER,
        /** The student record that rides along with a student's account. */
        studentProfile: (state) => state.user?.student ?? null,
        /** The floors a leader is responsible for. */
        leaderFloors: (state) => state.user?.floors ?? [],
        displayName: (state) => state.user?.name ?? '',
        /** The whole dashboard is one page tree; the role decides what is in it. */
        homeRoute: () => ADMIN_BASE,
    },

    actions: {
        /** Read localStorage once, at start-up. */
        hydrate() {
            if (this.ready) return;
            if (import.meta.server) {
                this.ready = true;
                return;
            }

            this.token = readToken();
            this.user = this.token ? readUser() : null;
            this.ready = true;
        },

        setAuth(token, user) {
            if (!token || !user) return;

            this.token = token;
            this.user = user;

            const store = storage();
            store?.setItem(STORAGE.token, token);
            store?.setItem(STORAGE.user, JSON.stringify(user));
        },

        /** Replace the cached account after a profile update. */
        setUser(user) {
            if (!user) return;
            this.user = user;
            storage()?.setItem(STORAGE.user, JSON.stringify(user));
        },

        /**
         * Sign in. The API answers with `{ token, user }`, or 403 when the
         * account is still waiting for the dorm office (that message is worth
         * showing as it is, so the error travels on).
         */
        async login(email, password) {
            this.loading = true;
            try {
                const data = await useApi().post('/login', { email, password });

                if (!data?.token || !data?.user) {
                    throw new Error('The sign-in endpoint answered without a token.');
                }

                this.setAuth(data.token, data.user);
                return data.user;
            } finally {
                this.loading = false;
            }
        },

        /** Re-read the account from the API (`/me`). */
        async fetchMe() {
            const data = await useApi().get('/me');

            if (!data?.user) {
                throw new Error('The /me endpoint answered without a user.');
            }

            this.setUser(data.user);
            return data.user;
        },

        /** Forget everything. Used by logout and by an expired session. */
        clear() {
            this.token = null;
            this.user = null;

            // Whatever the API remembered was answered to the person who just
            // left; the next one must not read it.
            forgetApiAnswers();

            const store = storage();
            store?.removeItem(STORAGE.token);
            store?.removeItem(STORAGE.user);
        },

        /**
         * Sign out. The token is revoked on the server first; if that request
         * fails (already expired, no network) the local session still goes.
         */
        async logout() {
            try {
                await useApi().post('/logout');
            } catch (error) {
                /* the token is going anyway */
            } finally {
                this.clear();
            }
        },
    },
});
