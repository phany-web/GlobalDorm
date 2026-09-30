import api from './api';

export const billingService = {
  list: (params) => api.get('/bills', { params }),
  show: (id) => api.get('/bills/' + id),
  create: (data) => api.post('/bills', data),
  update: (id, data) => api.put('/bills/' + id, data),
  remove: (id) => api.delete('/bills/' + id),
  // Occupied rooms + the saved price list, used to preview a month before the
  // bills are generated.
  roomSummary: (params) => api.get('/bills/room-summary', { params }),
  generate: (data) => api.post('/bills/generate', data),
  // The room-wide discount (one month only, every student in the room).
  roomDiscount: (roomId, params) => api.get('/rooms/' + roomId + '/discount', { params }),
  saveRoomDiscount: (roomId, data) => api.put('/rooms/' + roomId + '/discount', data),
};
export default billingService;