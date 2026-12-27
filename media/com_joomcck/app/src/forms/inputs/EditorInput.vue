<script setup lang="ts">
// Joomla's editor, whichever plugin that is. Its value is read when the form is sent.
import { onBeforeUnmount, useTemplateRef } from 'vue';
import { useDrawn } from '../drawn';
import type { InputProps } from '../field';
import { useForm } from '../state';

interface Editors { get(id: string): { getValue(): string } | false }

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
const form = useForm();
const host = useTemplateRef<HTMLElement>('host');

/** The editors of Joomla, by the name its import map gives them. */
async function editors(): Promise<Editors | undefined> {
  const name = 'editor-api';
  try { return ((await import(/* @vite-ignore */ name)) as { JoomlaEditor: Editors }).JoomlaEditor; } catch { return undefined; }
}

// The writing area is a page of its own, made later by the editor: it gets the name of the question.
const naming = new MutationObserver(() => {
  for (const frame of host.value?.querySelectorAll('iframe') ?? []) if (!frame.title) frame.title = props.input.label ?? '';
});

useDrawn(form, props.path, host, (element) => {
  naming.observe(element, { childList: true, subtree: true });
  form.beforeSend(props.path, async () => {
    // Joomla changes the id it is given, so the page knows it best.
    const area = element.querySelector('textarea');
    const editor = area && (await editors())?.get(area.id);
    emit('update:modelValue', editor ? editor.getValue() : (area?.value ?? ''));
  });
});
onBeforeUnmount(() => naming.disconnect());
</script>

<template>
  <div ref="host" class="jcck-editor" />
</template>
