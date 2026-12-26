<script setup lang="ts">
import { ref } from 'vue';
import PageHead from '../components/PageHead.vue';
import { call, siteUrl, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface Row { id: number; record: { id: number; title: string }; app: string; line: string; stars: number; person: string; date: string }

const PAGE = 50;
const search = ref('');
const start = ref(0);
const chosen = ref<Set<number>>(new Set());
const asking = ref(false);
const busy = ref(false);
const problem = ref('');
const { data, error, reload } = useLoad(() => call<{ total: number; items: Row[] }>('ratings.list', { search: search.value, start: start.value }));

function load(from: number): void {
  start.value = Math.max(0, from);
  chosen.value.clear();
  asking.value = false;
  void reload();
}

function choose(id: number, on: boolean): void {
  if (on) chosen.value.add(id);
  else chosen.value.delete(id);

  asking.value = false;
}

async function remove(): Promise<void> {
  busy.value = true;
  problem.value = '';

  try {
    await call('ratings.delete', { ids: [...chosen.value] });
    load(start.value >= (data.value?.total ?? 0) - chosen.value.size ? start.value - PAGE : start.value);
  } catch (reason) {
    problem.value = (reason as Error).message;
  } finally {
    busy.value = false;
  }
}
</script>

<template>
  <PageHead :title="t('RATINGS')" />
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>

  <form class="jcck:mb-4 jcck:flex jcck:gap-2" role="search" @submit.prevent="load(0)">
    <input v-model="search" type="search" class="jcck-input jcck:max-w-xs" :placeholder="t('SEARCH')" :aria-label="t('SEARCH')">
    <button type="submit" class="jcck-btn">{{ t('SEARCH') }}</button>
  </form>

  <section v-if="chosen.size" class="jcck-panel" :aria-label="t('N_CHOSEN', chosen.size)">
    <div class="jcck:flex jcck:flex-wrap jcck:items-center jcck:gap-2">
      <span class="jcck:grow">{{ asking ? t('DELETE_RATINGS_ASK') : t('N_CHOSEN', chosen.size) }}</span>
      <button v-if="!asking" type="button" class="jcck-btn" @click="asking = true">{{ t('DELETE') }}</button>
      <button v-else type="button" class="jcck-btn jcck-btn-primary" :disabled="busy" @click="remove">{{ t('DELETE') }}</button>
      <button type="button" class="jcck-btn" @click="chosen.clear(); asking = false">{{ t(asking ? 'KEEP' : 'CANCEL') }}</button>
    </div>
  </section>

  <p v-if="!data && !error" class="jcck-help">{{ t('LOADING') }}</p>
  <template v-else-if="data">
    <p v-if="!data.items.length" class="jcck-panel jcck-help jcck:py-10 jcck:text-center">{{ t(search ? 'NO_RATING_MATCH' : 'NO_RATINGS') }}</p>
    <ul v-else class="jcck-rows-list">
      <li v-for="row in data.items" :key="row.id" class="jcck:py-2!">
        <input type="checkbox" :checked="chosen.has(row.id)" :aria-label="t('CHOOSE_X', `${row.record.title}, ${row.person}`)" @change="choose(row.id, ($event.target as HTMLInputElement).checked)">
        <span class="jcck:grow">
          <a class="jcck-link jcck:font-medium" :href="siteUrl(`index.php?option=com_joomcck&view=record&id=${row.record.id}`)" target="_blank">{{ row.record.title }}</a>
          <span class="jcck:block jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ [row.app, row.person, row.date].join(' · ') }}</span>
        </span>
        <span class="jcck:text-sm">{{ row.line ? `${row.line}: ` : '' }}{{ t('N_STARS', row.stars) }}</span>
      </li>
    </ul>
    <div v-if="data.total > PAGE" class="jcck:mt-4 jcck:flex jcck:items-center jcck:gap-3">
      <button type="button" class="jcck-btn" :disabled="start === 0" @click="load(start - PAGE)">{{ t('PREVIOUS') }}</button>
      <span class="jcck:text-sm">{{ t('RANGE', start + 1, Math.min(start + PAGE, data.total), data.total) }}</span>
      <button type="button" class="jcck-btn" :disabled="start + PAGE >= data.total" @click="load(start + PAGE)">{{ t('NEXT') }}</button>
    </div>
  </template>
</template>
