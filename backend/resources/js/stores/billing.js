import { defineStore } from 'pinia';
import { billingService } from '../services/billingService';

export const useBillingStore = defineStore('billing', {
  state: () => ({ items: [], current: null, loading: false, error: '' }),
  actions: {
    async fetchAll(params) {
      this.loading = true; this.error = '';
      try { const { data } = await billingService.list(params); this.items = data.data || data; return this.items; }
      catch (e) { this.error = e; throw e; } finally { this.loading = false; }
    },
    async fetchOne(id) { const { data } = await billingService.show(id); this.current = data; return data; },
    async create(payload) { const { data } = await billingService.create(payload); return data; },
    async update(id, payload) { const { data } = await billingService.update(id, payload); return data; },
    async remove(id) { await billingService.remove(id); this.items = this.items.filter((b) => b.id !== id); },
  },
});