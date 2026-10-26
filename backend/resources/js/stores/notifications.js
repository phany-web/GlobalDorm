import { defineStore } from 'pinia';

/*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
| The bell in the top bar needs a number before anybody opens the page, so the
| unread count is read on its own (GET /notifications/unread-count) and the
| list only when the page is opened.
|
| The API has no websocket, so the count is refreshed on a slow timer and
| after anything that is known to create a notification (a payment, a
| maintenance update).
*/
const POLL_MS = 120000;

export const useNotificationsStore = defineStore('notifications', {
    state: () => ({
        items: [],
        unread: 0,
        filter: 'all',
        loaded: false,
        loading: false,
        timer: null,
    }),

    getters: {
        hasUnread: (state) => state.unread > 0,
        /** '99+' rather than a four-digit badge. */
        unreadLabel: (state) => (state.unread > 99 ? '99+' : String(state.unread)),
        unreadItems: (state) => state.items.filter((item) => !item.is_read),
    },

    actions: {
        /** Just the number, for the bell. */
        async refreshCount() {
            if (!import.meta.client) return;

            try {
                const data = await useApi().get('/notifications/unread-count');
                this.unread = Number(data?.unread_count ?? 0);
            } catch (error) {
                // A bell that cannot be filled in is not worth an error on
                // screen; the page itself reports its own failures.
            }
        },

        /**
         * The list. `filter` is all | unread | read, exactly what the API
         * expects.
         */
        async load(filter = this.filter) {
            this.loading = true;
            this.filter = filter;

            try {
                const rows = await useApi().get('/notifications', {
                    query: { filter, per_page: 200 },
                });

                this.items = Array.isArray(rows) ? rows : [];
                this.unread = this.items.filter((item) => !item.is_read).length;
                this.loaded = true;

                return this.items;
            } finally {
                this.loading = false;
            }
        },

        async markRead(notification) {
            if (notification.is_read) return;

            await useApi().put(`/notifications/${notification.id}/read`);

            const row = this.items.find((item) => item.id === notification.id);
            if (row) row.is_read = true;
            this.unread = Math.max(0, this.unread - 1);
        },

        async markAllRead() {
            await useApi().post('/notifications/read-all');

            this.items.forEach((item) => {
                item.is_read = true;
            });
            this.unread = 0;
        },

        /** Ask for the count again every couple of minutes, while a page is open. */
        startPolling() {
            if (!import.meta.client || this.timer) return;

            this.timer = setInterval(() => this.refreshCount(), POLL_MS);
        },

        stopPolling() {
            if (this.timer) clearInterval(this.timer);
            this.timer = null;
        },
    },
});
