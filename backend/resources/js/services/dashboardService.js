import api from './api';

export const dashboardService = {
  admin: () => api.get('/dashboard/admin'),
  leader: () => api.get('/dashboard/leader'),
  student: () => api.get('/dashboard/student'),
};
export default dashboardService;