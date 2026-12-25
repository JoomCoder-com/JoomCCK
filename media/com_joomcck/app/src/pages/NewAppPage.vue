<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import { call, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface Package { name: string; title: string; description: string; icon: string }
interface Created { id: number; types: number[]; notes: string[] }

const router = useRouter();
const { data: packages, error } = useLoad(() => call<Package[]>('packages.list'));
const busy = ref(false);
const problem = ref('');
const created = ref<Created | null>(null);

async function make(action: string, data: Record<string, unknown>): Promise<void> {
  if (busy.value) return;

  busy.value = true;
  problem.value = '';

  try {
    const app = await call<Created>(action, data);

    if (app.notes.length) created.value = app;
    else await router.push(`/apps/${app.id}`);
  } catch (reason) {
    problem.value = (reason as Error).message;
  } finally {
    busy.value = false;
  }
}

async function importFile(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];

  if (!file) return;

  try {
    const blueprint: unknown = JSON.parse(await file.text());
    await make('apps.import', { blueprint });
  } catch {
    problem.value = t('NOT_JSON');
  }

  // The same file can be chosen again after it was corrected.
  input.value = '';
}

const tile = 'jcck-panel jcck:mb-0! jcck:flex jcck:h-full jcck:w-full jcck:flex-col jcck:gap-2 jcck:text-left jcck:no-underline jcck:text-inherit';
const action = 'jcck:cursor-pointer jcck:hover:border-blue-600 jcck:dark:hover:border-blue-400 jcck:disabled:opacity-50';
</script>

<template>
  <PageHead :title="t('NEW_APP')" back="/apps" :back-label="t('APPS')" />
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>
  <p role="status" class="jcck-help">{{ busy ? t('WORKING') : '' }}</p>

  <section v-if="created" class="jcck-panel">
    <h3 class="jcck-panel-title">{{ t('NOTES') }}</h3>
    <ul><li v-for="note in created.notes" :key="note">{{ note }}</li></ul>
    <RouterLink :to="`/apps/${created.id}`" class="jcck-btn jcck-btn-primary">{{ t('OPEN_APP') }}</RouterLink>
  </section>

  <ul v-else class="jcck:m-0 jcck:grid jcck:list-none jcck:gap-4 jcck:p-0 jcck:sm:grid-cols-2 jcck:xl:grid-cols-3">
    <li>
      <RouterLink to="/apps/0" :class="[tile, action]">
        <strong class="jcck:text-base"><span class="icon-plus fa fa-plus" aria-hidden="true" /> {{ t('BLANK_APP') }}</strong>
        <span class="jcck-help">{{ t('BLANK_APP_HELP') }}</span>
      </RouterLink>
    </li>
    <li v-for="item in packages ?? []" :key="item.name">
      <button type="button" :class="[tile, action]" :disabled="busy" @click="make('apps.create', { package: item.name })">
        <strong class="jcck:text-base"><span :class="`icon-${item.icon} fa fa-${item.icon}`" aria-hidden="true" /> {{ item.title }}</strong>
        <span class="jcck-help">{{ item.description }}</span>
      </button>
    </li>
    <li>
      <div :class="tile">
        <label for="jcck-import" class="jcck:text-base jcck:font-bold"><span class="icon-upload fa fa-upload" aria-hidden="true" /> {{ t('IMPORT_APP') }}</label>
        <span id="jcck-import-help" class="jcck-help">{{ t('IMPORT_HELP') }}</span>
        <input id="jcck-import" type="file" accept=".json,application/json" class="jcck:mt-auto jcck:max-w-full jcck:text-sm" aria-describedby="jcck-import-help" :disabled="busy" @change="importFile">
      </div>
    </li>
  </ul>
</template>
