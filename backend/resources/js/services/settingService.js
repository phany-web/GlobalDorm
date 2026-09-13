import api from './api';

export const settingService = {
  list: (params) => api.get('/settings', { params }),
  // Currency / exchange rate / language - readable by every role
  appSettings: () => api.get('/app-settings'),
  create: (data) => api.post('/settings', data),
  update: (id, data) => api.put('/settings/' + id, data),
  remove: (id) => api.delete('/settings/' + id),
};
export default settingService;