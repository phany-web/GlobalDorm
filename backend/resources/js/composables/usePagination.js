import { ref, computed } from 'vue';

export function usePagination(itemsRef, perPage = 10) {
  const page = ref(1);
  const total = computed(() => (Array.isArray(itemsRef.value) ? itemsRef.value.length : 0));
  const lastPage = computed(() => Math.max(1, Math.ceil(total.value / perPage)));
  const paginated = computed(() => {
    const start = (page.value - 1) * perPage;
    return (Array.isArray(itemsRef.value) ? itemsRef.value : []).slice(start, start + perPage);
  });
  const next = () => { if (page.value < lastPage.value) page.value++; };
  const prev = () => { if (page.value > 1) page.value--; };
  const go = (p) => { page.value = Math.min(Math.max(1, p), lastPage.value); };
  return { page, perPage, total, lastPage, paginated, next, prev, go };
}