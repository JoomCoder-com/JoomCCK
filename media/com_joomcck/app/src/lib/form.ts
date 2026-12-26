export interface Condition { or: boolean; path: string; not: boolean; values: string[] }

export interface SchemaField {
  path: string;
  type: string;
  label: string;
  description: string;
  required: boolean;
  multiple: boolean;
  value: unknown;
  toggle?: boolean;
  rows?: number;
  options?: { value: string; label: string }[];
  html?: string;
  /** The id of the input inside that HTML. */
  inputId?: string;
  showon?: Condition[];
}

export interface SchemaSet {
  name: string;
  label: string;
  showon?: Condition[];
  fields: SchemaField[];
}

export type FormValues = Record<string, unknown>;

const text = (value: unknown): string => (value === null || value === undefined ? '' : String(value));

export function initialValues(sets: SchemaSet[]): FormValues {
  const values: FormValues = {};

  for (const field of sets.flatMap((set) => set.fields)) {
    values[field.path] = field.multiple
      ? (Array.isArray(field.value) ? field.value : []).map(text)
      : text(field.value);
  }

  return values;
}

/** Joomla's "showon": is this part of the form shown for these values? */
export function isShown(conditions: Condition[] | undefined, values: FormValues): boolean {
  return (conditions ?? []).reduce((shown, { or, path, not, values: wanted }, index) => {
    const current = values[path];
    const match = (Array.isArray(current) ? current : [current]).some((value) => wanted.includes(text(value))) !== not;

    return index === 0 ? match : or ? shown || match : shown && match;
  }, true);
}

/** { "params.limit": 5 } becomes { params: { limit: 5 } }, the shape Joomla's form expects. */
export function nested(values: FormValues): Record<string, unknown> {
  const result: Record<string, unknown> = {};

  for (const [path, value] of Object.entries(values)) {
    const parts = path.split('.');
    const last = parts.pop() as string;
    let target = result;

    for (const part of parts) target = (target[part] ??= {}) as Record<string, unknown>;

    target[last] = value;
  }

  return result;
}

/** Reads the inputs of a field Joomla drew itself: name="jform[params][x]" is the path "params.x". */
export function readHtmlField(root: HTMLElement): FormValues {
  const values: FormValues = {};

  for (const input of root.querySelectorAll<HTMLInputElement>('input[name], select[name], textarea[name]')) {
    const many = input.name.endsWith('[]');
    const path = input.name.replace(/^jform/, '').replace(/\[\]$/, '').replace(/^\[|\]$/g, '').split('][').join('.');

    if ((input.type === 'checkbox' || input.type === 'radio') && !input.checked) continue;

    if (many) values[path] = [...((values[path] as string[]) ?? []), input.value];
    else values[path] = input.value;
  }

  return values;
}
