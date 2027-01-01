<script setup lang="ts">
// The builder, for forms and for sets of filters: the parts on the left, how the website shows them on the right.
import { computed, nextTick, onMounted, onScopeDispose, provide, ref, shallowRef, toRaw, useTemplateRef, watch } from 'vue';
import { useRouter } from 'vue-router';
import * as model from '../builder/arrangement';
import type { Arrangement, Kind, Part, Place, Question } from '../builder/arrangement';
import { BUILDER } from '../builder/context';
import { useDrag } from '../builder/drag';
import NewFilter from '../builder/NewFilter.vue';
import PartList from '../builder/PartList.vue';
import PreviewFrame from '../builder/PreviewFrame.vue';
import PageHead from '../components/PageHead.vue';
import SettingsBlocks from '../components/SettingsBlocks.vue';
import { ready, refuse } from '../forms/send';
import { createForm, type FormState } from '../forms/state';
import type { BlockSchema, Errors, FormSchema } from '../forms/types';
import { ApiError, call, formTexts, t } from '../lib/api';
import { useLoad } from '../lib/load';
import { useUnsaved } from '../lib/unsaved';
import type { Language, PreviewMessage } from '../site/preview-messages';

interface Loaded {
  /** The content type a form is for, or the App of the filters */
  subject: { id: number; title: string };
  title: string;
  alias: string;
  isMain: boolean;
  isChanged: boolean;
  version: string;
  settings: FormSchema;
  layout: { blocks: BlockSchema[]; inputs: Record<string, Record<string, unknown>> };
  /** Texts that are names of language texts, with what they say. */
  words: Record<string, string>;
  questions: Question[];
  kinds: Kind[];
  apps: { id: number; title: string; alias: string }[];
  /** Nothing on a website in one language */
  languages: Language[];
  /** Only for filters: the fields one filter can be made for */
  fields?: { name: string; label: string; kind: string }[];
}

const props = defineProps<{ kind: 'forms' | 'filters'; id: string; alias: string }>();
const router = useRouter();
const isForm = props.kind === 'forms';
const subject = isForm ? { typeId: Number(props.id) } : { appId: Number(props.id) };
const back = `/${isForm ? 'types' : 'apps'}/${props.id}`;
const words = isForm
  ? { parent: 'TYPES', whole: 'THE_FORM', parts: 'PARTS', who: 'FORM_WHO', unused: 'NOT_USED', unusedHelp: 'NOT_USED_HELP', reset: 'RESET_FORM', delete: 'DELETE_FORM' }
  : { parent: 'APPS', whole: 'THE_FILTERS', parts: 'PARTS_FILTERS', who: 'FILTERS_WHO', unused: 'NOT_FILTERS', unusedHelp: 'NOT_FILTERS_HELP', reset: 'RESET_FILTERS', delete: 'DELETE_FILTERS' };
const { data, error, reload } = useLoad(() => call<Loaded>(`${props.kind}.get`, { ...subject, alias: props.alias }));

// ---- What is arranged, with its past
const past = shallowRef<Arrangement[]>([]);
const at = ref(0);
const savedAt = shallowRef<Arrangement>();
const form = computed<Arrangement>(() => past.value[at.value] ?? { blocks: [], inputs: {} });
const turn = ref(0);
const chosen = ref('');
const errors = shallowRef<Errors>({});
const questions: Record<string, Question> = {};
const kinds: Record<string, Kind> = {};
const list = useTemplateRef<HTMLElement>('list');
const settingsForm = useTemplateRef<HTMLFormElement>('settingsForm');
const settings = shallowRef<FormState>();
let savedSettings = '';
/** Typing in one setting is one step back, not one for every letter. */
let typing = { key: '', until: 0 };

