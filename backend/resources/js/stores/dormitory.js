import { defineStore } from 'pinia';
import { dormitoryService } from '../services/dormitoryService';

export const useDormitoryStore = defineStore('dormitory', {
  state: () => ({ dorms: [], buildings: [], floors: [], rooms: [], beds: [], loading: false, error: '' }),
  actions: {
    async load(key, params) {
      this.loading = true; this.error = '';
      try { const { data } = await dormitoryService[key].list(params); this[key] = data.data || data; return this[key]; }
      catch (e) { this.error = e; throw e; } finally { this.loading = false; }
    },
  },
});