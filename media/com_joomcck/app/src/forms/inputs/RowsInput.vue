<script setup lang="ts">
import { computed, nextTick, useTemplateRef } from 'vue';
import type { InputProps } from '../field';
import { partFor } from '../registry';
import { limitOf } from '../rules';
import { useForm } from '../state';

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: unknown[]] }>();
const form = useForm();
const root = useTemplateRef<HTMLElement>('root');
const field = partFor('field', form.settings.parts.field);

const rows = computed<unknown[]>(() => (Array.isArray(props.modelValue) ? props.modelValue : []));
const most = computed(() => limitOf(props.input, 'max_items') ?? Infinity);
// There is always a row to write in. It only becomes a value when somebody does.
const count = computed(() => Math.max(1, rows.value.length));

async function focus(row: number, selector: string): Promise<void> {
  await nextTick();
  const element = root.value?.children[row];
  (element?.querySelector<HTMLElement>(selector) ?? element?.querySelector<HTMLElement>('input, select, textarea, button'))?.focus();
}

function add(): void {
  emit('update:modelValue', rows.value.length ? [...rows.value, {}] : [{}, {}]);
  void focus(count.value, 'input, select, textarea');
}

function remove(i: number): void {
  emit('update:modelValue', rows.value.filter((_row, at) => at !== i));
  void focus(Math.min(i, count.value - 2), '[data-do="remove"]');
}

function move(i: number, step: number): void {
  const list = [...rows.value];
  list.splice(i + step, 0, ...list.splice(i, 1));
  emit('update:modelValue', list);
  void focus(i + step, step < 0 ? '[data-do="up"]' : '[data-do="down"]');
}
</script>

<template>
  <div class="jcck-rows-input">
    <ol ref="root" class="jcck-rows-list">
      <li v-for="i in count" :key="i" class="jcck-rows-row">
        <div class="jcck-form-row">
          <component :is="field" v-for="(part, name) in input.inputs" :key="name" :path="`${path}.${i - 1}.${name}`" :input="part" />
        </div>
        <div v-if="most > 1 && rows.length" class="jcck-tools">
          <button v-if="i > 1" type="button" class="jcck-button" data-do="up" :aria-label="form.text('up', form.text('entry', i))" @click="move(i - 1, -1)">&uarr;</button>
          <button v-if="i < rows.length" type="button" class="jcck-button" data-do="down" :aria-label="form.text('down', form.text('entry', i))" @click="move(i - 1, 1)">&darr;</button>
          <button type="button" class="jcck-button" data-do="remove" :aria-label="form.text('remove', form.text('entry', i))" @click="remove(i - 1)">&times;</button>
        </div>
      </li>
    </ol>
    <button v-if="count < most" type="button" class="jcck-button" @click="add">{{ form.text('add') }}</button>
  </div>
</template>