watch(data, async (answer) => {
  if (!answer) return;
  const loaded = toRaw(answer);
  Object.assign(questions, Object.fromEntries(loaded.questions.map((one) => [one.path, one])));
  Object.assign(kinds, Object.fromEntries(loaded.kinds.map((one) => [one.name, one])));
  past.value = [model.open(loaded.layout.blocks, loaded.layout.inputs)];
  at.value = 0;
  savedAt.value = past.value[0];
  turn.value += 1;
  chosen.value = '';
  errors.value = {};
  appId.value = loaded.apps[0]?.id ?? 0;
  language.value ||= loaded.languages[0]?.tag ?? '';
  await nextTick();
  if (settingsForm.value) settings.value = createForm({ form: loaded.settings, prefix: 'jcck-form-set', heading: 4, parts: {}, scripts: {}, texts: formTexts() }, settingsForm.value);
  savedSettings = JSON.stringify(settings.value?.values);
  void draw();
});

const isChanged = computed(() => form.value !== savedAt.value);
useUnsaved(() => data.value !== null && (isChanged.value || JSON.stringify(settings.value?.values) !== savedSettings));

function push(next: Arrangement, key = ''): void {
  const isSame = key !== '' && typing.key === key && Date.now() < typing.until && at.value > 0;
  past.value = [...past.value.slice(isSame ? 0 : -99, at.value + (isSame ? 0 : 1)), next];
  at.value = past.value.length - 1;
  typing = { key, until: Date.now() + 1500 };
  isSaved.value = false;
}

function travel(way: -1 | 1): void {
  const next = at.value + way;
  if (!past.value[next]) return;
  at.value = next;
  typing = { key: '', until: 0 };
  turn.value += 1;
  isSaved.value = false;
  if (!model.find(form.value.blocks, chosen.value)) chosen.value = '';
}

function keys(event: KeyboardEvent): void {
  if (!(event.ctrlKey || event.metaKey) || event.altKey || !['z', 'y'].includes(event.key.toLowerCase())) return;
  // In a text, the browser takes back the typing itself.
  if ((event.target as HTMLElement).matches('input:not([type="checkbox"], [type="radio"]), textarea, [contenteditable]')) return;
  event.preventDefault();
  travel(event.key.toLowerCase() === 'y' || event.shiftKey ? 1 : -1);
}
onMounted(() => addEventListener('keydown', keys));
onScopeDispose(() => removeEventListener('keydown', keys));

// ---- Changing it
const holds = (part: Part): Kind['holds'] => kinds[part.is]?.holds ?? (part.blocks ? 'parts' : '');
const told = ref('');
let telling = 0;

function tell(text: string): void {
  told.value = '';
  clearTimeout(telling);
  telling = window.setTimeout(() => { told.value = text; }, 500);
}
onScopeDispose(() => clearTimeout(telling));

function titleOf(key: string): string {
  const found = key === '' ? null : model.find(form.value.blocks, key);
  return found ? nameOf(found.part) : t(words.whole);
}

function nameOf(part: Part): string {
  const say = (text: string): string => data.value?.words[text] ?? text;
  if (part.path) return say(form.value.inputs[part.path]?.label || (questions[part.path]?.label ?? part.path));
  const title = say(String(part.props?.title ?? ''));
  const isStep = part.is === 'page' && form.value.blocks.some(({ is, blocks }) => is === 'steps' && blocks?.some(({ key }) => key === part.key));
  const kind = part.is === 'page' ? t(isStep ? 'STEP' : 'TAB') : (kinds[part.is]?.title ?? part.is);

  return title === '' ? kind : part.is === 'page' ? title : `${kind}: ${title}`;
}

async function place(part: Part, to: Place): Promise<void> {
  push(model.put(form.value, part, to));
  await nextTick();
  const { place: { index }, siblings } = model.find(form.value.blocks, part.key)!;
  tell(t('MOVED', nameOf(part), index + 1, siblings.length, titleOf(to.parent)));
}

const rowOf = (key: string): HTMLElement | null => list.value?.querySelector<HTMLElement>(`[data-part="${CSS.escape(key)}"]`) ?? null;

