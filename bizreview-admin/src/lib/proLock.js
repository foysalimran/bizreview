/** Whether one option of a field is Pro-only (set in src/Admin/Views). */
export function isOptionLocked(option) {
  return Boolean(option && typeof option === "object" && option.pro_only);
}

/** Whether a whole field is Pro-only. */
export function isFieldLocked(field) {
  return Boolean(field?.pro_only);
}
