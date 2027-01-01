import { computed } from 'vue';
import { afterPress } from './press';
import { isEmpty } from './rules';
import { useForm } from './state';
import type { InputSchema } from './types';

/** Which look a choice has when its owner left that to us. */
export function lookOf(input: InputSchema): string {
  const look = String(input.props?.look ?? 'auto');
  const count = input.options?.length ?? 0;

  if (look !== 'auto') return look === 'select' && input.multiple ? 'search' : look;
  if (input.multiple) return count <= 8 ? 'list' : 'search';
  if (count <= 5) return 'list';
  return count <= 20 ? 'select' : 'search';
}

/** Is it several elements with one label, such as radio buttons? */
export function isGroup(input: InputSchema): boolean {
  return ['files', 'rows', 'media', 'editor', 'captcha'].includes(input.is)
    || input.props?.group === true
    || (input.is === 'choice' && ['list', 'buttons'].includes(lookOf(input)));
}

/** All about one question: for the part that draws the label, and for own parts. */
export function useField(props: { path: string; input: InputSchema }) {
  const form = useForm();
  const id = computed(() => form.id(props.path));
  const errors = computed(() => form.errors[props.path] ?? []);
  const required = computed(() => form.isRequired(props.input));
  const locked = computed(() => form.isLocked(props.input));
  // Of several choices with one already made there is always an answer: nobody has to be told.
  const now = (): unknown => form.get(props.path) ?? props.input.start;
  const isAnswered = props.input.is === 'choice' && !props.input.multiple && !isEmpty(now());

  return {
    form, id, errors, required,
    /** Is it only shown? */
    locked,
    /** Should the label say that it has to be filled in? */
    marked: computed(() => required.value && !isAnswered),
    group: computed(() => isGroup(props.input)),
    shown: computed(() => form.shown.value[props.path] !== false),
    value: computed({
      get: now,
      set: (value: unknown) => {
        form.set(props.path, value);
        form.clear(props.path);
      },
    }),
    /** For the element people fill in. */
    attrs: computed(() => ({
      id: id.value,
      name: props.path,
      required: required.value,
      disabled: locked.value || undefined,
      'aria-invalid': errors.value.length ? ('true' as const) : undefined,
      'aria-describedby': [props.input.help ? `${id.value}-help` : '', errors.value.length ? `${id.value}-error` : ''].filter(Boolean).join(' ') || undefined,
    })),
    /** An empty question is not a mistake yet: people may come back to it. */
    leave: (): void => {
      afterPress(() => { if (!isEmpty(now())) form.check(props.path, props.input); });
    },
  };
}

export interface InputProps {
  path: string;
  input: InputSchema;
  modelValue?: any;
  attrs: Record<string, unknown>;
}