async function move(key: string, way: -1 | 1): Promise<void> {
  const found = model.find(form.value.blocks, key);
  const to = model.beside(form.value, key, way, holds);
  if (!found || !to) return;

  const active = document.activeElement as HTMLElement | null;
  const same = active?.matches('.jcck-part-handle') ? '.jcck-part-handle' : `[data-way="${way}"]`;
  await place(found.part, to);
  rowOf(key)?.scrollIntoView({ block: 'nearest' });
  rowOf(key)?.querySelector<HTMLElement>(`:scope > .jcck-part-row ${same}`)?.focus({ preventScroll: true });
}

const drag = useDrag({
  places: (key) => {
    const { blocks, part } = model.without(form.value, key);
    return part ? model.places(blocks, part, holds) : [];
  },
  current: (key) => model.find(form.value.blocks, key)!.place,
  drop: (key, to) => {
    const found = model.find(form.value.blocks, key);
    if (found) void place(found.part, to).then(() => rowOf(key)?.querySelector<HTMLElement>('.jcck-part-handle')?.focus({ preventScroll: true }));
  },
  cancelled: (key) => {
    const found = model.find(form.value.blocks, key);
    if (found) tell(t('NOT_MOVED', nameOf(found.part)));
  },
  list: () => list.value?.querySelector<HTMLElement>(':scope > .jcck-parts') ?? null,
});

/** Inside the part that is open when that can hold something, or right after it, or at the end. */
function landing(part: Part): Place {
  const possible = model.places(form.value.blocks, part, holds);
  const open = model.find(form.value.blocks, chosen.value);
  // Into tabs means into the first one that is still empty, or the last one.
  const pages = open && holds(open.part) === 'pages' && part.is !== 'page' ? open.part.blocks ?? [] : [];
  const holder = (pages.find(({ blocks }) => !blocks?.length) ?? pages.at(-1) ?? open?.part)?.key;
  const inside = possible.filter(({ parent }) => parent !== '' && parent === holder).at(-1);
  const after = open ? possible.find(({ parent, index }) => parent === open.place.parent && index === open.place.index + 1) : undefined;
  const top = possible.filter(({ parent }) => parent === '').at(-1);
  // Between steps there is no place to be: into the last one.
  const last = form.value.blocks.at(-1);

  return inside ?? after ?? (last?.is === 'steps' && part.is !== 'steps' ? possible.filter(({ parent }) => parent === last.blocks?.at(-1)?.key).at(-1) : undefined) ?? top ?? { parent: '', index: 0 };
}

const picking = ref(false);
const hasSteps = computed(() => form.value.blocks.some(({ is }) => is === 'steps'));
const palette = computed(() => (data.value?.kinds ?? []).filter(({ name }) => name !== 'page'));
const unused = computed(() => {
  const placed = new Set([...model.all(form.value.blocks)].map(({ key }) => key));
  return (data.value?.questions ?? []).filter(({ path }) => !placed.has(path));
});

function newPage(title: string): Part {
  return { key: model.newKey(), is: 'page', props: { title }, when: null, blocks: [] };
}

async function addKind(kind: Kind): Promise<void> {
  picking.value = false;

  if (kind.name === 'steps') {
    const { form: next, key } = model.intoSteps(form.value, (number) => t('STEP_N', number));
    push(next);
    await choose(key, true);
    return;
  }

  const part: Part = {
    key: model.newKey(), is: kind.name, props: {}, when: null,
    ...(kind.holds && { blocks: kind.holds === 'pages' ? [newPage(t('TAB_N', 1)), newPage(t('TAB_N', 2))] : [] }),
  };
  await place(part, landing(part));
  await choose(part.key, true);
}

async function addQuestion({ path }: Question): Promise<void> {
  const part: Part = { key: path, is: 'input', path };
  await place(part, landing(part));
  await choose(path, true);
}

