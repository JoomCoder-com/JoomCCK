// What the management pages ask, in the way tests read it.

/** The answer at a path such as "params.limit". */
export const dig = (values, path) => path.split('.').reduce((place, key) => place?.[key], values);

/** The questions of a form, path => { is, label, options, value, ... }. */
export const asked = (form) => Object.fromEntries(Object.entries(form?.inputs ?? {}).map(([path, input]) => [path, { ...input, value: dig(form.values, path) }]));

/** All answers of a form with these changed: what the browser sends. */
export function changed(form, change) {
  const values = structuredClone(form.values);

  for (const [path, value] of Object.entries(change)) {
    const keys = path.split('.');
    const last = keys.pop();
    keys.reduce((place, key) => place[key] ??= {}, values)[last] = value;
  }

  return values;
}

/** The box a question is in. */
export const boxOf = (form, path) => form.blocks.find((block) => JSON.stringify(block).includes(`"path":"${path}"`));
