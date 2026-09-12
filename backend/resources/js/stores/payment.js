import { defineStore } from 'pinia';
import { paymentService } from '../services/paymentService';

export const usePaymentStore = defineStore('payment', {
  state: () => ({ items: [], current: null, loading: false, error: '' }),
  actions: {
    async fetchAll(params) {
      this.loading = true; this.error = '';
      try { const { data } = await paymentService.list(params); this.items = data.data || data; return this.items; }
      catch (e) { this.error = e; throw e; } finally { this.loading = false; }
    },
    async fetchOne(id) { const { data } = await paymentService.show(id); this.current = data; return data; },
    async create(payload) { const { data } = await paymentService.create(payload); return data; },
    async remove(id) { await paymentService.remove(id); this.items = this.items.filter((p) => p.id !== id); },
  },
});