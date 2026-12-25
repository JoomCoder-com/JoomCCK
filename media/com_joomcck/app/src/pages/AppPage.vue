<script setup lang="ts">
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import SchemaForm from '../components/SchemaForm.vue';
import { call, t } from '../lib/api';
import type { SchemaSet } from '../lib/form';
import { useLoad } from '../lib/load';

const props = defineProps<{ id: string }>();
const router = useRouter();
const { data, error, reload } = useLoad(() => call<{ id: number; title: string; form: SchemaSet[] }>('apps.get', { id: Number(props.id) }));

async function save(values: Record<string, unknown>): Promise<void> {
  const isNew = props.id === '0';
  const saved = await call<{ id: number; types: number[] }>('apps.save', { id: Number(props.id), values });

  // The next step for a new App is adding fields to its content type.
  if (isNew) await router.push(saved.types.length ? `/types/${saved.types[0]}` : `/apps/${saved.id}`);
  else await reload();
}
</script>

<template>
  <PageHead :title="data?.title || t('NEW_APP')" back="/apps" :back-label="t('APPS')" />
  <p v-if="error" role="alert" class="jcck-alert">{{ error }}</p>
  <SchemaForm v-if="data" :sets="data.form" :save="save" />
</template>
