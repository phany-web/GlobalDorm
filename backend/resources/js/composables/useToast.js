import { reactive, computed } from 'vue';

const state = reactive({ items: [] });
let seq = 0;

export function useToast() {
  function push(message, type = 'success', timeout = 3500) {
    const id = ++seq;
    state.items.push({ id, message, type });
    if (timeout) setTimeout(() => remove(id), timeout);
    return id;
  }
  function remove(id) {
    const i = state.items.findIndex((t) => t.id === id);
    if (i > -1) state.items.splice(i, 1);
  }
  return {
    toasts: computed(() => state.items),
    success: (m, t) => push(m, 'success', t),
    error: (m, t) => push(m, 'error', t),
    info: (m, t) => push(m, 'info', t),
    warning: (m, t) => push(m, 'warning', t),
    remove,
  };
}