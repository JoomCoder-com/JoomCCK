<script setup lang="ts">
// Joomla's editor, whichever plugin that is. Its value is read when the form is sent.
import { onBeforeUnmount, useTemplateRef, watch } from 'vue';
import { useDrawn } from '../drawn';
import type { InputProps } from '../field';
import { useForm } from '../state';

/** Joomla's disable() switches it on with true. */
interface Editor { getValue(): string; disable(isOn: boolean): unknown; getRawInstance?(): { initialized?: boolean; mode?: { set(mode: string): void } } }
interface Editors { get(id: string): Editor | false }

const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: string]; blur: [] }>();
const form = useForm();
const host = useTemplateRef<HTMLElement>('host');

/** The editors of Joomla, by the name its import map gives them. */
async function editors(): Promise<Editors | undefined> {
  const name = 'editor-api';
  try { return ((await import(/* @vite-ignore */ name)) as { JoomlaEditor: Editors }).JoomlaEditor; } catch { return undefined; }
}

/** Joomla changes the id it is given, so the page knows it best. */
const area = (): HTMLTextAreaElement | null => host.value?.querySelector('textarea') ?? null;
const find = async (): Promise<Editor | false | undefined> => { const id = area()?.id; return id !== undefined && (await editors())?.get(id); };

// The writing area is a page of its own, made later by the editor: it gets the name of the question.
const naming = new MutationObserver(() => {
  for (const frame of host.value?.querySelectorAll('iframe') ?? []) if (!frame.title) frame.title = props.input.label ?? '';
  if (props.attrs.disabled) void lock();
});

let done: { editor?: Editor; isLocked: boolean } = { isLocked: false };

async function lock(): Promise<void> {
  const editor = await find();
  const isLocked = Boolean(props.attrs.disabled);
  if (!editor || (done.editor === editor ? done.isLocked === isLocked : !isLocked)) return;

  done = { editor, isLocked };
  // Joomla's own way calls what TinyMCE does not have any more since its version 6.
  const mode = editor.getRawInstance?.()?.mode;
  if (mode?.set) mode.set(isLocked ? 'readonly' : 'design');
  else editor.disable(!isLocked);
}
watch(() => props.attrs.disabled, lock);

useDrawn(form, props.path, host, (element) => {
  naming.observe(element, { childList: true, subtree: true });
  form.beforeSend(props.path, async () => {
    const editor = await find();
    // While TinyMCE is still loading, it says that it is empty. The text is in the textarea then.
    const isReady = editor && editor.getRawInstance?.()?.initialized !== false;
    emit('update:modelValue', isReady ? editor.getValue() : (area()?.value ?? ''));
  });
});
onBeforeUnmount(() => naming.disconnect());
</script>

<template>
  <div ref="host" class="jcck-editor" />
</template>
