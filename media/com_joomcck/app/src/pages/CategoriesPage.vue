<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import PageHead from '../components/PageHead.vue';
import StateBadge from '../components/StateBadge.vue';
import { call, siteUrl, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface Row { id: number; parentId: number; level: number; title: string; state: number; records: number }
interface Tree { title: string; items: Row[] }
type Place = 'before' | 'inside' | 'after';

const props = defineProps<{ id: string }>();
const appId = Number(props.id);
const { data, error, reload } = useLoad(() => call<Tree>('categories.list', { appId }));

const search = ref('');
const problem = ref('');
const busy = ref(false);
/** The category the new ones go below: 0 for the top, null when nothing is added. */
const addTo = ref<number | null>(null);
const titles = ref('');
const box = ref<HTMLTextAreaElement>();
const dragged = ref<number | null>(null);
const over = ref<{ id: number; place: Place } | null>(null);

const items = computed(() => data.value?.items ?? []);
const byId = computed(() => new Map(items.value.map((row) => [row.id, row])));

/** With a search: what matches, and what is above it. */
const shown = computed(() => {
  const words = search.value.trim().toLowerCase();

  if (!words) return items.value;

  const ids = new Set<number>();

  for (const row of items.value) {
    if (!row.title.toLowerCase().includes(words)) continue;

    for (let next: Row | undefined = row; next && !ids.has(next.id); next = byId.value.get(next.parentId)) ids.add(next.id);
  }

  return items.value.filter((row) => ids.has(row.id));
});

const neighbours = computed(() => {
  const groups = new Map<number, Row[]>();

  for (const row of items.value) groups.set(row.parentId, [...(groups.get(row.parentId) ?? []), row]);

  return groups;
});

const siblings = (row: Row): Row[] => neighbours.value.get(row.parentId) ?? [];
const nextTo = (row: Row, step: number): Row | undefined => siblings(row)[siblings(row).indexOf(row) + step];

function isBelow(id: number, above: number): boolean {
  for (let next = byId.value.get(id); next; next = byId.value.get(next.parentId)) {
    if (next.id === above) return true;
  }

  return false;
}

async function run(action: string, request: Record<string, unknown>): Promise<boolean> {
  if (busy.value) return false;

  busy.value = true;
  problem.value = '';

  try {
    data.value = await call<Tree>(action, request);

    return true;
  } catch (reason) {
    problem.value = (reason as Error).message;
    await reload();

    return false;
  } finally {
    busy.value = false;
  }
}

const move = (id: number, parentId: number, before = 0): Promise<boolean> => run('categories.move', { id, parentId, before });
const up = (row: Row): Promise<boolean> => move(row.id, row.parentId, nextTo(row, -1)?.id);
const down = (row: Row): Promise<boolean> => move(row.id, row.parentId, nextTo(row, 2)?.id);
const inside = (row: Row): Promise<boolean> => move(row.id, nextTo(row, -1)?.id ?? 0);

function out(row: Row): Promise<boolean> {
  const parent = byId.value.get(row.parentId) as Row;

  return move(row.id, parent.parentId, nextTo(parent, 1)?.id);
}

function dragOver(event: DragEvent, row: Row): void {
  if (dragged.value === null || isBelow(row.id, dragged.value)) {
    over.value = null;

    return;
  }

  event.preventDefault();
  const area = (event.currentTarget as HTMLElement).getBoundingClientRect();
  const part = (event.clientY - area.top) / area.height;
  over.value = { id: row.id, place: part < 0.3 ? 'before' : part > 0.7 ? 'after' : 'inside' };
}

async function drop(row: Row): Promise<void> {
  const target = over.value;
  const id = dragged.value;
  over.value = dragged.value = null;

  if (!target || id === null) return;

  if (target.place === 'inside') await move(id, row.id);
  else await move(id, row.parentId, target.place === 'before' ? row.id : nextTo(row, 1)?.id);
}

async function openAdd(parentId: number): Promise<void> {
  addTo.value = parentId;
  await nextTick();
  box.value?.focus();
}

async function add(): Promise<void> {
  if (await run('categories.add', { appId, parentId: addTo.value, titles: titles.value })) {
    titles.value = '';
    addTo.value = null;
  }
}

const mark = (row: Row): string => over.value?.id !== row.id ? '' : {
  before: 'jcck:shadow-[inset_0_2px_0_var(--jcck-color-blue-600)]',
  inside: 'jcck:bg-blue-50 jcck:dark:bg-blue-950',
  after: 'jcck:shadow-[inset_0_-2px_0_var(--jcck-color-blue-600)]',
}[over.value.place];
</script>

<template>
  <PageHead :title="data ? `${data.title}: ${t('CATEGORIES')}` : t('CATEGORIES')" back="/apps" :back-label="t('APPS')">
    <RouterLink :to="`/apps/${appId}/categories/0`" class="jcck-btn">{{ t('NEW_CATEGORY') }}</RouterLink>
    <button type="button" class="jcck-btn jcck-btn-primary" :aria-expanded="addTo !== null" @click="addTo === null ? openAdd(0) : (addTo = null)">{{ t('ADD_CATEGORIES') }}</button>
  </PageHead>
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>

  <form v-if="addTo !== null" class="jcck-panel" @submit.prevent="add">
    <label for="jcck-titles" class="jcck-label">{{ addTo ? t('ADD_BELOW', byId.get(addTo)?.title ?? '') : t('TITLES') }}</label>
    <textarea id="jcck-titles" ref="box" v-model="titles" rows="5" class="jcck-input" aria-describedby="jcck-titles-help" />
    <p id="jcck-titles-help" class="jcck-help jcck:mb-3!">{{ t('ADD_CATEGORIES_HELP') }}</p>
    <div class="jcck:flex jcck:gap-2">
      <button type="submit" class="jcck-btn jcck-btn-primary" :disabled="busy || !titles.trim()">{{ t('ADD_CATEGORIES') }}</button>
      <button type="button" class="jcck-btn" @click="addTo = null">{{ t('CANCEL') }}</button>
    </div>
  </form>

  <p v-if="!data && !error" class="jcck-help">{{ t('LOADING') }}</p>
  <p v-else-if="data && !items.length" class="jcck-panel jcck-help jcck:py-10 jcck:text-center">{{ t('NO_CATEGORIES') }}</p>
  <template v-else-if="data">
    <div class="jcck:mb-3 jcck:flex jcck:flex-wrap jcck:items-center jcck:gap-3">
      <input v-model="search" type="search" class="jcck-input jcck:max-w-xs" :placeholder="t('SEARCH')" :aria-label="t('SEARCH')">
      <span class="jcck-help jcck:mt-0!">{{ t('CATEGORIES_HELP') }}</span>
    </div>
    <p v-if="!shown.length" class="jcck-help" role="status">{{ t('NO_MATCH') }}</p>
    <ul v-else class="jcck-rows-list" :aria-busy="busy">
      <li
        v-for="row in shown" :key="row.id" :draggable="!search && !busy" class="jcck:py-2!" :class="mark(row)" :style="{ paddingInlineStart: `${1 + row.level * 1.75}rem` }"
        @dragstart="dragged = row.id" @dragend="dragged = over = null" @dragover="dragOver($event, row)" @drop.prevent="drop(row)"
      >
        <span v-if="!search" class="jcck:flex">
          <button type="button" class="jcck-icon-btn" :disabled="busy || !nextTo(row, -1)" :aria-label="t('MOVE_UP', row.title)" @click="up(row)">&uarr;</button>
          <button type="button" class="jcck-icon-btn" :disabled="busy || !nextTo(row, 1)" :aria-label="t('MOVE_DOWN', row.title)" @click="down(row)">&darr;</button>
          <button type="button" class="jcck-icon-btn" :disabled="busy || !row.parentId" :aria-label="t('MOVE_OUT', row.title)" @click="out(row)">&larr;</button>
          <button type="button" class="jcck-icon-btn" :disabled="busy || !nextTo(row, -1)" :aria-label="t('MOVE_IN', row.title)" @click="inside(row)">&rarr;</button>
        </span>
        <RouterLink :to="`/apps/${appId}/categories/${row.id}`" class="jcck-link jcck:grow jcck:font-medium" draggable="false">{{ row.title }}</RouterLink>
        <span class="jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ t('N_RECORDS', row.records) }}</span>
        <StateBadge :state="row.state" />
        <button type="button" class="jcck-btn jcck-btn-small" :aria-label="t('ADD_BELOW', row.title)" @click="openAdd(row.id)">+</button>
        <a v-if="row.state === 1" :href="siteUrl(`index.php?option=com_joomcck&view=category&id=${row.id}&app_id=${appId}`)" target="_blank" rel="noopener" class="jcck-btn jcck-btn-small">{{ t('VIEW') }}</a>
        <button v-if="row.state !== 1" type="button" class="jcck-btn jcck-btn-small" :disabled="busy" @click="run('categories.state', { id: row.id, state: 1 })">{{ t(row.state === -2 ? 'RESTORE' : 'PUBLISH') }}</button>
        <button v-else type="button" class="jcck-btn jcck-btn-small" :disabled="busy" @click="run('categories.state', { id: row.id, state: 0 })">{{ t('UNPUBLISH') }}</button>
        <button v-if="row.state !== -2" type="button" class="jcck-btn jcck-btn-small" :disabled="busy" @click="run('categories.state', { id: row.id, state: -2 })">{{ t('TRASH') }}</button>
        <button v-else type="button" class="jcck-btn jcck-btn-small" :disabled="busy" @click="run('categories.delete', { id: row.id })">{{ t('DELETE') }}</button>
      </li>
    </ul>
  </template>
</template>
