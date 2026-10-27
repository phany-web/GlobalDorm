import { BASE_CURRENCY, DEFAULT_KHR_RATE, STORAGE } from '~/utils/constants';

/*
|--------------------------------------------------------------------------
| The dorm's own settings
|--------------------------------------------------------------------------
| `GET /api/app-settings` - which currency money is shown in, the riel rate,
| the dorm's name. Every authenticated role may read it, and it is the first
| thing the dashboard asks for, because the numbers on the page depend on it.
|
| The visitor's own choice (View in USD / View in KHR) is remembered in
| localStorage and wins over the server default - it is a preference, not a
| setting.
*/
const DEFAULTS = {
    currency: BASE_CURRENCY,
    khr_exchange_rate: DEFAULT_KHR_RATE,
    dorm_name: 'GSCDorm Student Housing',
    language: 'en',
};

export function useSettings() {
    const config = useRuntimeConfig();

    const settings = useState('dormpay-app-settings', () => ({ ...DEFAULTS }));
    const displayCurrency = useState('dormpay-display-currency', () => BASE_CURRENCY);
    const loaded = useState('dormpay-settings-loaded', () => false);

    /** The rate is a setting; fall back to 4100 rather than divide by zero. */
    const khrRate = computed(() => Number(settings.value.khr_exchange_rate) || DEFAULT_KHR_RATE);
    const dormName = computed(() => settings.value.dorm_name || config.public.appName);

    /** Everything is stored in USD; this is what the visitor asked to see. */
    function usdToKhr(usd) {
        return Math.round((parseFloat(usd) || 0) * khrRate.value);
    }

    function setDisplayCurrency(currency) {
        displayCurrency.value = currency === 'KHR' ? 'KHR' : 'USD';
        if (!import.meta.client) return;
        try {
            localStorage.setItem(STORAGE.currency, displayCurrency.value);
        } catch (error) {
            /* storage unavailable */
        }
    }

    function toggleCurrency() {
        setDisplayCurrency(displayCurrency.value === 'KHR' ? 'USD' : 'KHR');
    }

    /** Read the API's settings. Safe to call more than once. */
    async function load({ force = false } = {}) {
        if (!import.meta.client) return settings.value;
        if (loaded.value && !force) return settings.value;

        try {
            const data = await useApi().get('/app-settings');
            settings.value = { ...DEFAULTS, ...(data || {}) };
            loaded.value = true;
        } catch (error) {
            // A dashboard that cannot read its own settings still has to work:
            // USD at the default rate is a usable answer.
            loaded.value = true;
        }

        return settings.value;
    }

    function setDormName(name) {
        settings.value = { ...settings.value, dorm_name: name || DEFAULTS.dorm_name };
    }

    function restoreCurrency() {
        if (!import.meta.client) return;
        try {
            const saved = localStorage.getItem(STORAGE.currency);
            if (saved === 'KHR' || saved === 'USD') displayCurrency.value = saved;
        } catch (error) {
            /* storage unavailable */
        }
    }

    return {
        settings,
        loaded,
        khrRate,
        dormName,
        displayCurrency,
        usdToKhr,
        setDisplayCurrency,
        toggleCurrency,
        restoreCurrency,
        load,
        setDormName,
        defaults: DEFAULTS,
    };
}
