<script setup lang="ts">
// The same questions several times. A row is a line, or a card when there is more in it; "folded" cards open one by one.
import { computed, nextTick, reactive, toRaw, useTemplateRef, watch } from 'vue';
import type { InputProps } from '../field';
import { partFor } from '../registry';
import { askedIn, kindOf } from '../rows';
import { isEmpty, limitOf } from '../rules';
import { useForm } from '../state';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: unknown[]] }>();
const form = useForm();
const root = useTemplateRef<HTMLElement>('root');
const field = partFor('field', form.settings.parts.field);
const look = computed(() => (props.input.props?.look === 'cards' ? 'cards' : 'lines'));
const isFolded = computed(() => props.input.props?.folded === true);
const addText = computed(() => String(props.input.props?.add ?? '') || form.text('add'));

const rows = computed<unknown[]>(() => (Array.isArray(props.modelValue) ? props.modelValue : []));
const most = computed(() => limitOf(props.input, 'max_items') ?? Infinity);
// There is always a row to write in. It only becomes a value when somebody does.
const count = computed(() => Math.max(1, Math.min(limitOf(props.input, 'min_items') ?? 1, most.value), rows.value.length));

// A row keeps its place on the page and what is open in it when others are sorted or removed.
const known = new WeakMap<object, number>();
const waiting = new Map<number, number>();
let latest = 0;

function keyOf(place: number): number {
  const row = toRaw(rows.value[place]);
  if (row === null || typeof row !== 'object') {
    if (!waiting.has(place)) waiting.set(place, ++latest);
    return waiting.get(place)!;
  }
  if (!known.has(row)) known.set(row, waiting.get(place) ?? ++latest);
  waiting.delete(place);
  return known.get(row)!;
}

const keys = computed(() => Array.from({ length: count.value }, (_row, i) => keyOf(i)));

/** By key. The rows from before are closed, new ones are open. */
const open = reactive<Record<number, boolean>>(Object.fromEntries(isFolded.value ? keys.value.slice(0, rows.value.length).map((key) => [key, false]) : []));

const cards = computed(() => keys.value.map((key, i) => {
  const at = `${props.path}.${i}`;
  const asked = askedIn(props.input, rows.value[i], at);
  const others = new Set(Object.values(asked).flatMap(({ languages = [] }) => languages));
  const parts = Object.entries(asked).map(([name, input]) => ({ path: `${at}.${name}`, input })).filter(({ path, input }) => input.is !== 'hidden' && !others.has(path));
  return { key, parts, name: nameOf(i), title: isFolded.value ? String(form.get(parts[0]?.path ?? '') ?? '') : '', kind: isFolded.value ? kindText(i) : '' };
}));

/** Rows in a row say which question they belong to: the numbers alone are there twice. */
function nameOf(i: number): string {
  const name = form.text('entry', i + 1);
  return /\.\d+\./.test(props.path) && props.input.label ? `${props.input.label}, ${name}` : name;
}

function kindText(i: number): string {
  const { inputs, kinds } = props.input;
  return inputs?.[kinds?.by ?? '']?.options?.find(({ value }) => value === kindOf(props.input, rows.value[i]))?.text ?? '';
}

// What was answered about a row of another kind stays here, for people who only wanted to have a look.
const left = new Map<string, Record<string, unknown>>();
watch(() => (props.input.kinds ? keys.value.map((key, i) => ({ key, i, kind: kindOf(props.input, rows.value[i]) })) : []), (now, before) => {
  for (const { key, i, kind } of now) {
    const was = before.find((one) => one.key === key)?.kind;
    if (was === undefined || was === kind) continue;

    const pathsOf = (one: string): string[] => Object.keys(props.input.kinds?.inputs[one] ?? {});
    const fresh = left.get(`${key} ${kind}`) ?? {};
    left.set(`${key} ${was}`, Object.fromEntries(pathsOf(was).map((path) => [path, form.get(`${props.path}.${i}.${path}`)])));
    for (const path of new Set([...pathsOf(was), ...pathsOf(kind)])) {
      if (fresh[path] !== undefined || form.get(`${props.path}.${i}.${path}`) !== undefined) form.set(`${props.path}.${i}.${path}`, fresh[path]);
    }
  }
});

/** The row a path is in, or -1. */
const rowOf = (path: string): number => (path.startsWith(`${props.path}.`) ? Number.parseInt(path.slice(props.path.length + 1), 10) : -1);
const show = (row: number): void => { if (row in keys.value) open[keys.value[row]] = true; };
form.onReveal((_question, path) => show(rowOf(path)));
watch(() => Object.keys(form.errors).map(rowOf).filter((row) => row >= 0).join(), (wrong) => { if (wrong) wrong.split(',').map(Number).forEach(show); });

/** The button of the row itself, and not of one inside of it. */
const tool = (name: string): string => `:scope > .jcck-tools [data-do="${name}"]`;

async function focus(row: number, selector: string): Promise<void> {
  await nextTick();
  const element = root.value?.children[row];
  (element?.querySelector<HTMLElement>(selector) ?? element?.querySelector<HTMLElement>('summary, input, select, textarea, button'))?.focus();
}

function add(): void {
  emit('update:modelValue', [...Array.from({ length: count.value }, (_row, i) => rows.value[i] ?? {}), {}]);
  void focus(count.value, 'input, select, textarea');
}

function remove(i: number): void {
  emit('update:modelValue', rows.value.filter((_row, at) => at !== i));
  void focus(Math.max(0, Math.min(i, rows.value.length - 2)), tool('remove'));
}

function move(i: number, step: number): void {
  const list = [...rows.value];
  list.splice(i + step, 0, ...list.splice(i, 1));
  emit('update:modelValue', list);
  void focus(i + step, tool(step < 0 ? 'up' : 'down'));
}
</script>

<template>
  <div class="jcck-rows-input">
    <ol ref="root" class="jcck-rows-list" :class="`jcck-rows-${look}`">
      <li v-for="({ key, parts, name, title, kind }, i) in cards" :key="key" class="jcck-rows-row">
        <component
          :is="isFolded ? 'details' : 'div'" class="jcck-rows-body" v-bind="isFolded ? { open: open[key] ?? true } : { role: 'group', 'aria-label': name }"
          @toggle.self="open[key] = ($event.target as HTMLDetailsElement).open"
        >
          <summary v-if="isFolded" class="jcck-rows-title">
            <span>{{ title || name }}</span> <small v-if="kind && !isEmpty(title)">{{ kind }}</small>
          </summary>
          <div v-else-if="look === 'cards'" class="jcck-rows-title" aria-hidden="true">{{ name }}</div>
          <div :class="look === 'cards' ? 'jcck-rows-parts' : 'jcck-form-row'">
            <component :is="field" v-for="part in parts" :key="part.path.slice(path.length + String(i).length + 2)" :path="part.path" :input="part.input" />
          </div>
        </component>
        <div v-if="most > 1" class="jcck-tools">
          <button v-if="i > 0 && i < rows.length" type="button" class="jcck-button" data-do="up" :aria-label="form.text('up', title || name)" @click="move(i, -1)">&uarr;</button>
          <button v-if="i < rows.length - 1" type="button" class="jcck-button" data-do="down" :aria-label="form.text('down', title || name)" @click="move(i, 1)">&darr;</button>
          <button v-if="i < rows.length" type="button" class="jcck-button" data-do="remove" :aria-label="form.text('remove', title || name)" @click="remove(i)">&times;</button>
        </div>
      </li>
    </ol>
    <button v-if="count < most" type="button" class="jcck-button" @click="add">{{ addText }}</button>
  </div>
</template>
