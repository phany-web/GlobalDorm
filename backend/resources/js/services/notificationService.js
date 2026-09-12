import api from './api';

export const notificationService = {
  list: (params) => api.get('/notifications', { params }),
  unreadCount: () => api.get('/notifications/unread-count'),
  markRead: (id) => api.put('/notifications/' + id + '/read'),
  markAllRead: () => api.post('/notifications/read-all'),
};
export default notificationService;