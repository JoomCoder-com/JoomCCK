<script setup lang="ts">
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import SchemaForm from '../components/SchemaForm.vue';
import { call, t } from '../lib/api';
import type { SchemaSet } from '../lib/form';
import { useLoad } from '../lib/load';

const props = defineProps<{ id: string; categoryId: string }>();
const router = useRouter();
const list = `/apps/${props.id}/categories`;
const { data, error, reload } = useLoad(() => call<{ id: number; title: string; form: SchemaSet[] }>('categories.get', { id: Number(props.categoryId), appId: Number(props.id) }));

async function save(values: Record<string, unknown>): Promise<void> {
  const saved = await call<{ id: number }>('categories.save', { id: Number(props.categoryId), appId: Number(props.id), values });

  if (props.categoryId === '0') await router.push(`${list}/${saved.id}`);
  else await reload();
}
</script>

<template>
  <PageHead :title="data?.title || t('NEW_CATEGORY')" :back="list" :back-label="t('CATEGORIES')" />
  <p v-if="error" role="alert" class="jcck-alert">{{ error }}</p>
  <SchemaForm v-if="data" :sets="data.form" :save="save" />
</template>
