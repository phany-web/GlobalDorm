import api from './api';

export const billingService = {
  list: (params) => api.get('/bills', { params }),
  show: (id) => api.get('/bills/' + id),
  create: (data) => api.post('/bills', data),
  update: (id, data) => api.put('/bills/' + id, data),
  remove: (id) => api.delete('/bills/' + id),
};
export default billingService;