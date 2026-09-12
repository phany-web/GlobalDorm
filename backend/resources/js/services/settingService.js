import api from './api';

export const settingService = {
  list: (params) => api.get('/settings', { params }),
  create: (data) => api.post('/settings', data),
  update: (id, data) => api.put('/settings/' + id, data),
  remove: (id) => api.delete('/settings/' + id),
};
export default settingService;