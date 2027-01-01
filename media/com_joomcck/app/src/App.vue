<script setup lang="ts">
import { useRoute } from 'vue-router';
import LeaveDialog from './components/LeaveDialog.vue';
import { canBuild, canManageTags, canModerate, t, upgradeState } from './lib/api';

const route = useRoute();
const pages = [
  ['/apps', 'APPS'],
  ...(canBuild() ? [['/types', 'TYPES']] : []),
  ...(canBuild() ? [['/themes', 'THEMES']] : []),
  ...(canManageTags() ? [['/tags', 'TAGS']] : []),
  ...(canModerate() ? [['/comments', 'COMMENTS'], ['/ratings', 'RATINGS']] : []),
  ...(upgradeState() === 'none' ? [] : [['/upgrade', 'UPGRADE']]),
];

const tab = 'jcck:rounded-md jcck:px-3 jcck:py-2 jcck:text-sm jcck:font-medium jcck:no-underline jcck:text-slate-600 jcck:hover:bg-slate-100 jcck:dark:text-slate-300 jcck:dark:hover:bg-slate-800';
const on = 'jcck:bg-slate-900! jcck:text-white! jcck:dark:bg-slate-100! jcck:dark:text-slate-900!';
</script>

<template>
  <div class="com-joomcck jcck-app">
    <nav v-if="pages.length > 1" class="jcck:mb-6 jcck:flex jcck:flex-wrap jcck:gap-1" :aria-label="t('NAV')">
      <RouterLink v-for="[path, label] in pages" :key="path" :to="path!" :class="[tab, route.path.startsWith(path!) && on]">{{ t(label!) }}</RouterLink>
    </nav>
    <RouterView v-slot="{ Component, route: shown }">
      <component :is="Component" :key="shown.path" />
    </RouterView>
    <LeaveDialog />
  </div>
</template>
