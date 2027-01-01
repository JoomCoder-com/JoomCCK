<script setup lang="ts">
import ChosenRows from '../components/ChosenRows.vue';
import PageHead from '../components/PageHead.vue';
import PageSteps from '../components/PageSteps.vue';
import { siteUrl, t } from '../lib/api';
import { PAGE, useRows } from '../lib/rows';

interface Row { id: number; record: { id: number; title: string }; app: string; line: string; stars: number; person: string; date: string }

const { search, start, chosen, asking, busy, problem, data, error, load, choose, act } = useRows<Row>('ratings');
</script>

<template>
  <PageHead :title="t('RATINGS')" />
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>

  <form class="jcck:mb-4 jcck:flex jcck:gap-2" role="search" @submit.prevent="load(0)">
    <input v-model="search" type="search" class="jcck-control jcck:max-w-xs" :placeholder="t('SEARCH')" :aria-label="t('SEARCH')">
    <button type="submit" class="jcck-btn">{{ t('SEARCH') }}</button>
  </form>

  <ChosenRows v-model:asking="asking" :count="chosen.size" :busy="busy" :ask="t('DELETE_RATINGS_ASK')" @delete="act('delete')" @cancel="chosen.clear(); asking = false" />

  <p v-if="!data && !error" class="jcck-help">{{ t('LOADING') }}</p>
  <template v-else-if="data">
    <p v-if="!data.items.length" class="jcck-panel jcck-help jcck:py-10 jcck:text-center">{{ t(search ? 'NO_RATING_MATCH' : 'NO_RATINGS') }}</p>
    <ul v-else class="jcck-list">
      <li v-for="row in data.items" :key="row.id" class="jcck:py-2!">
        <input type="checkbox" :checked="chosen.has(row.id)" :aria-label="t('CHOOSE_X', `${row.record.title}, ${row.person}`)" @change="choose(row.id, ($event.target as HTMLInputElement).checked)">
        <span class="jcck:grow">
          <a class="jcck-link jcck:font-medium" :href="siteUrl(`index.php?option=com_joomcck&view=record&id=${row.record.id}`)" target="_blank">{{ row.record.title }}</a>
          <span class="jcck:block jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ [row.app, row.person, row.date].join(' · ') }}</span>
        </span>
        <span class="jcck:text-sm">{{ row.line ? `${row.line}: ` : '' }}{{ t('N_STARS', row.stars) }}</span>
      </li>
    </ul>
    <PageSteps :start="start" :size="PAGE" :total="data.total" @go="load" />
  </template>
</template>
