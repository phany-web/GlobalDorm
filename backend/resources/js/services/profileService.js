import api from './api';

export const profileService = {
  // Every authenticated role can edit their own account.
  update: (payload) => api.post('/profile', payload),
  password: (payload) => api.put('/profile/password', payload),
};
export default profileService;
