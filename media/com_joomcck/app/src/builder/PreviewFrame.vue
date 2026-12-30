<script setup lang="ts">
// What somebody builds in a page of the website, so with its template, its theme and its own parts.
import { computed, onMounted, onScopeDispose, ref, useTemplateRef, watch } from 'vue';
import type { Language, PreviewMessage } from '../site/preview-messages';
import { siteUrl, t } from '../lib/api';
import PreviewStage from './PreviewStage.vue';

const { address: path, page, apps, languages, chosen } = defineProps<{
  /** The page of the website that can show it */
  address: string;
  /** What that page is told, every time something changes */
  page: PreviewMessage | null;
  apps: { id: number; title: string }[];
  languages: Language[];
  chosen: { part: string; path: string };
}>();
const appId = defineModel<number>('app', { required: true });
const language = defineModel<string>('language', { required: true });
const emit = defineEmits<{ pick: [part: string] }>();

const isReady = ref(false);
const isLate = ref(false);
const stage = useTemplateRef<InstanceType<typeof PreviewStage>>('stage');
const address = computed(() => siteUrl(`${path}&tmpl=component&app_id=${appId.value}`));
let timer = 0;

function say(message: PreviewMessage): void {
  stage.value?.frame?.contentWindow?.postMessage(message, location.origin);
}

function wait(): void {
  isReady.value = isLate.value = false;
  clearTimeout(timer);
  timer = window.setTimeout(() => { isLate.value = !isReady.value; }, 10000);
}

function draw(): void {
  if (!isReady.value || !page) return;
  say(JSON.parse(JSON.stringify(page)) as PreviewMessage);
  mark();
}

function mark(): void {
  say({ type: 'jcck-show', ...chosen });
}

function hear({ origin, source, data }: MessageEvent<PreviewMessage>): void {
  if (origin !== location.origin || source !== stage.value?.frame?.contentWindow) return;
  if (data.type === 'jcck-pick') emit('pick', data.part);
  if (data.type === 'jcck-ready') {
    isReady.value = true;
    isLate.value = false;
    draw();
  }
}

watch(() => page, draw);
watch(() => chosen, () => { if (isReady.value) mark(); });
watch(address, wait);
onMounted(() => {
  wait();
  addEventListener('message', hear);
});
onScopeDispose(() => {
  clearTimeout(timer);
  removeEventListener('message', hear);
});
</script>

<template>
  <PreviewStage ref="stage" :address="address" :is-late="isLate">
    <select v-if="apps.length > 1" v-model="appId" class="jcck-control" :aria-label="t('PREVIEW_APP')">
      <option v-for="app in apps" :key="app.id" :value="app.id">{{ app.title }}</option>
    </select>
    <select v-if="languages.length" v-model="language" class="jcck-control" :aria-label="t('PREVIEW_LANGUAGE')">
      <option v-for="one in languages" :key="one.tag" :value="one.tag">{{ one.title }}</option>
    </select>
  </PreviewStage>
</template>
