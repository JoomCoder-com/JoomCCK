<script setup lang="ts">
import { computed, ref } from 'vue';
import PageHead from '../components/PageHead.vue';
import StateBadge from '../components/StateBadge.vue';
import { call, siteUrl, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface Row { id: number; title: string; state: number; featured: boolean; type: string; created: string; canState: boolean; canDelete: boolean }

const props = defineProps<{ id: string }>();
const appId = Number(props.id);
const search = ref('');
const state = ref('');
const start = ref(0);
const problem = ref('');
const PAGE = 20;

const { data, error, reload } = useLoad(() => call<{ total: number; items: Row[] }>('records.list', {
  appId,
  search: search.value,
  start: start.value,
  state: state.value === '' ? null : Number(state.value),
}));
const { data: apps } = useLoad(() => call<{ id: number; title: string }[]>('apps.list'));
const title = computed(() => apps.value?.find((app) => app.id === appId)?.title ?? t('RECORDS'));

function find(): void {
  start.value = 0;
  void reload();
}

function page(step: number): void {
  start.value = Math.max(0, start.value + step * PAGE);
  void reload();
}

async function setState(row: Row, value: number): Promise<void> {
  problem.value = '';

  try {
    await call('records.state', { id: row.id, state: value });
  } catch (reason) {
    problem.value = (reason as Error).message;
  }

  await reload();
}
</script>

<template>
  <PageHead :title="title" back="/apps" :back-label="t('APPS')" />
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>

  <form class="jcck:mb-4 jcck:flex jcck:flex-wrap jcck:gap-2" role="search" @submit.prevent="find">
    <input v-model="search" type="search" class="jcck-input jcck:max-w-xs" :placeholder="t('SEARCH')" :aria-label="t('SEARCH')">
    <select v-model="state" class="jcck-input jcck:max-w-48" :aria-label="t('STATE')" @change="find">
      <option value="">{{ t('ALL_STATES') }}</option>
      <option value="1">{{ t('STATE_PUBLISHED') }}</option>
      <option value="0">{{ t('STATE_UNPUBLISHED') }}</option>
      <option value="2">{{ t('STATE_ARCHIVED') }}</option>
      <option value="-2">{{ t('STATE_TRASHED') }}</option>
    </select>
    <button type="submit" class="jcck-btn">{{ t('SEARCH') }}</button>
  </form>

  <template v-if="data">
    <p v-if="!data.items.length" class="jcck-help">{{ t('NO_RECORDS') }}</p>
    <ul v-else class="jcck-rows-list">
      <li v-for="row in data.items" :key="row.id">
        <a :href="siteUrl(`index.php?option=com_joomcck&view=record&id=${row.id}&app_id=${appId}`)" target="_blank" rel="noopener" class="jcck-link jcck:grow jcck:font-medium">{{ row.title }}</a>
        <span class="jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ row.type }}</span>
        <StateBadge :state="row.state" />
        <button v-if="row.canState && row.state !== 1" type="button" class="jcck-btn jcck-btn-small" @click="setState(row, 1)">{{ t(row.state === -2 ? 'RESTORE' : 'PUBLISH') }}</button>
        <button v-if="row.canState && row.state === 1" type="button" class="jcck-btn jcck-btn-small" @click="setState(row, 0)">{{ t('UNPUBLISH') }}</button>
        <button v-if="row.canState && row.state === 1" type="button" class="jcck-btn jcck-btn-small" @click="setState(row, 2)">{{ t('ARCHIVE') }}</button>
        <button v-if="row.canDelete && row.state !== -2" type="button" class="jcck-btn jcck-btn-small" @click="setState(row, -2)">{{ t('TRASH') }}</button>
      </li>
    </ul>
    <div v-if="data.total > PAGE" class="jcck:mt-4 jcck:flex jcck:items-center jcck:gap-3">
      <button type="button" class="jcck-btn" :disabled="start === 0" @click="page(-1)">{{ t('PREVIOUS') }}</button>
      <span class="jcck:text-sm">{{ t('RANGE', start + 1, Math.min(start + PAGE, data.total), data.total) }}</span>
      <button type="button" class="jcck-btn" :disabled="start + PAGE >= data.total" @click="page(1)">{{ t('NEXT') }}</button>
    </div>
  </template>
</template>
