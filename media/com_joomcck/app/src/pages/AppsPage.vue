<script setup lang="ts">
import PageHead from '../components/PageHead.vue';
import StateBadge from '../components/StateBadge.vue';
import { call, canBuild, siteUrl, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface AppRow { id: number; title: string; alias: string; description: string; state: number; records: number }

const { data: apps, error } = useLoad(() => call<AppRow[]>('apps.list'));
</script>

<template>
  <PageHead :title="t('APPS')">
    <RouterLink v-if="canBuild()" to="/apps/new" class="jcck-btn jcck-btn-primary">{{ t('NEW_APP') }}</RouterLink>
  </PageHead>

  <p v-if="error" role="alert" class="jcck-alert">{{ error }}</p>
  <p v-else-if="!apps" class="jcck-help">{{ t('LOADING') }}</p>

  <div v-else-if="!apps.length" class="jcck-panel jcck:py-12 jcck:text-center">
    <h3 class="jcck:mt-0 jcck:text-lg jcck:font-semibold">{{ t('NO_APPS') }}</h3>
    <p class="jcck-help jcck:mx-auto jcck:max-w-prose">{{ t('NO_APPS_HELP') }}</p>
  </div>

  <ul v-else class="jcck:m-0 jcck:grid jcck:list-none jcck:gap-4 jcck:p-0 jcck:sm:grid-cols-2 jcck:xl:grid-cols-3">
    <li v-for="app in apps" :key="app.id" class="jcck-panel jcck:mb-0! jcck:flex jcck:flex-col">
      <div class="jcck:flex jcck:items-start jcck:justify-between jcck:gap-3">
        <h3 class="jcck:m-0 jcck:text-lg jcck:font-semibold">
          <RouterLink :to="`/apps/${app.id}/records`" class="jcck-link">{{ app.title }}</RouterLink>
        </h3>
        <StateBadge :state="app.state" />
      </div>
      <p class="jcck-help jcck:line-clamp-2 jcck:grow">{{ app.description }}</p>
      <div class="jcck:mt-3 jcck:flex jcck:items-center jcck:gap-4 jcck:text-sm">
        <RouterLink :to="`/apps/${app.id}/records`" class="jcck-link">{{ t('N_RECORDS', app.records) }}</RouterLink>
        <RouterLink v-if="canBuild()" :to="`/apps/${app.id}`" class="jcck-link">{{ t('SETTINGS') }}</RouterLink>
        <a v-if="app.state === 1" :href="siteUrl(`index.php?option=com_joomcck&view=records&app_id=${app.id}`)" target="_blank" rel="noopener" class="jcck-link">{{ t('VIEW') }}</a>
      </div>
    </li>
  </ul>
</template>
