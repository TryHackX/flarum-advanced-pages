const key = (id) => 'advancedPages.draft.' + (id || 'new');

export function readDraft(id) {
  try {
    return JSON.parse(localStorage.getItem(key(id)));
  } catch {
    return null;
  }
}

export function keepDraft(id, form, baseUpdatedAt) {
  try {
    localStorage.setItem(key(id), JSON.stringify({ form, baseUpdatedAt, at: Date.now() }));
  } catch {}
}

export function forgetDraft(id) {
  try {
    localStorage.removeItem(key(id));
  } catch {}
}
