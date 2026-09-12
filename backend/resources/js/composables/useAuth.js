import { computed } from 'vue';
import { useAuthStore } from '../stores/auth';

export function useAuth() {
  const store = useAuthStore();
  return {
    store,
    user: computed(() => store.user),
    role: computed(() => store.role),
    isAuthenticated: computed(() => store.isAuthenticated),
    isAdmin: computed(() => store.isAdmin),
    isLeader: computed(() => store.isLeader),
    isStudent: computed(() => store.isStudent),
    login: (e, p) => store.login(e, p),
    register: (payload) => store.register(payload),
    logout: () => store.logout(),
    fetchMe: () => store.fetchMe(),
  };
}