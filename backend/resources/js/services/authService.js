import api from './api';

export const authService = {
  login: (payload) => api.post('/login', payload),
  register: (payload) => api.post('/register', payload),
  logout: () => api.post('/logout'),
  me: () => api.get('/me'),
  // "Continue with Google" - is the OAuth client configured on the server?
  googleStatus: () => api.get('/auth/google/status'),
  // Full-page URL that starts the OAuth dance (the backend owns the flow).
  googleRedirectUrl: (intent = 'login') => '/api/auth/google/redirect?intent=' + encodeURIComponent(intent),
  leaders: {
    list: (params) => api.get('/leaders', { params }),
    show: (id) => api.get('/leaders/' + id),
    create: (data) => api.post('/leaders', data),
    update: (id, data) => api.put('/leaders/' + id, data),
    remove: (id) => api.delete('/leaders/' + id),
  },
};
export default authService;