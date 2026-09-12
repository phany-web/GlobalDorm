import api from './api';

export const maintenanceService = {
  list: (params) => api.get('/maintenance', { params }),
  show: (id) => api.get('/maintenance/' + id),
  create: (data) => api.post('/maintenance', data),
  update: (id, data) => api.put('/maintenance/' + id, data),
  remove: (id) => api.delete('/maintenance/' + id),
};
export default maintenanceService;