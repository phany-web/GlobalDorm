/* ---------------------------------------------------------------------------
   Text matching
   ---------------------------------------------------------------------------
   Student search has to cope with license plates, which people write in many
   ways: "1A-2345", "1A 2345", "1a2345". Matching on the raw string alone means
   a plate only shows up if you type the punctuation exactly, so every query is
   also compared with spaces and punctuation stripped from both sides.
--------------------------------------------------------------------------- */

/** Lowercase, with everything that is not a letter or digit removed. */
export function normalize(value) {
  return String(value === null || value === undefined ? '' : value)
    .toLowerCase()
    .replace(/[^a-z0-9]/g, '');
}

/**
 * Does `value` match what the user typed?
 *
 * An empty query always matches. A plain case-insensitive substring match wins
 * first, then the separator-insensitive one ("1a2345" finds "1A-2345").
 */
export function matchesText(value, query) {
  const q = String(query === null || query === undefined ? '' : query).trim().toLowerCase();
  if (!q) return true;

  const text = String(value === null || value === undefined ? '' : value).toLowerCase();
  if (text.includes(q)) return true;

  const flat = normalize(q);
  return !!flat && normalize(text).includes(flat);
}

/**
 * Does any value in the list match? Handy for rows where a student should be
 * findable by name, ID, room and license plate at once.
 */
export function matchesAny(values, query) {
  return (values || []).some((value) => matchesText(value, query));
}
