import { defineStore } from 'pinia';
import { authService } from '../services/authService';

const USER_KEY = 'dormpay_user';
const TOKEN_KEY = 'dormpay_token';
const ROLE_KEY = 'dormpay_role';

/** Drop every cached credential. */
function clearSession() {
  try {
    localStorage.removeItem(USER_KEY);
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(ROLE_KEY);
  } catch (e) {
    /* storage unavailable */
  }
}

/**
 * Read the cached user safely.
 *
 * `JSON.stringify(undefined)` returns `undefined`, and
 * `localStorage.setItem(key, undefined)` stores the literal string
 * "undefined", which used to crash JSON.parse on every boot. Anything that
 * cannot be parsed is treated as a signed-out session instead.
 */
function readUser() {
  let raw = null;
  try {
    raw = localStorage.getItem(USER_KEY);
  } catch (e) {
    return null;
  }

  if (raw === null || raw === '' || raw === 'undefined' || raw === 'null') {
    if (raw) clearSession();
    return null;
  }

  try {
    const parsed = JSON.parse(raw);
    if (!parsed || typeof parsed !== 'object') {
      clearSession();
      return null;
    }
    return parsed;
  } catch (e) {
    clearSession();
    return null;
  }
}

/** Persist a user, ignoring anything that is not a real object. */
function writeUser(user) {
  if (!user || typeof user !== 'object') {
    clearSession();
    return;
  }
  try {
    localStorage.setItem(USER_KEY, JSON.stringify(user));
    localStorage.setItem(ROLE_KEY, user.role || '');
  } catch (e) {
    /* storage unavailable */
  }
}

function readToken() {
  try {
    return localStorage.getItem(TOKEN_KEY) || null;
  } catch (e) {
    return null;
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: readUser(),
    token: readToken(),
    loading: false,
  }),
  getters: {
    isAuthenticated: (s) => !!s.token,
    role: (s) => (s.user ? s.user.role : null),
    isAdmin: (s) => s.user && s.user.role === 'admin',
    isLeader: (s) => s.user && s.user.role === 'leader',
    isStudent: (s) => s.user && s.user.role === 'student',
    homeRoute: (s) => (s.user && s.user.role === 'admin' ? '/admin/dashboard' : s.user && s.user.role === 'leader' ? '/leader/dashboard' : '/student/dashboard'),
  },
  actions: {
    setAuth(token, user) {
      if (!token || !user) return;
      this.token = token;
      this.user = user;
      try {
        localStorage.setItem(TOKEN_KEY, token);
      } catch (e) {
        /* storage unavailable */
      }
      writeUser(user);
    },
    /** Replace the cached user (e.g. after a profile update). */
    setUser(user) {
      if (!user) return;
      this.user = user;
      writeUser(user);
    },
    async login(email, password) {
      this.loading = true;
      try {
        const { data } = await authService.login({ email, password });
        if (!data || !data.token || !data.user) {
          throw new Error('Unexpected response from the login endpoint.');
        }
        this.setAuth(data.token, data.user);
        return data.user;
      } finally {
        this.loading = false;
      }
    },
    async register(payload) {
      this.loading = true;
      try {
        const { data } = await authService.register(payload);
        // Self-registered students are NOT signed in straight away: an admin
        // has to confirm the account first.
        if (data && (data.pending || !data.token)) {
          return { pending: true, user: data.user, message: data.message };
        }
        if (!data || !data.user) {
          throw new Error('Unexpected response from the register endpoint.');
        }
        this.setAuth(data.token, data.user);
        return { pending: false, user: data.user };
      } finally {
        this.loading = false;
      }
    },
    async loginWithToken(token) {
      this.loading = true;
      try {
        // The interceptor reads the token from localStorage, so store it first.
        try {
          localStorage.setItem(TOKEN_KEY, token);
        } catch (e) {
          /* storage unavailable */
        }
        const { data } = await authService.me();
        if (!data || !data.user) {
          throw new Error('Unexpected response from the /me endpoint.');
        }
        this.setAuth(token, data.user);
        return data.user;
      } catch (e) {
        clearSession();
        throw e;
      } finally {
        this.loading = false;
      }
    },
    async fetchMe() {
      const { data } = await authService.me();
      if (!data || !data.user) {
        throw new Error('Unexpected response from the /me endpoint.');
      }
      this.setUser(data.user);
      return data.user;
    },
    async logout() {
      try { await authService.logout(); } catch (e) {}
      this.token = null;
      this.user = null;
      clearSession();
    },
  },
});