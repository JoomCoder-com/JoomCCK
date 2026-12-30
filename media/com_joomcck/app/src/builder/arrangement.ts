// The parts of a form while somebody builds it. Every change makes a new arrangement, so that it can be undone.
import type { BlockSchema, Condition, FormSchema, Option } from '../forms/types';

/** A block or a question. The key of a question is its path. */
export interface Part { key: string; is: string; path?: string; props?: Record<string, unknown>; when?: Condition | null; blocks?: Part[] }

/** What a question is filled in with, or the choices that are offered, while something is so. */
export interface AnswerRule { value: string | string[]; when?: Condition | null }

/** What is different about a question in this form. */
export interface Change {
  label?: string;
  help?: string;
  placeholder?: string;
  /** By their tag, the same texts in other languages */
  languages?: Record<string, Record<string, string>>;
  required?: string;
  required_when?: Condition | null;
  when?: Condition | null;
  /** '' for nobody stops them, '1', 'hidden' or 'when' */
  lock?: string;
  lock_when?: Condition | null;
  fill?: AnswerRule[];
  only?: AnswerRule[];
}

export interface Arrangement { blocks: Part[]; inputs: Record<string, Change> }

export interface Kind { name: string; title: string; icon: string; holds: '' | 'parts' | 'pages'; form: FormSchema | null }

export interface Question {
  path: string;
  label: string;
  kind: string;
  icon: string;
  isOn: boolean;
  isRequired: boolean;
  isAlways: boolean;
  answers: 'choice' | 'number' | 'text' | 'any';
  choices: Option[];
  isMultiple: boolean;
  fillsWith: 'text' | 'choice' | '';
  /** Can something fill it in by itself? Not a filter: people choose there. */
  canFill: boolean;
  /** Can its answer stand in a text? */
  hasText: boolean;
  form: FormSchema;
}

/** Where a part is or can go: in which one ('' for the form itself), and before how many others. */
export interface Place { parent: string; index: number }

type Stored = Omit<BlockSchema, 'blocks'> & { blocks?: Stored[] };
type StoredChange = Omit<Change, 'required' | 'required_when' | 'lock' | 'lock_when' | 'only'>
  & { required?: boolean | Condition; lock?: true | 'hidden' | Condition; only?: { options: string[]; when?: Condition }[] };

let made = 0;
export const newKey = (): string => `part-${++made}`;

export function open(blocks: Stored[], inputs: Record<string, StoredChange>): Arrangement {
  const part = ({ is, path, props, when, blocks: inner }: Stored): Part => (path
    ? { key: path, is, path }
    : { key: newKey(), is, props: { ...props }, when: when ?? null, ...(inner && { blocks: inner.map(part) }) });

  const change = ({ required, lock, only, ...rest }: StoredChange): Change => ({
    ...rest,
    ...(typeof required === 'boolean' && { required: required ? '1' : '0' }),
    ...(Array.isArray(required) && { required: 'when', required_when: required }),
    ...(lock && (Array.isArray(lock) ? { lock: 'when', lock_when: lock } : { lock: lock === true ? '1' : lock })),
    ...(only && { only: only.map(({ options, when }) => ({ value: options, when })) }),
  });

  return { blocks: blocks.map(part), inputs: Object.fromEntries(Object.entries(inputs).map(([path, one]) => [path, change(one)])) };
}

export function* all(blocks: Part[]): Generator<Part> {
  for (const part of blocks) {
    yield part;
    yield* all(part.blocks ?? []);
  }
}

export function find(blocks: Part[], key: string, parent = ''): { part: Part; siblings: Part[]; place: Place } | null {
  for (const [index, part] of blocks.entries()) {
    if (part.key === key) return { part, siblings: blocks, place: { parent, index } };
    const inner = find(part.blocks ?? [], key, part.key);
    if (inner) return inner;
  }

  return null;
}

/** Every place where a part can go, from the top of the form to its end. The part itself is not in the blocks. */
export function places(blocks: Part[], part: Part, holds: (part: Part) => Kind['holds']): Place[] {
  const found: Place[] = [];
  const hasSteps = blocks.some(({ is }) => is === 'steps');

  const look = (list: Part[], parent: Part | null): void => {
    const isPages = parent !== null && holds(parent) === 'pages';
    const fits = (part.is === 'page') === isPages && (part.is !== 'steps' || (parent === null && !hasSteps));

    for (let index = 0; index <= list.length; index += 1) {
      if (fits) found.push({ parent: parent?.key ?? '', index });
      const next = list[index];
      if (next && holds(next)) look(next.blocks ?? [], next);
    }
  };
  look(blocks, null);

  return found;
}

const isSame = (a: Place | undefined, b: Place): boolean => a?.parent === b.parent && a.index === b.index;

export const copy = (form: Arrangement): Arrangement => structuredClone(form);

