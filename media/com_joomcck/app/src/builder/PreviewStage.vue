<script setup lang="ts">
// A page of the website in a frame, as wide as on a phone, a tablet or a computer, and made smaller to fit.
import { computed, onMounted, onScopeDispose, ref, useTemplateRef } from 'vue';
import { t } from '../lib/api';

defineProps<{ address: string; isLate: boolean }>();
const emit = defineEmits<{ load: [] }>();

const WIDTHS = [['phone', 390], ['tablet', 768], ['computer', 1200]] as const;
const width = ref(1200);
const room = ref(600);
const frame = useTemplateRef<HTMLIFrameElement>('frame');
const stage = useTemplateRef<HTMLElement>('stage');
const scale = computed(() => Math.min(1, room.value / width.value));
const observer = new ResizeObserver(([entry]) => { room.value = entry!.contentRect.width; });

onMounted(() => observer.observe(stage.value!));
onScopeDispose(() => observer.disconnect());
defineExpose({ frame });
</script>

<template>
  <section class="jcck-preview" :aria-label="t('PREVIEW')">
    <div class="jcck-preview-bar">
      <div class="jcck-preview-widths" role="group" :aria-label="t('PREVIEW_WIDTH')">
        <button v-for="[name, pixels] in WIDTHS" :key="name" type="button" :aria-pressed="width === pixels" @click="width = pixels">{{ t(name.toUpperCase()) }}</button>
      </div>
      <slot />
    </div>
    <slot name="below" />
    <div ref="stage" class="jcck-preview-stage">
      <iframe
        ref="frame" :key="address" :src="address" :title="t('PREVIEW')"
        :style="{ inlineSize: `${width}px`, blockSize: `${100 / scale}%`, transform: `scale(${scale})` }" @load="emit('load')"
      />
      <p v-if="isLate" class="jcck-preview-late" role="status">{{ t('PREVIEW_LATE') }}</p>
    </div>
  </section>
</template>
