<script setup lang="ts">
// The theme on a page of the website: examples of everything, or the list of an App. The page is one of this website,
// so it can be dressed from here, and nothing about the draft ever leaves the browser.
import { computed, onScopeDispose, ref, useTemplateRef, watch } from 'vue';
import PreviewStage from '../builder/PreviewStage.vue';
import { siteUrl, t } from '../lib/api';
import { canBeDark, measure, type Scheme, SCHEMES, setScheme, type Weak } from './look';

const { css, files, scheme, names, apps, follows, hasDark } = defineProps<{
  css: Record<Scheme, string> | null;
  /** Addresses of the own CSS of the themes below it. */
  files: string[];
  scheme: Scheme;
  names: string[];
  apps: { id: number; title: string }[];
  /** Do the colours nobody chose come from the site template? */
  follows: boolean;
  /** Has the site template a dark version? */
  hasDark: boolean;
}>();
const emit = defineEmits<{ measured: [colors: Record<string, string>]; follow: [isOn: boolean]; dark: [hasDark: boolean] }>();

const stage = useTemplateRef<InstanceType<typeof PreviewStage>>('stage');
const place = ref(0);
const isLate = ref(false);
const weak = ref<Weak[]>([]);
const address = computed(() => siteUrl(`index.php?option=com_joomcck&tmpl=component&${place.value ? `view=records&app_id=${place.value}` : 'view=preview&layout=theme'}`));
let sheet: CSSStyleSheet | null = null;
let dressed: Document | null = null;
let timer = 0;

/** The page, when it is one of ours. A website that forbids frames shows an empty one. */
function page(): Document | null {
  try {
    const found = stage.value?.frame?.contentDocument;
    return found?.querySelector('.com-joomcck') ? found : null;
  } catch {
    return null;
  }
}

function dress(): void {
  const found = page();
  if (!found || !css) return;

  if (found !== dressed) {
    const isDark = canBeDark(found);
    if (isDark !== hasDark) {
      // It comes back here as "hasDark", and only then the page is measured.
      emit('dark', isDark);
      return;
    }

    dressed = found;
    sheet = new (found.defaultView as unknown as typeof globalThis).CSSStyleSheet();
    // What the page came with is the theme it has now.
    for (const old of found.querySelectorAll('style[data-jcck-theme]')) old.remove();
    found.adoptedStyleSheets = [sheet];
  }

  const links = [...found.querySelectorAll<HTMLLinkElement>('link[data-jcck-theme]')];
  if (links.map((link) => link.getAttribute('href')).join() !== files.join()) {
    for (const link of links) link.remove();
    for (const href of files) {
      const link = Object.assign(found.createElement('link'), { rel: 'stylesheet', href });
      link.dataset.jcckTheme = '';
      found.head.append(link);
    }
  }

  const { colors, weak: tooWeak } = measure(found, css, names, follows && !hasDark ? ['light'] : SCHEMES, follows);
  setScheme(found, scheme);
  sheet!.replaceSync(css[scheme]);
  weak.value = tooWeak;
  emit('measured', colors);
}

function loaded(): void {
  const found = page();
  isLate.value = !found;
  if (!found) return;
  dress();

  if (place.value === 0) {
    // Examples lead nowhere, and one answer is wrong on purpose.
    for (const event of ['click', 'submit']) found.addEventListener(event, (happened) => { if (event === 'submit' || (happened.target as Element).closest('a, button')) { happened.preventDefault(); happened.stopPropagation(); } }, true);
    clearTimeout(timer);
    const wait = (left: number): void => {
      const wrong = found.querySelector<HTMLInputElement>('.jcck-form input[type="email"]');
      if (wrong) wrong.dispatchEvent(new (found.defaultView as unknown as typeof globalThis).Event('blur'));
      else if (left > 0) timer = window.setTimeout(() => wait(left - 1), 200);
    };
    wait(20);
  }
}

watch([() => css, () => files, () => scheme, () => hasDark], dress);
onScopeDispose(() => clearTimeout(timer));
</script>

<template>
  <PreviewStage ref="stage" :address="address" :is-late="isLate" @load="loaded">
    <select v-model="place" class="jcck-control" :aria-label="t('PREVIEW_PAGE')">
      <option :value="0">{{ t('EXAMPLES') }}</option>
      <option v-for="app in apps" :key="app.id" :value="app.id">{{ app.title }}</option>
    </select>
    <label class="jcck:flex jcck:items-center jcck:gap-2 jcck:text-sm"><input type="checkbox" :checked="follows" :disabled="scheme === 'dark' && !hasDark" @change="emit('follow', ($event.target as HTMLInputElement).checked)"> {{ t('PREVIEW_TEMPLATE') }}</label>
    <template #below>
      <div role="status">
        <p v-if="scheme === 'dark' && !hasDark" class="jcck-help jcck:mb-3!">{{ t('TEMPLATE_NOT_DARK') }}</p>
        <div v-if="weak.length" class="jcck-theme-weak">
          <p class="jcck:m-0 jcck:font-medium"><span class="fa fa-triangle-exclamation" aria-hidden="true" /> {{ t('HARD_TO_READ') }}</p>
          <ul class="jcck:my-1 jcck:ps-5">
            <li v-for="one in weak" :key="`${one.scheme}-${one.front}-${one.back}`">
              {{ t('WEAK', t(one.scheme.toUpperCase()), t(`WEAK_${one.front}_${one.back}`.toUpperCase().replaceAll('-', '_')), one.is.toFixed(1), one.wanted) }}
            </li>
          </ul>
        </div>
      </div>
    </template>
  </PreviewStage>
</template>
