<script setup lang="ts">
import { ref } from 'vue';
import ChosenRows from '../components/ChosenRows.vue';
import PageHead from '../components/PageHead.vue';
import PageSteps from '../components/PageSteps.vue';
import StateBadge from '../components/StateBadge.vue';
import { siteUrl, t } from '../lib/api';
import { PAGE, useRows } from '../lib/rows';

interface Row {
  id: number; record: { id: number; title: string }; app: string; isPublished: boolean; isPrivate: boolean; person: string; email: string; text: string; files: string[]; date: string;
}

const state = ref('');
const { search, start, chosen, asking, busy, problem, data, error, load, choose, act } = useRows<Row, { hidden: number }>('comments', () => ({ state: state.value }));

/** Publishes the chosen ones, or takes them down. */
const publish = (on: boolean): Promise<void> => act('state', { publish: on });
const isAny = (on: boolean): boolean => data.value?.items.some((row) => chosen.value.has(row.id) && row.isPublished === on) ?? false;
</script>

<template>
  <PageHead :title="t('COMMENTS')" />
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>

  <form class="jcck:mb-4 jcck:flex jcck:flex-wrap jcck:gap-2" role="search" @submit.prevent="load(0)">
    <input v-model="search" type="search" class="jcck-control jcck:max-w-xs" :placeholder="t('SEARCH')" :aria-label="t('SEARCH')">
    <select v-model="state" class="jcck-control jcck:max-w-56" :aria-label="t('STATE')" @change="load(0)">
      <option value="">{{ t('ALL_STATES') }}</option>
      <option value="hidden">{{ t('STATE_UNPUBLISHED') }}{{ data?.hidden ? ` (${data.hidden})` : '' }}</option>
      <option value="published">{{ t('STATE_PUBLISHED') }}</option>
    </select>
    <button type="submit" class="jcck-btn">{{ t('SEARCH') }}</button>
  </form>

  <ChosenRows v-model:asking="asking" :count="chosen.size" :busy="busy" :ask="t('DELETE_COMMENTS_ASK')" @delete="act('delete')" @cancel="chosen.clear(); asking = false">
    <button v-if="isAny(false)" type="button" class="jcck-btn jcck-btn-primary" :disabled="busy" @click="publish(true)">{{ t('PUBLISH') }}</button>
    <button v-if="isAny(true)" type="button" class="jcck-btn" :disabled="busy" @click="publish(false)">{{ t('UNPUBLISH') }}</button>
  </ChosenRows>

  <p v-if="!data && !error" class="jcck-help">{{ t('LOADING') }}</p>
  <template v-else-if="data">
    <p v-if="!data.items.length" class="jcck-panel jcck-help jcck:py-10 jcck:text-center">{{ t(search || state ? 'NO_COMMENT_MATCH' : 'NO_COMMENTS') }}</p>
    <ul v-else class="jcck-list">
      <li v-for="row in data.items" :key="row.id" class="jcck:items-start! jcck:py-3!">
        <input type="checkbox" class="jcck:mt-1" :checked="chosen.has(row.id)" :aria-label="t('CHOOSE_X', `${row.record.title}, ${row.person}, ${row.date}`)" @change="choose(row.id, ($event.target as HTMLInputElement).checked)">
        <div class="jcck:min-w-0 jcck:grow jcck:wrap-anywhere">
          <p class="jcck:m-0 jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">
            <strong class="jcck:text-slate-900 jcck:dark:text-slate-100">{{ row.person }}</strong> {{ [row.email, row.date].filter(Boolean).join(' · ') }}
            <StateBadge v-if="!row.isPublished" :state="0" class="jcck:ms-1" />
            <span v-if="row.isPrivate" class="jcck:ms-1 jcck:rounded-full jcck:bg-slate-200 jcck:px-2 jcck:py-0.5 jcck:text-xs jcck:font-medium jcck:text-slate-900 jcck:dark:bg-slate-800 jcck:dark:text-slate-200">{{ t('PRIVATE') }}</span>
          </p>
          <p class="jcck:mx-0 jcck:my-1 jcck:whitespace-pre-line">{{ row.text }}</p>
          <p v-if="row.files.length" class="jcck:mx-0 jcck:my-1 jcck:text-sm">{{ t('COMMENT_FILES', row.files.join(', ')) }}</p>
          <p class="jcck:m-0 jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">
            <a class="jcck-link" :href="siteUrl(`index.php?option=com_joomcck&view=record&id=${row.record.id}&comment=${row.id}#comment-${row.id}`)" target="_blank">{{ row.record.title }}</a> · {{ row.app }}
          </p>
        </div>
      </li>
    </ul>
    <PageSteps :start="start" :size="PAGE" :total="data.total" @go="load" />
  </template>
</template>
