<script setup lang="ts">
// What somebody builds in a page of the website, so with its template, its theme and its own parts.
import { computed, onMounted, onScopeDispose, ref, useTemplateRef, watch } from 'vue';
import type { PreviewMessage } from '../forms/preview';
import type { FilterMessage } from '../site/filter-messages';
import { siteUrl, t } from '../lib/api';

type Message = PreviewMessage | FilterMessage;

const { address: path, page, apps, chosen } = defineProps<{
  /** The page of the website that can show it */
  address: string;
  /** What that page is told, every time something changes */
  page: Message | null;
  apps: { id: number; title: string }[];
  chosen: { part: string; path: string };
}>();
const appId = defineModel<number>('app', { required: true });
const emit = defineEmits<{ pick: [part: string] }>();

const WIDTHS = [['phone', 390], ['tablet', 768], ['computer', 1200]] as const;
const width = ref(1200);
const room = ref(600);
const isReady = ref(false);
const isLate = ref(false);
const frame = useTemplateRef<HTMLIFrameElement>('frame');
const stage = useTemplateRef<HTMLElement>('stage');
const address = computed(() => siteUrl(`${path}&tmpl=component&app_id=${appId.value}`));
const scale = computed(() => Math.min(1, room.value / width.value));
const observer = new ResizeObserver(([entry]) => { room.value = entry!.contentRect.width; });
let timer = 0;

function say(message: Message): void {
  frame.value?.contentWindow?.postMessage(message, location.origin);
}

function wait(): void {
  isReady.value = isLate.value = false;
  clearTimeout(timer);
  timer = window.setTimeout(() => { isLate.value = !isReady.value; }, 10000);
}

function draw(): void {
  if (!isReady.value || !page) return;
  say(JSON.parse(JSON.stringify(page)) as Message);
  mark();
}

function mark(): void {
  say({ type: 'jcck-show', ...chosen });
}

function hear({ origin, source, data }: MessageEvent<Message>): void {
  if (origin !== location.origin || source !== frame.value?.contentWindow) return;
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
  observer.observe(stage.value!);
});
onScopeDispose(() => {
  clearTimeout(timer);
  removeEventListener('message', hear);
  observer.disconnect();
});
</script>

<template>
  <section class="jcck-preview" :aria-label="t('PREVIEW')">
    <div class="jcck-preview-bar">
      <div class="jcck-preview-widths" role="group" :aria-label="t('PREVIEW_WIDTH')">
        <button v-for="[name, pixels] in WIDTHS" :key="name" type="button" :aria-pressed="width === pixels" @click="width = pixels">{{ t(name.toUpperCase()) }}</button>
      </div>
      <select v-if="apps.length > 1" v-model="appId" class="jcck-control" :aria-label="t('PREVIEW_APP')">
        <option v-for="app in apps" :key="app.id" :value="app.id">{{ app.title }}</option>
      </select>
    </div>
    <div ref="stage" class="jcck-preview-stage">
      <iframe
        ref="frame" :key="address" :src="address" :title="t('PREVIEW')"
        :style="{ inlineSize: `${width}px`, blockSize: `${100 / scale}%`, transform: `scale(${scale})` }"
      />
      <p v-if="isLate" class="jcck-preview-late" role="status">{{ t('PREVIEW_LATE') }}</p>
    </div>
  </section>
</template>
