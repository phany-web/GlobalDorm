
export function normalize(value) {
  return String(value === null || value === undefined ? '' : value)
    .toLowerCase()
    .replace(/[^a-z0-9]/g, '');
}


export function matchesText(value, query) {
  const q = String(query === null || query === undefined ? '' : query).trim().toLowerCase();
  if (!q) return true;

  const text = String(value === null || value === undefined ? '' : value).toLowerCase();
  if (text.includes(q)) return true;

  const flat = normalize(q);
  return !!flat && normalize(text).includes(flat);
}

export function matchesAny(values, query) {
  return (values || []).some((value) => matchesText(value, query));
}
