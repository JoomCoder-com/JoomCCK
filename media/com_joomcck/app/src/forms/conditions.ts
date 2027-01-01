import type { Condition } from './types';

/** Which of these questions are shown. One can depend on another that is itself not shown: that counts as not answered. */
export function shownOf(paths: string[], conditionsOf: (path: string) => Condition[], get: (path: string) => unknown): Record<string, boolean> {
  const here = new Set(paths);
  const known: Record<string, boolean> = {};
  const isShown = (path: string): boolean => {
    if (!(path in known)) {
      // Two questions that wait for each other: the first one is shown.
      known[path] = true;
      known[path] = conditionsOf(path).every((condition) => met(condition, (other) => (here.has(other) && isShown(other) ? get(other) : null)));
    }
    return known[path];
  };
  for (const path of paths) isShown(path);
  return known;
}

/** The same as Condition::met() on the server. */
export function met(condition: Condition, valueOf: (path: string) => unknown): boolean {
  if (condition[0] === 'all' || condition[0] === 'any') {
    const parts = condition.slice(1) as Condition[];
    return condition[0] === 'any' ? parts.some((part) => met(part, valueOf)) : parts.every((part) => met(part, valueOf));
  }

  const [operator, path, wanted] = condition as [string, string, string[]];
  const value = valueOf(path);
  const values = (Array.isArray(value) ? value : [value]).filter((item) => item !== '' && item !== null && item !== undefined).map(String);
  const first = values.length ? Number(values[0].replace(',', '.')) : NaN;

  switch (operator) {
    case 'is': return values.some((item) => wanted.includes(item));
    case 'not': return !values.some((item) => wanted.includes(item));
    case 'filled': return values.length > 0;
    case 'blank': return values.length === 0;
    case 'above': return first > Number(wanted[0]);
    case 'below': return first < Number(wanted[0]);
    default: return true;
  }
}
