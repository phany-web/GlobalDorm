import { defineStore } from 'pinia';
import { authService } from '../services/authService';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: JSON.parse(localStorage.getItem('dormpay_user') || 'null'),
    token: localStorage.getItem('dormpay_token') || null,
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
      this.token = token;
      this.user = user;
      localStorage.setItem('dormpay_token', token);
      localStorage.setItem('dormpay_user', JSON.stringify(user));
      localStorage.setItem('dormpay_role', user.role);
    },
    /** Replace the cached user (e.g. after a profile update). */
    setUser(user) {
      this.user = user;
      localStorage.setItem('dormpay_user', JSON.stringify(user));
      localStorage.setItem('dormpay_role', user.role);
    },
    async login(email, password) {
      this.loading = true;
      try {
        const { data } = await authService.login({ email, password });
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
        if (data.pending || !data.token) {
          return { pending: true, user: data.user, message: data.message };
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
        localStorage.setItem('dormpay_token', token);
        const { data } = await authService.me();
        this.setAuth(token, data.user);
        return data.user;
      } catch (e) {
        localStorage.removeItem('dormpay_token');
        throw e;
      } finally {
        this.loading = false;
      }
    },
    async fetchMe() {
      const { data } = await authService.me();
      this.user = data.user;
      localStorage.setItem('dormpay_user', JSON.stringify(data.user));
      localStorage.setItem('dormpay_role', data.user.role);
      return data.user;
    },
    async logout() {
      try { await authService.logout(); } catch (e) {}
      this.token = null;
      this.user = null;
      localStorage.removeItem('dormpay_token');
      localStorage.removeItem('dormpay_user');
      localStorage.removeItem('dormpay_role');
    },
  },
});