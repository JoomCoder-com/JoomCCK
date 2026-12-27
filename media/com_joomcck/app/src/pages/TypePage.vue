<script setup lang="ts">
import { computed, nextTick, ref, shallowRef } from 'vue';
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import SettingsForm from '../components/SettingsForm.vue';
import StateBadge from '../components/StateBadge.vue';
import type { FormSchema } from '../forms/types';
import { type ApiError, call, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface FieldRow { id: number; label: string; name: string; type: string; typeName: string; icon: string; missing: boolean; state: number; required: boolean }
interface FormRow { id: number; alias: string; title: string; isMain: boolean; state: number; uses: '' | 'new' | 'edit'; byLink: boolean }
interface TypeForm { title: string; form: FormSchema; fields: FieldRow[]; forms: FormRow[] }
interface FieldForm { id: number; type: string; typeName: string; form: FormSchema }

const props = defineProps<{ id: string }>();
const router = useRouter();
const typeId = Number(props.id);
const load = (): Promise<TypeForm> => call<TypeForm>('types.get', { id: typeId });
const { data, error, reload } = useLoad(load);
const { data: kinds } = useLoad(() => call<{ type: string; title: string; icon: string }[]>('fields.types'));

const picking = ref(false);
const editing = shallowRef<FieldForm | null>(null);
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

/** Only the list: what someone changed in the settings below is not saved yet, and stays. */
async function reloadFields(): Promise<void> {
  const { fields } = await load();
  if (data.value) data.value.fields = fields;
}

async function saveField(values: Record<string, unknown>): Promise<void> {
  await call('fields.save', { id: editing.value?.id, type: editing.value?.type, typeId, values });
  editing.value = null;
  await reloadFields();
}

// ---- Forms. The main one is for everybody the others are not for, so it stands last.
const others = computed(() => (data.value?.forms ?? []).filter(({ isMain }) => !isMain));
const forms = computed(() => [...others.value, ...(data.value?.forms ?? []).filter(({ isMain }) => isMain)]);
const newForm = ref<{ title: string; from: string } | null>(null);
const nameField = ref<HTMLInputElement>();

async function openNewForm(): Promise<void> {
  newForm.value = newForm.value ? null : { title: '', from: 'main' };
  await nextTick();
  nameField.value?.focus();
}

async function addForm(): Promise<void> {
  problem.value = '';

  try {
    const { alias } = await call<{ alias: string }>('forms.add', { typeId, ...newForm.value });
    await router.push(`/types/${typeId}/forms/${alias}`);
  } catch (reason) {
    problem.value = (reason as ApiError).messages[0] ?? (reason as ApiError).message;
  }
}

async function moveForm(index: number, step: number): Promise<void> {
  const ids = others.value.map(({ id }) => id);
  const [moved] = ids.splice(index, 1);
  ids.splice(index + step, 0, moved as number);
  problem.value = '';

  try {
    await call('forms.order', { typeId, ids });
    const loaded = await load();
    if (data.value) data.value.forms = loaded.forms;
  } catch (reason) {
    problem.value = (reason as Error).message;
  }
}

function useOf({ isMain, byLink, uses }: FormRow): string {
  if (isMain) return t('FOR_THE_REST');
  return [byLink ? t('BY_LINK') : '', uses ? t(`USES_${uses.toUpperCase()}`) : ''].filter(Boolean).join(', ');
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
    await reloadFields();
  } catch (reason) {
    problem.value = (reason as Error).message;
  }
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
    <ul v-else class="jcck-list">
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
      <SettingsForm :key="`${editing.id}-${editing.type}`" name="field" :form="editing.form" :save="saveField" :cancel="() => { editing = null; }" :heading="5" />
    </div>
  </section>

  <section v-if="data && typeId > 0" class="jcck-panel">
    <div class="jcck:mb-1 jcck:flex jcck:items-center jcck:justify-between">
      <h3 class="jcck-panel-title jcck:mb-0!">{{ t('FORMS') }}</h3>
      <button type="button" class="jcck-btn" :aria-expanded="newForm !== null" @click="openNewForm">{{ t('ADD_FORM') }}</button>
    </div>
    <p class="jcck-help jcck:mb-3!">{{ t('FORMS_HELP') }}</p>
    <form v-if="newForm" class="jcck:mb-4 jcck:flex jcck:flex-wrap jcck:items-end jcck:gap-3" @submit.prevent="addForm">
      <div class="jcck:grow">
        <label for="jcck-new-form" class="jcck-label">{{ t('FORM_NAME') }}</label>
        <input id="jcck-new-form" ref="nameField" v-model="newForm.title" type="text" maxlength="255" required class="jcck-control">
      </div>
      <div>
        <label for="jcck-new-form-from" class="jcck-label">{{ t('START_WITH') }}</label>
        <select id="jcck-new-form-from" v-model="newForm.from" class="jcck-control">
          <option v-for="form in forms" :key="form.alias" :value="form.alias">{{ t('COPY_OF', form.title) }}</option>
          <option value="">{{ t('ONLY_TITLE') }}</option>
        </select>
      </div>
      <button type="submit" class="jcck-btn jcck-btn-primary">{{ t('CREATE_FORM') }}</button>
    </form>
    <ul class="jcck-list">
      <li v-for="(form, index) in forms" :key="form.alias">
        <span v-if="others.length > 1" class="jcck:flex" :class="{ 'jcck:invisible': form.isMain }">
          <button type="button" class="jcck-icon-btn" :disabled="index === 0" :aria-label="t('MOVE_UP', form.title)" @click="moveForm(index, -1)">&uarr;</button>
          <button type="button" class="jcck-icon-btn" :disabled="index >= others.length - 1" :aria-label="t('MOVE_DOWN', form.title)" @click="moveForm(index, 1)">&darr;</button>
        </span>
        <RouterLink class="jcck-link jcck:grow jcck:font-medium" :to="`/types/${typeId}/forms/${form.alias}`">{{ form.title }}</RouterLink>
        <span class="jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ useOf(form) }}</span>
        <StateBadge v-if="!form.isMain" :state="form.state" />
      </li>
    </ul>
  </section>

  <SettingsForm v-if="data" name="type" :form="data.form" :save="saveType" has-list />
</template>
