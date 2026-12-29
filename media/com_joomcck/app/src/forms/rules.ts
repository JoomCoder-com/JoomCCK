import type { InputSchema } from './types';

export function isEmpty(value: unknown): boolean {
  if (Array.isArray(value)) return value.every(isEmpty);
  if (value !== null && typeof value === 'object') return Object.values(value).every(isEmpty);
  return value === null || value === undefined || String(value).trim() === '';
}

const isDate = (text: string): boolean => {
  const date = new Date(`${text.slice(0, 10)}T00:00:00Z`);
  return !Number.isNaN(date.getTime()) && date.toISOString().startsWith(text.slice(0, 10));
};

const isLink = (text: string): boolean => {
  // eslint-disable-next-line no-control-regex
  if (/[\x00-\x20<>"]/.test(text) || !/^https?:\/\/[^/]/i.test(text)) return false;
  try { return Boolean(new URL(text)); } catch { return false; }
};

/** The rules of CoreRule on the server, which always has the last word. A rule that is not here is checked there only. */
const TESTS: Record<string, (text: string, option: any, number: number | null) => boolean> = {
  min_length: (text, option) => [...text].length >= option,
  max_length: (text, option) => [...text].length <= option,
  pattern: (text, option) => new RegExp(option, 'u').test(text),
  number: (_text, _option, number) => number !== null,
  min: (_text, option, number) => number === null || number >= Number(option),
  max: (_text, option, number) => number === null || number <= Number(option),
  decimals: (text, option, number) => number === null || (text.split(/[.,]/)[1] ?? '').replace(/0+$/, '').length <= option,
  email: (text) => /^[^\s@]+@[^\s@]+$/.test(text),
  link: isLink,
  // eslint-disable-next-line no-control-regex
  address: (text) => isLink(text) || /^(?![a-z][a-z0-9+.-]*:|[\\/]{2})[^\x00-\x1f<>"]+$/i.test(text),
  color: (text) => CSS.supports('color', text),
  date: (text) => /^\d{4}-\d{2}-\d{2}$/.test(text) && isDate(text),
  moment: (text) => /^\d{4}-\d{2}-\d{2}T([01]\d|2[0-3]):[0-5]\d/.test(text) && isDate(text),
};

/** What is wrong with a value that is not empty, or null. */
export function wrongIn(input: InputSchema, value: unknown): string | null {
  for (const [name, option, text] of input.rules ?? []) {
    if (name === 'min_items' || name === 'max_items') {
      const count = (Array.isArray(value) ? value : [value]).filter((item) => !isEmpty(item)).length;
      if (name === 'min_items' ? count < Number(option) : count > Number(option)) return text;
      continue;
    }

    const test = TESTS[name];
    for (const item of Array.isArray(value) ? value : [value]) {
      const words = String(item ?? '').trim();
      const number = /^-?\d{1,15}([.,]\d+)?$/.test(words) ? Number(words.replace(',', '.')) : null;
      if (test && !test(words, option, number)) return text;
    }
  }

  return null;
}

/** The option of a rule, for example the most characters. */
export function limitOf(input: InputSchema, rule: string): number | null {
  const found = input.rules?.find(([name]) => name === rule);
  return found ? Number(found[1]) : null;
}
