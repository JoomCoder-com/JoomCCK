<script setup lang="ts">
// Files go to the server while the person fills in the rest; the form only sends their numbers.
import { computed, nextTick, reactive, ref, useTemplateRef, watch } from 'vue';
import type { InputProps } from '../field';
import { useForm } from '../state';
import { Refused, upload, type Target } from './upload';

interface Known { name: string; size: string; image: string }
interface Row { key: number; file: number; isLink: boolean; name: string; size: string; image: string; url: string; title: string; text: string; share: number | null; error: string; stop?: AbortController }

const AT_ONCE = 2;
const props = defineProps<InputProps>();
const emit = defineEmits<{ 'update:modelValue': [value: Record<string, string | number>[]] }>();
const form = useForm();
const set = props.input.props as unknown as Target & {
  files: Record<number, Known>; most: number; bytes: number; endings: string[]; largest: string; titles: boolean; texts: boolean; moves: boolean; canSend: boolean; canLink: boolean;
};
const id = String(props.attrs.id);
const root = useTemplateRef<HTMLElement>('root');
const chooser = useTemplateRef<HTMLInputElement>('chooser');
const said = ref('');
const isOver = ref(false);
const queue: { file: File; row: Row }[] = [];
let count = 0;
let running = 0;

const make = (more: Partial<Row>): Row => ({ key: ++count, file: 0, isLink: false, name: '', size: '', image: '', url: '', title: '', text: '', share: null, error: '', ...more });
const rows = reactive<Row[]>((Array.isArray(props.modelValue) ? props.modelValue as Record<string, string | number>[] : []).flatMap((row) => {
  const known = set.files?.[Number(row.file)];
  if (!known && !row.url) return [];
  return [make({ ...known, file: Number(row.file ?? 0), isLink: !known, url: String(row.url ?? ''), title: String(row.title ?? ''), text: String(row.text ?? '') })];
}));
const files = computed(() => rows.filter((row) => !row.isLink && !row.error));

watch(rows, () => {
  emit('update:modelValue', rows.filter((row) => !row.error && (row.isLink ? row.url.trim() !== '' : row.file > 0)).map((row) => ({
    ...(row.isLink ? { url: row.url } : { file: row.file }), ...(set.titles ? { title: row.title } : {}), ...(set.texts ? { text: row.text } : {}),
  })));
}, { deep: true });

// The form waits for files that are still on their way.
form.beforeSend(props.path, async () => {
  while (running > 0 || queue.length) await new Promise((resolve) => { setTimeout(resolve, 100); });
  await nextTick();
  return rows.some((row) => row.error) ? form.text('fileCheck') : undefined;
});

function choose(chosen: Iterable<File>): void {
  for (const file of chosen) {
    // Where only one file fits, the new one takes the place of the old one.
    if (set.most === 1) for (const old of rows.filter((row) => !row.isLink)) drop(old);

    if (files.value.length >= set.most) {
      said.value = form.text('fileFull', set.most);
      return;
    }

    const isKind = set.endings.includes(file.name.split('.').pop()?.toLowerCase() ?? '');
    rows.push(make({ name: file.name, error: !isKind ? form.text('fileEnding', set.endings.join(', ')) : file.size > set.bytes ? form.text('fileLarge', set.largest) : '' }));
    const row = rows[rows.length - 1];

    if (!row.error) {
      if (file.type.startsWith('image/') && file.size < 3e7) row.image = URL.createObjectURL(file);
      row.share = 0;
      queue.push({ file, row });
      form.waiting.value += 1;
    }
  }

  next();
}

function next(): void {
  while (running < AT_ONCE && queue.length) {
    const { file, row } = queue.shift()!;
    row.stop = new AbortController();
    running += 1;
    upload(file, set, () => form.settings.send?.token ?? '', row.stop.signal, (share) => { row.share = share; })
      .then((number) => {
        row.file = number;
        said.value = form.text('fileDone', row.name);
      })
      .catch((reason: unknown) => { row.error = reason instanceof Refused ? reason.message : form.text('fileFailed'); })
      .finally(() => {
        row.share = null;
        running -= 1;
        form.waiting.value -= 1;
        next();
      });
  }
}

function drop(row: Row): void {
  const waits = queue.findIndex((item) => item.row === row);
  if (waits >= 0) {
    queue.splice(waits, 1);
    form.waiting.value -= 1;
  }
  row.stop?.abort();
  rows.splice(rows.indexOf(row), 1);
  if (row.image.startsWith('blob:')) URL.revokeObjectURL(row.image);
}

async function remove(row: Row): Promise<void> {
  const at = rows.indexOf(row);
  drop(row);
  said.value = form.text('fileRemoved', row.name || row.url);
  await nextTick();
  (root.value?.querySelectorAll<HTMLElement>('[data-do="remove"]')[Math.min(at, rows.length - 1)] ?? chooser.value ?? root.value?.querySelector<HTMLElement>('[data-do="link"]'))?.focus();
}

function move(row: Row, step: number, event: Event): void {
  const at = rows.indexOf(row);
  if (at + step < 0 || at + step >= rows.length) return;
  rows.splice(at + step, 0, ...rows.splice(at, 1));
  void nextTick(() => (event.target as HTMLElement).focus());
}

