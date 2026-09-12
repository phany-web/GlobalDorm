import { defineStore } from 'pinia';
import { studentService } from '../services/studentService';

export const useStudentStore = defineStore('student', {
  state: () => ({ items: [], current: null, loading: false, error: '' }),
  actions: {
    async fetchAll(params) {
      this.loading = true; this.error = '';
      try { const { data } = await studentService.list(params); this.items = data.data || data; return this.items; }
      catch (e) { this.error = e; throw e; } finally { this.loading = false; }
    },
    async fetchOne(id) {
      this.loading = true;
      try { const { data } = await studentService.show(id); this.current = data; return data; }
      finally { this.loading = false; }
    },
    async create(payload) { const { data } = await studentService.create(payload); return data; },
    async update(id, payload) { const { data } = await studentService.update(id, payload); return data; },
    async remove(id) { await studentService.remove(id); this.items = this.items.filter((s) => s.id !== id); },
  },
});