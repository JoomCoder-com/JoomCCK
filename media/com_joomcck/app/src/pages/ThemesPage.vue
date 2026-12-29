<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import { type ApiError, call, t } from '../lib/api';
import { useLoad } from '../lib/load';

interface App { id: number; title: string }
interface Row { name: string; title: string; isOwn: boolean; from: string; basedOn: string; isWebsite: boolean; apps: App[]; values: Record<string, [string, string]> }

const router = useRouter();
const { data, error, reload } = useLoad(() => call<{ items: Row[]; hidden: { name: string; title: string }[]; apps: App[] }>('themes.list'));
const own = computed(() => data.value?.items.filter(({ isOwn }) => isOwn) ?? []);
const others = computed(() => data.value?.items.filter(({ isOwn }) => !isOwn) ?? []);
const groups = computed(() => [{ title: 'OWN_THEMES', rows: own.value }, { title: 'READY_THEMES', rows: others.value }].filter(({ rows }) => rows.length));

const adding = ref<{ title: string; from: string } | null>(null);
const nameField = ref<HTMLInputElement>();
const problem = ref('');
const notes = ref<string[]>([]);
const told = ref('');

async function open(from = 'clean'): Promise<void> {
  adding.value = { title: '', from };
  await nextTick();
  nameField.value?.focus();
}

async function run(work: () => Promise<void>): Promise<void> {
  problem.value = told.value = '';
  notes.value = [];
  await work().catch((reason: ApiError) => { problem.value = reason.messages?.[0] ?? reason.message; });
}

const add = (): Promise<void> => run(async () => router.push(`/themes/${(await call<{ name: string }>('themes.add', { ...adding.value })).name}`).then(() => undefined));

async function importFile(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  if (!file) return;

  await run(async () => {
    let theme: unknown;
    try { theme = JSON.parse(await file.text()); } catch { throw new Error(t('NOT_JSON')); }
    const answer = await call<{ name: string; notes: string[] }>('themes.import', { theme });
    notes.value = answer.notes;
    await reload();
    told.value = t('THEME_IMPORTED', data.value?.items.find(({ name }) => name === answer.name)?.title ?? answer.name);
  });
  input.value = '';
}

/** Only this setting is sent: everything else of the App stays as it is. */
const use = (row: Row, event: Event): Promise<void> => run(async () => {
  const select = event.target as HTMLSelectElement;
  const id = Number(select.value);
  select.value = '';
  await call('apps.save', { id, values: { params: { theme: row.name } } });
  await reload();
  told.value = t('THEME_USED', row.title, data.value?.apps.find((app) => app.id === id)?.title ?? '');
});

const usedBy = ({ isWebsite, apps }: Row): string => [isWebsite ? t('THE_WEBSITE') : '', ...apps.map(({ title }) => title)].filter(Boolean).join(', ');
const about = ({ from, basedOn, isOwn }: Row): string => (isOwn ? t('BASED_ON', basedOn) : from);
/** The values were checked by the server, and this way they can only be values. */
const styleOf = (row: Row): Record<string, string> => Object.fromEntries(Object.entries(row.values).map(([name, [light, dark]]) => [`--jcck-${name}`, light === dark ? light : `light-dark(${light}, ${dark})`]));
</script>

<template>
  <PageHead :title="t('THEMES')">
    <button type="button" class="jcck-btn jcck-btn-primary" @click="open()">{{ t('ADD_THEME') }}</button>
  </PageHead>
  <p class="jcck-help jcck:mb-4!">{{ t('THEMES_HELP') }}</p>
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>
  <p role="status" class="jcck-saved">{{ [told, ...notes].filter(Boolean).join(' ') }}</p>
  <p v-for="row in data?.hidden" :key="row.name" class="jcck-alert">{{ t('THEME_HIDDEN', row.title, row.name) }}</p>

  <form v-if="adding" class="jcck-panel jcck:flex jcck:flex-wrap jcck:items-end jcck:gap-3" @submit.prevent="add">
    <div class="jcck:grow">
      <label for="jcck-new-theme" class="jcck-label">{{ t('THEME_NAME') }}</label>
      <input id="jcck-new-theme" ref="nameField" v-model="adding.title" type="text" maxlength="255" required class="jcck-control">
    </div>
    <div>
      <label for="jcck-new-theme-from" class="jcck-label">{{ t('START_WITH') }}</label>
      <select id="jcck-new-theme-from" v-model="adding.from" class="jcck-control">
        <option v-for="row in data?.items" :key="row.name" :value="row.name">{{ row.title }}</option>
      </select>
    </div>
    <button type="submit" class="jcck-btn jcck-btn-primary">{{ t('CREATE_FORM') }}</button>
    <button type="button" class="jcck-btn" @click="adding = null">{{ t('CANCEL') }}</button>
  </form>

  <section v-for="group in groups" :key="group.title" class="jcck:mb-8" :aria-labelledby="`jcck-${group.title}`">
    <h3 :id="`jcck-${group.title}`" class="jcck-panel-title">{{ t(group.title) }}</h3>
    <ul class="jcck-themes">
      <li v-for="row in group.rows" :key="row.name" class="jcck-panel jcck:mb-0!">
        <div class="jcck-theme-samples" :style="styleOf(row)" aria-hidden="true">
          <div v-for="scheme in ['light', 'dark']" :key="scheme" :style="{ colorScheme: scheme }">
            <div><b>{{ t('SAMPLE') }}</b><small>{{ t('SAMPLE_TEXT') }}</small><i /><span>{{ t('SAMPLE_BUTTON') }}</span></div>
          </div>
        </div>
        <h4 class="jcck:mt-3 jcck:mb-1 jcck:text-base jcck:font-semibold"><RouterLink v-if="row.isOwn" class="jcck-link" :to="`/themes/${row.name}`">{{ row.title }}</RouterLink><template v-else>{{ row.title }}</template></h4>
        <p class="jcck-help">{{ about(row) }}</p>
        <p v-if="usedBy(row)" class="jcck-help">{{ t('USED_BY', usedBy(row)) }}</p>
        <div class="jcck:mt-3 jcck:flex jcck:flex-wrap jcck:gap-2">
          <button type="button" class="jcck-btn jcck-btn-small" :aria-label="t('MAKE_FROM_X', row.title)" @click="open(row.name)">{{ t('MAKE_FROM') }}</button>
          <select v-if="data!.apps.length" class="jcck-control jcck-theme-use" :aria-label="t('USE_FOR_X', row.title)" @change="use(row, $event)">
            <option value="">{{ t('USE_FOR') }}</option>
            <option v-for="app in data!.apps" :key="app.id" :value="app.id" :disabled="row.apps.some(({ id }) => id === app.id)">{{ app.title }}</option>
          </select>
        </div>
      </li>
    </ul>
  </section>

  <section class="jcck-panel">
    <label for="jcck-import-theme" class="jcck-label">{{ t('IMPORT_THEME') }}</label>
    <p id="jcck-import-theme-help" class="jcck-help">{{ t('IMPORT_THEME_HELP') }}</p>
    <input id="jcck-import-theme" type="file" accept=".json,application/json" class="jcck:mt-2 jcck:max-w-full jcck:text-sm" aria-describedby="jcck-import-theme-help" @change="importFile">
  </section>
</template>