/** One filter for several fields: it is there as soon as somebody uses it. */
async function combine(fields: string[]): Promise<void> {
  const question = await call<Question>('filters.combine', { ...subject, fields });

  if (!(question.path in questions)) {
    questions[question.path] = question;
    data.value!.questions.push(question);
  }
  if (model.find(form.value.blocks, question.path)) await choose(question.path, true);
  else await addQuestion(question);
}

function addPage(key: string): void {
  const found = model.find(form.value.blocks, key);
  if (!found) return;
  const count = found.part.blocks?.length ?? 0;
  const page = newPage(t(found.part.is === 'steps' ? 'STEP_N' : 'TAB_N', count + 1));
  void place(page, { parent: key, index: count }).then(() => choose(page.key, true));
}

async function remove(key: string): Promise<void> {
  const found = model.find(form.value.blocks, key);
  if (!found) return;
  const name = nameOf(found.part);
  push(model.remove(form.value, key, true));
  chosen.value = '';
  tell(t('REMOVED', name));
  await nextTick();
  addButton.value?.focus();
}
const addButton = useTemplateRef<HTMLElement>('addButton');

async function choose(key: string, hasFocus = false): Promise<void> {
  chosen.value = key;
  await nextTick();
  const row = rowOf(key);
  row?.scrollIntoView({ block: 'nearest' });
  if (hasFocus) row?.querySelector<HTMLElement>(':scope > .jcck-part-row .jcck-part-name')?.focus({ preventScroll: true });
}

provide(BUILDER, {
  form, kinds, questions, turn, chosen, errors, holds, nameOf,
  dragged: drag.dragged,
  choose: (key) => void choose(key),
  canMove: (key, way) => model.beside(form.value, key, way, holds) !== null,
  move: (key, way) => void move(key, way),
  remove: (key) => void remove(key),
  addPage,
  change: (key, change) => {
    const next = model.copy(form.value);
    if (key in questions) next.inputs[key] = change as model.Change;
    else Object.assign(model.find(next.blocks, key)?.part ?? {}, change);
    push(next, key);
  },
  start: drag.start,
});

// ---- The preview
const appId = ref(0);
const language = ref('');
const drawn = shallowRef<PreviewMessage | null>(null);
const previewUrl = `index.php?option=com_joomcck&view=preview${isForm ? '' : '&layout=filters'}`;
const chosenPart = computed(() => ({
  part: chosen.value,
  path: chosen.value in questions ? chosen.value : ([...model.all(model.find(form.value.blocks, chosen.value)?.part.blocks ?? [])].find(({ path }) => path)?.path ?? ''),
}));
let latest = 0;
let wait = 0;

async function draw(): Promise<void> {
  const mine = ++latest;

  try {
    // A rule somebody is still making does not count yet.
    const { sealed } = await call<{ sealed: string }>(`${props.kind}.draw`, { ...subject, alias: props.alias, appId: appId.value, language: language.value, layout: model.toSend(model.finished(form.value), data.value?.questions ?? []), values: settings.value?.values });
    if (mine !== latest) return;
    const alias = data.value?.apps.find(({ id }) => id === appId.value)?.alias ?? '';
    drawn.value = { type: 'jcck-draw', sealed, alias, isNarrow: isNarrow.value, language: data.value?.languages.find(({ tag }) => tag === language.value) };
    errors.value = {};
    notDrawn.value = '';
  } catch (reason) {
    if (mine === latest) notDrawn.value = refused(reason as ApiError);
  }
}

/** Beside a list there is less room. */
const isNarrow = computed(() => ['start', 'end'].includes(String((settings.value?.values.params as { place?: string } | undefined)?.place ?? '')));

/** What is around the form on its page. */
const around = computed(() => JSON.stringify(Object.entries((settings.value?.values.params ?? {}) as Record<string, unknown>).filter(([name]) => /^(heading|guests|buttons|languages)/.test(name))));

