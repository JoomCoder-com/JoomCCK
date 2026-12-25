<script setup lang="ts">
import { canBuild, t } from './lib/api';

const tab = 'jcck:rounded-md jcck:px-3 jcck:py-2 jcck:text-sm jcck:font-medium jcck:no-underline jcck:text-slate-600 jcck:hover:bg-slate-100 jcck:dark:text-slate-300 jcck:dark:hover:bg-slate-800';
const on = 'jcck:bg-slate-900! jcck:text-white! jcck:dark:bg-slate-100! jcck:dark:text-slate-900!';
</script>

<template>
  <div class="jcck-app">
    <nav v-if="canBuild()" class="jcck:mb-6 jcck:flex jcck:gap-1" :aria-label="t('NAV')">
      <RouterLink to="/apps" :class="tab" :active-class="on">{{ t('APPS') }}</RouterLink>
      <RouterLink to="/types" :class="tab" :active-class="on">{{ t('TYPES') }}</RouterLink>
    </nav>
    <RouterView v-slot="{ Component, route }">
      <component :is="Component" :key="route.path" />
    </RouterView>
  </div>
</template>
