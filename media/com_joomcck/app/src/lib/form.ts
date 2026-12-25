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
}

export interface SchemaSet {
  name: string;
  label: string;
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
