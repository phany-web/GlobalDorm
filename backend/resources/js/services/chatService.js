import api from './api';

export const chatService = {
  // People you can message, searched by name.
  users: (params) => api.get('/chat/users', { params }),

  conversations: () => api.get('/chat/conversations'),
  start: (data) => api.post('/chat/conversations', data),
  addParticipants: (id, userIds) => api.post('/chat/conversations/' + id + '/participants', { user_ids: userIds }),
  leave: (id) => api.delete('/chat/conversations/' + id + '/leave'),

  messages: (id, params) => api.get('/chat/conversations/' + id + '/messages', { params }),
  // `data` is FormData when a photo or voice note is attached.
  send: (id, data) => api.post('/chat/conversations/' + id + '/messages', data),
  read: (id) => api.post('/chat/conversations/' + id + '/read'),

  unreadCount: () => api.get('/chat/unread-count'),
};

export default chatService;
