// The questions of a row: the other half of Form/Rows.php. Paths and conditions in it are about the row, and an answer
// that is not there yet is the one it starts with.
import { met, shownOf } from './conditions';
import { isEmpty } from './rules';
import type { InputSchema } from './types';

type Questions = Record<string, InputSchema>;

const dig = (row: unknown, path: string): unknown => path.split('.').reduce<unknown>((place, key) => (place as Record<string, unknown> | null | undefined)?.[key], row);

const answerIn = (row: unknown, path: string, input: InputSchema | undefined): unknown => dig(row, path) ?? input?.start;

/** Which kind of row it is, when there are several. */
export const kindOf = ({ inputs, kinds }: InputSchema, row: unknown): string => (kinds ? String(answerIn(row, kinds.by, inputs?.[kinds.by]) ?? '') : '');

/** Every question a row has, by path. */
function questionsOf(input: InputSchema, row: unknown): Questions {
  return { ...input.inputs, ...input.kinds?.inputs[kindOf(input, row)] };
}

/** Those a row shows now, ready for the form: what is required is worked out, and what is at "at" has its whole path. */
export function askedIn(input: InputSchema, row: unknown, at: string): Questions {
  const all = questionsOf(input, row);
  const shown = shownOf(Object.keys(all), (path) => { const { when } = all[path]; return when ? [when] : []; }, (path) => answerIn(row, path, all[path]));
  const valueOf = (path: string): unknown => (shown[path] ? answerIn(row, path, all[path]) : null);

  return Object.fromEntries(Object.entries(all).filter(([path]) => shown[path]).map(([path, { when: _when, required, languages, ...rest }]) => [path, {
    ...rest,
    ...(required && (required === true || met(required, valueOf)) && { required: true as const }),
    ...(languages && { languages: languages.map((one) => `${at}.${one}`) }),
  }]));
}

/** Has nobody written anything in it? What a row starts with does not count. */
export function isBlank(input: InputSchema, row: unknown): boolean {
  return Object.entries(questionsOf(input, row)).every(([path, part]) => {
    const value = dig(row, path);
    if (part.is === 'rows' && Array.isArray(value)) return Array.from(value).every((one) => isBlank(part, one));
    return isEmpty(value) || JSON.stringify(value) === JSON.stringify(part.start);
  });
}

/** Rows nobody filled in are not sent: the server numbers the rest, and its messages have to fit. */
export function dropBlank(input: InputSchema, rows: unknown[]): void {
  for (let i = rows.length - 1; i >= 0; i--) {
    if (isBlank(input, rows[i])) {
      rows.splice(i, 1);
      continue;
    }
    for (const [path, part] of Object.entries(questionsOf(input, rows[i]))) {
      const inside = dig(rows[i], path);
      if (part.is === 'rows' && Array.isArray(inside)) dropBlank(part, inside);
    }
  }
}

/** The question at a path below the rows: "0.name". */
export function partAt(input: InputSchema, rows: unknown, path: string): InputSchema | undefined {
  const [, i, name] = /^(\d+)\.(.+)$/.exec(path) ?? [];
  if (name === undefined) return undefined;
  const row = dig(rows, i);
  const all = questionsOf(input, row);
  const around = name in all ? name : Object.keys(all).find((one) => name.startsWith(`${one}.`));
  if (around === undefined || around === name) return all[name];
  return partAt(all[around], dig(row, around), name.slice(around.length + 1));
}
