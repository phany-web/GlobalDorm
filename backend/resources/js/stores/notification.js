import { defineStore } from 'pinia';
import { notificationService } from '../services/notificationService';

export const useNotificationStore = defineStore('notification', {
  state: () => ({ items: [], unreadCount: 0, loading: false }),
  actions: {
    async fetchAll(params) {
      this.loading = true;
      try { const { data } = await notificationService.list(params); this.items = data.data || data; } finally { this.loading = false; }
    },
    async fetchUnreadCount() {
      try { const { data } = await notificationService.unreadCount(); this.unreadCount = data.unread_count || 0; } catch (e) {}
    },
    async markRead(id) {
      await notificationService.markRead(id);
      const n = this.items.find((x) => x.id === id);
      if (n) n.is_read = true;
      this.unreadCount = Math.max(0, this.unreadCount - 1);
    },
    async markAllRead() {
      await notificationService.markAllRead();
      this.items.forEach((n) => (n.is_read = true));
      this.unreadCount = 0;
    },
  },
});