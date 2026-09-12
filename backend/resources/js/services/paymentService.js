import api from './api';

export const paymentService = {
  list: (params) => api.get('/payments', { params }),
  show: (id) => api.get('/payments/' + id),
  create: (data) => api.post('/payments', data),
  update: (id, data) => api.put('/payments/' + id, data),
  remove: (id) => api.delete('/payments/' + id),
};
export default paymentService;