watch([form, appId, isNarrow, language, around], () => {
  clearTimeout(wait);
  wait = window.setTimeout(() => void draw(), 350);
});
onScopeDispose(() => clearTimeout(wait));

function pick(part: string): void {
  if (model.find(form.value.blocks, part)) void choose(part);
}

// ---- Saving
const isBusy = ref(false);
const isSaved = ref(false);
const isOld = ref(false);
const isAsking = ref(false);
const problem = ref('');
/** Why the preview can't show the form as it is now. Goes by itself when it can again. */
const notDrawn = ref('');

/** Puts every message at its part, and returns those without one. */
function refused({ errors: found, messages, message }: ApiError): string {
  errors.value = found ?? {};
  const isKnown = (path: string): boolean => [...model.all(form.value.blocks)].some(({ key }) => path.startsWith(`${key}.`));
  const others = Object.entries(found ?? {}).filter(([path]) => !isKnown(path)).flatMap(([, texts]) => texts);
  return others.join(' ') || (Object.keys(found ?? {}).length ? '' : (messages?.join(' ') || message));
}

async function save(): Promise<void> {
  if (isBusy.value || !data.value) return;
  isBusy.value = true;
  isSaved.value = false;
  problem.value = '';

  try {
    if (settings.value && !await ready(settings.value)) {
      details.value!.open = true;
      await refuse(settings.value);
      return;
    }

    const sent = form.value;
    const answer = await call<{ alias: string; version: string }>(`${props.kind}.save`, {
      ...subject, alias: props.alias, version: data.value.version, values: settings.value?.values ?? {}, layout: model.toSend(sent, data.value.questions),
    });
    data.value.version = answer.version;
    data.value.isChanged = true;
    savedAt.value = sent;
    savedSettings = JSON.stringify(settings.value?.values);
    errors.value = {};
    isSaved.value = true;
    if (answer.alias !== props.alias) await router.replace(`${back}/${props.kind}/${answer.alias}`);
  } catch (reason) {
    const wrong = reason as ApiError;
    isOld.value = wrong.status === 409;
    if (settings.value && Object.keys(wrong.errors ?? {}).some((path) => settings.value!.questionOf(path) in settings.value!.inputs)) {
      details.value!.open = true;
      await refuse(settings.value, wrong.errors);
    } else {
      problem.value = refused(wrong);
      const first = [...model.all(form.value.blocks)].find(({ key }) => Object.keys(errors.value).some((path) => path.startsWith(`${key}.`)));
      if (first) await choose(first.key, true);
    }
  } finally {
    isBusy.value = false;
  }
}
const details = useTemplateRef<HTMLDetailsElement>('details');

async function loadAgain(): Promise<void> {
  isOld.value = false;
  problem.value = '';
  savedAt.value = form.value;
  await reload();
}

async function takeAway(): Promise<void> {
  isBusy.value = true;

  try {
    await call(`${props.kind}.delete`, { ...subject, alias: props.alias });
    savedAt.value = form.value;
    savedSettings = JSON.stringify(settings.value?.values);
    isAsking.value = false;
    if (data.value?.isMain) await reload();
    else await router.push(back);
  } catch (reason) {
    problem.value = (reason as Error).message;
  } finally {
    isBusy.value = false;
  }
}
</script>

