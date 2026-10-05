import api from './api';

export const paymentService = {
  list: (params) => api.get('/payments', { params }),
  show: (id) => api.get('/payments/' + id),
  create: (data) => api.post('/payments', data),
  update: (id, data) => api.put('/payments/' + id, data),
  remove: (id) => api.delete('/payments/' + id),

  // Bakong (National Bank of Cambodia) KHQR: the office account, the QR built
  // for one bill, and the check that books the payment once it has landed.
  bakongConfig: () => api.get('/bakong/config'),
  khqr: (data) => api.post('/bakong/khqr', data),
  checkKhqr: (data) => api.post('/bakong/check', data),
};
export default paymentService;