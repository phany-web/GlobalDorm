import api from './api';

export const meetingService = {
  list: () => api.get('/meetings'),
  show: (id) => api.get('/meetings/' + id),
  create: (data) => api.post('/meetings', data),
  update: (id, data) => api.put('/meetings/' + id, data),
  remove: (id) => api.delete('/meetings/' + id),

  setStatus: (id, status) => api.put('/meetings/' + id + '/status', { status }),

  // Scanning the session QR code posts its token here.
  checkIn: (token) => api.post('/meetings/check-in', { token }),

  mark: (id, userId, data) => api.put('/meetings/' + id + '/attendance/' + userId, data),
  markAbsent: (id) => api.post('/meetings/' + id + '/mark-absent'),

  // The attendance QR each person carries on their own page, and the staff
  // scan that turns it into a Present row.
  myCode: () => api.get('/meetings/my-code'),
  refreshMyCode: () => api.post('/meetings/my-code/refresh'),

  // meetingId is left out when the code was opened by a phone's own camera
  // app, which carries no meeting context; the API then works out which
  // register is open, or asks.
  scan: (token, meetingId) =>
    api.post('/meetings/scan', meetingId ? { token, meeting_id: meetingId } : { token }),

  // The export needs the auth header, so it is fetched as a blob rather than
  // linked to directly.
  exportFile: (id, format) =>
    api.get('/meetings/' + id + '/export', { params: { format }, responseType: 'blob' }),
};

export default meetingService;
