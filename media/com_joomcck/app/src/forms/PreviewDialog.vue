<script setup lang="ts">
// Shows the page a record would have. It is a page of its own, so the form keeps its place and its answers.
import { useTemplateRef, watch } from 'vue';
import { useForm } from './state';

const page = defineModel<string>({ required: true });
const form = useForm();
const dialog = useTemplateRef<HTMLDialogElement>('dialog');
const frame = useTemplateRef<HTMLIFrameElement>('frame');

watch(page, (html) => { if (html) dialog.value?.showModal(); }, { flush: 'post' });

/** Links would lead away from what is not saved yet. What the page does on itself, such as a slideshow, still works. */
function calm(): void {
  const inside = frame.value?.contentDocument;
  inside?.addEventListener('submit', (event) => event.preventDefault());
  inside?.addEventListener('click', (event) => {
    const link = (event.target as Element).closest?.('a[href]');
    if (link && !link.getAttribute('href')!.startsWith('#')) event.preventDefault();
  });
  // The keys pressed in there never get to this page.
  inside?.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !inside.querySelector('dialog[open]')) dialog.value?.close(); });
}
</script>

<template>
  <dialog ref="dialog" class="jcck-preview-dialog" aria-labelledby="jcck-preview-title" closedby="any" @close="page = ''">
    <header class="jcck-preview-head">
      <h1 id="jcck-preview-title">{{ form.text('preview') }}</h1>
      <p>{{ form.text('previewNote') }}</p>
      <button class="jcck-button" type="button" autofocus @click="dialog?.close()">{{ form.text('previewClose') }}</button>
    </header>
    <iframe v-if="page" ref="frame" :srcdoc="page" :title="form.text('preview')" @load="calm" />
  </dialog>
</template>
