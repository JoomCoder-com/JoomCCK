<script setup lang="ts">
import { nextTick, ref } from 'vue';
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import SchemaForm from '../components/SchemaForm.vue';
import StateBadge from '../components/StateBadge.vue';
import { call, t } from '../lib/api';
import type { SchemaSet } from '../lib/form';
import { useLoad } from '../lib/load';

interface FieldRow { id: number; label: string; name: string; type: string; typeName: string; icon: string; missing: boolean; state: number; required: boolean }
interface FieldForm { id: number; type: string; typeName: string; form: SchemaSet[] }

const props = defineProps<{ id: string }>();
const router = useRouter();
const typeId = Number(props.id);
const { data, error, reload } = useLoad(() => call<{ title: string; form: SchemaSet[]; fields: FieldRow[] }>('types.get', { id: typeId }));
const { data: kinds } = useLoad(() => call<{ type: string; title: string; icon: string }[]>('fields.types'));

const picking = ref(false);
const editing = ref<FieldForm | null>(null);
const problem = ref('');
const panel = ref<HTMLElement>();

async function open(request: { id?: number; type?: string }): Promise<void> {
  problem.value = '';

  try {
    editing.value = await call<FieldForm>('fields.get', request);
    picking.value = false;
    await nextTick();
    panel.value?.focus();
  } catch (reason) {
    problem.value = (reason as Error).message;
  }
}

async function saveField(values: Record<string, unknown>): Promise<void> {
  await call('fields.save', { id: editing.value?.id, type: editing.value?.type, typeId, values });
  editing.value = null;
  await reload();
}

async function saveType(values: Record<string, unknown>): Promise<void> {
  const saved = await call<{ id: number }>('types.save', { id: typeId, values });

  if (typeId === 0) await router.push(`/types/${saved.id}`);
  else await reload();
}

async function move(index: number, step: number): Promise<void> {
  const ids = (data.value?.fields ?? []).map((field) => field.id);
  const [moved] = ids.splice(index, 1);
  ids.splice(index + step, 0, moved as number);
  problem.value = '';

  try {
    await call('fields.order', { typeId, ids });
  } catch (reason) {
    problem.value = (reason as Error).message;
  }

  await reload();
}
</script>

<template>
  <PageHead :title="data?.title || t('NEW_TYPE')" back="/types" :back-label="t('TYPES')" />
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>

  <section v-if="data && typeId > 0" class="jcck-panel">
    <div class="jcck:mb-3 jcck:flex jcck:items-center jcck:justify-between">
      <h3 class="jcck-panel-title jcck:mb-0!">{{ t('FIELDS') }}</h3>
      <button type="button" class="jcck-btn" :aria-expanded="picking" @click="picking = !picking; editing = null">{{ t('ADD_FIELD') }}</button>
    </div>

    <div v-if="picking" class="jcck:mb-4 jcck:grid jcck:grid-cols-2 jcck:gap-2 jcck:sm:grid-cols-4">
      <button v-for="kind in kinds ?? []" :key="kind.type" type="button" class="jcck-btn jcck:justify-start!" @click="open({ type: kind.type })">
        <span :class="`icon-${kind.icon} fa fa-${kind.icon}`" aria-hidden="true" /> {{ kind.title }}
      </button>
    </div>

    <p v-if="!data.fields.length && !editing" class="jcck-help">{{ t('NO_FIELDS') }}</p>
    <ul v-else class="jcck-rows-list">
      <li v-for="(field, index) in data.fields" :key="field.id">
        <span class="jcck:flex">
          <button type="button" class="jcck-icon-btn" :disabled="index === 0" :aria-label="t('MOVE_UP', field.label)" @click="move(index, -1)">&uarr;</button>
          <button type="button" class="jcck-icon-btn" :disabled="index === data.fields.length - 1" :aria-label="t('MOVE_DOWN', field.label)" @click="move(index, 1)">&darr;</button>
        </span>
        <button v-if="!field.missing" type="button" class="jcck-link-btn jcck:grow" @click="open({ id: field.id })">
          {{ field.label }}<span v-if="field.required" class="jcck:text-rose-600"> *</span>
          <code class="jcck:ml-2 jcck:text-xs jcck:text-slate-600 jcck:dark:text-slate-400">{{ field.name }}</code>
        </button>
        <span v-else class="jcck:grow">{{ field.label }} <span class="jcck-help">{{ t('FIELD_MISSING') }}</span></span>
        <span class="jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ field.typeName }}</span>
        <StateBadge :state="field.state" />
      </li>
    </ul>

    <div v-if="editing" ref="panel" tabindex="-1" class="jcck:mt-5 jcck:border-0 jcck:border-t jcck:border-solid jcck:border-slate-200 jcck:pt-5 jcck:outline-none jcck:dark:border-slate-700">
      <h4 class="jcck:mt-0 jcck:mb-4 jcck:text-base jcck:font-semibold">{{ editing.id ? t('EDIT_FIELD', editing.typeName) : t('NEW_FIELD', editing.typeName) }}</h4>
      <SchemaForm :key="`${editing.id}-${editing.type}`" :sets="editing.form" :save="saveField" :cancel="() => { editing = null; }" />
    </div>
  </section>

  <SchemaForm v-if="data" :sets="data.form" :save="saveType" />
</template>
