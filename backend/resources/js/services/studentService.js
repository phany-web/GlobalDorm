import api from './api';

const crud = (base) => ({
  list: (params) => api.get(base, { params }),
  show: (id) => api.get(base + '/' + id),
  create: (data) => api.post(base, data),
  update: (id, data) => api.put(base + '/' + id, data),
  remove: (id) => api.delete(base + '/' + id),
});

export const studentService = {
  ...crud('/students'),
  // Admin approval queue for self-registered students.
  pending: () => api.get('/students/pending'),
  approve: (id) => api.put('/students/' + id + '/approve'),
  reject: (id) => api.put('/students/' + id + '/reject'),
  // The standing discount of one student, and the bill it would change.
  discount: (id, params) => api.get('/students/' + id + '/discount', { params }),
  saveDiscount: (id, data) => api.put('/students/' + id + '/discount', data),
  // The whole register as one spreadsheet. `lang` picks the column headings.
  exportExcel: (params) => api.get('/students/export', { params, responseType: 'blob' }),
};
export default studentService;