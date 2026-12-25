<script setup lang="ts">
defineProps<{ title: string; back?: string; backLabel?: string }>();
</script>

<template>
  <header class="jcck:mb-5 jcck:flex jcck:flex-wrap jcck:items-end jcck:justify-between jcck:gap-3">
    <div>
      <RouterLink v-if="back" :to="back" class="jcck:text-sm jcck:text-slate-600 jcck:no-underline jcck:hover:underline jcck:dark:text-slate-400">
        <span aria-hidden="true">&larr;</span> {{ backLabel }}
      </RouterLink>
      <h2 class="jcck:m-0 jcck:text-2xl jcck:font-semibold jcck:text-slate-900 jcck:dark:text-slate-50">{{ title }}</h2>
    </div>
    <div class="jcck:flex jcck:gap-2"><slot /></div>
  </header>
</template>
