<script setup lang="ts">
// The forms of a content type, or the sets of filters of an App.
import { computed, nextTick, ref } from 'vue';
import { useRouter } from 'vue-router';
import StateBadge from '../components/StateBadge.vue';
import { type ApiError, call, t } from '../lib/api';

export interface Row { id: number; alias: string; title: string; isMain: boolean; state: number; uses?: '' | 'new' | 'edit'; byLink?: boolean; place?: string }

const { kind, id, rows, reload } = defineProps<{ kind: 'forms' | 'filters'; id: number; rows: Row[]; reload: () => Promise<void> }>();
const router = useRouter();
const isForm = kind === 'forms';
const subject = isForm ? { typeId: id } : { appId: id };
const path = `/${isForm ? 'types' : 'apps'}/${id}/${kind}`;
const words = isForm
  ? { title: 'FORMS', help: 'FORMS_HELP', add: 'ADD_FORM', name: 'FORM_NAME', empty: 'ONLY_TITLE', create: 'CREATE_FORM' }
  : { title: 'FILTERS', help: 'FILTERS_HELP', add: 'ADD_FILTERS', name: 'FILTERS_NAME', empty: 'ONLY_SEARCH', create: 'CREATE_FILTERS' };

const others = computed(() => rows.filter(({ isMain }) => !isMain));
const main = computed(() => rows.filter(({ isMain }) => isMain));
/** The main form is for everybody the others are not for, so it stands last. */
const all = computed(() => (isForm ? [...others.value, ...main.value] : [...main.value, ...others.value]));
const adding = ref<{ title: string; from: string } | null>(null);
const nameField = ref<HTMLInputElement>();
const problem = ref('');

async function open(): Promise<void> {
  adding.value = adding.value ? null : { title: '', from: 'main' };
  await nextTick();
  nameField.value?.focus();
}

async function add(): Promise<void> {
  problem.value = '';

  try {
    const { alias } = await call<{ alias: string }>(`${kind}.add`, { ...subject, ...adding.value });
    await router.push(`${path}/${alias}`);
  } catch (reason) {
    problem.value = (reason as ApiError).messages[0] ?? (reason as ApiError).message;
  }
}

async function move(row: Row, step: number): Promise<void> {
  const ids = others.value.map((other) => other.id);
  const index = ids.indexOf(row.id);
  ids.splice(index, 1);
  ids.splice(index + step, 0, row.id);
  problem.value = '';

  try {
    await call(`${kind}.order`, { ...subject, ids });
    await reload();
  } catch (reason) {
    problem.value = (reason as Error).message;
  }
}

function useOf({ isMain, byLink, uses, place }: Row): string {
  if (place !== undefined) return t(`PLACE_${place.toUpperCase()}`);
  if (isMain) return t('FOR_THE_REST');
  return [byLink ? t('BY_LINK') : '', uses ? t(`USES_${uses.toUpperCase()}`) : ''].filter(Boolean).join(', ');
}
</script>

<template>
  <section class="jcck-panel">
    <div class="jcck:mb-1 jcck:flex jcck:items-center jcck:justify-between">
      <h3 class="jcck-panel-title jcck:mb-0!">{{ t(words.title) }}</h3>
      <button type="button" class="jcck-btn" :aria-expanded="adding !== null" @click="open">{{ t(words.add) }}</button>
    </div>
    <p class="jcck-help jcck:mb-3!">{{ t(words.help) }}</p>
    <p v-if="problem" role="alert" class="jcck-alert">{{ problem }}</p>
    <form v-if="adding" class="jcck:mb-4 jcck:flex jcck:flex-wrap jcck:items-end jcck:gap-3" @submit.prevent="add">
      <div class="jcck:grow">
        <label :for="`jcck-new-${kind}`" class="jcck-label">{{ t(words.name) }}</label>
        <input :id="`jcck-new-${kind}`" ref="nameField" v-model="adding.title" type="text" maxlength="255" required class="jcck-control">
      </div>
      <div>
        <label :for="`jcck-new-${kind}-from`" class="jcck-label">{{ t('START_WITH') }}</label>
        <select :id="`jcck-new-${kind}-from`" v-model="adding.from" class="jcck-control">
          <option v-for="row in all" :key="row.alias" :value="row.alias">{{ t('COPY_OF', row.title) }}</option>
          <option value="">{{ t(words.empty) }}</option>
        </select>
      </div>
      <button type="submit" class="jcck-btn jcck-btn-primary">{{ t(words.create) }}</button>
    </form>
    <ul class="jcck-list">
      <li v-for="row in all" :key="row.alias">
        <span v-if="others.length > 1" class="jcck:flex" :class="{ 'jcck:invisible': row.isMain }">
          <button type="button" class="jcck-icon-btn" :disabled="row === others[0]" :aria-label="t('MOVE_UP', row.title)" @click="move(row, -1)">&uarr;</button>
          <button type="button" class="jcck-icon-btn" :disabled="row === others.at(-1)" :aria-label="t('MOVE_DOWN', row.title)" @click="move(row, 1)">&darr;</button>
        </span>
        <RouterLink class="jcck-link jcck:grow jcck:font-medium" :to="`${path}/${row.alias}`">{{ row.title }}</RouterLink>
        <span class="jcck:text-sm jcck:text-slate-600 jcck:dark:text-slate-400">{{ useOf(row) }}</span>
        <StateBadge v-if="!isForm || !row.isMain" :state="row.state" />
      </li>
    </ul>
  </section>
</template>
