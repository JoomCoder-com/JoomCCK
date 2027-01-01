<script setup lang="ts">
// A text box with a list to choose from, for one value or several. The list can come from the server, and new words
// can be allowed. Keys and roles follow the combobox pattern of the ARIA authoring practices.
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import { afterPress } from '../press';
import { useForm } from '../state';
import type { InputSchema, Option } from '../types';

const props = defineProps<{ input: InputSchema; attrs: Record<string, unknown>; options: Option[]; chosen: string[] }>();
const emit = defineEmits<{ choose: [values: string[]]; blur: [] }>();
const form = useForm();

const LIMIT = 100;
const box = useTemplateRef<HTMLInputElement>('box');
const list = useTemplateRef<HTMLElement>('list');
const typed = ref('');
const isOpen = ref(false);
const active = ref(-1);
const found = ref<Option[]>([]);
const said = ref('');
const id = String(props.attrs.id);
const more = (name: string): unknown => props.input.props?.[name];
const plain = (text: string): string => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase().trim();

/** What the server found is not in the list of the question. */
const names = ref<Record<string, string>>({});
const textOf = (value: string): string => props.options.find((option) => option.value === value)?.text ?? names.value[value] ?? value;
const isFull = computed(() => props.input.multiple === true && Number(more('most') ?? 0) > 0 && props.chosen.length >= Number(more('most')));

const choices = computed<(Option & { isNew?: boolean })[]>(() => {
  const words = plain(typed.value).split(/\s+/).filter(Boolean);
  const all = more('url') && words.length ? found.value : props.options;
  const fits = all.filter((option) => !(props.input.multiple && props.chosen.includes(option.value)) && words.every((word) => plain(option.text).includes(word)));
  const title = typed.value.trim();
  const isKnown = [...all.map((option) => option.text), ...props.chosen].some((text) => plain(text) === plain(title));

  return [...fits.slice(0, LIMIT), ...(more('isOpen') && title !== '' && !isKnown ? [{ value: title, text: form.text('new', title), isNew: true }] : [])];
});

let timer = 0;
let asked = 0;
watch(typed, (text) => {
  active.value = -1;
  if (!more('url')) return;
  window.clearTimeout(timer);
  timer = window.setTimeout(async () => {
    const mine = ++asked;
    if (text.trim() === '') return;
    try {
      const answer = await (await fetch(`${String(more('url'))}&like=${encodeURIComponent(text.trim())}`)).json() as Option[];
      if (mine === asked) found.value = answer;
    } catch { /* The words can still be typed in full. */ }
  }, 200);
});
watch(choices, (now) => { if (isOpen.value && typed.value !== '') said.value = now.length ? form.text('found', now.length) : form.text('none'); });

function open(): void {
  if (!isFull.value) isOpen.value = true;
}

function close(): void {
  isOpen.value = false;
  active.value = -1;
}

function pick(option: Option | undefined): void {
  if (!option || option.closed) return;
  names.value[option.value] = option.text;
  emit('choose', props.input.multiple ? [...props.chosen, option.value] : [option.value]);
  said.value = form.text('chosen', textOf(option.value));
  // Who chooses from the list may want more of it. Who types a word is done with it, and the list would hide what is below.
  if (!props.input.multiple || isFull.value || typed.value !== '') close();
  typed.value = '';
  active.value = -1;
}

async function remove(value: string): Promise<void> {
  emit('choose', props.chosen.filter((item) => item !== value));
  await nextTick();
  box.value?.focus();
}

function move(step: number): void {
  if (!isOpen.value) {
    open();
    return;
  }
  const count = choices.value.length;
  for (let i = 0; i < count; i++) {
    active.value = (active.value + step + count + (active.value < 0 && step < 0 ? 1 : 0)) % count;
    if (!choices.value[active.value].closed) break;
  }
  void nextTick(() => list.value?.querySelector('[data-active]')?.scrollIntoView({ block: 'nearest' }));
}

function press(event: KeyboardEvent): void {
  if (event.isComposing) return;
  if (event.key === 'ArrowDown') move(1);
  else if (event.key === 'ArrowUp') move(-1);
  else if (event.key === 'Escape' && isOpen.value) close();
  else if (event.key === 'Enter' && (isOpen.value || typed.value !== '')) pick(choices.value[active.value] ?? (typed.value.trim() !== '' ? choices.value.find((option) => plain(option.text) === plain(typed.value) || option.isNew) ?? choices.value[0] : undefined));
  else return;
  event.preventDefault();
}

function leave(event: FocusEvent): void {
  if ((event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) return;
  close();
  afterPress(() => {
    takeTyped();
    emit('blur');
  });
}

/** What was typed in full counts, also without Enter. */
function takeTyped(): void {
  const title = plain(typed.value);
  const same = title === '' ? undefined : choices.value.find((option) => option.isNew || plain(option.text) === title);
  if (same && !isFull.value) pick(same);
  typed.value = '';
}
form.beforeSend(String(props.attrs.name), takeTyped);
</script>

<template>
  <div class="jcck-search" @focusout="leave">
    <ul v-if="chosen.length && input.multiple" class="jcck-picked">
      <li v-for="value in chosen" :key="value">{{ textOf(value) }}
        <button type="button" :aria-label="form.text('remove', textOf(value))" @click="remove(value)">&times;</button></li>
    </ul>
    <input
      v-if="!isFull" ref="box" v-bind="attrs" v-model="typed" class="jcck-control" type="text" role="combobox" autocomplete="off" aria-autocomplete="list"
      :aria-expanded="isOpen" :aria-controls="`${id}-list`" :aria-activedescendant="active >= 0 ? `${id}-option-${active}` : undefined"
      :required="Boolean(attrs.required) && !chosen.length" :placeholder="!input.multiple && chosen.length ? textOf(chosen[0]) : (input.placeholder ?? form.text('search'))"
      :class="{ 'jcck-control-chosen': !input.multiple && chosen.length }" @click="open" @input="open" @keydown="press"
    >
    <button v-if="!input.multiple && chosen.length && !attrs.required" class="jcck-link" type="button" @click="emit('choose', [])">{{ form.text('clear') }}</button>
    <ul v-show="isOpen && choices.length" :id="`${id}-list`" ref="list" class="jcck-options" role="listbox" :aria-labelledby="`${id}-label`" :aria-multiselectable="input.multiple || undefined">
      <li
        v-for="(option, i) in choices" :id="`${id}-option-${i}`" :key="option.value" role="option" :aria-selected="chosen.includes(option.value)" :aria-disabled="option.closed || undefined"
        :data-active="i === active ? '' : undefined" :style="option.level ? { paddingInlineStart: `${0.75 + option.level * 1.25}rem` } : undefined" @mousedown.prevent @click="pick(option)"
      ><span v-if="more('icons')" :class="`jcck-icon fa fa-${option.value}`" aria-hidden="true" /> {{ option.text }}</li>
    </ul>
    <p class="jcck-unseen" role="status">{{ said }}</p>
  </div>
</template>
