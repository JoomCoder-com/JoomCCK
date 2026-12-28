// What a question is filled in with, and which choices it offers: the same as Filling and Input on the server.
import { met } from './conditions';
import { isEmpty, wrongIn } from './rules';
import type { InputSchema, Option } from './types';

type ValueOf = (path: string) => unknown;
export type Answer = string | string[];

const isWords = ({ is }: InputSchema): boolean => is !== 'number' && is !== 'date';

/** An answer as people read it. */
function textOf(input: InputSchema | undefined, answer: unknown, isForPeople: boolean): string {
  const texts = new Map(input?.options?.map(({ value, text }) => [value, text]));
  return [answer ?? []].flat()
    .filter((one) => typeof one !== 'object' && String(one) !== '')
    .map((one) => texts.get(String(one)) ?? String(one))
    .map((text) => (isForPeople && input?.is === 'date' ? text.replace('T', ' ') : text))
    .join(', ');
}

/** What it is filled in with now, or undefined when nothing fits. */
export function filled(input: InputSchema, valueOf: ValueOf, inputs: Record<string, InputSchema>): Answer | undefined {
  const rule = input.fill?.find(({ when }) => when && met(when, valueOf)) ?? input.fill?.find(({ when }) => !when);
  if (!rule || rule.secret) return undefined;

  if (!rule.parts) {
    const values = [rule.value ?? []].flat();
    return input.multiple ? values : (values[0] ?? '');
  }

  const answers = rule.parts.filter((part) => typeof part !== 'string').map(([path, text]) => text ?? textOf(inputs[path], valueOf(path), isWords(input)));
  if (answers.length && !answers.some(Boolean)) return '';

  const text = rule.parts.map((part) => (typeof part === 'string' ? part : answers.shift())).join('').replace(/ {2,}/g, ' ').trim();
  const most = input.rules?.find(([name]) => name === 'max_length');
  const fitting = most ? [...text].slice(0, Number(most[1])).join('').trim() : text;
  return isWords(input) || isEmpty(fitting) || wrongIn(input, fitting) === null ? fitting : '';
}

/** What can be chosen now, or null for everything. */
export function offered(input: InputSchema, valueOf: ValueOf): string[] | null {
  const fits = (input.only ?? []).filter(({ when }) => !when || met(when, valueOf));
  return fits.length ? [...new Set(fits.flatMap(({ options }) => options))] : null;
}

/** The options that are left. In a tree, what is above one of them stays to show where it is. */
export function optionsOf(options: Option[], values: string[]): Option[] {
  const left: Option[] = [];
  let level = -1;

  for (const option of [...options].reverse()) {
    const isOffered = values.includes(option.value);
    const isAbove = (option.level ?? 0) < level;
    if (isOffered || isAbove) left.unshift(isOffered ? option : { ...option, closed: true });
    if (isOffered || isAbove) level = option.level ?? 0;
  }

  return left;
}
