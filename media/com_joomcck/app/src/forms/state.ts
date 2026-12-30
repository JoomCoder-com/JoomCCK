import { computed, effectScope, inject, onScopeDispose, reactive, ref, shallowRef, toRaw, watch, type InjectionKey } from 'vue';
import { filled, offered, optionsOf } from './answers';
import { met } from './conditions';
import { isEmpty, wrongIn } from './rules';
import type { BlockSchema, Condition, Errors, FormSettings, InputSchema, Option } from './types';

/** Asked before the form is sent. It can write the last value, add something to send, or say why it has to wait. */
export type BeforeSend = (extra: URLSearchParams) => string | void | Promise<string | void>;

/** Where people are in a form with steps. */
export interface Steps { back: (() => void) | null; next: (() => void) | null; isFree: boolean }

const isNumber = (key: string): boolean => /^\d+$/.test(key);

export function createForm(settings: FormSettings, element: HTMLFormElement) {
  const { inputs, blocks } = settings.form;
  const values = reactive<Record<string, unknown>>(settings.form.values);
  const errors = reactive<Errors>({});
  const message = ref('');
  const isBusy = ref(false);
  /** Was it sent and not taken? Until then a mistake is only shown at its question. */
  const isRefused = ref(false);
  const waiting = ref(0);
  /** Does somebody ask people before they leave with answers that are not kept? */
  const isWatched = ref(false);
  const before = new Map<string, { ask: BeforeSend; isRead: boolean }>();
  const openers = new Set<(path: string) => void>();
  const steps = shallowRef<Steps | null>(null);
  const conditions: Record<string, Condition[]> = {};

  const collect = (list: BlockSchema[], around: Condition[]): void => {
    for (const block of list) {
      const all = block.when ? [...around, block.when] : around;
      const own = block.path ? inputs[block.path]?.when : undefined;
      for (const path of block.path ? [block.path, ...(inputs[block.path]?.languages ?? [])] : []) conditions[path] = own ? [...all, own] : all;
      collect(block.blocks ?? [], all);
    }
  };
  collect(blocks, []);

  function get(path: string): unknown {
    return path.split('.').reduce<unknown>((place, key) => (place as Record<string, unknown> | null | undefined)?.[key], values);
  }

  function set(path: string, value: unknown): void {
    const keys = path.split('.');
    const last = keys.pop()!;
    let place = values as Record<string, unknown>;

    keys.forEach((key, i) => {
      if (place[key] === null || typeof place[key] !== 'object') place[key] = isNumber(keys[i + 1] ?? last) ? [] : {};
      place = place[key] as Record<string, unknown>;
    });
    place[last] = value;
  }

  /** A question can depend on one that is itself not shown: that one counts as not answered. */
  const shown = computed(() => {
    const known: Record<string, boolean> = {};
    const isShown = (path: string): boolean => {
      if (!(path in known)) {
        // Two questions that wait for each other: the first one is shown.
        known[path] = true;
        known[path] = (conditions[path] ?? []).every((condition) => met(condition, (other) => (other in inputs && isShown(other) ? get(other) : null)));
      }
      return known[path];
    };
    for (const path of Object.keys(inputs)) isShown(path);
    return known;
  });

  const valueOf = (path: string): unknown => (shown.value[path] === false ? null : get(path));

  /** Is it on the page now, so that a message can stand next to it? */
  const isAsked = (path: string): boolean => path in inputs && inputs[path].is !== 'hidden' && shown.value[path] !== false;

  /** Messages with no question on the page to stand next to. */
  const general = computed(() => Object.entries(errors)
    .filter(([path]) => !Object.keys(inputs).some((name) => isAsked(name) && (path === name || path.startsWith(`${name}.`))))
    .flatMap(([path, found]) => {
      // Nobody sees the question, so the message says which one it is.
      const name = inputs[path]?.label ?? '';
      return found.map((one) => (one.includes(name) ? one : `${name}: ${one}`));
    }));

  function isMet(condition: Condition | undefined): boolean {
    return !condition || met(condition, valueOf);
  }

  const isLocked = ({ lock }: InputSchema): boolean => lock === true || (lock !== undefined && isMet(lock));

  function isRequired(input: InputSchema): boolean {
    return !isLocked(input) && (input.required === true || (Array.isArray(input.required) && isMet(input.required)));
  }

  /** Text of a key, with %s, %d or %1$s replaced. */
  function text(key: string, ...parts: (string | number)[]): string {
    let i = 0;
    return (settings.texts[key] ?? key).replace(/%(?:(\d+)\$)?[sd]/g, (_all, place?: string) => String(parts[place ? Number(place) - 1 : i++] ?? ''));
  }

  function clear(path: string): void {
    for (const key of Object.keys(errors)) if (key === path || key.startsWith(`${path}.`)) delete errors[key];
  }

  /** The question a message or an answer belongs to: "people" for "people.0.name". */
  const questionOf = (path: string): string => (path in inputs ? path : (Object.keys(inputs).find((known) => path.startsWith(`${known}.`)) ?? path));

  /** Checks one answer the way the server will. Returns whether it is fine. */
  function check(path: string, input: InputSchema): boolean {
    const value = get(path);
    clear(path);
    if (isLocked(input)) return true;

    if (isEmpty(value)) {
      if (isRequired(input)) errors[path] = [text('fill', input.label ?? '')];
      return !(path in errors);
    }

    const wrong = wrongIn(input, value);
    if (wrong !== null) errors[path] = [wrong];

    if (input.is === 'rows') {
      (value as unknown[]).forEach((_row, i) => {
        for (const [name, part] of Object.entries(input.inputs ?? {})) check(`${path}.${i}.${name}`, part);
      });
    }

    return !Object.keys(errors).some((key) => key === path || key.startsWith(`${path}.`));
  }

  /** Rows nobody filled in are not sent: the server numbers the rest, and its messages have to fit. */
  function dropEmptyRows(): void {
    for (const [path, input] of Object.entries(inputs)) {
      const rows = get(path);
      if (input.is === 'rows' && Array.isArray(rows) && rows.some(isEmpty)) set(path, rows.filter((row) => !isEmpty(row)));
    }
  }

  function checkAll(): boolean {
    for (const key of Object.keys(errors)) delete errors[key];
    return checkThese(Object.keys(inputs));
  }

  /** Checks some of the questions, such as those of one step. */
  function checkThese(paths: string[]): boolean {
    return paths.filter((path) => shown.value[path]).map((path) => check(path, inputs[path])).every(Boolean);
  }

  // ---- Answers that depend on others. The server works them out again: this is for the people who fill it in.
  const { first } = settings.form;
  const scope = effectScope(true);
  const texts = (value: unknown): string => JSON.stringify([value ?? ''].flat().map(String).filter((one) => one !== ''));
  /** By path, what a question was filled in with last. */
  const last: Record<string, string | undefined> = {};
  /** By path, the options that are left, when these are not all. */
  const left: Record<string, { value: Option[] | null }> = {};

  function fillIn(path: string, input: InputSchema): void {
    const before = first && path in first ? first[path] : get(path);
    const wanted = computed(() => {
      const value = filled(input, valueOf, inputs);
      return value === undefined ? undefined : JSON.stringify(value);
    });
    const nothing = (): unknown => (input.multiple ? [] : '');
    last[path] = wanted.value === undefined ? undefined : texts(JSON.parse(wanted.value));

    watch([wanted, () => isLocked(input)], ([now, locked]) => {
      const value = get(path);
      // What somebody typed is theirs. What was filled in goes on changing.
      if (locked) set(path, now === undefined ? structuredClone(toRaw(before)) : JSON.parse(now));
      else if (isEmpty(value) || texts(value) === last[path]) set(path, now === undefined ? (first?.[path] ?? nothing()) : JSON.parse(now));
      last[path] = now === undefined ? undefined : texts(JSON.parse(now));
      if (texts(get(path)) !== texts(value)) clear(path);
    });
  }

  function offerLess(path: string, input: InputSchema): void {
    const now = computed(() => { const values = offered(input, valueOf); return values && JSON.stringify(values); });
    const start = now.value;
    // A record from before the rule was made keeps its answer, as long as the answers the rule is about stay the same.
    const old = first ? [] : [get(path) ?? []].flat().map(String);
    const values = computed<string[] | null>(() => (now.value === null ? null : [...JSON.parse(now.value) as string[], ...(now.value === start ? old : [])]));
    left[path] = computed(() => values.value && optionsOf(input.options ?? [], values.value));

    watch(values, (open) => {
      const chosen = [get(path) ?? []].flat().map(String).filter((value) => value !== '');
      if (!open || isLocked(input) || chosen.every((value) => open.includes(value))) return;
      set(path, input.multiple ? chosen.filter((value) => open.includes(value)) : '');
    });
  }

  scope.run(() => {
    for (const [path, input] of Object.entries(inputs)) {
      if (input.fill || input.lock) fillIn(path, input);
      if (input.only) offerLess(path, input);
    }
  });

  return {
    settings, element, inputs, blocks, values, errors, message, isBusy, isRefused, waiting, isWatched, shown, general, steps,
    get, set, isAsked, isMet, isLocked, isRequired, text, clear, check, checkAll, checkThese, dropEmptyRows, questionOf,
    /** The options that can be chosen now, or null for all of them. */
    left: (path: string): Option[] | null => left[path]?.value ?? null,
    /** Is the answer still the one it was filled in with, or one nobody could change? */
    isFilledIn: (path: string): boolean => isLocked(inputs[path]) || (last[path] !== undefined && texts(get(path)) === last[path]),
    /** For a page that makes another form in its place. */
    stop: (): void => scope.stop(),
    id: (path: string): string => `${settings.prefix ?? 'jcck'}-${path.replaceAll('.', '-')}`,
    heading: `h${settings.heading ?? 2}`,
    /** For a part that hides some of the questions, such as tabs: run when one of them has to be seen. */
    onReveal: (open: (path: string) => void): void => {
      openers.add(open);
      onScopeDispose(() => openers.delete(open));
    },
    reveal: (path: string): void => { for (const open of openers) open(questionOf(path)); },
    /** @param isRead True when it only writes the last value: then it is also run to keep a draft */
    beforeSend: (path: string, ask: BeforeSend, isRead = false): void => {
      before.set(path, { ask, isRead });
      onScopeDispose(() => { if (before.get(path)?.ask === ask) before.delete(path); });
    },
    /** Gets the answers of the inputs that only say theirs when they are asked. */
    async read(): Promise<void> {
      // All are asked at once: most can answer without waiting.
      await Promise.all([...before].map(([path, { ask, isRead }]) => (isRead && shown.value[path] !== false ? ask(new URLSearchParams()) : undefined)));
    },
    /**
     * Runs what the inputs still have to do. Returns the messages of those that are not ready.
     *
     * @param isTrial Is nothing saved yet? Then the check for people waits, because its answer counts only once.
     */
    async prepare(extra: URLSearchParams, isTrial = false): Promise<Errors> {
      const found: Errors = {};
      for (const [path, { ask }] of before) {
        const wrong = shown.value[path] === false || (isTrial && inputs[path]?.is === 'captcha') ? undefined : await ask(extra);
        if (wrong) found[path] = [wrong];
      }
      return found;
    },
  };
}

export type FormState = ReturnType<typeof createForm>;

export const FORM: InjectionKey<FormState> = Symbol('jcck-form');

export function useForm(): FormState {
  const form = inject(FORM);
  if (!form) throw new Error('JoomCCK: this component is not inside a form.');
  return form;
}
