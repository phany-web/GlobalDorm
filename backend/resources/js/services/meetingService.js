import api from './api';

export const meetingService = {
  list: () => api.get('/meetings'),
  show: (id) => api.get('/meetings/' + id),
  create: (data) => api.post('/meetings', data),
  update: (id, data) => api.put('/meetings/' + id, data),
  remove: (id) => api.delete('/meetings/' + id),

  setStatus: (id, status) => api.put('/meetings/' + id + '/status', { status }),

  checkIn: (token) => api.post('/meetings/check-in', { token }),

  mark: (id, userId, data) => api.put('/meetings/' + id + '/attendance/' + userId, data),
  markAbsent: (id) => api.post('/meetings/' + id + '/mark-absent'),

  myCode: () => api.get('/meetings/my-code'),
  refreshMyCode: () => api.post('/meetings/my-code/refresh'),

  scan: (token, meetingId) =>
    api.post('/meetings/scan', meetingId ? { token, meeting_id: meetingId } : { token }),

  exportFile: (id, format) =>
    api.get('/meetings/' + id + '/export', { params: { format }, responseType: 'blob' }),
};

export default meetingService;
