import { ref } from 'vue';
import { DEFAULT_KHR_RATE } from './constants';

/* ---------------------------------------------------------------------------
   Currency
   ---------------------------------------------------------------------------
   Every amount in the database is stored in USD. The app can display them in
   USD ($) or KHR (riel).

   These are Vue refs on purpose: formatMoney() is called straight from
   templates, so reading `displayCurrencyRef.value` registers a dependency and
   every page re-renders the moment the currency is switched.
--------------------------------------------------------------------------- */

export const khrRateRef = ref(DEFAULT_KHR_RATE);
export const displayCurrencyRef = ref('USD');

export function setKhrRate(rate) {
  khrRateRef.value = Number(rate) || DEFAULT_KHR_RATE;
}

export function getKhrRate() {
  return khrRateRef.value;
}

export function setDisplayCurrency(currency) {
  displayCurrencyRef.value = currency === 'KHR' ? 'KHR' : 'USD';
}

export function getDisplayCurrency() {
  return displayCurrencyRef.value;
}

export function usdToKhr(usd) {
  return Math.round((parseFloat(usd) || 0) * khrRateRef.value);
}

export function khrToUsd(khr) {
  return (parseFloat(khr) || 0) / (khrRateRef.value || DEFAULT_KHR_RATE);
}

/**
 * Format a monetary value.
 *
 *   formatMoney(x)          x is USD, rendered in the CURRENT display currency
 *   formatMoney(x, 'USD')   x is already USD - force USD output
 *   formatMoney(x, 'KHR')   x is already KHR - force KHR output
 *
 * Passing a currency explicitly never converts, which keeps existing calls
 * such as formatMoney(usdToKhr(amount), 'KHR') correct.
 */
export function formatMoney(amount, currency) {
  const target = currency === 'USD' || currency === 'KHR' ? currency : displayCurrencyRef.value;

  if (target === 'KHR') {
    const khr = currency === 'KHR' ? parseFloat(amount) : usdToKhr(amount);
    if (amount === null || amount === undefined || Number.isNaN(khr)) return '0 ៛';
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(khr) + ' ៛';
  }

  const value = parseFloat(amount);
  if (amount === null || amount === undefined || Number.isNaN(value)) return '$0.00';
  return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value);
}

/** Convert a USD amount and format it in the requested currency. */
export function formatIn(usd, currency) {
  return currency === 'KHR' ? formatMoney(usdToKhr(usd), 'KHR') : formatMoney(usd, 'USD');
}

/**
 * The counterpart of the current display currency (USD <-> KHR).
 * Handy for the small "also equals ..." line under a balance.
 */
export function formatAlternate(usd) {
  return displayCurrencyRef.value === 'KHR'
    ? formatMoney(usd, 'USD')
    : formatMoney(usdToKhr(usd), 'KHR');
}

/** Both currencies at once. */
export function formatDual(usd) {
  return { usd: formatMoney(usd, 'USD'), khr: formatMoney(usdToKhr(usd), 'KHR') };
}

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