async function addLink(): Promise<void> {
  rows.push(make({ isLink: true }));
  await nextTick();
  root.value?.querySelector<HTMLElement>('li:last-child input')?.focus();
}

// With a mouse a row can also be dragged by its picture. The buttons do the same for everybody else.
const dragged = ref<Row | null>(null);
function drag(row: Row, event: DragEvent): void {
  dragged.value = row;
  event.dataTransfer?.setData('text/plain', '');
  event.dataTransfer?.setDragImage((event.target as HTMLElement).closest('li')!, 20, 20);
}
function dragOver(row: Row, event: DragEvent): void {
  if (!dragged.value) return;
  event.preventDefault();
  if (row === dragged.value) return;
  const box = (event.currentTarget as HTMLElement).getBoundingClientRect();
  const from = rows.indexOf(dragged.value);
  const isAbove = event.clientY < box.top + box.height / 2;
  const to = rows.indexOf(row) + (isAbove ? 0 : 1) - (from < rows.indexOf(row) ? 1 : 0);
  if (to !== from) rows.splice(to, 0, ...rows.splice(from, 1));
}

const holdsFiles = (event: DragEvent): boolean => set.canSend && !props.attrs.disabled && !dragged.value && (event.dataTransfer?.types.includes('Files') ?? false);
function over(event: DragEvent): void {
  if (!holdsFiles(event)) return;
  event.preventDefault();
  isOver.value = true;
}
function away(event: DragEvent): void {
  if (!root.value?.contains(event.relatedTarget as Node | null)) isOver.value = false;
}
function dropped(event: DragEvent): void {
  if (!holdsFiles(event)) return;
  event.preventDefault();
  isOver.value = false;
  choose([...(event.dataTransfer?.files ?? [])]);
}
function changed(event: Event): void {
  const input = event.target as HTMLInputElement;
  choose([...(input.files ?? [])]);
  // The same file can be chosen again after a mistake.
  input.value = '';
}
</script>

<template>
  <div ref="root" class="jcck-files" :class="{ 'jcck-files-over': isOver }" @dragover="over" @dragleave="away" @drop="dropped">
    <ul class="jcck-files-rows">
      <li v-for="row in rows" :key="row.key" class="jcck-file" :class="{ 'jcck-file-failed': row.error, 'jcck-file-dragged': row === dragged }" @dragover="dragOver(row, $event)">
        <span v-if="row.image" class="jcck-file-preview" :draggable="set.moves" @dragstart="drag(row, $event)" @dragend="dragged = null"><img :src="row.image" alt="" draggable="false"></span>
        <div class="jcck-file-texts">
          <label v-if="row.isLink">{{ form.text('fileUrl') }}<input v-model="row.url" class="jcck-control" type="text" maxlength="4000" placeholder="https://"></label>
          <template v-else>
            <p class="jcck-file-name">{{ row.name }} <small>{{ row.size }}</small></p>
            <progress v-if="row.share !== null" max="1" :value="row.share" :aria-label="row.name" />
            <p v-if="row.error" class="jcck-error" role="alert">{{ row.error }}</p>
          </template>
          <label v-if="set.titles && !row.error">{{ form.text('fileTitle') }}<input v-model="row.title" class="jcck-control" type="text" maxlength="190"></label>
          <label v-if="set.texts && !row.error">{{ form.text('fileText') }}<textarea v-model="row.text" class="jcck-control" rows="2" maxlength="2000" /></label>
        </div>
        <div v-if="!attrs.disabled" class="jcck-tools">
          <button v-if="set.moves" class="jcck-button" type="button" :aria-label="form.text('up', row.name || row.url)" @click="move(row, -1, $event)">&uarr;</button>
          <button v-if="set.moves" class="jcck-button" type="button" :aria-label="form.text('down', row.name || row.url)" @click="move(row, 1, $event)">&darr;</button>
          <button class="jcck-button" type="button" data-do="remove" :aria-label="form.text('remove', row.name || row.url)" @click="remove(row)">&times;</button>
        </div>
      </li>
    </ul>
    <div v-if="set.canSend && !attrs.disabled" class="jcck-files-drop">
      <label class="jcck-button" :for="id">{{ form.text(set.most > 1 ? 'fileMany' : 'fileOne') }}</label>
      <input :id="id" ref="chooser" class="jcck-unseen" type="file" :accept="`.${set.endings.join(',.')}`" :multiple="set.most > 1" :aria-describedby="`${id}-hint`" @change="changed">
      <span class="jcck-files-or">{{ form.text('fileDrop') }}</span>
      <small :id="`${id}-hint`" class="jcck-help">{{ form.text('fileHint', set.endings.join(', ').toUpperCase(), set.largest) }}{{ set.most > 1 && set.most < 200 ? ` ${form.text('fileMost', set.most)}` : '' }}</small>
    </div>
    <button v-if="set.canLink && !attrs.disabled" class="jcck-button" type="button" data-do="link" @click="addLink">{{ form.text('fileLink') }}</button>
    <p class="jcck-files-status" role="status">{{ said }}</p>
  </div>
</template>
