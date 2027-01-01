<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue';
import PageHead from '../components/PageHead.vue';
import { call, setUpgradeState, t, type Boot } from '../lib/api';

interface Step { name: string; done: number; total: number; finished: boolean }
interface Waiting { id: number; type: string; label: string; typeTitle: string; ready: boolean }
interface Preview { apps: number; categories: number; types: number; fields: number; records: number; files: number; tags: number; comments: number; follows: number; fieldTypes: { type: string; becomes: string | null; fields: number }[] }
interface Status {
  state: Boot['upgrade'];
  preview: Preview | null;
  steps: Step[];
  notes: { code: string; text: string }[];
  waiting: Waiting[];
}

const status = ref<Status | null>(null);
const problem = ref('');
const busy = ref(false);
let open = true;

onUnmounted(() => { open = false; });

const step = computed(() => status.value?.steps.find((item) => !item.finished));

async function ask(action: string, data: Record<string, unknown> = {}): Promise<boolean> {
  busy.value = true;
  problem.value = '';

  try {
    status.value = await call<Status>(action, data);
    setUpgradeState(status.value.state);

    return true;
  } catch (reason) {
    problem.value = (reason as Error).message;

    return false;
  } finally {
    busy.value = false;
  }
}

/** Every call does a few seconds of work. Leaving the page only stops asking: it goes on from there next time. */
async function run(): Promise<void> {
  while (open && (await ask('upgrade.run')) && status.value?.state === 'running');
}

void ask('upgrade.status');
</script>

<template>
  <PageHead :title="t('UPGRADE')" />
  <p v-if="problem" role="alert" class="jcck-alert">{{ problem }}</p>
  <p v-if="!status && !problem" class="jcck-help">{{ t('LOADING') }}</p>

  <section v-if="status?.state === 'blocked'" class="jcck-panel">
    <h3 class="jcck-panel-title">{{ t('UPGRADE_BLOCKED') }}</h3>
    <p>{{ t('UPGRADE_BLOCKED_HELP') }}</p>
  </section>

  <section v-if="status?.preview" class="jcck-panel">
    <h3 class="jcck-panel-title">{{ t('UPGRADE_READY') }}</h3>
    <p class="jcck:max-w-prose">{{ t('UPGRADE_READY_HELP', status.preview.apps, status.preview.categories, status.preview.types, status.preview.fields, status.preview.records, status.preview.files) }} {{ status.preview.tags ? t('UPGRADE_TAGS', status.preview.tags) : '' }} {{ status.preview.comments ? t('UPGRADE_COMMENTS', status.preview.comments) : '' }} {{ status.preview.follows ? t('UPGRADE_FOLLOWS', status.preview.follows) : '' }}</p>
    <div class="jcck:overflow-x-auto">
      <table class="jcck-table jcck:mb-4">
        <thead><tr><th scope="col">{{ t('UPGRADE_FIELD_TYPE') }}</th><th scope="col">{{ t('UPGRADE_FIELDS') }}</th><th scope="col">{{ t('UPGRADE_BECOMES') }}</th></tr></thead>
        <tbody>
          <tr v-for="kind in status.preview.fieldTypes" :key="kind.type + kind.becomes">
            <td>{{ kind.type }}</td><td>{{ kind.fields }}</td><td>{{ kind.becomes ?? t('UPGRADE_KEPT') }}</td>
          </tr>
        </tbody>
      </table>
    </div>
    <button type="button" class="jcck-btn jcck-btn-primary" :disabled="busy" @click="run">{{ t('UPGRADE_START') }}</button>
  </section>

  <section v-if="status?.state === 'running'" class="jcck-panel">
    <h3 class="jcck-panel-title">{{ t('WORKING') }}</h3>
    <ol class="jcck:m-0 jcck:list-none jcck:space-y-3 jcck:p-0">
      <li v-for="item in status.steps" :key="item.name">
        <label class="jcck:block">
          <span class="jcck:flex jcck:justify-between"><span>{{ t(`UPGRADE_STEP_${item.name.toUpperCase()}`) }}</span><span>{{ item.done }} / {{ item.total }}</span></span>
          <progress class="jcck:block jcck:w-full" :max="Math.max(1, item.total)" :value="item.finished ? Math.max(1, item.total) : item.done" />
        </label>
      </li>
    </ol>
    <p role="status" class="jcck:sr-only">{{ step ? t(`UPGRADE_STEP_${step.name.toUpperCase()}`) : '' }}</p>
    <button v-if="!busy" type="button" class="jcck-btn jcck-btn-primary jcck:mt-4" @click="run">{{ t('UPGRADE_GO_ON') }}</button>
  </section>

  <template v-if="status?.state === 'done'">
    <section class="jcck-panel" role="status">
      <h3 class="jcck-panel-title">{{ t('UPGRADE_DONE') }}</h3>
      <p>{{ t('UPGRADE_DONE_HELP') }}</p>
      <RouterLink to="/apps" class="jcck-btn jcck-btn-primary">{{ t('APPS') }}</RouterLink>
    </section>

    <section v-if="status.waiting.length" class="jcck-panel">
      <h3 class="jcck-panel-title">{{ t('UPGRADE_WAITING') }}</h3>
      <p class="jcck-help jcck:max-w-prose">{{ t('UPGRADE_WAITING_HELP') }}</p>
      <ul class="jcck:m-0 jcck:list-none jcck:divide-y jcck:divide-slate-200 jcck:p-0 jcck:dark:divide-slate-700">
        <li v-for="field in status.waiting" :key="field.id" class="jcck:flex jcck:items-center jcck:justify-between jcck:gap-4 jcck:py-2">
          <span>{{ field.typeTitle }} / {{ field.label }} <span class="jcck-help">({{ field.type }})</span></span>
          <button v-if="field.ready" type="button" class="jcck-btn" :disabled="busy" @click="ask('upgrade.convert', { id: field.id })">{{ t('UPGRADE_CONVERT') }}</button>
          <span v-else class="jcck-help">{{ t('UPGRADE_NO_TYPE') }}</span>
        </li>
      </ul>
    </section>

    <section v-if="status.notes.length" class="jcck-panel">
      <h3 class="jcck-panel-title">{{ t('UPGRADE_NOTES') }}</h3>
      <ul class="jcck:m-0 jcck:space-y-1 jcck:pl-5"><li v-for="note in status.notes" :key="note.text" class="jcck:break-words">{{ note.text }}</li></ul>
    </section>
  </template>

  <details v-if="status && ['running', 'done'].includes(status.state)" class="jcck-panel">
    <summary class="jcck:cursor-pointer jcck:font-medium">{{ t('UPGRADE_AGAIN') }}</summary>
    <p class="jcck:max-w-prose">{{ t('UPGRADE_AGAIN_ASK') }}</p>
    <button type="button" class="jcck-btn" :disabled="busy" @click="ask('upgrade.undo')">{{ t('UPGRADE_AGAIN_YES') }}</button>
  </details>
</template>
