import { DEFAULT_KHR_RATE } from './constants';

let khrRate = DEFAULT_KHR_RATE;
export function setKhrRate(rate) { khrRate = Number(rate) || DEFAULT_KHR_RATE; }
export function usdToKhr(usd) { return Math.round((parseFloat(usd) || 0) * khrRate); }
export function formatMoney(amount, currency = 'USD') {
  const v = parseFloat(amount);
  if (amount === null || amount === undefined || isNaN(v)) return currency === 'KHR' ? '0 KHR' : '$0.00';
  if (currency === 'KHR') return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(v) + ' KHR';
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(v);
}
export function formatDual(usd) { return { usd: formatMoney(usd, 'USD'), khr: formatMoney(usdToKhr(usd), 'KHR') }; }
export function formatDate(d) { return d ? new Date(d).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : '-'; }
export function formatDateTime(d) { return d ? new Date(d).toLocaleString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-'; }
export function timeAgo(d) {
  if (!d) return '';
  const s = Math.floor((new Date() - new Date(d)) / 1000);
  let i = Math.floor(s / 31536000); if (i > 0) return i + 'y ago';
  i = Math.floor(s / 2592000); if (i > 0) return i + 'mo ago';
  i = Math.floor(s / 86400); if (i > 0) return i + 'd ago';
  i = Math.floor(s / 3600); if (i > 0) return i + 'h ago';
  i = Math.floor(s / 60); if (i > 0) return i + 'm ago';
  return 'just now';
}
export function greeting() { const h = new Date().getHours(); return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening'; }
export function initials(name) { return name ? name.split(' ').map(p => p[0]).slice(0, 2).join('').toUpperCase() : '?'; }
export function capitalize(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }