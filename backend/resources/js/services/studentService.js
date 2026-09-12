import api from './api';

const crud = (base) => ({
  list: (params) => api.get(base, { params }),
  show: (id) => api.get(base + '/' + id),
  create: (data) => api.post(base, data),
  update: (id, data) => api.put(base + '/' + id, data),
  remove: (id) => api.delete(base + '/' + id),
});

export const studentService = crud('/students');
export default studentService;