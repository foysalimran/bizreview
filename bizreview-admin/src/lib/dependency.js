/**
 * Field dependency rules.
 *
 * dependency = [keys, operators, values]; each part may hold several
 * conditions separated by "|", and all of them must be true:
 *   ["style", "any", "grid,slider"]
 *   ["style|sort", "any|==", "1,2|default"]
 */
export function isTruthy(v) {
  return v === true || v === 1 || ["1", "true", "on", "yes", "show"].includes(v);
}

function test(current, operator, expected) {
  const value = String(current ?? "");
  const list = String(expected).split(",").map((s) => s.trim());
  switch (operator) {
    case "any":
      return list.includes(value);
    case "not-any":
      return !list.includes(value);
    case "!=":
      return value !== String(expected);
    default:
      return value === String(expected);
  }
}

/** Whether a field is shown for the current values. */
export function isVisible(dependency, values = {}) {
  if (!Array.isArray(dependency) || dependency.length < 3) return true;
  const [keys, ops, expected] = dependency.map((part) => String(part).split("|"));
  return keys.every((key, i) => test(values[key.trim()], (ops[i] ?? ops[0]).trim(), (expected[i] ?? "").trim()));
}
