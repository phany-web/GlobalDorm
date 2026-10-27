/*
|--------------------------------------------------------------------------
| Formatting
|--------------------------------------------------------------------------
| Everything the pages show as text: money in the currency the visitor picked,
| dates, the "3 days ago" beside a notification, two letters for an avatar.
|
| These read `useSettings()`, which is reactive state, so a template that calls
| `money(bill.total_due)` is re-rendered the moment the currency is switched.
*/
const MONTHS = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
];

export function useFormat() {
    const { displayCurrency, khrRate, usdToKhr } = useSettings();
    const config = useRuntimeConfig();

    /**
     * Money.
     *
     *   money(x)          x is USD and is shown in the chosen currency
     *   money(x, 'USD')   x is already USD
     *   money(x, 'KHR')   x is already riel
     */
    function money(amount, currency) {
        const target = currency === 'USD' || currency === 'KHR' ? currency : displayCurrency.value;

        if (amount === null || amount === undefined || amount === '') {
            return target === 'KHR' ? '0៛' : '$0.00';
        }

        if (target === 'KHR') {
            const riel = currency === 'KHR' ? parseFloat(amount) : usdToKhr(amount);
            if (Number.isNaN(riel)) return '0៛';
            return `${new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(riel)}៛`;
        }

        const value = parseFloat(amount);
        if (Number.isNaN(value)) return '$0.00';
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value);
    }

    /** The other currency, for the quiet line under a balance: "$12.50 · 51,250៛" */
    function moneyBoth(usd) {
        return `${money(usd, 'USD')} · ${money(usd, 'KHR')}`;
    }

    /** Whether the visitor is looking at riel. Handy for `v-if` on a hint. */
    const isKhr = computed(() => displayCurrency.value === 'KHR');

    function number(value, options = {}) {
        return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0, ...options }).format(
            parseFloat(value) || 0,
        );
    }

    function percent(value, digits = 0) {
        return `${(parseFloat(value) || 0).toFixed(digits)}%`;
    }

    function formatDate(value) {
        if (!value) return '—';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return '—';
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    function formatDateTime(value) {
        if (!value) return '—';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return '—';
        return date.toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    /*
    | 'March 2026', from a bill's month and its year.
    |
    | The API writes the month out in full - `month` is the string 'October', not
    | the number 10 (see the bills table and `now()->format('F')` behind it) - so
    | the name is looked up first and a number (3, or '3') is still taken for
    | anything that hands one over. An unknown word is printed as it came.
    */
    function monthLabel(month, year) {
        const index = monthIndex(month);
        const name = MONTHS[index - 1] || String(month ?? '').trim();

        return year ? `${name} ${year}`.trim() : name;
    }

    /**
     * Which month it is, 1-12, from either the name the API writes ('October')
     * or a number (10, '10'). 0 when it cannot be told.
     *
     * A name is not the only thing the API could hand over - `month` is a plain
     * string column - so the name is read first and a number is still accepted.
     * Sorting two invoices into the order they were issued needs this: sorted
     * as text, 'May' comes before 'October' in a calendar the wrong way round.
     */
    function monthIndex(month) {
        const given = String(month ?? '').trim();
        if (!given) return 0;

        if (!Number.isNaN(Number(given))) {
            const number = Number(given);

            return number >= 1 && number <= 12 ? Math.trunc(number) : 0;
        }

        // 'October', 'october' and 'Oct' all find October.
        const wanted = given.slice(0, 3).toLowerCase();

        return MONTHS.findIndex((entry) => entry.toLowerCase().startsWith(wanted)) + 1;
    }

    function timeAgo(value) {
        if (!value) return '';
        const seconds = Math.floor((Date.now() - new Date(value).getTime()) / 1000);
        if (Number.isNaN(seconds)) return '';
        if (seconds < 45) return 'just now';
        const steps = [
            [60, 's'],
            [3600, 'm'],
            [86400, 'h'],
            [604800, 'd'],
            [2592000, 'w'],
            [31536000, 'mo'],
        ];
        let previous = 1;
        for (const [limit, suffix] of steps) {
            if (seconds < limit) return `${Math.floor(seconds / previous)}${suffix} ago`;
            previous = limit;
        }
        return `${Math.floor(seconds / 31536000)}y ago`;
    }

    function greeting() {
        const hour = new Date().getHours();
        if (hour < 12) return 'Good morning';
        if (hour < 17) return 'Good afternoon';
        return 'Good evening';
    }

    function initials(name) {
        if (!name) return '?';
        return String(name)
            .trim()
            .split(/\s+/)
            .map((part) => part[0])
            .slice(0, 2)
            .join('')
            .toUpperCase();
    }

    function humanise(value) {
        return String(value ?? '')
            .replace(/_/g, ' ')
            .replace(/\b\w/g, (character) => character.toUpperCase());
    }

    /**
     * The address of somebody's photo.
     *
     * The API hands back either a full Cloudinary URL or a path on its own
     * `public` disk (`storage/avatars/...`), which has to be joined to the API
     * origin - the front-end is a different origin, so a relative path would
     * point at the wrong server.
     *
     * Only a path is joined, never an address: anything that already carries a
     * scheme is handed back untouched. That is not just `http(s):` - a page that
     * shows a photo the moment it is picked (the register page's avatar, the
     * profile page's) holds the browser's own `blob:` address for a file that
     * has not been uploaded anywhere yet. Joining that to the API origin made
     * `https://.../blob:https://...#9d1f`, which is not an image at all: the
     * picture silently fell back to the alt text behind it.
     */
    function mediaUrl(path) {
        if (!path) return '';
        if (/^[a-z][a-z0-9+.-]*:/i.test(path)) return path;   // http(s):, data:, blob:
        const origin = String(config.public.apiBase || '').replace(/\/api\/?$/, '');
        return `${origin}/${String(path).replace(/^\/+/, '')}`;
    }

    return {
        money,
        moneyBoth,
        isKhr,
        number,
        percent,
        formatDate,
        formatDateTime,
        monthLabel,
        monthIndex,
        timeAgo,
        greeting,
        initials,
        humanise,
        mediaUrl,
        khrRate,
    };
}
