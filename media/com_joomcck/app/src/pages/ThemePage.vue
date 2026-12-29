<script setup lang="ts">
// The editor for one theme: its colours and sizes, and how the website looks with them.
import { computed, onScopeDispose, provide, ref, shallowRef, watch } from 'vue';
import { useRouter } from 'vue-router';
import PageHead from '../components/PageHead.vue';
import SettingsForm from '../components/SettingsForm.vue';
import { inputs } from '../forms/registry';
import type { FormSchema } from '../forms/types';
import { type ApiError, call, t } from '../lib/api';
import { saveFile } from '../lib/file';
import { useLoad } from '../lib/load';
import ColorInput from '../theme/ColorInput.vue';
import { LOOK, type Look, type Scheme } from '../theme/look';
import SliderInput from '../theme/SliderInput.vue';
import ThemePreview from '../theme/ThemePreview.vue';

interface Loaded { name: string; title: string; version: string; form: FormSchema; colors: string[]; apps: { id: number; title: string }[]; follows: boolean }
type Values = Record<string, unknown> & { scheme: Scheme };

Object.assign(inputs, { color: ColorInput, slider: SliderInput });

const { name } = defineProps<{ name: string }>();
const router = useRouter();
const { data, error, reload } = useLoad(() => call<Loaded>('themes.get', { name }));
const title = ref('');
const version = ref('');
const problem = ref('');
const isOld = ref(false);
const isAsking = ref(false);

// ---- The preview
const look = ref<Look>({ base: {}, colors: {} });
const css = shallowRef<Record<Scheme, string> | null>(null);
const wantsTemplate = ref(false);
const hasDark = ref(true);
const scheme = ref<Scheme>('light');
/** A dark theme on a template that stays light is nothing a visitor can ever see. */
const follows = computed(() => wantsTemplate.value && (scheme.value === 'light' || hasDark.value));
const files = shallowRef<string[]>([]);
let values: Values | null = null;
let latest = 0;
let wait = 0;
let drawing = Promise.resolve();
provide(LOOK, look);

watch(data, (loaded) => {
  if (!loaded) return;
  title.value = loaded.title;
  version.value = loaded.version;
  wantsTemplate.value = loaded.follows;
});

function changed(now: Record<string, unknown>, isFine: boolean): void {
  values = now as Values;
  scheme.value = values.scheme;
  clearTimeout(wait);
  // A colour somebody is still writing: the form says what is wrong with it, and the preview waits.
  if (!isFine) return;
  // Quick enough to follow a slider, and not one request for every step of it.
  wait = window.setTimeout(redraw, css.value ? 120 : 0);
}
watch(follows, redraw);
onScopeDispose(() => clearTimeout(wait));

function redraw(): void {
  drawing = draw();
}

async function draw(): Promise<void> {
  if (!values) return;
  const mine = ++latest;

  try {
    const answer = await call<{ css: Record<Scheme, string>; files: string[]; base: Look['base'] }>('themes.draw', { name, values, follows: follows.value });
    if (mine !== latest) return;
    look.value = { ...look.value, base: answer.base };
    css.value = answer.css;
    files.value = answer.files;
  } catch (reason) {
    if (mine === latest) problem.value = (reason as Error).message;
  }
}

// ---- Saving
async function save(sent: Record<string, unknown>): Promise<void> {
  problem.value = '';

  try {
    const answer = await call<{ title: string; version: string }>('themes.save', { name, version: version.value, values: sent });
    ({ title: title.value, version: version.value } = answer);
  } catch (reason) {
    isOld.value = (reason as ApiError).status === 409;
    throw reason;
  }
}

async function loadAgain(): Promise<void> {
  isOld.value = false;
  await reload();
}

async function run(work: () => Promise<unknown>): Promise<void> {
  problem.value = '';
  await work().catch((reason: Error) => { problem.value = reason.message; });
}

const download = (): Promise<void> => run(async () => saveFile('theme.json', JSON.stringify((await call<{ theme: unknown }>('themes.export', { name })).theme, null, 2)));
const takeAway = (): Promise<void> => run(async () => {
  // The preview must not ask for a theme that is gone.
  clearTimeout(wait);
  await drawing;
  await call('themes.delete', { name });
  await router.push('/themes');
});
</script>

<template>
  <PageHead :title="title || t('LOADING')" back="/themes" :back-label="t('THEMES')">
    <template v-if="data">
      <button type="button" class="jcck-btn" @click="download">{{ t('DOWNLOAD') }}</button>
      <button v-if="!isAsking" type="button" class="jcck-btn" @click="isAsking = true">{{ t('DELETE_THEME') }}</button>
    </template>
  </PageHead>
  <p v-if="error || problem" role="alert" class="jcck-alert">{{ error || problem }}</p>
  <p v-if="isOld" class="jcck-alert"><button type="button" class="jcck-link-btn" @click="loadAgain">{{ t('LOAD_AGAIN') }}</button></p>
  <div v-if="isAsking" class="jcck-alert jcck:flex jcck:flex-wrap jcck:items-center jcck:gap-3">
    <span class="jcck:grow">{{ t('DELETE_THEME_ASK') }}</span>
    <button type="button" class="jcck-btn" @click="takeAway">{{ t('DELETE') }}</button>
    <button type="button" class="jcck-btn" @click="isAsking = false">{{ t('KEEP') }}</button>
  </div>

  <div v-if="data" class="jcck-builder">
    <SettingsForm class="jcck-theme-form" name="theme" :form="data.form" :save="save" :changed="changed" />
    <ThemePreview
      :css="css" :files="files" :scheme="scheme" :names="data.colors" :apps="data.apps" :follows="follows" :has-dark="hasDark"
      @measured="look = { ...look, colors: { ...look.colors, ...$event } }" @follow="wantsTemplate = $event" @dark="hasDark = $event"
    />
  </div>
</template>
