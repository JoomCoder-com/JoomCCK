<script setup lang="ts">
import PageHead from '../components/PageHead.vue';
import StateBadge from '../components/StateBadge.vue';
import { call, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface TypeRow { id: number; title: string; alias: string; state: number; fields: number }

const { data: types, error } = useLoad(() => call<TypeRow[]>('types.list'));
</script>

<template>
  <PageHead :title="t('TYPES')">
    <RouterLink to="/types/0" class="jcck-btn jcck-btn-primary">{{ t('NEW_TYPE') }}</RouterLink>
  </PageHead>
  <p class="jcck-help jcck:mb-4">{{ t('TYPES_HELP') }}</p>
  <p v-if="error" role="alert" class="jcck-alert">{{ error }}</p>
  <p v-else-if="types && !types.length" class="jcck-help">{{ t('NOTHING_YET') }}</p>
  <ul v-else-if="types" class="jcck-rows-list">
    <li v-for="type in types" :key="type.id">
      <RouterLink :to="`/types/${type.id}`" class="jcck-link jcck:grow jcck:font-medium">{{ type.title }}</RouterLink>
      <span class="jcck:text-sm jcck:text-slate-500 jcck:dark:text-slate-400">{{ t('N_FIELDS', type.fields) }}</span>
      <StateBadge :state="type.state" />
    </li>
  </ul>
</template>
