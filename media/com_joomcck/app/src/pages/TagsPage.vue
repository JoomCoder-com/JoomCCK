<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import PageHead from '../components/PageHead.vue';
import { call, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface Row { id: number; title: string; hits: number; records: number }

const PAGE = 50;
const SORTS = ['title', 'records', 'hits', 'newest'];
const search = ref('');
const sort = ref('title');
const unused = ref('');
const start = ref(0);
const { data, error, reload } = useLoad(() => call<{ total: number; items: Row[] }>('tags.list', {
  search: search.value,
  sort: sort.value,
  unused: unused.value !== '',
  start: start.value,
}));

const problem = ref('');
const told = ref('');
const busy = ref(false);
/** What is open below the head: one thing at a time. */
const open = ref<'' | 'add' | 'merge' | 'delete'>('');
const titles = ref('');
const box = ref<HTMLTextAreaElement>();
/** The chosen tags stay chosen on other pages of the list: two that belong together are rarely next to each other. */
const chosen = ref<Map<number, Row>>(new Map());
const into = ref(0);
const renaming = ref<{ id: number; title: string } | null>(null);
const chosenRows = computed(() => [...chosen.value.values()]);

function find(): void {
  start.value = 0;
  void reload();
}

function page(step: number): void {
  start.value = Math.max(0, start.value + step * PAGE);
  void reload();
}

async function run<T>(action: string, request: Record<string, unknown>): Promise<T | null> {
  if (busy.value) return null;

  busy.value = true;
  problem.value = told.value = '';

  try {
    const answer = await call<T>(action, request);
    await reload();
    // The last ones of the last page are gone.
    if (start.value > 0 && !data.value?.items.length) find();

    return answer;
  } catch (reason) {
    problem.value = (reason as Error).message;

    return null;
  } finally {
    busy.value = false;
  }
}

function choose(row: Row, on: boolean): void {
  if (on) chosen.value.set(row.id, row);
  else chosen.value.delete(row.id);

  if (open.value !== 'add') open.value = '';
}

async function openAdd(): Promise<void> {
  open.value = open.value === 'add' ? '' : 'add';
  await nextTick();
  box.value?.focus();
}

function openMerge(): void {
  into.value = [...chosenRows.value].sort((a, b) => b.records - a.records)[0]?.id ?? 0;
  open.value = 'merge';
}

async function add(): Promise<void> {
  const answer = await run<{ added: number }>('tags.add', { titles: titles.value });

  if (answer) {
    titles.value = open.value = '';
    told.value = t('TAGS_ADDED', answer.added);
  }
}

async function merge(): Promise<void> {
  if (await run('tags.merge', { ids: chosenRows.value.map((row) => row.id), into: into.value })) finish();
}

async function remove(): Promise<void> {
  if (await run('tags.delete', { ids: chosenRows.value.map((row) => row.id) })) finish();
}

function finish(): void {
  chosen.value.clear();
  open.value = '';
}

async function edit(row: Row, event: Event): Promise<void> {
  const place = (event.currentTarget as HTMLElement).closest('li');
  renaming.value = { id: row.id, title: row.title };
  await nextTick();
  place?.querySelector<HTMLInputElement>('input[type="text"]')?.select();
}

async function rename(): Promise<void> {
  if (renaming.value && (await run('tags.rename', renaming.value))) renaming.value = null;
}
</script>

<template>
  <PageHead :title="t('TAGS')">
    <button type="button" class="jcck-btn jcck-btn-primary" :aria-expanded="open === 'add'" @click="openAdd">{{ t('ADD_TAGS') }}</button>
  </PageHead>
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>
  <p role="status" class="jcck-help jcck:empty:hidden">{{ told }}</p>

  <form v-if="open === 'add'" class="jcck-panel" @submit.prevent="add">
    <label for="jcck-tags" class="jcck-label">{{ t('TITLES') }}</label>
    <textarea id="jcck-tags" ref="box" v-model="titles" rows="5" class="jcck-control" aria-describedby="jcck-tags-help" />
    <p id="jcck-tags-help" class="jcck-help jcck:mb-3!">{{ t('ADD_TAGS_HELP') }}</p>
    <div class="jcck:flex jcck:gap-2">
      <button type="submit" class="jcck-btn jcck-btn-primary" :disabled="busy || !titles.trim()">{{ t('ADD_TAGS') }}</button>
      <button type="button" class="jcck-btn" @click="open = ''">{{ t('CANCEL') }}</button>
    </div>
  </form>

  <form class="jcck:mb-4 jcck:flex jcck:flex-wrap jcck:gap-2" role="search" @submit.prevent="find">
    <input v-model="search" type="search" class="jcck-control jcck:max-w-xs" :placeholder="t('SEARCH')" :aria-label="t('SEARCH')">
    <select v-model="unused" class="jcck-control jcck:max-w-48" :aria-label="t('TAGS')" @change="find">
      <option value="">{{ t('ALL_TAGS') }}</option>
      <option value="1">{{ t('UNUSED_TAGS') }}</option>
    </select>
    <select v-model="sort" class="jcck-control jcck:max-w-48" :aria-label="t('SORT')" @change="find">
      <option v-for="name in SORTS" :key="name" :value="name">{{ t(`SORT_${name.toUpperCase()}`) }}</option>
    </select>
    <button type="submit" class="jcck-btn">{{ t('SEARCH') }}</button>
  </form>

  <section v-if="chosen.size" class="jcck-panel" :aria-label="t('N_CHOSEN', chosen.size)">
    <div class="jcck:flex jcck:flex-wrap jcck:items-center jcck:gap-2">
      <span class="jcck:grow">{{ t('N_CHOSEN', chosen.size) }}: {{ chosenRows.map((row) => row.title).join(', ') }}</span>
      <button v-if="chosen.size > 1" type="button" class="jcck-btn" :aria-expanded="open === 'merge'" @click="openMerge">{{ t('MERGE') }}</button>
      <button type="button" class="jcck-btn" :aria-expanded="open === 'delete'" @click="open = 'delete'">{{ t('DELETE') }}</button>
      <button type="button" class="jcck-btn" @click="finish">{{ t('CANCEL') }}</button>
    </div>
    <form v-if="open === 'merge'" class="jcck:mt-4" @submit.prevent="merge">
      <label for="jcck-into" class="jcck-label">{{ t('MERGE_INTO') }}</label>
      <select id="jcck-into" v-model="into" class="jcck-control jcck:max-w-xs" aria-describedby="jcck-into-help">
        <option v-for="row in chosenRows" :key="row.id" :value="row.id">{{ row.title }}</option>
      </select>
      <p id="jcck-into-help" class="jcck-help jcck:mb-3!">{{ t('MERGE_HELP') }}</p>
      <button type="submit" class="jcck-btn jcck-btn-primary" :disabled="busy">{{ t('MERGE') }}</button>
    </form>
    <div v-if="open === 'delete'" class="jcck:mt-4">
      <p>{{ t('DELETE_TAGS_ASK') }}</p>
      <div class="jcck:flex jcck:gap-2">
        <button type="button" class="jcck-btn jcck-btn-primary" :disabled="busy" @click="remove">{{ t('DELETE') }}</button>
        <button type="button" class="jcck-btn" @click="open = ''">{{ t('KEEP') }}</button>
      </div>
    </div>
  </section>

  <p v-if="!data && !error" class="jcck-help">{{ t('LOADING') }}</p>
  <template v-else-if="data">
    <p v-if="!data.items.length" class="jcck-panel jcck-help jcck:py-10 jcck:text-center">{{ t(search || unused ? 'NO_TAG_MATCH' : 'NO_TAGS') }}</p>
    <ul v-else class="jcck-list" :aria-busy="busy">
      <li v-for="row in data.items" :key="row.id" class="jcck:py-2!">
        <input type="checkbox" class="jcck-check" :checked="chosen.has(row.id)" :aria-label="t('CHOOSE_X', row.title)" @change="choose(row, ($event.target as HTMLInputElement).checked)">
        <form v-if="renaming?.id === row.id" class="jcck:flex jcck:grow jcck:gap-2" @submit.prevent="rename" @keydown.esc="renaming = null">
          <input v-model="renaming.title" type="text" maxlength="100" class="jcck-control jcck:max-w-xs" :aria-label="t('RENAME_X', row.title)">
          <button type="submit" class="jcck-btn jcck-btn-small" :disabled="busy">{{ t('SAVE') }}</button>
          <button type="button" class="jcck-btn jcck-btn-small" @click="renaming = null">{{ t('CANCEL') }}</button>
        </form>
        <template v-else>
          <span class="jcck:grow jcck:font-medium">{{ row.title }}</span>
          <span class="jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ t('N_RECORDS', row.records) }}</span>
          <span class="jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ t('N_OPENED', row.hits) }}</span>
          <button type="button" class="jcck-btn jcck-btn-small" :aria-label="t('RENAME_X', row.title)" @click="edit(row, $event)">{{ t('RENAME') }}</button>
        </template>
      </li>
    </ul>
    <div v-if="data.total > PAGE" class="jcck:mt-4 jcck:flex jcck:items-center jcck:gap-3">
      <button type="button" class="jcck-btn" :disabled="start === 0" @click="page(-1)">{{ t('PREVIOUS') }}</button>
      <span class="jcck:text-sm">{{ t('RANGE', start + 1, Math.min(start + PAGE, data.total), data.total) }}</span>
      <button type="button" class="jcck-btn" :disabled="start + PAGE >= data.total" @click="page(1)">{{ t('NEXT') }}</button>
    </div>
  </template>
</template>
