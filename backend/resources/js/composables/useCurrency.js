import { computed, ref } from 'vue';
import { settingService } from '../services/settingService';
import { DEFAULT_KHR_RATE } from '../utils/constants';
import { setDisplayCurrency, setKhrRate } from '../utils/format';

/**
 * Which currency money is displayed in.
 *
 * Amounts are stored in USD; this only changes how they are rendered.
 * The default comes from the admin "Default Currency" setting
 * (GET /api/app-settings) and each user can override it locally - the choice
 * is remembered in localStorage and applied to every page.
 */

const CURRENCY_KEY = 'dormpay_currency';
const RATE_KEY = 'dormpay_khr_rate';

function readStorage(key, fallback) {
  try {
    return localStorage.getItem(key) || fallback;
  } catch (e) {
    return fallback;
  }
}

function writeStorage(key, value) {
  try {
    localStorage.setItem(key, value);
  } catch (e) {
    /* storage unavailable */
  }
}

export const currency = ref(readStorage(CURRENCY_KEY, 'USD') === 'KHR' ? 'KHR' : 'USD');
export const rate = ref(Number(readStorage(RATE_KEY, DEFAULT_KHR_RATE)) || DEFAULT_KHR_RATE);

function apply() {
  setDisplayCurrency(currency.value);
  setKhrRate(rate.value);
}

export function setCurrency(value) {
  currency.value = value === 'KHR' ? 'KHR' : 'USD';
  writeStorage(CURRENCY_KEY, currency.value);
  apply();
}

export function setRate(value) {
  const parsed = Number(value);
  if (!parsed || parsed <= 0) return;
  rate.value = parsed;
  writeStorage(RATE_KEY, String(parsed));
  apply();
}

export function toggleCurrency() {
  setCurrency(currency.value === 'KHR' ? 'USD' : 'KHR');
}

export const isRiel = computed(() => currency.value === 'KHR');

let loaded = false;

/**
 * Pull the currency + exchange rate from the server once.
 * A currency the user picked locally wins over the server default.
 */
export async function loadCurrency(force = false) {
  if (loaded && !force) return null;
  loaded = true;

  try {
    const { data } = await settingService.appSettings();
    if (!data) return null;

    if (data.khr_exchange_rate) setRate(data.khr_exchange_rate);
    if (data.currency && !readStorage(CURRENCY_KEY, null)) setCurrency(data.currency);

    apply();
    return data;
  } catch (e) {
    return null;
  }
}

/** Re-apply the stored values (used after the settings page saves). */
export function applyCurrency() {
  apply();
}

export function useCurrency() {
  return {
    currency,
    rate,
    isRiel,
    setCurrency,
    setRate,
    toggleCurrency,
    loadCurrency,
    applyCurrency,
  };
}

apply();
