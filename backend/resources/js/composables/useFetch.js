import { ref, shallowRef } from 'vue';

export function useFetch(fetcher, { immediate = true } = {}) {
  const data = shallowRef(null);
  const error = ref('');
  const loading = ref(false);

  async function execute(...args) {
    loading.value = true;
    error.value = '';
    try {
      const res = await fetcher(...args);
      data.value = res && res.data !== undefined ? res.data : res;
      return data.value;
    } catch (e) {
      error.value = e;
      throw e;
    } finally {
      loading.value = false;
    }
  }

  if (immediate) execute();
  return { data, error, loading, execute };
}