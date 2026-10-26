import { computed, ref, toValue, watch } from 'vue';

/*
|--------------------------------------------------------------------------
| Search, sort and page one list
|--------------------------------------------------------------------------
| The API answers with whole collections (every bill, every student), so the
| dashboard does the finding, the ordering and the slicing here, in one place
| instead of once per page.
|
|   const table = useTable(bills, {
|       fields: ['bill_number', 'student.full_name'],
|       sortKey: 'created_at',
|       sortDir: 'desc',
|       perPage: 12,
|   });
|
|   table.paged        the rows to draw
|   table.toggleSort() a click on a column heading
|   table.search       bound to the search box
|
| `fields` may use dots ('student.full_name'), which is what the API's nested
| payloads need.
*/
function read(row, path) {
    return String(path)
        .split('.')
        .reduce((value, part) => (value === null || value === undefined ? value : value[part]), row);
}

/** Numbers as numbers, dates as dates, everything else as text. */
function compare(a, b) {
    const left = a ?? '';
    const right = b ?? '';

    if (left === '' && right === '') return 0;
    if (left === '') return -1;
    if (right === '') return 1;

    const asNumbers = Number(left);
    const asNumbersRight = Number(right);
    if (!Number.isNaN(asNumbers) && !Number.isNaN(asNumbersRight) && left !== '' && right !== '') {
        return asNumbers - asNumbersRight;
    }

    const asDates = Date.parse(left);
    const asDatesRight = Date.parse(right);
    if (!Number.isNaN(asDates) && !Number.isNaN(asDatesRight) && String(left).length > 7) {
        return asDates - asDatesRight;
    }

    return String(left).localeCompare(String(right), 'en', { numeric: true, sensitivity: 'base' });
}

export function useTable(source, options = {}) {
    const { fields = [], sortKey: initialKey = null, sortDir: initialDir = 'asc', perPage: initialPerPage = 10 } = options;

    /** `source` may be an array, a ref or a computed - all three are accepted. */
    const rows = computed(() => toValue(source) || []);

    const search = ref('');
    const sortKey = ref(initialKey);
    const sortDir = ref(initialDir);
    const page = ref(1);
    const perPage = ref(initialPerPage);

    const matched = computed(() => {
        const term = search.value.trim().toLowerCase();
        if (!term) return rows.value;

        const keys = fields.length ? fields : Object.keys(rows.value[0] ?? {});

        return rows.value.filter((row) =>
            keys.some((key) => {
                const value = read(row, key);
                return value !== null && value !== undefined && String(value).toLowerCase().includes(term);
            }),
        );
    });

    const sorted = computed(() => {
        if (!sortKey.value) return matched.value;

        const direction = sortDir.value === 'desc' ? -1 : 1;
        // A copy: the rows in a store must not be reordered under another page.
        return [...matched.value].sort((a, b) => compare(read(a, sortKey.value), read(b, sortKey.value)) * direction);
    });

    const total = computed(() => sorted.value.length);
    const pageCount = computed(() => Math.max(1, Math.ceil(total.value / perPage.value)));

    const paged = computed(() => {
        const start = (page.value - 1) * perPage.value;
        return sorted.value.slice(start, start + perPage.value);
    });

    const range = computed(() => {
        if (total.value === 0) return { from: 0, to: 0 };
        const from = (page.value - 1) * perPage.value + 1;
        return { from, to: Math.min(page.value * perPage.value, total.value) };
    });

    // A new search or a wider page starts again at the top.
    watch([search, perPage], () => {
        page.value = 1;
    });

    // Removing rows can leave the visitor past the last page.
    watch(pageCount, (count) => {
        if (page.value > count) page.value = count;
    });

    /**
     * Click a column heading: first asc, then desc, then back to the order the
     * API sent (which is the most recent first on most of these lists).
     */
    function toggleSort(key) {
        if (sortKey.value !== key) {
            sortKey.value = key;
            sortDir.value = 'asc';
        } else if (sortDir.value === 'asc') {
            sortDir.value = 'desc';
        } else {
            sortKey.value = initialKey;
            sortDir.value = initialDir;
        }

        page.value = 1;
    }

    function directionFor(key) {
        return sortKey.value === key ? sortDir.value : null;
    }

    return {
        rows,
        filtered: sorted,
        paged,
        total,
        page,
        perPage,
        pageCount,
        range,
        search,
        sortKey,
        sortDir,
        toggleSort,
        directionFor,
    };
}