/** The part goes somewhere else, and what is in it goes along. */
export function put(form: Arrangement, part: Part, place: Place): Arrangement {
  const next = copy(form);
  const old = find(next.blocks, part.key);
  old?.siblings.splice(old.place.index, 1);
  const list = place.parent === '' ? next.blocks : (find(next.blocks, place.parent)?.part.blocks ?? next.blocks);
  list.splice(place.index, 0, old?.part ?? structuredClone(part));

  return next;
}

/** Where the part comes when it goes one place up (-1) or down (1), or null at the end of the way. */
export function beside(form: Arrangement, key: string, way: -1 | 1, holds: (part: Part) => Kind['holds']): Place | null {
  const { blocks, part, place } = without(form, key);
  if (!part) return null;
  const possible = places(blocks, part, holds);

  return possible[possible.findIndex((one) => isSame(one, place)) + way] ?? null;
}

/** The blocks without one of them, and where it was. */
export function without(form: Arrangement, key: string): { blocks: Part[]; part: Part | null; place: Place } {
  const { blocks } = copy(form);
  const found = find(blocks, key);
  found?.siblings.splice(found.place.index, 1);

  return { blocks, part: found?.part ?? null, place: found?.place ?? { parent: '', index: 0 } };
}

/** Takes a part away. With "inside", what is in it stays, in its place. */
export function remove(form: Arrangement, key: string, keepsInside: boolean): Arrangement {
  const next = copy(form);
  const found = find(next.blocks, key);
  if (!found) return next;

  const pages = (found.part.blocks ?? []).filter(({ is }) => is === 'page');
  const inside = pages.length ? pages.flatMap((page) => page.blocks ?? []) : (found.part.blocks ?? []);
  // A tab that goes leaves its parts to the one beside it.
  const beside = found.part.is === 'page' ? found.siblings[found.place.index - 1] ?? found.siblings[found.place.index + 1] : undefined;
  found.siblings.splice(found.place.index, 1, ...(keepsInside && found.part.is !== 'page' ? inside : []));
  if (keepsInside && beside) beside.blocks = [...(beside.blocks ?? []), ...inside];

  return next;
}

/** Steps lead through the whole form, so what is there already goes into them: each box becomes a step. */
export function intoSteps(form: Arrangement, title: (number: number) => string): { form: Arrangement; key: string } {
  const pages: Part[] = [];
  const page = (name: unknown, blocks: Part[]): void => {
    pages.push({ key: newKey(), is: 'page', props: { title: String(name || title(pages.length + 1)) }, when: null, blocks });
  };

  for (const part of copy(form).blocks) {
    if (part.is === 'box' && part.blocks?.length) page(part.props?.title, part.blocks);
    else if (pages.length) pages.at(-1)!.blocks!.push(part);
    else page('', [part]);
  }

  if (!pages.length) page('', []);
  const key = newKey();

  return { form: { ...form, blocks: [{ key, is: 'steps', props: {}, when: null, blocks: pages }] }, key };
}

/** What the server gets. Questions with a place are in the blocks; the others are named, so that they stay out. */
export function toSend(form: Arrangement, questions: Question[]): Record<string, unknown> {
  const placed = new Set([...all(form.blocks)].map(({ key }) => key));

  const inputs = Object.fromEntries(Object.entries(form.inputs).map(([path, { only, ...rest }]) => [path, { ...rest, ...(only && { only: only.map(({ value, when }) => ({ options: value, when })) }) }]));

  return { ...form, inputs, unused: questions.map(({ path }) => path).filter((path) => !placed.has(path)) };
}

/** The same without rules that still miss something. */
export function finished(form: Arrangement): Arrangement {
  const next = copy(form);

  const whole = (condition: Condition | null | undefined): Condition | null => {
    if (!condition) return null;
    if (condition[0] === 'all' || condition[0] === 'any') {
      const parts = (condition.slice(1) as Condition[]).map(whole).filter((one) => one !== null);
      return parts.length ? [condition[0], ...parts] : null;
    }
    return ['filled', 'blank'].includes(condition[0]) || (condition[2] as string[]).length ? condition : null;
  };

  for (const part of all(next.blocks)) part.when = whole(part.when);
  for (const change of Object.values(next.inputs)) {
    change.when = whole(change.when);
    change.required_when = whole(change.required_when);
    if (change.required === 'when' && !change.required_when) change.required = 'same';
    change.lock_when = whole(change.lock_when);
    if (change.lock === 'when' && !change.lock_when) change.lock = '';
    const rules = (list?: AnswerRule[]): AnswerRule[] => (list ?? []).map((rule) => ({ ...rule, begun: rule.when, when: whole(rule.when) }))
      .filter(({ value, begun, when }) => value.length > 0 && Boolean(begun) === Boolean(when));
    change.fill = rules(change.fill);
    change.only = rules(change.only);
  }

  return next;
}
