import { computed, ref } from 'vue';
import { useForm } from './state';
import type { FormPage } from './types';

/** Tabs or steps: which one is open, and where the mistakes are. */
export function usePages(props: { pages: FormPage[] }) {
  const form = useForm();
  const wanted = ref(0);
  const there = computed(() => props.pages.flatMap((page, i) => (page.isShown ? [i] : [])));
  /** The open one. When it goes away because of an answer, the next one that is left. */
  const current = computed(() => there.value.find((i) => i >= wanted.value) ?? there.value.at(-1) ?? 0);

  form.onReveal((path) => {
    const page = props.pages.findIndex(({ paths }) => paths.includes(path));
    if (page >= 0) wanted.value = page;
  });

  return {
    form, current,
    /** The pages people see now, by their place in "pages". */
    there,
    position: computed(() => there.value.indexOf(current.value)),
    go: (page: number): void => { wanted.value = page; },
    isWrong: (page: number): boolean => Object.keys(form.errors).some((path) => props.pages[page].paths.includes(form.questionOf(path))),
  };
}
