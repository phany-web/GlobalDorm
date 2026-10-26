/*
|--------------------------------------------------------------------------
| One page's data, and the three things that always come with it
|--------------------------------------------------------------------------
| Almost every page asks the API for one thing when it opens and then redraws
| itself: a list of bills, a room, the register. The loading flag, the error
| sentence and the reload button are the same on all of them, so they live
| here rather than once per page.
|
|   const { data, loading, error, load } = useResource(() => api.get('/bills'));
|
| A page that has to wait for something else (a role, a route parameter) passes
| `immediate: false` and calls `load()` itself.
|
| Two requests cannot fight over the page: only the newest one is allowed to
| write, so a slow first answer cannot land on top of a fast second one.
*/
export function useResource(loader, options = {}) {
    const { immediate = true, initial = null, message = 'This page could not be loaded.' } = options;

    const data = ref(initial);
    const loading = ref(false);
    const error = ref('');

    let newest = 0;

    /** Fetch (again), reporting failure as a sentence instead of throwing. */
    async function load(...args) {
        const mine = ++newest;

        loading.value = true;
        error.value = '';

        try {
            const answer = await loader(...args);
            if (mine === newest) data.value = answer;
            return answer;
        } catch (issue) {
            if (mine === newest) error.value = apiErrorMessage(issue, message);
            return null;
        } finally {
            if (mine === newest) loading.value = false;
        }
    }

    /** Replace what the page is showing without asking the API again. */
    function set(value) {
        data.value = value;
    }

    if (immediate) onMounted(() => load());

    return { data, loading, error, load, refresh: load, set };
}