<template>
  <PageHead :title="data?.title || t('LOADING')" :back="back" :back-label="data?.subject.title || t(words.parent)" />
  <p v-if="error || problem || notDrawn" role="alert" class="jcck-alert">
    {{ error || problem || notDrawn }} <button v-if="isOld" type="button" class="jcck-link-btn" @click="loadAgain">{{ t('LOAD_AGAIN') }}</button>
  </p>

  <template v-if="data">
    <details ref="details" class="jcck-panel jcck-form-who">
      <summary>{{ t(isForm && data.isMain ? 'FORM_AFTER' : words.who) }}</summary>
      <form ref="settingsForm" class="jcck-form jcck:pt-4" novalidate @submit.prevent="save" @input="isSaved = false" @change="isSaved = false"><SettingsBlocks v-if="settings" :form="settings" /></form>
    </details>

    <div class="jcck-builder">
      <section :aria-label="t(words.parts)">
        <div class="jcck-builder-bar">
          <button ref="addButton" type="button" class="jcck-btn" :aria-expanded="picking" aria-controls="jcck-palette" @click="picking = !picking">{{ t('ADD_PART') }}</button>
          <button type="button" class="jcck-btn" :aria-disabled="at === 0 || undefined" @click="travel(-1)">{{ t('UNDO') }}</button>
          <button type="button" class="jcck-btn" :aria-disabled="at === past.length - 1 || undefined" @click="travel(1)">{{ t('REDO') }}</button>
        </div>
        <div v-show="picking" id="jcck-palette" class="jcck-palette">
          <button v-for="kind in palette" :key="kind.name" type="button" class="jcck-btn" :disabled="kind.name === 'steps' && hasSteps" @click="addKind(kind)">
            <span :class="`fa fa-${kind.icon}`" aria-hidden="true" /> {{ kind.title }}
          </button>
        </div>

        <p id="jcck-move-help" class="jcck-unseen">{{ t('MOVE_HELP') }}</p>
        <p class="jcck-unseen" role="status">{{ told }}</p>
        <div ref="list" class="jcck-parts-list" @pointermove="drag.move" @pointerup="drag.end" @pointercancel="drag.end" @lostpointercapture="drag.end">
          <PartList :blocks="form.blocks" />
          <span v-if="drag.target.value" class="jcck-drop" :style="{ top: `${drag.target.value.top}px`, left: `${drag.target.value.left}px`, width: `${drag.target.value.width}px` }" />
        </div>

        <section v-if="unused.length" class="jcck-panel jcck:mt-5" aria-labelledby="jcck-unused">
          <h3 id="jcck-unused" class="jcck-panel-title jcck:mb-1!">{{ t(words.unused) }}</h3>
          <p class="jcck-help jcck:mb-3!">{{ t(words.unusedHelp) }}</p>
          <ul class="jcck-list">
            <li v-for="question in unused" :key="question.path" class="jcck:py-2!">
              <span class="jcck:grow">
                {{ question.label }}
                <small v-if="question.isRequired" class="jcck-part-error jcck:block">{{ t('NOT_USED_REQUIRED') }}</small>
              </span>
              <button type="button" class="jcck-btn jcck-btn-small" :aria-label="t('ADD_X', question.label)" @click="addQuestion(question)">{{ t('ADD') }}</button>
            </li>
          </ul>
        </section>
        <NewFilter v-if="data.fields" :fields="data.fields" :make="combine" />
      </section>

      <PreviewFrame v-model:app="appId" v-model:language="language" :address="previewUrl" :page="drawn" :apps="data.apps" :languages="data.languages" :chosen="chosenPart" @pick="pick" />
    </div>

    <div class="jcck-savebar">
      <button type="button" class="jcck-btn jcck-btn-primary" :aria-disabled="isBusy || undefined" @click="save">{{ t(isBusy ? 'SAVING' : 'SAVE') }}</button>
      <span role="status" class="jcck-saved jcck:grow">{{ isSaved ? t('SAVED') : '' }}</span>
      <template v-if="isAsking">
        <span>{{ t(`${data.isMain ? words.reset : words.delete}_ASK`) }}</span>
        <button type="button" class="jcck-btn" @click="takeAway">{{ t(data.isMain ? words.reset : 'DELETE') }}</button>
        <button type="button" class="jcck-btn" @click="isAsking = false">{{ t('KEEP') }}</button>
      </template>
      <button v-else-if="data.isChanged" type="button" class="jcck-btn" @click="isAsking = true">{{ t(data.isMain ? words.reset : words.delete) }}</button>
    </div>
  </template>
</template>
