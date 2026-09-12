import api from './api';

export const documentService = {
  list: (params) => api.get('/documents', { params }),
  show: (id) => api.get('/documents/' + id),
  create: (data) => api.post('/documents', data),
  update: (id, data) => api.put('/documents/' + id, data),
  remove: (id) => api.delete('/documents/' + id),
  downloadUrl: (id) => '/api/documents/' + id + '/download',
};
export default documentService;