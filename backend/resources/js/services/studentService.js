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
};
export default studentService;