<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import SettingsForm from '../components/SettingsForm.vue';
import type { FormSchema } from '../forms/types';
import { call, t } from '../lib/api';
import { saveFile } from '../lib/file';
import { useLoad } from '../lib/load';

const props = defineProps<{ id: string }>();
const router = useRouter();
const { data, error, reload } = useLoad(() => call<{ id: number; title: string; package: string; form: FormSchema }>('apps.get', { id: Number(props.id) }));

const problem = ref('');

async function exportApp(): Promise<void> {
  problem.value = '';

  try {
    const app = await call<{ app: { alias: string } }>('apps.export', { id: Number(props.id) });
    saveFile(`${app.app.alias}.json`, JSON.stringify(app, null, 2));
  } catch (reason) {
    problem.value = (reason as Error).message;
  }
}

async function save(values: Record<string, unknown>): Promise<void> {
  const isNew = props.id === '0';
  const saved = await call<{ id: number; types: number[] }>('apps.save', { id: Number(props.id), values });

  // The next step for a new App is adding fields to its content type.
  if (isNew) await router.push(saved.types.length ? `/types/${saved.types[0]}` : `/apps/${saved.id}`);
  else await reload();
}
</script>

<template>
  <PageHead :title="data?.title || t('NEW_APP')" back="/apps" :back-label="t('APPS')">
    <RouterLink v-if="id !== '0'" :to="`/apps/${id}/categories`" class="jcck-btn">{{ t('CATEGORIES') }}</RouterLink>
    <button v-if="id !== '0'" type="button" class="jcck-btn" :title="t('SAVE_FIRST')" @click="exportApp">{{ t('EXPORT') }}</button>
  </PageHead>
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>
  <p v-if="data?.package" class="jcck-help jcck:mb-4!">{{ t('FROM_PACKAGE', data.package) }}</p>
  <SettingsForm v-if="data" name="app" :form="data.form" :save="save" has-list />
</template>
