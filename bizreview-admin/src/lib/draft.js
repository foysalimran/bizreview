/**
 * Unsaved changes of an editor, kept while the browser is away for a sign-in.
 *
 * @param {string} name feed|widget.
 * @param {Object} data With "id": 0 for a new record.
 */
export function keepDraft(name, data) {
  window.sessionStorage.setItem(`bizreview_${name}_draft`, JSON.stringify(data));
}

/** The draft of a record, once. Null when there is none. */
export function takeDraft(name, id) {
  const key = `bizreview_${name}_draft`;
  let draft = null;
  try {
    draft = JSON.parse(window.sessionStorage.getItem(key));
  } catch {
    // Not ours, or damaged: then the saved record is shown.
  }
  window.sessionStorage.removeItem(key);
  return draft?.id === id ? draft : null;
}
