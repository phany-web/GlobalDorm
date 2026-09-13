import axios from 'axios';

const api = axios.create({
  baseURL: '/api',
  headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('dormpay_token');
  if (token) config.headers.Authorization = 'Bearer ' + token;
  return config;
});

api.interceptors.response.use(
  (res) => {
    // An HTML body with a 2xx status (a server error page, or a PHP notice
    // prepended to the JSON) must never reach callers that expect an object.
    const contentType = (res.headers && res.headers['content-type']) || '';
    if (typeof res.data === 'string' && contentType.includes('text/html')) {
      return Promise.reject(new Error('The server returned HTML instead of JSON.'));
    }
    return res;
  },
  (error) => {
    if (error.response && error.response.status === 401) {
      localStorage.removeItem('dormpay_token');
      localStorage.removeItem('dormpay_user');
      localStorage.removeItem('dormpay_role');
      if (!window.location.pathname.startsWith('/login')) window.location.href = '/login';
    }
    return Promise.reject(error);
  }
);

export function apiError(error, fallback = 'Something went wrong. Please try again.') {
  const data = error && error.response ? error.response.data : null;
  if (data && data.errors) { const first = Object.values(data.errors)[0]; return Array.isArray(first) ? first[0] : first; }
  return (data && data.message) || (error && error.message) || fallback;
}

export default api;